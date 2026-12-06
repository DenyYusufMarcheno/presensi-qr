<?php

use App\Enums\UserRole;
use App\Exceptions\AttendanceValidationException;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function attemptAttendanceRecording(
    User $student,
    int $sessionId,
    string $plainToken,
    ?float $gpsAccuracy = 10,
    float $latitude = -7.2819,
    float $longitude = 112.797,
): Attendance {
    return app(AttendanceService::class)->record(
        $student,
        $sessionId,
        $plainToken,
        $latitude,
        $longitude,
        $gpsAccuracy,
        '192.0.2.10',
        'Attendance feature test',
    );
}

function assertAttendanceAttemptAudited(
    callable $attempt,
    int $sessionId,
    int $studentId,
    string $reason,
    string $plainToken,
    int $expectedAttendanceCount = 1,
    string $expectedStatus = 'alpha',
): AuditLog {
    try {
        $attempt();
        test()->fail("Expected attendance rejection reason [{$reason}].");
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe($reason);
    }

    $audit = AuditLog::query()->where('action', 'attendance.rejected')->firstOrFail();

    expect(Attendance::query()->count())->toBe($expectedAttendanceCount)
        ->and(Attendance::query()
            ->where('session_id', $sessionId)
            ->where('student_id', $studentId)
            ->value('status'))->toBe($expectedStatus)
        ->and($audit->entity_type)->toBe('class_session')
        ->and($audit->entity_id)->toBe($sessionId)
        ->and($audit->payload)->toMatchArray([
            'reason' => $reason,
            'student_id' => $studentId,
        ])
        ->and(json_encode($audit->payload))->not->toContain($plainToken);

    return $audit;
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $this->lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $this->student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $course = Course::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Pemrograman QR',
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
        'nama' => 'Ruang QR',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => 25,
    ]);
    $schedule = Schedule::create([
        'class_id' => $academicClass->id,
        'lecturer_id' => $this->lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);
    $this->session = $schedule->classSessions()->create([
        'opened_by' => $this->lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 60,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta'),
    ]);
    ClassEnrollment::create([
        'class_id' => $academicClass->id,
        'student_id' => $this->student->id,
    ]);
    Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->student->id,
        'status' => 'alpha',
    ]);

    $this->plainToken = 'attendance-recording-plain-token';
    $this->token = $this->session->qrTokens()->create([
        'token_hash' => hash('sha256', $this->plainToken),
        'issued_at' => Carbon::parse('2026-12-01 09:05', 'Asia/Jakarta'),
        'expires_at' => Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'),
    ]);
});

test('valid attendance and audit are stored together without persisting the raw QR token', function () {
    $attendance = app(AttendanceService::class)->record(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
        '192.0.2.10',
        'Attendance feature test',
    );
    $audit = AuditLog::query()->where('entity_type', 'attendance')->firstOrFail();

    expect($attendance->status)->toBe('hadir')
        ->and($attendance->session_id)->toBe($this->session->id)
        ->and($attendance->student_id)->toBe($this->student->id)
        ->and($attendance->qr_token_id)->toBe($this->token->id)
        ->and(Carbon::parse($attendance->getRawOriginal('checked_at'), 'Asia/Jakarta')
            ->equalTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta')))->toBeTrue()
        ->and((float) $attendance->distance_m)->toBe(0.0)
        ->and($audit->entity_id)->toBe($attendance->id)
        ->and($audit->payload['qr_token_id'])->toBe($this->token->id)
        ->and($audit->ip_address)->toBe('192.0.2.10')
        ->and($audit->user_agent)->toBe('Attendance feature test')
        ->and(json_encode($audit->payload))->not->toContain($this->plainToken);

    foreach (Schema::getTableListing() as $tableName) {
        foreach (Schema::getColumnListing($tableName) as $columnName) {
            $columnType = strtolower(Schema::getColumnType($tableName, $columnName));

            if (! in_array($columnType, ['string', 'varchar', 'char', 'text', 'mediumtext', 'longtext', 'json'], true)) {
                continue;
            }

            expect(DB::table($tableName)->where($columnName, 'like', '%'.$this->plainToken.'%')->exists())
                ->toBeFalse();
        }
    }
});

test('validation rejection preserves alpha attendance and audits without storing the raw QR token', function () {
    ClassEnrollment::query()->delete();

    $audit = assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording(
            $this->student,
            $this->session->id,
            $this->plainToken,
            10,
        ),
        $this->session->id,
        $this->student->id,
        'not_enrolled',
        $this->plainToken,
    );

    expect($audit->payload['qr_token_id'] ?? null)->toBeNull();
});

test('unknown token rejection is audited against the selected session without a token id', function () {
    $unknownToken = 'attendance-unknown-plain-token';

    $audit = assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording(
            $this->student,
            $this->session->id,
            $unknownToken,
        ),
        $this->session->id,
        $this->student->id,
        'token_unknown',
        $unknownToken,
    );

    expect($audit->payload['qr_token_id'] ?? null)->toBeNull();
});

