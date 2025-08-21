<?php

namespace App\Services;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class CacheService
{
    public function clearMerchantCache($merchantId): void
    {
        $archiveStatuses = ['0', '1'];
        $perPageOptions = [10, 20, 50];
        $sortFields = ['created_at', 'pl_title', 'pl_link_url', 'pl_started_at', 'pl_expired_at', 'pl_status'];
        $sortDirections = ['asc', 'desc'];

        foreach ($archiveStatuses as $isArchived) {
            foreach ($perPageOptions as $perPage) {
                foreach ($sortFields as $sortField) {
                    foreach ($sortDirections as $sortDirection) {
                        $cacheKey = 'payment_links.'.$merchantId.'.'.$isArchived.'.'.$perPage.'.'.$sortField.'.'.$sortDirection;
                        Cache::forget($cacheKey);
                    }
                }
            }
        }
    }

    /**
     * Get data from cache.
     *
     * @return mixed|null
     */
    public function get(string $cacheKey)
    {
        if ($this->isProduction()) {
            // Use Redis facade in production
            $cachedData = Redis::get($cacheKey);

            return $cachedData ? json_decode($cachedData, false) : null;
        }

        // Use Cache facade for non-production environments
        return Cache::get($cacheKey);
    }

    /**
     * Store data in cache.
     *
     * @param  mixed  $data
     * @return void
     */
    public function put(string $cacheKey, $data, int $duration)
    {
        if ($this->isProduction()) {
            // Use Redis facade in production
            Redis::set($cacheKey, json_encode($data), 'EX', $duration);

            return;
        }

        // Use Cache facade for non-production environments
        Cache::put($cacheKey, $data, $duration);
    }

    /**
     * Determine if the application is in production environment.
     */
    private function isProduction(): bool
    {
        return App::environment('Production');
    }
}
