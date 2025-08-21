<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', ''),
            'port' => env('DB_PORT', ''),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'rds_shoppingcart' => [
            'driver' => 'mysql',
            'url' => env('SHOPPING_CART_DATABASE_URL'),
            'host' => env('SHOPPING_CART_DB_HOST', ''),
            'port' => env('SHOPPING_CART_DB_PORT', ''),
            'database' => env('SHOPPING_CART_DB_DATABASE', ''),
            'username' => env('SHOPPING_CART_DB_USERNAME', ''),
            'password' => env('SHOPPING_CART_DB_PASSWORD', ''),
            'unix_socket' => env('SHOPPING_CART_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'rds_salesreport' => [
            'driver' => 'mysql',
            'url' => env('SALESREPORT_DATABASE_URL'),
            'host' => env('SALESREPORT_DB_HOST', ''),
            'port' => env('SALESREPORT_DB_PORT', ''),
            'database' => env('SALESREPORT_DB_DATABASE', ''),
            'username' => env('SALESREPORT_DB_USERNAME', ''),
            'password' => env('SALESREPORT_DB_PASSWORD', ''),
            'unix_socket' => env('SALESREPORT_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'rds_payment' => [
            'driver' => 'mysql',
            'url' => env('PAYMENT_DATABASE_URL'),
            'host' => env('PAYMENT_DB_HOST', ''),
            'port' => env('PAYMENT_DB_PORT', ''),
            'database' => env('PAYMENT_DB_DATABASE', ''),
            'username' => env('PAYMENT_DB_USERNAME', ''),
            'password' => env('PAYMENT_DB_PASSWORD', ''),
            'unix_socket' => env('PAYMENT_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'rds_master' => [
            'driver' => 'mysql',
            'url' => env('MASTER_DATABASE_URL'),
            'host' => env('MASTER_DB_HOST', ''),
            'port' => env('MASTER_DB_PORT', ''),
            'database' => env('MASTER_DB_DATABASE', ''),
            'username' => env('MASTER_DB_USERNAME', ''),
            'password' => env('MASTER_DB_PASSWORD', ''),
            'unix_socket' => env('MASTER_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'rds_eform' => [
            'driver' => 'mysql',
            'url' => env('EFORM_DATABASE_URL'),
            'host' => env('EFORM_DB_HOST', ''),
            'port' => env('EFORM_DB_PORT', ''),
            'database' => env('EFORM_DB_DATABASE', ''),
            'username' => env('EFORM_DB_USERNAME', ''),
            'password' => env('EFORM_DB_PASSWORD', ''),
            'unix_socket' => env('EFORM_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'cdb_master' => [
            'driver' => 'couchdb',
            'url' => env('COUCHDB_MASTER_URL', ''),
            'host' => env('COUCHDB_MASTER_HOST', ''),
            'port' => env('COUCHDB_MASTER_PORT', ''),
            'username' => env('COUCHDB_MASTER_USER', ''),
            'password' => env('COUCHDB_MASTER_PASSWORD', ''),
            'database' => env('COUCHDB_MASTER_DATABASE', ''),
            'options' => [
                'timeout' => 10,
            ],
        ],
        'cdb_slave' => [
            'driver' => 'couchdb',
            'url' => env('COUCHDB_SLAVE_URL'),
            'host' => env('COUCHDB_SLAVE_HOST', ''),
            'port' => env('COUCHDB_SLAVE_PORT', ''),
            'username' => env('COUCHDB_SLAVE_USER', ''),
            'password' => env('COUCHDB_SLAVE_PASSWORD', ''),
            'database' => env('COUCHDB_SLAVE_DATABASE', ''),
            'options' => [
                'timeout' => 10,
            ],
        ],

        'cdb_opa' => [
            'driver' => 'couchdb',
            'url' => env('COUCHDB_OPA_URL'),
            'host' => env('COUCHDB_OPA_HOST', ''),
            'port' => env('COUCHDB_OPA_PORT', ''),
            'username' => env('COUCHDB_OPA_USER', ''),
            'password' => env('COUCHDB_OPA_PASSWORD', ''),
            'database' => env('COUCHDB_OPA_DATABASE', ''),
            'ssl' => env('COUCHDB_OPA_SSL', false),
            'options' => [
                'timeout' => 10,
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [
        'client' => 'predis',
        'options' => [
            'cluster' => 'redis-cluster',
        ],
        'clusters' => [
            'default' => [
                [
                    'host' => env('REDIS_HOST', '127.0.0.1'),
                    'password' => env('REDIS_PASSWORD', null),
                    'port' => env('REDIS_PORT', 6379),
                    'database' => env('REDIS_DB', 0),
                    'status' => env('REDIS_ENABLED', false),

                ],
            ],
            'options' => [
                'parameters' => [
                    'username' => env('REDIS_USERNAME', null),
                    'password' => env('REDIS_PASSWORD', null),
                    'scheme' => env('REDIS_SCHEME', 'tcp'),
                ],
            ],
            'cache' => [
                'host' => env('REDIS_HOST', '127.0.0.1'),
                'password' => env('REDIS_PASSWORD', null),
                'port' => env('REDIS_PORT', 6379),
                'database' => env('REDIS_CACHE_DB', 1),
            ],
        ],
    ],

];
