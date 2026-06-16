<?php

use VladimirYuldashev\LaravelQueueRabbitMQ\Queue\Jobs\RabbitMQJob;

return [

    'default' => env('QUEUE_CONNECTION', 'rabbitmq'),

    'connections' => [

        // Used by the test-suite (synchronous, in-process execution).
        'sync' => [
            'driver' => 'sync',
        ],

        'rabbitmq' => [

            'driver' => 'rabbitmq',

            /*
             * The default queue a job is published to when no queue is given.
             * Our dispatcher always sets an explicit queue (transactional|marketing).
             */
            'queue' => env('RABBITMQ_QUEUE', 'marketing'),

            /* Set to "horizon" only when running behind Laravel Horizon. */
            'worker' => env('RABBITMQ_WORKER', 'default'),

            'hosts' => [
                [
                    'host' => env('RABBITMQ_HOST', '127.0.0.1'),
                    'port' => (int) env('RABBITMQ_PORT', 5672),
                    'user' => env('RABBITMQ_USER', 'guest'),
                    'password' => env('RABBITMQ_PASSWORD', 'guest'),
                    'vhost' => env('RABBITMQ_VHOST', '/'),
                ],
            ],

            'options' => [

                'ssl_options' => [
                    'cafile' => env('RABBITMQ_SSL_CAFILE'),
                    'local_cert' => env('RABBITMQ_SSL_LOCALCERT'),
                    'local_key' => env('RABBITMQ_SSL_LOCALKEY'),
                    'verify_peer' => env('RABBITMQ_SSL_VERIFY_PEER', true),
                    'passphrase' => env('RABBITMQ_SSL_PASSPHRASE'),
                ],

                'queue' => [
                    /*
                     * Durable queues + persistent messages give us broker-level
                     * persistence: messages survive a RabbitMQ restart.
                     */
                    'job' => RabbitMQJob::class,
                ],

            ],

            /*
             * Wrap dispatch in the surrounding DB transaction so a notification
             * is only published once its row is committed.
             */
            'after_commit' => false,

        ],

    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'pgsql'),
        'table' => 'failed_jobs',
    ],

];
