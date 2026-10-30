<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Reads storage/app/deploy.json, written by the deploy script:
 * {"sha":"a1b2c3d","deployed_at":"2026-10-30T08:00:00Z"}
 */
class DeployInfo
{
    private ?array $data = null;

    public function __construct()
    {
        $path = storage_path('app/deploy.json');

        if (! is_readable($path)) {
            return;
        }

        try {
            $json = json_decode(file_get_contents($path), true, 4, JSON_THROW_ON_ERROR);
            if (isset($json['sha'], $json['deployed_at'])) {
                $this->data = $json;
            }
        } catch (Throwable) {
            $this->data = null;
        }
    }

    public function exists(): bool
    {
        return $this->data !== null;
    }

    public function sha(): ?string
    {
        return $this->data ? substr(preg_replace('/[^a-f0-9]/i', '', $this->data['sha']), 0, 7) : null;
    }

    public function at(): ?CarbonImmutable
    {
        if (! $this->data) {
            return null;
        }

        try {
            return CarbonImmutable::parse($this->data['deployed_at'])->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    public function ago(): ?string
    {
        return $this->at()?->diffForHumans();
    }

    /** True when the last deploy happened on a Friday. */
    public function onFriday(): bool
    {
        return $this->at()?->isFriday() ?? false;
    }
}
