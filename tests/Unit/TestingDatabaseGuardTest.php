<?php

use Tests\Support\TestDatabaseGuard;

test('database guard rejects names without the test suffix before database setup', function () {
    expect(fn () => TestDatabaseGuard::assertSafe('presensi_qr'))
        ->toThrow(RuntimeException::class, "must end with '_test'");
});

test('database guard accepts a database name with the test suffix', function () {
    expect(fn () => TestDatabaseGuard::assertSafe('presensi_qr_test'))
        ->not->toThrow(RuntimeException::class);
});
