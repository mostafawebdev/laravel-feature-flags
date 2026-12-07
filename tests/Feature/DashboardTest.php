<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Models\Target;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_every_flag_with_its_state(): void
    {
        Flag::create(['key' => 'checkout.new-cart', 'description' => 'New cart', 'enabled' => true, 'rollout' => 100]);
        Flag::create(['key' => 'search.semantic', 'description' => 'Semantic search', 'enabled' => true, 'rollout' => 25]);

        $response = $this->get(route('feature-flags.index'));

        $response->assertOk();
        $response->assertSee('checkout.new-cart');
        $response->assertSee('Rollout 25%');
    }

    public function test_a_flag_can_be_created_from_the_dashboard(): void
    {
        $this->post(route('feature-flags.store'), [
            'key' => 'billing.annual-plans',
            'description' => 'Annual billing',
        ])->assertRedirect(route('feature-flags.show', 'billing.annual-plans'));

        $flag = Flag::sole();

        $this->assertSame('billing.annual-plans', $flag->key);
        $this->assertFalse($flag->enabled, 'A new flag starts off.');
    }

    public function test_a_key_that_is_not_a_slug_is_rejected(): void
    {
        $this->post(route('feature-flags.store'), ['key' => 'Not A Slug'])->assertSessionHasErrors('key');
    }

    public function test_switching_a_flag_on_and_off(): void
    {
        $flag = Flag::create(['key' => 'checkout.new-cart', 'description' => '', 'enabled' => false, 'rollout' => 100]);

        $this->post(route('feature-flags.toggle', $flag))->assertRedirect();
        $this->assertTrue($flag->refresh()->enabled);

        $this->post(route('feature-flags.toggle', $flag))->assertRedirect();
        $this->assertFalse($flag->refresh()->enabled);
    }

    public function test_the_rollout_can_be_edited(): void
    {
        $flag = Flag::create(['key' => 'search.semantic', 'description' => '', 'enabled' => true, 'rollout' => 100]);

        $this->post(route('feature-flags.update', $flag), [
            'description' => 'Semantic search',
            'rollout' => 40,
            'enabled' => 1,
        ])->assertRedirect();

        $flag->refresh();
        $this->assertSame(40, $flag->rollout);
        $this->assertSame('Semantic search', $flag->description);
    }

    public function test_targets_can_be_added_and_removed(): void
    {
        $flag = Flag::create(['key' => 'admin.beta-dashboard', 'description' => '', 'enabled' => true, 'rollout' => 0]);

        $this->post(route('feature-flags.targets.store', $flag), [
            'type' => 'user',
            'value' => '1042',
            'enabled' => 1,
        ])->assertRedirect();

        $target = Target::sole();
        $this->assertTrue($this->app->make(\Mostafawebdev\FeatureFlags\Support\FlagResolver::class)->active('admin.beta-dashboard', ['user' => '1042']));

        $this->delete(route('feature-flags.targets.destroy', [$flag, $target]))->assertRedirect();
        $this->assertSame(0, Target::count());
    }

    public function test_the_resolve_panel_says_why(): void
    {
        $flag = Flag::create(['key' => 'search.semantic', 'description' => '', 'enabled' => true, 'rollout' => 100]);

        $this->from(route('feature-flags.show', $flag))
            ->post(route('feature-flags.evaluate', $flag), ['user' => '1042', 'tenant' => ''])
            ->assertRedirect(route('feature-flags.show', $flag));

        $this->get(route('feature-flags.show', $flag))
            ->assertSee('The flag is on for everyone.');
    }
}
