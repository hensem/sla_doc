<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Services\CouchDb\CouchDbClient connection(?string $name = null)
 * @method static array ping()
 * @method static array get(string $id, ?string $db = null, array $query = [])
 * @method static array all(?string $db = null, bool $includeDocs = true, array $query = [])
 * @method static array put(string $id, array $doc, ?string $db = null)
 * @method static array post(array $doc, ?string $db = null)
 * @method static array delete(string $id, string $rev, ?string $db = null)
 * @method static array find(array $selector, ?string $db = null, array $options = [])
 * @method static array view(string $design, string $view, ?string $db = null, array $query = [])
 */
class CouchDb extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'couchdb';
    }
}
