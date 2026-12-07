<?php

namespace Mostafawebdev\FeatureFlags\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool active(string $key, array $context = [])
 * @method static array explain(string $key, array $context = [])
 * @method static void forget()
 */
class Feature extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Mostafawebdev\FeatureFlags\FeatureManager::class;
    }
}
