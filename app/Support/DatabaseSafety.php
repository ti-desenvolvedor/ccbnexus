<?php

namespace App\Support;

use Illuminate\Contracts\Foundation\Application;

/**
 * Protege BD remota / producao contra migrate:fresh, wipe, refresh e reset.
 */
final class DatabaseSafety
{
    /**
     * @param  array<string, mixed>|null  $config
     */
    public static function shouldProhibitDestructiveCommands(?Application $app = null, ?array $config = null): bool
    {
        $app ??= app();
        $config ??= config()->all();

        if ($app->isProduction()) {
            return true;
        }

        if ($app->environment('testing')) {
            return false;
        }

        $default = (string) data_get($config, 'database.default', 'mysql');
        $driver = (string) data_get($config, "database.connections.{$default}.driver", '');

        if ($driver === 'sqlite' || $default === 'sqlite') {
            return false;
        }

        $host = strtolower(trim((string) data_get($config, "database.connections.{$default}.host", '')));

        if ($host === '' || in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return false;
        }

        return true;
    }
}
