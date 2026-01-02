<?php

namespace App\Services\CouchDb;

use InvalidArgumentException;

class CouchDbManager
{
    protected array $clients = [];

    public function __construct(protected array $config) {}

    public function connection(?string $name = null): CouchDbClient
    {
        $name = $name ?: ($this->config['default'] ?? 'cdb_master');

        if (isset($this->clients[$name])) {
            return $this->clients[$name];
        }

        $connections = $this->config['connections'] ?? [];
        if (! isset($connections[$name])) {
            throw new InvalidArgumentException("CouchDB connection [{$name}] is not defined.");
        }

        return $this->clients[$name] = new CouchDbClient($connections[$name]);
    }

    public function __call(string $method, array $args)
    {
        return $this->connection()->{$method}(...$args);
    }
}
