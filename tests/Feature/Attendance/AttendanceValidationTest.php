<?php

use App\Enums\UserRole;
use App\Exceptions\AttendanceValidationException;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\QrToken;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceValidationService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function makeAttendanceValidationSession(User $lecturer, array $attributes = []): ClassSession
{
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
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);

    return $schedule->classSessions()->create(array_merge([
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 60,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta'),
    ], $attributes));
}

function makeAttendanceValidationToken(ClassSession $session, string $plainToken, array $attributes = []): void
{
    $session->qrTokens()->create(array_merge([
        'token_hash' => hash('sha256', $plainToken),
        'issued_at' => Carbon::parse('2026-12-01 09:05', 'Asia/Jakarta'),
        'expires_at' => Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'),
    ], $attributes));
}

function expectAttendanceValidationReason(callable $callback, string $reason): void
{
    try {
        $callback();
        test()->fail("Expected attendance validation reason [{$reason}].");
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe($reason);
    }
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $this->lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $this->student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $this->session = makeAttendanceValidationSession($this->lecturer);
    ClassEnrollment::create([
        'class_id' => $this->session->schedule->class_id,
        'student_id' => $this->student->id,
    ]);
    $this->plainToken = 'attendance-validation-token';
    makeAttendanceValidationToken($this->session, $this->plainToken);
});

test('validation returns the session token and measured distance for a valid attendance attempt', function () {
    $result = app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    );

    expect($result['session']->is($this->session))->toBeTrue()
        ->and($result['token']->token_hash)->toBe(hash('sha256', $this->plainToken))
        ->and($result['distance_m'])->toBe(0.0)
        ->and($result['radius_m'])->toBe(25);
});

test('attendance token lookup binds the SHA-256 hash as a string', function () {
    $lookupQueries = [];

    DB::listen(function (QueryExecuted $query) use (&$lookupQueries): void {
        if (str_contains($query->sql, 'qr_tokens') && str_contains($query->sql, 'token_hash')) {
            $lookupQueries[] = $query;
        }
    });

    $expectedHash = hash('sha256', $this->plainToken);
    app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    );
    $lookup = collect($lookupQueries)->last();

    expect($lookup)->not->toBeNull()
        ->and($lookup->sql)->toBe('select * from `qr_tokens` where `token_hash` = ? limit 1')
        ->and($lookup->bindings)->toBe([$expectedHash])
        ->and($lookup->bindings[0])->toBeString();
});

test('scientific-notation-shaped hash strings remain distinct in the MySQL varchar column', function () {
    $hashA = '1e1234'.str_repeat('0', 57).'a';
    $hashB = '1e1234'.str_repeat('0', 57).'b';
    $token = $this->session->qrTokens()->create([
        'token_hash' => $hashA,
        'issued_at' => Carbon::parse('2026-12-01 09:05', 'Asia/Jakarta'),
        'expires_at' => Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'),
    ]);
    $dataType = DB::table('information_schema.columns')
        ->where('table_schema', DB::connection()->getDatabaseName())
        ->where('table_name', 'qr_tokens')
        ->where('column_name', 'token_hash')
        ->value('data_type');
    $query = QrToken::query()->whereTokenHash($hashB);

    expect($dataType)->toBe('varchar')
        ->and($query->toSql())->toBe('select * from `qr_tokens` where `token_hash` = ?')
        ->and($query->getBindings())->toBe([$hashB])
        ->and($query->getBindings()[0])->toBeString()
        ->and($query->exists())->toBeFalse()
        ->and(QrToken::query()->whereTokenHash($hashA)->firstOrFail()->id)->toBe($token->id);
});

test('validation rejects a student who is not enrolled in the session class', function () {
    ClassEnrollment::query()->delete();

    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    ), 'not_enrolled');
});

test('validation rejects a session that is not accepting attendance', function () {
    $this->session->update(['status' => 'closed']);

    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    ), 'session_closed');
});

test('validation rejects an open session outside its attendance tolerance', function () {
    $this->session->update(['toleransi_menit' => 4]);

    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    ), 'after_tolerance');
});

test('validation rejects an unknown token', function () {
    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        'unknown-attendance-token',
        -7.2819,
        112.797,
        10,
    ), 'token_unknown');
});

test('validation rejects a token that belongs to another selected session', function () {
    $otherSession = makeAttendanceValidationSession($this->lecturer);
    makeAttendanceValidationToken($otherSession, 'other-session-token');

    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        'other-session-token',
        -7.2819,
        112.797,
        10,
    ), 'token_other_session');
});

test('validation rejects an expired token with the required message', function () {
    $this->session->qrTokens()->firstOrFail()->update([
        'expires_at' => Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'),
    ]);

    try {
        app(AttendanceValidationService::class)->validate(
            $this->student,
            $this->session->id,
            $this->plainToken,
            -7.2819,
            112.797,
            10,
        );

        test()->fail('Expected expired-token validation to fail.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('token_expired')
            ->and($exception->getMessage())->toBe('Token QR telah kedaluwarsa');
    }
});

test('validation rejects missing or excessive GPS accuracy', function (?float $accuracy) {
    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        $accuracy,
    ), 'accuracy_too_low');
})->with([
    'missing accuracy' => [null],
    'accuracy over configured maximum' => [50.01],
]);

test('validation rejects a location outside the room radius and reports the room radius', function () {
    try {
        app(AttendanceValidationService::class)->validate(
            $this->student,
            $this->session->id,
            $this->plainToken,
            -7.28166,
            112.797,
            10,
        );

        test()->fail('Expected out-of-radius validation to fail.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('out_of_radius')
            ->and($exception->getMessage())->toBe('Anda berada di luar radius kelas 25 meter')
            ->and($exception->context['radius_m'])->toBe(25);
    }
});

test('validation rejects a duplicate attendance record', function () {
    Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->student->id,
        'status' => 'hadir',
    ]);

    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        $this->session->id,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    ), 'already_recorded');
});

test('a missing session produces a session-not-found reason without attempting token lookup', function () {
    expectAttendanceValidationReason(fn () => app(AttendanceValidationService::class)->validate(
        $this->student,
        999999,
        $this->plainToken,
        -7.2819,
        112.797,
        10,
    ), 'session_not_found');
});
