<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogQueryService;

function makeAuditQueryLog(array $attributes = []): AuditLog
{
    return AuditLog::query()->create(array_merge([
        'user_id' => null,
        'action' => 'attendance.recorded',
        'entity_type' => 'attendance',
        'entity_id' => null,
        'payload' => [],
        'ip_address' => '192.0.2.1',
        'user_agent' => 'Audit query test',
        'created_at' => '2026-12-01 12:00:00',
    ], $attributes));
}

test('audit query filters by action and user id', function () {
    $user = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $matching = makeAuditQueryLog(['user_id' => $user->id]);
    makeAuditQueryLog(['user_id' => null, 'action' => 'attendance.rejected']);
    makeAuditQueryLog(['user_id' => null]);

    $results = app(AuditLogQueryService::class)->paginate([
        'action' => 'attendance.recorded',
        'user_id' => $user->id,
    ]);

    expect($results->items())->toHaveCount(1)
        ->and($results->first()->is($matching))->toBeTrue();
});

test('audit query includes both Jakarta date boundaries', function () {
    $atStart = makeAuditQueryLog(['created_at' => '2026-12-01 00:00:00']);
    $atEnd = makeAuditQueryLog(['created_at' => '2026-12-01 23:59:59']);
    makeAuditQueryLog(['created_at' => '2026-11-30 23:59:59']);
    makeAuditQueryLog(['created_at' => '2026-12-02 00:00:00']);

    $results = app(AuditLogQueryService::class)->paginate([
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-01',
    ]);

    expect($results->items())->toHaveCount(2)
        ->and($results->getCollection()->pluck('id')->all())
        ->toContain($atStart->id, $atEnd->id);
});

test('audit query paginates twenty five rows and preserves filters in pagination links', function () {
    foreach (range(1, 30) as $index) {
        makeAuditQueryLog(['entity_id' => $index]);
    }

    request()->query->set('action', 'attendance.recorded');
    $results = app(AuditLogQueryService::class)->paginate([
        'action' => 'attendance.recorded',
    ]);

    expect($results->perPage())->toBe(25)
        ->and($results->count())->toBe(25)
        ->and($results->total())->toBe(30)
        ->and($results->url(2))->toContain('action=attendance.recorded');
});
