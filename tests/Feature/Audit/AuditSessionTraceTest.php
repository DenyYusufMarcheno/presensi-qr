<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Str;

function makeAuditTraceSession(User $lecturer): ClassSession
{
    $course = Course::query()->create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Mata Kuliah Audit',
        'sks' => 3,
    ]);
    $academicClass = AcademicClass::query()->create([
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::query()->create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Ruang Audit',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => 25,
    ]);
    $schedule = Schedule::query()->create([
        'class_id' => $academicClass->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);

    return $schedule->classSessions()->create([
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'closed',
        'opened_at' => '2026-12-01 08:00:00',
    ]);
}

function makeAuditTraceEntry(string $entityType, int $entityId, string $action): AuditLog
{
    return AuditLog::query()->create([
        'user_id' => null,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'payload' => [],
        'ip_address' => '192.0.2.3',
        'user_agent' => 'Audit trace test',
        'created_at' => '2026-12-01 12:00:00',
    ]);
}

test('administrator session details link to audit filtered for that session only', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $session = makeAuditTraceSession($lecturer);
    $otherSession = makeAuditTraceSession($lecturer);
    makeAuditTraceEntry('class_session', $session->id, 'attendance.initialized');
    makeAuditTraceEntry('class_session', $otherSession->id, 'attendance.rejected');

    $this->actingAs($administrator)
        ->get(route('admin.sessions.show', $session))
        ->assertOk()
        ->assertSeeText('Lihat audit sesi ini')
        ->assertSee(route('admin.audit.index', [
            'entity_type' => 'class_session',
            'entity_id' => $session->id,
        ]));

    $this->actingAs($administrator)
        ->get(route('admin.audit.index', [
            'entity_type' => 'class_session',
            'entity_id' => $session->id,
        ]))
        ->assertOk()
        ->assertSeeText('class_session #'.$session->id)
        ->assertSeeText('attendance.initialized')
        ->assertDontSeeText('class_session #'.$otherSession->id);
});

test('lecturer session detail does not show an administrator-only audit link', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $session = makeAuditTraceSession($lecturer);

    $this->actingAs($lecturer)
        ->get(route('dosen.reports.sessions.show', $session))
        ->assertOk()
        ->assertDontSeeText('Lihat audit sesi ini');
});
