<?php

namespace App\Services\Applications;

use App\Services\CouchDBService;
use App\Services\LogService;

class ChannelSettingsService
{
    /**
     * Get channel settings from CouchDB service with error handling
     */
    public function getSettings(): array
    {
        $channels = (new CouchDBService)->getChannelSettings();
        if (! is_array($channels)) {
            LogService::warning('Channel settings from CouchDB is not an array', ['channels_type' => gettype($channels)]);
            $channels = [];
        }

        return $channels;
    }

    /**
     * Parse channel display name from channel key and settings
     */
    public function parseChannelDisplayName(string $channelKey, array $channels): string
    {
        $channelDisplayName = $channelKey;
        $parts = explode('|', $channelKey);
        $mainChannel = $parts[0];
        $productType = $parts[1] ?? null;

        if (isset($channels[$mainChannel]) && ! empty($channels[$mainChannel]) &&
            isset($channels[$mainChannel]->is_installment) && $channels[$mainChannel]->is_installment) {
            $channelDisplayName = $channels[$mainChannel]->title;
            if (! empty($productType)) {
                $installmentMonth = str_replace(['INSTL_', '_OFFLINE'], '', $productType);
                if (is_numeric($installmentMonth)) {
                    $channelDisplayName .= ' - '.(int) $installmentMonth.' Months';
                }
            }
        }

        return $channelDisplayName;
    }
}
