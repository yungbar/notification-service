<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pin test-appropriate drivers regardless of the container's runtime env.
     *
     * The same image runs the production stack (RabbitMQ / Redis / the live DB),
     * so its real environment variables would otherwise leak into the test run.
     * This runs before RefreshDatabase boots, so migrations target the test DB.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $config = $this->app['config'];

        $config->set('queue.default', 'sync');
        $config->set('cache.default', 'array');
        $config->set('database.default', 'pgsql');
        $config->set('database.connections.pgsql.database', 'notifications_test');

        // Deterministic mock gateway (individual tests override these as needed).
        $config->set('notifications.gateway.transient_failure_rate', 0.0);
        $config->set('notifications.gateway.permanent_failure_rate', 0.0);
        $config->set('notifications.gateway.delivery_success_rate', 1.0);
        $config->set('notifications.gateway.callback_min_delay', 0);
        $config->set('notifications.gateway.callback_max_delay', 0);

        // Drop any connection resolved with the previous (runtime) database name.
        $this->app['db']->purge('pgsql');
    }
}
