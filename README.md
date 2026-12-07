# Switchboard

Feature flags for Laravel, with the two things that actually matter in production: a percentage
rollout that gives the same user the same answer every time, and per-user and per-tenant overrides
that beat the percentage. Resolution is one cached array lookup, so asking "is this on?" twenty
times on a page costs nothing after the first.

![The flag list, with switch and rollout state](docs/screenshots/01-flags.png)

## What it does

- **Percentage rollout that does not flicker.** The bucket comes from `crc32(flag|identifier) % 100`,
  so a user in a 25% rollout stays in it across deploys, servers and sessions.
- **Targeting that wins.** A user target beats a tenant target, a tenant target beats the rollout,
  and the rollout beats nothing. Targets can switch a flag *off* for one account just as easily as
  on, which is how you give a noisy customer the old page.
- **One cache entry for the whole table.** Definitions and targets are cached together, so a page
  that asks about twenty flags runs one query, not twenty. Any write through the models flushes it.
- **It can explain itself.** `Feature::explain('search.semantic', ['user' => 1042])` returns the
  answer plus the rule that produced it and the bucket the id landed in. The dashboard has the same
  panel, which is how you answer "why does this account see the new thing?" without guessing.
- **A Blade directive and a console command.** `@feature('checkout.new-cart')` in a template,
  `php artisan feature:flag search.semantic --rollout=25` from a terminal.

![One flag: switch, rollout, targets and the resolver](docs/screenshots/02-flag-detail.png)

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Package | `packages/laravel-feature-flags`, installed into the demo app through a Composer path repository |
| Views | Blade, one hand-written stylesheet in `public/css/app.css` |
| Database | SQLite by default, MySQL/Postgres by changing `.env` |
| Tests | PHPUnit 12, 24 tests, 73 assertions |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> switchboard && cd switchboard
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000. The seeder adds five flags for an invented shop, including
`admin.beta-dashboard` at a 50% rollout with two users targeted on and one tenant targeted off, so
the resolver panel has something interesting to say.

## Using it in an app

```php
use Mostafawebdev\FeatureFlags\Facades\Feature;

Feature::active('checkout.new-cart');
Feature::active('search.semantic', ['user' => $user->id, 'tenant' => $user->tenant_slug]);

Feature::explain('search.semantic', ['user' => 1042]);
// ['key' => 'search.semantic', 'active' => true, 'reason' => 'rollout',
//  'detail' => 'Bucket 18 of 100 for "1042"; the rollout covers 0-24, so this is in.']
```

```blade
@feature('billing.annual-plans')
    <x-annual-plan-toggle :plans="$plans" />
@endfeature
```

```bash
php artisan feature:flag --list
php artisan feature:flag search.semantic --rollout=25
php artisan feature:flag admin.beta-dashboard --target=user:1042
php artisan feature:flag admin.beta-dashboard --target=tenant:northwind --exclude
```

## How a flag resolves

`FlagResolver::explain()` walks a fixed order, and the order is the whole design:

1. **A target on the user** — one person, explicit yes or no.
2. **A target on the tenant** — a whole account, explicit yes or no.
3. **The global switch** — off means off for everyone, targets included.
4. **The rollout** — `bucket < rollout` wins, where the bucket is a hash of the flag key and the
   identifier. No identifier, no percentage: a 40% rollout answers `false` for an anonymous visitor
   rather than inventing a bucket, and the reason says so.

The bucket function is stable by construction, which is the point: a user who is in the first 25%
today is in the first 25% after the next deploy. Lowering a rollout from 50 to 25 removes exactly
the users above bucket 24 and leaves everyone below untouched.

## Caching, and the one sharp edge

```php
// config/feature-flags.php
'cache' => ['store' => null, 'key' => 'feature-flags:definitions', 'ttl' => 3600],
```

Everything is cached as one entry. Saving a flag or a target through the models flushes it, which is
what the dashboard and the console command do.

The sharp edge: a **raw query-builder update** (`Flag::where(...)->update(...)`, or a `UPDATE` from a
migration) does not fire model events, so it does not flush. Call `Feature::forget()` after a bulk
write, or write through the model. That is a deliberate trade: model events are cheap and predictable,
and a database trigger watching the table would be a worse thing to own.

## Tests

```bash
php artisan test
```

24 tests, 73 assertions, in-memory SQLite.

| File | Covers |
| --- | --- |
| `ResolutionTest` | Unknown flag, switch off, full and zero rollouts, anonymous percentage, stability per user, distribution across 2000 users, user and tenant targets, precedence between them, `explain()` reasons |
| `CacheTest` | Twenty resolutions with zero queries after the first, flush on flag save, flush on target create |
| `BladeDirectiveTest` | Renders only when on, works with a context |
| `DashboardTest` | List, create, slug validation, toggle, edit rollout, add and remove targets, the resolve panel |

The distribution test is the one worth reading: it resolves 2000 invented users at a 30% rollout and
asserts the share lands between 25% and 35%. That catches a bucket function that is stable but skewed.

## Decisions worth arguing about

- **A hash, not `random_int`.** Random per request is simpler and useless: the same user would get a
  different answer on the next page load, which makes a rollout untestable and support tickets
  impossible to reproduce.
- **User beats tenant.** A tenant target is a bulk tool, a user target is a specific decision made
  about a specific account. When they disagree the specific one should win.
- **Missing flags are off, and never throw.** Flags get removed before their call sites. Throwing
  would turn a cleanup into an outage.
- **One cache entry, not one key per flag.** A single entry means one round trip and one thing to
  invalidate. The cost is that changing any flag re-reads the whole table on the next request, which
  at flag-table sizes (tens to low hundreds) is nothing.
- **The dashboard is a demo, not a product.** No auth, no audit trail of who flipped what. In a real
  install you would put it behind your admin middleware and log the changes; the package leaves that
  to you rather than inventing a permissions model.

## If this went to production

Wrap the routes in admin auth, log every flip with the user who did it, add a "scheduled rollout"
(percent today, more tomorrow), expose a kill switch that overrides everything for one flag, and
back the cache with Redis so several app servers share one entry instead of one each.

## License

MIT. See [LICENSE](LICENSE).
