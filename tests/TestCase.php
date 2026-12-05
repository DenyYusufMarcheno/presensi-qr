<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\TestDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        TestDatabaseGuard::assertSafe((string) getenv('DB_DATABASE'));

        parent::setUp();
    }
}
