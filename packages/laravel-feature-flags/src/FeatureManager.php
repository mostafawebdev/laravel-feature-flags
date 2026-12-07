<?php

namespace Mostafawebdev\FeatureFlags;

use Mostafawebdev\FeatureFlags\Support\FlagResolver;

/**
 * The entry point most application code touches.
 *
 *   Feature::active('checkout.new-cart', ['user' => $user->id])
 */
class FeatureManager
{
    public function __construct(private readonly FlagResolver $resolver)
    {
    }

    public function active(string $key, array $context = []): bool
    {
        return $this->resolver->active($key, $context);
    }

    /**
     * @return array{key: string, active: bool, reason: string, detail: string}
     */
    public function explain(string $key, array $context = []): array
    {
        return $this->resolver->explain($key, $context);
    }

    public function forget(): void
    {
        $this->resolver->forget();
    }
}
