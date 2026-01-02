<?php

namespace App\Providers;

use App\Services\CouchDb\CouchDbManager;
use Illuminate\Support\ServiceProvider;

class CouchDbServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('couchdb.php'), 'couchdb');

        $this->app->singleton('couchdb', function () {
            return new CouchDbManager(config('couchdb'));
        });

        $this->app->alias('couchdb', CouchDbManager::class);
    }

    public function boot(): void
    {
        // publish config if you want (optional)
        // $this->publishes([
        //     __DIR__.'/../../config/couchdb.php' => config_path('couchdb.php'),
        // ], 'config');
    }
}
