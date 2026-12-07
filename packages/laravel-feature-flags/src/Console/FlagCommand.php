<?php

namespace Mostafawebdev\FeatureFlags\Console;

use Illuminate\Console\Command;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Models\Target;

class FlagCommand extends Command
{
    protected $signature = 'feature:flag
        {key? : The flag key}
        {--on : Switch the flag on for everyone}
        {--off : Switch the flag off}
        {--rollout= : Percentage of traffic, 0-100}
        {--target= : type:value to target, e.g. user:42 or tenant:acme}
        {--exclude : With --target, target it off instead of on}
        {--list : List every flag}';

    protected $description = 'Inspect and change feature flags from the console';

    public function handle(): int
    {
        if ($this->option('list') || ! $this->argument('key')) {
            return $this->listFlags();
        }

        $key = $this->argument('key');
        $flag = Flag::firstOrNew(['key' => $key]);

        if (! $flag->exists) {
            $flag->description = 'Created from the console.';
            $flag->enabled = false;
            $flag->rollout = 100;
        }

        if ($this->option('on')) {
            $flag->enabled = true;
            $flag->rollout = 100;
        }

        if ($this->option('off')) {
            $flag->enabled = false;
        }

        if ($this->option('rollout') !== null) {
            $flag->rollout = max(0, min(100, (int) $this->option('rollout')));
            $flag->enabled = true;
        }

        $flag->save();

        if ($target = $this->option('target')) {
            [$type, $value] = array_pad(explode(':', $target, 2), 2, null);

            if (! in_array($type, ['user', 'tenant'], true) || $value === null) {
                $this->error('Targets look like user:42 or tenant:acme.');

                return self::FAILURE;
            }

            Target::updateOrCreate(
                ['feature_flag_id' => $flag->id, 'type' => $type, 'value' => $value],
                ['enabled' => ! $this->option('exclude')],
            );
        }

        $this->info(sprintf('%s is %s', $flag->key, $flag->stateLabel()));

        return self::SUCCESS;
    }

    protected function listFlags(): int
    {
        $flags = Flag::query()->withCount('targets')->orderBy('key')->get();

        if ($flags->isEmpty()) {
            $this->info('No flags yet. Try: php artisan feature:flag checkout.new-cart --on');

            return self::SUCCESS;
        }

        $this->table(
            ['Key', 'State', 'Targets', 'Description'],
            $flags->map(fn (Flag $flag) => [$flag->key, $flag->stateLabel(), $flag->targets_count, $flag->description])->all(),
        );

        return self::SUCCESS;
    }
}
