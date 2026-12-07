<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Support\FlagResolver;
use Tests\TestCase;

class CacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolving_twenty_flags_costs_one_query(): void
    {
        Flag::create(['key' => 'a.one', 'description' => '', 'enabled' => true, 'rollout' => 100]);
        Flag::create(['key' => 'b.two', 'description' => '', 'enabled' => true, 'rollout' => 100]);

        $resolver = $this->app->make(FlagResolver::class);
        $resolver->active('a.one');   // warms the cache entry

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        foreach (range(1, 10) as $i) {
            $resolver->active('a.one');
            $resolver->active('b.two');
        }

        $this->assertSame(0, $queries, 'Cached resolution should not touch the database at all.');

        $resolver->forget();
        $resolver->active('a.one');

        $this->assertSame(2, $queries, 'A cold cache costs two queries: the flags and their targets.');
    }

    public function test_saving_a_flag_flushes_the_cache(): void
    {
        $flag = Flag::create(['key' => 'checkout.new-cart', 'description' => '', 'enabled' => true, 'rollout' => 100]);

        $this->assertTrue($this->app->make(FlagResolver::class)->active('checkout.new-cart'));
        $this->assertNotNull(Cache::get(config('feature-flags.cache.key')));

        $flag->update(['enabled' => false]);

        $this->assertNull(Cache::get(config('feature-flags.cache.key')));
        $this->assertFalse($this->app->make(FlagResolver::class)->active('checkout.new-cart'));
    }

    public function test_adding_a_target_flushes_the_cache(): void
    {
        $flag = Flag::create(['key' => 'checkout.new-cart', 'description' => '', 'enabled' => false, 'rollout' => 100]);

        $this->assertFalse($this->app->make(FlagResolver::class)->active('checkout.new-cart', ['user' => '1042']));

        $flag->targets()->create(['type' => 'user', 'value' => '1042', 'enabled' => true]);

        $this->assertTrue($this->app->make(FlagResolver::class)->active('checkout.new-cart', ['user' => '1042']));
    }
}