test('token from another session is audited against the selected session without revealing its true session', function () {
    $otherSession = $this->session->schedule->classSessions()->create([
        'opened_by' => $this->lecturer->id,
        'tanggal' => '2026-12-02',
        'mode' => 'luring',
        'toleransi_menit' => 60,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'),
    ]);
    $otherTokenValue = 'attendance-other-session-token';
    $otherToken = $otherSession->qrTokens()->create([
        'token_hash' => hash('sha256', $otherTokenValue),
        'issued_at' => Carbon::parse('2026-12-01 09:05', 'Asia/Jakarta'),
        'expires_at' => Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'),
    ]);

    try {
        attemptAttendanceRecording($this->student, $this->session->id, $otherTokenValue);
        test()->fail('Expected a token from another session to be rejected.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('token_other_session')
            ->and($exception->getMessage())->toBe('QR ini bukan untuk sesi yang Anda pilih. Periksa kembali sesi Anda.');
    }

    $audit = AuditLog::query()->firstOrFail();

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha')
        ->and($audit->entity_type)->toBe('class_session')
        ->and($audit->entity_id)->toBe($this->session->id)
        ->and($audit->payload['qr_token_id'])->toBe($otherToken->id)
        ->and(json_encode($audit->payload))->not->toContain($otherTokenValue)
        ->and($audit->payload)->not->toHaveKey('session_id');
});

test('expired token rejection is audited against the selected session', function () {
    $this->token->update([
        'expires_at' => Carbon::now('Asia/Jakarta'),
    ]);

    assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording($this->student, $this->session->id, $this->plainToken),
        $this->session->id,
        $this->student->id,
        'token_expired',
        $this->plainToken,
    );
});

test('closed session rejection is audited before token validation', function () {
    $this->session->update(['status' => 'closed']);

    $audit = assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording($this->student, $this->session->id, $this->plainToken),
        $this->session->id,
        $this->student->id,
        'session_closed',
        $this->plainToken,
    );

    expect($audit->payload['qr_token_id'] ?? null)->toBeNull();
});

test('missing or inaccurate GPS accuracy is audited without creating attendance', function (?float $accuracy) {
    $audit = assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording(
            $this->student,
            $this->session->id,
            $this->plainToken,
            $accuracy,
        ),
        $this->session->id,
        $this->student->id,
        'accuracy_too_low',
        $this->plainToken,
    );

    expect($audit->payload)->toHaveKey('gps_accuracy', $accuracy)
        ->and($audit->payload['qr_token_id'])->toBe($this->token->id);
})->with([
    'missing accuracy' => [null],
    'over the configured limit' => [50.01],
]);

test('out-of-radius rejection is audited with the room radius and measured distance', function () {
    $audit = assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording(
            $this->student,
            $this->session->id,
            $this->plainToken,
            10,
            -7.28166,
        ),
        $this->session->id,
        $this->student->id,
        'out_of_radius',
        $this->plainToken,
    );

    expect($audit->payload['radius_m'])->toBe(25)
        ->and($audit->payload['distance_m'])->toBeGreaterThan(25)
        ->and($audit->payload['gps_accuracy'])->toBe(10);
});

test('duplicate attendance rejection is audited without changing the existing attendance', function () {
    $existingAttendance = Attendance::query()
        ->where('session_id', $this->session->id)
        ->where('student_id', $this->student->id)
        ->firstOrFail();
    $existingAttendance->update([
        'qr_token_id' => $this->token->id,
        'status' => 'hadir',
        'checked_at' => Carbon::parse('2026-12-01 09:04', 'Asia/Jakarta'),
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'gps_accuracy' => 5,
        'distance_m' => 1,
    ]);
    $existingAttributes = $existingAttendance->getAttributes();

    assertAttendanceAttemptAudited(
        fn () => attemptAttendanceRecording($this->student, $this->session->id, $this->plainToken),
        $this->session->id,
        $this->student->id,
        'already_recorded',
        $this->plainToken,
        1,
        'hadir',
    );

    expect($existingAttendance->fresh()->getAttributes())->toEqual($existingAttributes);
});

test('an exception during the success audit rolls back attendance and records only an exception audit', function () {
    $auditAttempts = 0;
    Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$auditAttempts): void {
        if ($auditAttempts++ === 0) {
            throw new RuntimeException('Simulated audit failure.');
        }
    });

    expect(fn () => app(AttendanceService::class)->record(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
        '192.0.2.10',
        'Attendance feature test',
    ))->toThrow(RuntimeException::class, 'Simulated audit failure.');

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha')
        ->and(AuditLog::query()->where('action', 'attendance.recorded')->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'attendance.exception')->count())->toBe(1)
        ->and(json_encode(AuditLog::query()->firstOrFail()->payload))->not->toContain($this->plainToken);
});

