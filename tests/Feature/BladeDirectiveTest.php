<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Tests\TestCase;

class BladeDirectiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_directive_renders_only_when_the_flag_is_on(): void
    {
        $flag = Flag::create(['key' => 'checkout.new-cart', 'description' => '', 'enabled' => false, 'rollout' => 100]);

        $template = "@feature('checkout.new-cart')yes\n@endfeature";

        $this->assertSame('', trim(Blade::render($template)));

        $flag->update(['enabled' => true]);

        $this->assertSame('yes', trim(Blade::render($template)));
    }

    public function test_the_directive_understands_a_context(): void
    {
        $flag = Flag::create(['key' => 'search.semantic', 'description' => '', 'enabled' => true, 'rollout' => 0]);
        $flag->targets()->create(['type' => 'user', 'value' => '1042', 'enabled' => true]);

        $this->assertSame('in', trim(Blade::render("@feature('search.semantic', ['user' => '1042'])in\n@endfeature")));
        $this->assertSame('', trim(Blade::render("@feature('search.semantic', ['user' => '9'])in\n@endfeature")));
    }
}
