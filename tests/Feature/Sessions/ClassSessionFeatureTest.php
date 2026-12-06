<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

function makeSessionSchedule(User $lecturer, string $weekday = 'Selasa'): Schedule
{
    static $courseNumber = 0;
    $courseNumber++;
    $course = Course::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Pemrograman Web '.$courseNumber,
        'sks' => 3,
    ]);
    $academicClass = AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Ruang Uji',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => config('presensi.radius_default'),
    ]);

    return Schedule::create([
        'class_id' => $academicClass->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => $weekday,
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);
}

function makeClassSession(Schedule $schedule, User $lecturer, array $attributes = []): ClassSession
{
    return $schedule->classSessions()->create(array_merge([
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta'),
    ], $attributes));
}

test('lecturer can open a session for an assigned schedule during the allowed window', function () {
    $this->travelTo(Carbon::parse('2026-12-01 07:45', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    $this->actingAs($lecturer)
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => config('presensi.default_tolerance_minutes'),
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil dibuka.');

    $session = $schedule->classSessions()->firstOrFail();

    expect($session->opened_by)->toBe($lecturer->id)
        ->and($session->tanggal->toDateString())->toBe('2026-12-01')
        ->and($session->mode)->toBe('luring')
        ->and($session->toleransi_menit)->toBe(10)
        ->and($session->status)->toBe('open')
        ->and($session->opened_at->toDateTimeString())->toBe('2026-12-01 07:45:00');
});

test('lecturer can set the maximum tolerance of 180 minutes', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    $this->actingAs($lecturer)
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 180,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil dibuka.');

    expect($schedule->classSessions()->firstOrFail()->toleransi_menit)->toBe(180);
});

test('lecturer who does not own the schedule receives forbidden when opening or closing a session', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $owner = User::factory()->create(['role' => UserRole::Dosen]);
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($owner);
    $session = makeClassSession($schedule, $owner);

    $this->actingAs($otherLecturer)
        ->post(route('dosen.schedules.sessions.store', $schedule), [])
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');

    $this->actingAs($otherLecturer)
        ->patch(route('dosen.sessions.close', $session))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});

test('administrators and students receive forbidden on lecturer session routes', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    foreach ([UserRole::Administrator, UserRole::Mahasiswa] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('dosen.sessions.index'))
            ->assertForbidden()
            ->assertSeeText('Akses ditolak');

        $this->actingAs($user)
            ->post(route('dosen.schedules.sessions.store', $schedule), [
                'mode' => 'luring',
                'toleransi_menit' => 10,
            ])
            ->assertForbidden()
            ->assertSeeText('Akses ditolak');
    }
});

test('session opening before the configured grace period is rejected with a clear message', function () {
    $this->travelTo(Carbon::parse('2026-12-01 07:44', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    $this->actingAs($lecturer)
        ->from(route('dosen.sessions.index'))
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHasErrors([
            'schedule' => 'Sesi hanya dapat dibuka mulai 15 menit sebelum jadwal hingga jam selesai.',
        ]);

    expect($schedule->classSessions()->count())->toBe(0);
});

test('session opening after the scheduled end time is rejected', function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:01', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    $this->actingAs($lecturer)
        ->from(route('dosen.sessions.index'))
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHasErrors(['schedule' => 'Sesi hanya dapat dibuka mulai 15 menit sebelum jadwal hingga jam selesai.']);

    expect($schedule->classSessions()->count())->toBe(0);
});

test('session opening requires the schedule weekday in Jakarta time', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer, 'Rabu');

    $this->actingAs($lecturer)
        ->from(route('dosen.sessions.index'))
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHasErrors(['schedule' => 'Sesi hanya dapat dibuka pada hari yang sesuai dengan jadwal.']);

    expect($schedule->classSessions()->count())->toBe(0);
});

