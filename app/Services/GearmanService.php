<?php

namespace App\Services;

use Kicken\Gearman\Client;

class GearmanService
{
    protected $client;

    public function __construct()
    {
        $host = config('services.gearman.host');
        $port = config('services.gearman.port');
        $this->client = new Client("{$host}:{$port}");
    }

    public function doBackgroundJob($functionName, $workload)
    {
        $jobHandle = $this->client->submitBackgroundJob($functionName, $workload);

        return $jobHandle;
    }

    public function doNormal($functionName, $workload, $timeout = null)
    {
        $job = $this->client->submitJob($functionName, $workload);

        // Default behavior without timeout
        $this->client->wait();

        // Override if timeout is specified
        if (! is_null($timeout)) {
            $this->client->wait($timeout);
        }

        return $job->getResult();
    }
}
