<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

return [

    'default' => env('DB_CONNECTION', 'sqlite'),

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
            'transaction_mode' => 'DEFERRED',
        ],

        'mongodb' => [
            'driver' => 'mongodb',
            'dsn' => env('DB_URI'),
            'database' => env('DB_DATABASE', 'MotoTaxi'),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    'redis' => [

        'client' => env('REDIS_CLIENT', 'predis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'clusters' => [

            'default' => [
                [
                    'host' => env('REDIS_CLUSTER_NODE_7000', 'redis-node-7000'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7001', 'redis-node-7001'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7002', 'redis-node-7002'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7003', 'redis-node-7003'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7004', 'redis-node-7004'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7005', 'redis-node-7005'),
                    'port' => 6379,
                    'database' => 0,
                ],
            ],

            'cache' => [
                [
                    'host' => env('REDIS_CLUSTER_NODE_7000', 'redis-node-7000'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7001', 'redis-node-7001'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7002', 'redis-node-7002'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7003', 'redis-node-7003'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7004', 'redis-node-7004'),
                    'port' => 6379,
                    'database' => 0,
                ],
                [
                    'host' => env('REDIS_CLUSTER_NODE_7005', 'redis-node-7005'),
                    'port' => 6379,
                    'database' => 0,
                ],
            ],

        ],

    ],

   


];