test('student attendance endpoint stores a valid scan and returns the attendance time', function () {
    $this->actingAs($this->student)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => $this->session->id,
            'token' => $this->plainToken,
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Presensi berhasil dicatat.')
        ->assertJsonPath('checked_at', '09:05');

    expect(Attendance::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('entity_type', 'attendance')->count())->toBe(1);
});

test('endpoint denies roles other than students', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => $this->session->id,
            'token' => $this->plainToken,
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha');
})->with([
    'lecturer' => [UserRole::Dosen],
    'administrator' => [UserRole::Administrator],
]);

test('another student cannot submit attendance for the enrolled student', function () {
    $otherStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);

    $this->actingAs($otherStudent)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => $this->session->id,
            'student_id' => $this->student->id,
            'token' => $this->plainToken,
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Anda tidak terdaftar pada kelas sesi ini.');

    $audit = AuditLog::query()->firstOrFail();

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha')
        ->and($audit->payload['student_id'])->toBe($otherStudent->id);
});

test('missing session id is rejected without creating an audit row', function () {
    $this->actingAs($this->student)
        ->postJson(route('mahasiswa.attendance.store'), [
            'token' => $this->plainToken,
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('session_id');

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha')
        ->and(AuditLog::query()->count())->toBe(0);
});

test('an unknown selected session is logged without writing an audit row', function () {
    Log::spy();

    $this->actingAs($this->student)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => 999999,
            'token' => $this->plainToken,
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertNotFound();

    Log::shouldHaveReceived('warning')->once()->with(
        'Attendance rejected because the selected session was not found.',
        [
            'reason' => 'session_not_found',
            'session_id' => 999999,
            'student_id' => $this->student->id,
        ],
    );

    expect(Attendance::query()->count())->toBe(1)
        ->and(Attendance::query()->firstOrFail()->status)->toBe('alpha')
        ->and(AuditLog::query()->count())->toBe(0);
});

test('attendance throttle is limited to six requests per minute per user', function () {
    RateLimiter::clear('user:'.$this->student->id);

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->actingAs($this->student)
            ->postJson(route('mahasiswa.attendance.store'), [
                'session_id' => $this->session->id,
                'token' => 'unknown-throttle-token',
                'latitude' => -7.2819,
                'longitude' => 112.797,
                'accuracy' => 10,
            ])
            ->assertUnprocessable();
    }

    $this->actingAs($this->student)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => $this->session->id,
            'token' => 'unknown-throttle-token',
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertTooManyRequests();

    $otherStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $this->actingAs($otherStudent)
        ->postJson(route('mahasiswa.attendance.store'), [
            'session_id' => $this->session->id,
            'token' => 'unknown-throttle-token',
            'latitude' => -7.2819,
            'longitude' => 112.797,
            'accuracy' => 10,
        ])
        ->assertUnprocessable();
});

test('student scan page lists only enrolled sessions that are currently accepting attendance', function () {
    $inactiveSession = $this->session->schedule->classSessions()->create([
        'opened_by' => $this->lecturer->id,
        'tanggal' => '2026-12-02',
        'mode' => 'luring',
        'toleransi_menit' => 60,
        'status' => 'closed',
        'opened_at' => Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'),
    ]);

    $this->withoutVite()
        ->actingAs($this->student)
        ->get(route('mahasiswa.attendance.index'))
        ->assertOk()
        ->assertSeeText('Pemindaian QR')
        ->assertSee('value="'.$this->session->id.'"', false)
        ->assertDontSee('value="'.$inactiveSession->id.'"', false)
        ->assertSeeText('Presensi')
        ->assertSeeText('Profil');
});

test('student scan page orders accepting sessions by latest opening time first', function () {
    $course = Course::create([
        'kode' => 'IF302',
        'nama' => 'Basis Data',
        'sks' => 3,
    ]);
    $academicClass = AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'B',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::create([
        'kode' => 'R-302',
        'nama' => 'Ruang 302',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => 25,
    ]);
    $schedule = Schedule::create([
        'class_id' => $academicClass->id,
        'lecturer_id' => $this->lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);
    $newerSession = $schedule->classSessions()->create([
        'opened_by' => $this->lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 60,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 09:04', 'Asia/Jakarta'),
    ]);
    ClassEnrollment::create([
        'class_id' => $academicClass->id,
        'student_id' => $this->student->id,
    ]);

    $response = $this->withoutVite()
        ->actingAs($this->student)
        ->get(route('mahasiswa.attendance.index'))
        ->assertOk();
    $html = $response->getContent();
    $newerSessionPosition = strpos($html, 'value="'.$newerSession->id.'"');
    $olderSessionPosition = strpos($html, 'value="'.$this->session->id.'"');

    expect($newerSessionPosition)->not->toBeFalse()
        ->and($olderSessionPosition)->not->toBeFalse()
        ->and($newerSessionPosition)->toBeLessThan($olderSessionPosition);
});

test('non-students cannot open the attendance scan page', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('mahasiswa.attendance.index'))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
})->with([
    'lecturer' => [UserRole::Dosen],
    'administrator' => [UserRole::Administrator],
]);
