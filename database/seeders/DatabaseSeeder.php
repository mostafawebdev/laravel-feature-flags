<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Models\Target;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Flag::query()->delete();

        $flags = [
            ['key' => 'checkout.new-cart', 'description' => 'Rebuilt cart page with saved carts and quantity editing', 'enabled' => true, 'rollout' => 100],
            ['key' => 'search.semantic', 'description' => 'Semantic search results behind the old keyword search', 'enabled' => true, 'rollout' => 25],
            ['key' => 'billing.annual-plans', 'description' => 'Annual billing option at checkout', 'enabled' => true, 'rollout' => 10],
            ['key' => 'emails.weekly-digest', 'description' => 'One weekly digest instead of an email per order', 'enabled' => false, 'rollout' => 100],
            ['key' => 'admin.beta-dashboard', 'description' => 'New admin dashboard for the support team', 'enabled' => true, 'rollout' => 50],
        ];

        foreach ($flags as $row) {
            Flag::create($row);
        }

        $beta = Flag::where('key', 'admin.beta-dashboard')->sole();
        Target::create(['feature_flag_id' => $beta->id, 'type' => 'user', 'value' => '1042', 'enabled' => true]);
        Target::create(['feature_flag_id' => $beta->id, 'type' => 'user', 'value' => '1088', 'enabled' => true]);
        Target::create(['feature_flag_id' => $beta->id, 'type' => 'tenant', 'value' => 'northwind', 'enabled' => false]);

        $search = Flag::where('key', 'search.semantic')->sole();
        Target::create(['feature_flag_id' => $search->id, 'type' => 'tenant', 'value' => 'lumen-supply', 'enabled' => true]);
    }
}
