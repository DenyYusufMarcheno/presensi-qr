<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

function makeAuditPageLog(array $attributes = []): AuditLog
{
    return AuditLog::query()->create(array_merge([
        'user_id' => null,
        'action' => 'attendance.recorded',
        'entity_type' => 'attendance',
        'entity_id' => null,
        'payload' => [],
        'ip_address' => '192.0.2.2',
        'user_agent' => 'Audit page test',
        'created_at' => '2026-12-01 12:00:00',
    ], $attributes));
}

test('administrator can view the audit list and detail without creating audit entries', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $auditLog = makeAuditPageLog([
        'payload' => [
            'safe_value' => 'visible',
            'access_token' => 'secret-token-value',
            'nested' => [
                'PasswordHash' => 'secret-password-value',
                'file_path' => 'secret-file-value',
                'message' => 'visible nested value',
            ],
        ],
    ]);
    $auditCount = AuditLog::query()->count();

    $this->actingAs($administrator)
        ->get(route('admin.audit.index'))
        ->assertOk()
        ->assertSeeText('Audit')
        ->assertSeeText('attendance.recorded')
        ->assertSeeText('01/12/2026 12:00:00');

    $this->actingAs($administrator)
        ->get(route('admin.audit.show', $auditLog))
        ->assertOk()
        ->assertSeeText('[disembunyikan]')
        ->assertSeeText('visible')
        ->assertSeeText('visible nested value')
        ->assertDontSee('secret-token-value')
        ->assertDontSee('secret-password-value')
        ->assertDontSee('secret-file-value');

    expect(AuditLog::query()->count())->toBe($auditCount)
        ->and(AuditLog::query()->where('action', 'audit.viewed')->exists())->toBeFalse();
});

test('audit list applies action date and user filters', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    makeAuditPageLog([
        'user_id' => $student->id,
        'action' => 'attendance.recorded',
        'created_at' => '2026-12-01 23:59:59',
    ]);
    makeAuditPageLog([
        'user_id' => $student->id,
        'action' => 'attendance.rejected',
        'created_at' => '2026-12-01 12:00:00',
    ]);
    makeAuditPageLog([
        'user_id' => $student->id,
        'action' => 'attendance.recorded',
        'created_at' => '2026-12-02 00:00:00',
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.audit.index', [
            'action' => 'attendance.recorded',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'user_id' => $student->id,
        ]))
        ->assertOk()
        ->assertSeeText('attendance.recorded')
        ->assertSeeText('01/12/2026 23:59:59')
        ->assertDontSeeText('01/12/2026 12:00:00')
        ->assertDontSeeText('02/12/2026');
});

test('audit detail displays a scalar JSON payload', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $auditLog = makeAuditPageLog(['payload' => 'plain payload']);

    $this->actingAs($administrator)
        ->get(route('admin.audit.show', $auditLog))
        ->assertOk()
        ->assertSeeText('"plain payload"');
});
