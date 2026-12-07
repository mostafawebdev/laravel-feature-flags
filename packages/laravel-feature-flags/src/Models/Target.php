<?php

namespace Mostafawebdev\FeatureFlags\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Target extends Model
{
    protected $table = 'feature_flag_targets';

    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        $flush = fn () => app(\Mostafawebdev\FeatureFlags\Support\FlagRepository::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(Flag::class, 'feature_flag_id');
    }
}
