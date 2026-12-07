<?php

namespace Mostafawebdev\FeatureFlags\Support;

/**
 * Turns a flag definition and a context into a boolean, and can say why.
 *
 * The order is deliberate and does not change:
 *
 *   1. a target on the user    - an explicit yes or no for one person
 *   2. a target on the tenant  - an explicit yes or no for a whole account
 *   3. the global switch and rollout percentage
 *
 * A flag that does not exist is off. Nothing throws for a typo, because a
 * flag being removed before its call sites is normal.
 */
class FlagResolver
{
    public function __construct(private readonly FlagRepository $flags)
    {
    }

    public function active(string $key, array $context = []): bool
    {
        return $this->explain($key, $context)['active'];
    }

    /**
     * @return array{key: string, active: bool, reason: string, detail: string}
     */
    public function explain(string $key, array $context = []): array
    {
        $flag = $this->flags->find($key);

        if ($flag === null) {
            return $this->answer($key, false, 'missing', 'No flag with this key exists, so it is off.');
        }

        $user = $this->identifier($context, 'user');
        $tenant = $this->identifier($context, 'tenant');

        foreach ([['user', $user], ['tenant', $tenant]] as [$type, $value]) {
            if ($value === null) {
                continue;
            }

            $target = $this->target($flag, $type, $value);

            if ($target !== null) {
                return $this->answer(
                    $key,
                    $target,
                    'target',
                    sprintf('Targeted %s "%s" is %s.', $type, $value, $target ? 'on' : 'off'),
                );
            }
        }

        if (! $flag['enabled']) {
            return $this->answer($key, false, 'disabled', 'The flag is switched off for everyone.');
        }

        if ($flag['rollout'] >= 100) {
            return $this->answer($key, true, 'full', 'The flag is on for everyone.');
        }

        if ($flag['rollout'] <= 0) {
            return $this->answer($key, false, 'zero', 'The rollout is at 0%, so nobody is in it.');
        }

        $identifier = $user ?? $tenant;

        if ($identifier === null) {
            return $this->answer(
                $key,
                false,
                'anonymous',
                sprintf('A %d%% rollout needs a user or tenant id to bucket; no context was given.', $flag['rollout']),
            );
        }

        $bucket = $this->bucket($key, $identifier);
        $inRollout = $bucket < $flag['rollout'];

        return $this->answer(
            $key,
            $inRollout,
            'rollout',
            sprintf(
                'Bucket %d of 100 for "%s"; the rollout covers 0-%d, so this is %s.',
                $bucket,
                $identifier,
                $flag['rollout'] - 1,
                $inRollout ? 'in' : 'out',
            ),
        );
    }

    /**
     * A stable bucket for one identifier in one flag. Same inputs, same
     * answer, on every server and after every deploy, which is the whole
     * point of a percentage rollout: users must not flicker between builds.
     */
    public function bucket(string $key, string $identifier): int
    {
        return crc32($key.'|'.$identifier) % 100;
    }

    public function forget(): void
    {
        $this->flags->flush();
    }

    protected function target(array $flag, string $type, string $value): ?bool
    {
        foreach ($flag['targets'] as $target) {
            if ($target['type'] === $type && $target['value'] === $value) {
                return $target['enabled'];
            }
        }

        return null;
    }

    protected function identifier(array $context, string $type): ?string
    {
        $key = config("feature-flags.context.{$type}", $type);

        if (! isset($context[$key]) || $context[$key] === null || $context[$key] === '') {
            return null;
        }

        return (string) $context[$key];
    }

    protected function answer(string $key, bool $active, string $reason, string $detail): array
    {
        return ['key' => $key, 'active' => $active, 'reason' => $reason, 'detail' => $detail];
    }
}
