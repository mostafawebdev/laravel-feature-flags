<?php

namespace Mostafawebdev\FeatureFlags\Support;

use Illuminate\Support\Facades\Cache;
use Mostafawebdev\FeatureFlags\Models\Flag;

/**
 * One cache entry holds every flag and its targets.
 *
 * Resolution is therefore a single array lookup: no query per flag, which
 * matters when a page asks "is this on?" twenty times in one request. Any
 * write to a flag or a target flushes the entry.
 */
class FlagRepository
{
    public function all(): array
    {
        return Cache::store(config('feature-flags.cache.store'))
            ->remember(
                config('feature-flags.cache.key', 'feature-flags:definitions'),
                (int) config('feature-flags.cache.ttl', 3600),
                fn () => Flag::query()->with('targets')->get()->map(fn (Flag $flag) => $this->shape($flag))->all(),
            );
    }

    public function find(string $key): ?array
    {
        foreach ($this->all() as $flag) {
            if ($flag['key'] === $key) {
                return $flag;
            }
        }

        return null;
    }

    public function flush(): void
    {
        Cache::store(config('feature-flags.cache.store'))
            ->forget(config('feature-flags.cache.key', 'feature-flags:definitions'));
    }

    protected function shape(Flag $flag): array
    {
        return [
            'key' => $flag->key,
            'enabled' => (bool) $flag->enabled,
            'rollout' => (int) $flag->rollout,
            'targets' => $flag->targets->map(fn ($target) => [
                'type' => $target->type,
                'value' => (string) $target->value,
                'enabled' => (bool) $target->enabled,
            ])->all(),
        ];
    }
}
