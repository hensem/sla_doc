<?php

namespace App\Services;

use Exception;
use OSS\Core\OssException;
use OSS\OssClient;

class OssService
{
    private ?string $accessKeyId;

    private ?string $accessKeySecret;

    private ?string $endpoint;

    public function __construct()
    {
        $this->accessKeyId = config('filesystems.disks.oss.key', env('OSS_ACCESS_KEY_ID'));
        $this->accessKeySecret = config('filesystems.disks.oss.secret', env('OSS_ACCESS_KEY_SECRET'));
        $this->endpoint = config('filesystems.disks.oss.endpoint', env('OSS_ENDPOINT'));
    }

    public function getClient(): ?OssClient
    {
        if (! class_exists('OSS\OssClient')) {
            throw new Exception('OSS SDK not installed');
        }

        if (empty($this->accessKeyId) || empty($this->accessKeySecret) || empty($this->endpoint)) {
            throw new Exception('OSS credentials not configured - check OSS_ACCESS_KEY_ID, OSS_ACCESS_KEY_SECRET, and OSS_ENDPOINT');
        }

        try {
            return new OssClient(
                $this->accessKeyId,
                $this->accessKeySecret,
                $this->endpoint
            );
        } catch (OssException $e) {
            throw new Exception('Failed to create OSS client: '.$e->getMessage());
        }
    }

    /**
     * Prevent serialization of sensitive data
     */
    public function __sleep(): array
    {
        return [];
    }

    /**
     * Prevent cloning to avoid credential duplication
     */
    private function __clone(): void
    {
        // Prevent cloning
    }
}
