<?php

namespace Tests\Support;

use RuntimeException;

class TestDatabaseGuard
{
    public static function assertSafe(string $databaseName): void
    {
        if (! str_ends_with($databaseName, '_test')) {
            throw new RuntimeException(
                "Test execution stopped: database name [{$databaseName}] must end with '_test'.",
            );
        }
    }
}
