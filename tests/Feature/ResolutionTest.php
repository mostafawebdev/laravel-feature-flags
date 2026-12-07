<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Models\Target;
use Mostafawebdev\FeatureFlags\Support\FlagResolver;
use Tests\TestCase;

class ResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_flag_is_off(): void
    {
        $this->assertFalse($this->resolver()->active('does.not.exist'));
    }

    public function test_a_switch_that_is_off_is_off_for_everyone(): void
    {
        $this->flag('checkout.new-cart', enabled: false, rollout: 100);

        $this->assertFalse($this->resolver()->active('checkout.new-cart', ['user' => '1042']));
    }

    public function test_a_full_rollout_is_on_without_any_context(): void
    {
        $this->flag('checkout.new-cart', enabled: true, rollout: 100);

        $this->assertTrue($this->resolver()->active('checkout.new-cart'));
    }

    public function test_a_zero_rollout_is_off_even_with_context(): void
    {
        $this->flag('checkout.new-cart', enabled: true, rollout: 0);

        $this->assertFalse($this->resolver()->active('checkout.new-cart', ['user' => '1042']));
    }

    public function test_a_percentage_rollout_needs_an_identifier(): void
    {
        $this->flag('search.semantic', enabled: true, rollout: 50);

        $answer = $this->resolver()->explain('search.semantic');

        $this->assertFalse($answer['active']);
        $this->assertSame('anonymous', $answer['reason']);
    }

    public function test_the_same_user_always_gets_the_same_answer(): void
    {
        $this->flag('search.semantic', enabled: true, rollout: 30);

        $resolver = $this->resolver();
        $first = $resolver->active('search.semantic', ['user' => '1042']);

        foreach (range(1, 20) as $i) {
            $this->assertSame($first, $resolver->active('search.semantic', ['user' => '1042']));
        }
    }

    public function test_a_percentage_rollout_lands_near_the_percentage(): void
    {
        $this->flag('search.semantic', enabled: true, rollout: 30);

        $resolver = $this->resolver();
        $in = 0;

        foreach (range(1, 2000) as $i) {
            if ($resolver->active('search.semantic', ['user' => (string) $i])) {
                $in++;
            }
        }

        $share = $in / 2000;

        $this->assertGreaterThan(0.25, $share);
        $this->assertLessThan(0.35, $share);
    }

    public function test_a_user_target_beats_the_rollout(): void
    {
        $flag = $this->flag('search.semantic', enabled: true, rollout: 0);
        Target::create(['feature_flag_id' => $flag->id, 'type' => 'user', 'value' => '1042', 'enabled' => true]);

        $this->assertTrue($this->resolver()->active('search.semantic', ['user' => '1042']));
        $this->assertFalse($this->resolver()->active('search.semantic', ['user' => '1043']));
    }

    public function test_a_tenant_target_covers_every_user_in_that_tenant(): void
    {
        $flag = $this->flag('search.semantic', enabled: true, rollout: 0);
        Target::create(['feature_flag_id' => $flag->id, 'type' => 'tenant', 'value' => 'northwind', 'enabled' => true]);

        $this->assertTrue($this->resolver()->active('search.semantic', ['tenant' => 'northwind', 'user' => '9']));
        $this->assertFalse($this->resolver()->active('search.semantic', ['tenant' => 'other-co', 'user' => '9']));
    }

    public function test_a_user_target_beats_a_tenant_target(): void
    {
        $flag = $this->flag('admin.beta-dashboard', enabled: true, rollout: 0);
        Target::create(['feature_flag_id' => $flag->id, 'type' => 'tenant', 'value' => 'northwind', 'enabled' => false]);
        Target::create(['feature_flag_id' => $flag->id, 'type' => 'user', 'value' => '1042', 'enabled' => true]);

        $this->assertTrue($this->resolver()->active('admin.beta-dashboard', ['user' => '1042', 'tenant' => 'northwind']));
    }

    public function test_a_target_can_switch_something_off_for_one_account(): void
    {
        $flag = $this->flag('checkout.new-cart', enabled: true, rollout: 100);
        Target::create(['feature_flag_id' => $flag->id, 'type' => 'tenant', 'value' => 'northwind', 'enabled' => false]);

        $this->assertFalse($this->resolver()->active('checkout.new-cart', ['tenant' => 'northwind']));
        $this->assertTrue($this->resolver()->active('checkout.new-cart', ['tenant' => 'lumen-supply']));
    }

    public function test_explain_says_which_rule_decided(): void
    {
        $flag = $this->flag('search.semantic', enabled: true, rollout: 50);

        $this->assertSame('rollout', $this->resolver()->explain('search.semantic', ['user' => '1042'])['reason']);
        $this->assertSame('missing', $this->resolver()->explain('no.such.flag')['reason']);

        $flag->update(['rollout' => 100]);
        $this->assertSame('full', $this->resolver()->explain('search.semantic', [])['reason']);
    }

    private function flag(string $key, bool $enabled, int $rollout): Flag
    {
        return Flag::create(['key' => $key, 'description' => 'test', 'enabled' => $enabled, 'rollout' => $rollout]);
    }

    private function resolver(): FlagResolver
    {
        return $this->app->make(FlagResolver::class);
    }
}