test('invalid session modes and tolerance values are rejected', function (array $input, string $errorKey) {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);

    $response = $this->actingAs($lecturer)
        ->from(route('dosen.sessions.index'))
        ->post(route('dosen.schedules.sessions.store', $schedule), $input)
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHasErrors($errorKey);

    if ($errorKey === 'toleransi_menit') {
        $response->assertSessionHasErrors([
            'toleransi_menit' => 'Toleransi harus berada dalam rentang 1 sampai 180 menit.',
        ]);
    }

    expect($schedule->classSessions()->count())->toBe(0);
})->with([
    'unsupported mode' => [['mode' => 'hybrid', 'toleransi_menit' => 10], 'mode'],
    'below minimum tolerance' => [['mode' => 'luring', 'toleransi_menit' => 0], 'toleransi_menit'],
    'above maximum tolerance' => [['mode' => 'luring', 'toleransi_menit' => 181], 'toleransi_menit'],
]);

test('a second session for the same schedule and date is rejected and the lecturer is directed to the existing session', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    $existingSession = makeClassSession($schedule, $lecturer);

    $this->actingAs($lecturer)
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'daring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.');

    expect($schedule->classSessions()->count())->toBe(1)
        ->and($schedule->classSessions()->first()->is($existingSession))->toBeTrue();
});

test('database enforces one session per schedule and date', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    makeClassSession($schedule, $lecturer);

    expect(fn () => makeClassSession($schedule, $lecturer))
        ->toThrow(QueryException::class);
});

test('closed sessions cannot be opened again or closed again', function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:30', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    $session = makeClassSession($schedule, $lecturer, ['status' => 'closed']);

    $this->actingAs($lecturer)
        ->post(route('dosen.schedules.sessions.store', $schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.');

    $this->actingAs($lecturer)
        ->from(route('dosen.sessions.index'))
        ->patch(route('dosen.sessions.close', $session))
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHasErrors(['session' => 'Sesi sudah ditutup.']);

    expect($schedule->classSessions()->count())->toBe(1)
        ->and($session->fresh()->status)->toBe('closed');
});

test('lecturer can close an open session and the close timestamp is saved in Jakarta time', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    $session = makeClassSession($schedule, $lecturer);

    $this->actingAs($lecturer)
        ->patch(route('dosen.sessions.close', $session))
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil ditutup.');

    expect($session->fresh()->status)->toBe('closed')
        ->and($session->fresh()->closed_at->toDateTimeString())->toBe('2026-12-01 09:00:00');
});

test('acceptingAttendance is false for closed sessions, after schedule end, and outside tolerance', function (array $sessionAttributes, string $now) {
    $this->travelTo(Carbon::parse($now, 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    $session = makeClassSession($schedule, $lecturer, $sessionAttributes);

    expect($session->acceptingAttendance())->toBeFalse();
})->with([
    'after closing' => [['status' => 'closed'], '2026-12-01 09:05'],
    'after scheduled end' => [[], '2026-12-01 10:01'],
    'after session tolerance' => [[], '2026-12-01 09:11'],
    'before opening' => [['opened_at' => '2026-12-01 09:01:00'], '2026-12-01 09:00'],
]);

test('acceptingAttendance is true for an open session within its valid time range', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $schedule = makeSessionSchedule($lecturer);
    $session = makeClassSession($schedule, $lecturer);

    expect($session->acceptingAttendance())->toBeTrue();
});

test('lecturer session page lists only schedules assigned to the signed-in lecturer', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $ownSchedule = makeSessionSchedule($lecturer);
    $otherSchedule = makeSessionSchedule($otherLecturer, 'Rabu');

    $this->withoutVite()
        ->actingAs($lecturer)
        ->get(route('dosen.sessions.index'))
        ->assertOk()
        ->assertSeeText('Rentang 1 sampai 180 menit.')
        ->assertSeeText($ownSchedule->academicClass->course->nama)
        ->assertDontSeeText($otherSchedule->academicClass->course->nama);
});
