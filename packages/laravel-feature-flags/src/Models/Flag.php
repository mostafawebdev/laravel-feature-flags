<?php

namespace Mostafawebdev\FeatureFlags\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mostafawebdev\FeatureFlags\Support\FlagRepository;

class Flag extends Model
{
    protected $table = 'feature_flags';

    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
        'rollout' => 'integer',
    ];

    protected static function booted(): void
    {
        $flush = fn () => app(FlagRepository::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(Target::class, 'feature_flag_id');
    }

    public function stateLabel(): string
    {
        if (! $this->enabled) {
            return 'Off';
        }

        return $this->rollout >= 100 ? 'On' : "Rollout {$this->rollout}%";
    }
}
