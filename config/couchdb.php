<?php

return [

    'default' => env('COUCHDB_CONNECTION', 'cdb_master'),

    'connections' => [

        // Local docker container example: http://cdb-master1:5984
        // Production example: https://couchdb.yourdomain.com
        'cdb_master' => [
            'url' => env('COUCHDB_MASTER_URL', 'http://cdb-master1:5984'),
            'user' => env('COUCHDB_MASTER_USER', ''),
            'pass' => env('COUCHDB_MASTER_PASSWORD', ''),
            'db' => env('COUCHDB_MASTER_DB', 'payment_settings'),
            'timeout' => (int) env('COUCHDB_MASTER_TIMEOUT', 15),
            'verify_ssl' => filter_var(env('COUCHDB_MASTER_SSL', true), FILTER_VALIDATE_BOOLEAN),
            'no_keepalive' => filter_var(env('COUCHDB_MAIN_NO_KEEPALIVE', true), FILTER_VALIDATE_BOOLEAN), // minimize keep-alive reuse
        ],

        'cdb_slave' => [
            'url' => env('COUCHDB_SLAVE_URL', 'http://cdb-slave1:5984'),
            'user' => env('COUCHDB_SLAVE_USER', ''),
            'pass' => env('COUCHDB_SLAVE_PASSWORD', ''),
            'db' => env('COUCHDB_SLAVE_DB', 'audit_log'),
            'timeout' => (int) env('COUCHDB_SLAVE_TIMEOUT', 15),
            'verify_ssl' => filter_var(env('COUCHDB_SLAVE_SSL', true), FILTER_VALIDATE_BOOLEAN),
            'no_keepalive' => filter_var(env('COUCHDB_SLAVE_NO_KEEPALIVE', true), FILTER_VALIDATE_BOOLEAN),
        ],

        'cdb_opa' => [
            'url' => env('COUCHDB_OPA_URL', 'http://cdb-opa:5984'),
            'user' => env('COUCHDB_OPA_USER', ''),
            'pass' => env('COUCHDB_OPA_PASSWORD', ''),
            'db' => env('COUCHDB_OPA_DB', 'molopa_profile'),
            'timeout' => (int) env('COUCHDB_OPA_TIMEOUT', 15),
            'verify_ssl' => filter_var(env('COUCHDB_OPA_SSL', true), FILTER_VALIDATE_BOOLEAN),
            'no_keepalive' => filter_var(env('COUCHDB_OPA_NO_KEEPALIVE', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],
];
