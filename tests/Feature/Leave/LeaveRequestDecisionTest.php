<?php

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;

require_once __DIR__.'/LeaveRequestTestSupport.php';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 11:00:00', 'Asia/Jakarta'));
    $this->context = createLeaveRequestContext();
    $this->session = createLeaveRequestSession($this->context['schedule'], [
        'status' => 'closed',
        'closed_at' => '2026-12-01 10:00:00',
    ]);
    $this->leaveRequest = createPendingLeaveRequest($this->session, $this->context['student']);
});

test('lecturer can approve izin and update alpha attendance with an audit record', function () {
    $attendance = Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->context['student']->id,
        'status' => 'alpha',
    ]);

    $this->actingAs($this->context['lecturer'])
        ->patch(route('dosen.leave-requests.approve', $this->leaveRequest))
        ->assertRedirect(route('dosen.sessions.leave-requests', $this->session));

    $audit = AuditLog::query()->where('entity_type', 'leave_request')->firstOrFail();

    expect($this->leaveRequest->fresh()->status)->toBe('approved')
        ->and($this->leaveRequest->fresh()->decided_by)->toBe($this->context['lecturer']->id)
        ->and($this->leaveRequest->fresh()->decided_at)->not->toBeNull()
        ->and($attendance->fresh()->status)->toBe('izin')
        ->and($attendance->fresh()->checked_at)->toBeNull()
        ->and($audit->entity_id)->toBe($this->leaveRequest->id)
        ->and($audit->payload)->toBe(['type' => 'izin', 'decision' => 'approved']);
});

test('approval creates attendance when its row does not exist', function () {
    $this->leaveRequest->update(['type' => 'sakit']);

    $this->actingAs($this->context['lecturer'])
        ->patch(route('dosen.leave-requests.approve', $this->leaveRequest))
        ->assertRedirect(route('dosen.sessions.leave-requests', $this->session));

    $attendance = Attendance::query()
        ->where('session_id', $this->session->id)
        ->where('student_id', $this->context['student']->id)
        ->firstOrFail();

    expect($attendance->status)->toBe('sakit')
        ->and($attendance->checked_at)->toBeNull();
});

test('lecturer rejection leaves alpha attendance unchanged and audits the reason', function () {
    $attendance = Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->context['student']->id,
        'status' => 'alpha',
    ]);

    $this->actingAs($this->context['lecturer'])
        ->patch(route('dosen.leave-requests.reject', $this->leaveRequest), [
            'alasan_penolakan' => 'Bukti tidak sesuai.',
        ])
        ->assertRedirect(route('dosen.sessions.leave-requests', $this->session));

    $audit = AuditLog::query()->where('entity_type', 'leave_request')->firstOrFail();

    expect($this->leaveRequest->fresh()->status)->toBe('rejected')
        ->and($this->leaveRequest->fresh()->decided_by)->toBe($this->context['lecturer']->id)
        ->and($attendance->fresh()->status)->toBe('alpha')
        ->and($audit->payload)->toBe([
            'type' => 'izin',
            'decision' => 'rejected',
            'rejection_reason' => 'Bukti tidak sesuai.',
        ]);
});

test('decisions cannot be repeated or reversed', function () {
    $this->actingAs($this->context['lecturer'])
        ->patch(route('dosen.leave-requests.approve', $this->leaveRequest))
        ->assertRedirect();

    $this->patch(route('dosen.leave-requests.reject', $this->leaveRequest), [
        'alasan_penolakan' => 'Perubahan keputusan.',
    ])->assertSessionHasErrors([
        'leave_request' => 'Pengajuan ini sudah diputuskan.',
    ]);

    expect($this->leaveRequest->fresh()->status)->toBe('approved')
        ->and(AuditLog::query()->where('entity_type', 'leave_request')->count())->toBe(1);

    $secondRequest = createPendingLeaveRequest(
        $this->session,
        User::factory()->create(['role' => UserRole::Mahasiswa]),
    );
    $secondRequest->update(['status' => 'rejected']);

    $this->patch(route('dosen.leave-requests.approve', $secondRequest))
        ->assertSessionHasErrors([
            'leave_request' => 'Pengajuan ini sudah diputuskan.',
        ]);

    expect($secondRequest->fresh()->status)->toBe('rejected')
        ->and(AuditLog::query()->where('entity_type', 'leave_request')->count())->toBe(1);
});

test('approval cannot overwrite attendance that became hadir while request was pending', function () {
    $attendance = Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->context['student']->id,
        'status' => 'hadir',
    ]);

    $this->actingAs($this->context['lecturer'])
        ->from(route('dosen.sessions.leave-requests', $this->session))
        ->patch(route('dosen.leave-requests.approve', $this->leaveRequest))
        ->assertSessionHasErrors([
            'leave_request' => 'Status kehadiran sudah hadir dan tidak dapat diubah menjadi izin atau sakit.',
        ]);

    expect($attendance->fresh()->status)->toBe('hadir')
        ->and($this->leaveRequest->fresh()->status)->toBe('pending')
        ->and(AuditLog::query()->where('entity_type', 'leave_request')->count())->toBe(0);
});

test('only the lecturer who teaches the session can decide requests', function () {
    $users = [
        User::factory()->create(['role' => UserRole::Dosen]),
        User::factory()->create(['role' => UserRole::Administrator]),
        User::factory()->create(['role' => UserRole::Mahasiswa]),
    ];

    foreach ($users as $user) {
        foreach ([
            ['dosen.leave-requests.approve', []],
            ['dosen.leave-requests.reject', ['alasan_penolakan' => 'Ditolak.']],
        ] as [$routeName, $payload]) {
            $this->actingAs($user)
                ->patch(route($routeName, $this->leaveRequest), $payload)
                ->assertForbidden()
                ->assertSeeText('Akses ditolak');
        }
    }

    expect($this->leaveRequest->fresh()->status)->toBe('pending')
        ->and(AuditLog::query()->where('entity_type', 'leave_request')->count())->toBe(0);
});
