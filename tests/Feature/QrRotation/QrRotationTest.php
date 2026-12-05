<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\QrTokenRotationService;
use App\Services\QrTokenValidator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function makeQrRotationClassSession(User $lecturer, array $attributes = []): ClassSession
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
        'radius_meter' => config('presensi.radius_default'),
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

beforeEach(function () {
    config([
        'cache.stores.file.driver' => 'array',
        'cache.stores.file.serialize' => false,
    ]);
    Cache::store('file')->flush();
});

test('QR rotation defaults to 20 seconds and stores only the token hash', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    $rotationService = app(QrTokenRotationService::class);

    expect((int) config('presensi.qr_rotation_seconds'))->toBe(20)
        ->and($rotationService->rotateIfDue($classSession))->toBeTrue();

    $storedToken = $classSession->qrTokens()->firstOrFail();
    $plainToken = $rotationService->currentToken($classSession);

    expect($plainToken)->toBeString()
        ->and($storedToken->token_hash)->toBe(hash('sha256', $plainToken))
        ->and($storedToken->issued_at->diffInSeconds($storedToken->expires_at))->toBe(20.0);

    foreach (Schema::getTableListing() as $tableName) {
        foreach (Schema::getColumnListing($tableName) as $columnName) {
            $columnType = strtolower(Schema::getColumnType($tableName, $columnName));

            if (! in_array($columnType, ['string', 'varchar', 'char', 'text', 'mediumtext', 'longtext', 'json'], true)) {
                continue;
            }

            expect(DB::table($tableName)->where($columnName, 'like', '%'.$plainToken.'%')->exists())
                ->toBeFalse();
        }
    }
});

test('QR rotation creates another token only after the configured interval', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    config(['presensi.qr_rotation_seconds' => 15]);
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    $rotationService = app(QrTokenRotationService::class);

    expect($rotationService->rotateIfDue($classSession))->toBeTrue()
        ->and($classSession->qrTokens()->count())->toBe(1);

    $this->travelTo(Carbon::parse('2026-12-01 09:05:14', 'Asia/Jakarta'));

    expect($rotationService->rotateIfDue($classSession))->toBeFalse()
        ->and($classSession->qrTokens()->count())->toBe(1);

    $this->travelTo(Carbon::parse('2026-12-01 09:05:15', 'Asia/Jakarta'));

    expect($rotationService->rotateIfDue($classSession))->toBeTrue()
        ->and($classSession->qrTokens()->count())->toBe(2);
});

test('invalid QR rotation intervals are rejected by the rotation service', function (mixed $interval) {
    config(['presensi.qr_rotation_seconds' => $interval]);

    expect(fn () => app(QrTokenRotationService::class)->rotateIfDue(new ClassSession))
        ->toThrow(InvalidArgumentException::class, 'Interval rotasi QR harus bernilai antara 15 dan 30 detik.');
})->with([
    'below minimum' => [14],
    'above maximum' => [31],
    'fractional value' => ['20.5'],
    'non-numeric value' => ['invalid'],
]);

test('QR rotation does not create tokens when a session is not accepting attendance', function (array $attributes, string $now) {
    $this->travelTo(Carbon::parse($now, 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer, $attributes);

    expect(app(QrTokenRotationService::class)->rotateIfDue($classSession))->toBeFalse()
        ->and($classSession->qrTokens()->count())->toBe(0);
})->with([
    'closed session' => [['status' => 'closed'], '2026-12-01 09:05:00'],
    'after scheduled end' => [[], '2026-12-01 10:01:00'],
]);

test('QR token validator distinguishes valid expired and unknown tokens', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    $rotationService = app(QrTokenRotationService::class);
    $validator = app(QrTokenValidator::class);

    $rotationService->rotateIfDue($classSession);
    $plainToken = $rotationService->currentToken($classSession);

    expect($validator->validate($classSession, $plainToken))
        ->toBe(['status' => 'valid', 'message' => null])
        ->and($validator->validate($classSession, 'unrecognized-token'))
        ->toBe(['status' => 'unknown', 'message' => null]);

    $this->travelTo(Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'));

    expect($validator->validate($classSession, $plainToken))
        ->toBe(['status' => 'expired', 'message' => 'Token QR telah kedaluwarsa']);
});

test('scheduled command creates tokens according to the interval rather than each invocation', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);

    $this->artisan('presensi:rotate-qr-tokens')->assertExitCode(Command::SUCCESS);
    expect($classSession->qrTokens()->count())->toBe(1);

    foreach ([5, 10, 15] as $seconds) {
        $this->travelTo(Carbon::parse("2026-12-01 09:05:{$seconds}", 'Asia/Jakarta'));
        $this->artisan('presensi:rotate-qr-tokens')->assertExitCode(Command::SUCCESS);
        expect($classSession->qrTokens()->count())->toBe(1);
    }

    $this->travelTo(Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'));
    $this->artisan('presensi:rotate-qr-tokens')->assertExitCode(Command::SUCCESS);

    expect($classSession->qrTokens()->count())->toBe(2);
});

test('scheduled command does not create tokens for sessions that are not active', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer, ['status' => 'closed']);

    $this->artisan('presensi:rotate-qr-tokens')->assertExitCode(Command::SUCCESS);

    expect($classSession->qrTokens()->count())->toBe(0);
});

test('projector polling returns an active token and SVG only to its assigned lecturer', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    app(QrTokenRotationService::class)->rotateIfDue($classSession);
    $plainToken = app(QrTokenRotationService::class)->currentToken($classSession);

    $this->actingAs($lecturer)
        ->getJson(route('dosen.sessions.qr-token', $classSession))
        ->assertOk()
        ->assertJsonPath('active', true)
        ->assertJsonPath('token', $plainToken)
        ->assertJsonPath('expires_at', '2026-12-01T09:05:20+07:00')
        ->assertJsonPath('expires_in_ms', 20000)
        ->assertJsonPath('message', null)
        ->assertJsonPath('svg', fn (string $svg): bool => str_contains($svg, '<svg'));

    $this->actingAs($otherLecturer)
        ->get(route('dosen.sessions.qr-token', $classSession))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');

    foreach ([UserRole::Administrator, UserRole::Mahasiswa] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('dosen.sessions.qr-token', $classSession))
            ->assertForbidden()
            ->assertSeeText('Akses ditolak');
    }
});

test('projector polling hides a QR token after it expires', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    app(QrTokenRotationService::class)->rotateIfDue($classSession);

    $this->travelTo(Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'));

    $this->actingAs($lecturer)
        ->getJson(route('dosen.sessions.qr-token', $classSession))
        ->assertOk()
        ->assertJsonPath('active', true)
        ->assertJsonPath('token', null)
        ->assertJsonPath('svg', null)
        ->assertJsonPath('message', 'Kode QR sedang disiapkan.');
});

test('QR token validator rejects tokens from closed sessions', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);
    $rotationService = app(QrTokenRotationService::class);
    $rotationService->rotateIfDue($classSession);
    $plainToken = $rotationService->currentToken($classSession);
    $classSession->update(['status' => 'closed']);

    expect(app(QrTokenValidator::class)->validate($classSession, $plainToken))
        ->toBe(['status' => 'unknown', 'message' => null]);
});

test('projector page clearly reports an inactive session', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer, ['status' => 'closed']);

    $this->withoutVite()
        ->actingAs($lecturer)
        ->get(route('dosen.sessions.projector', $classSession))
        ->assertOk()
        ->assertSeeText('Sesi tidak aktif. Kode QR tidak tersedia.')
        ->assertDontSee('src="data:image/svg+xml');
});

test('closing a session deletes unreferenced QR tokens and retains tokens used by attendance', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $classSession = makeQrRotationClassSession($lecturer);
    $rotationService = app(QrTokenRotationService::class);
    $rotationService->rotateIfDue($classSession);
    $referencedToken = $classSession->qrTokens()->firstOrFail();

    $this->travelTo(Carbon::parse('2026-12-01 09:05:20', 'Asia/Jakarta'));
    $rotationService->rotateIfDue($classSession);
    $unreferencedToken = $classSession->qrTokens()
        ->whereKeyNot($referencedToken->getKey())
        ->firstOrFail();

    DB::table('attendances')->insert([
        'session_id' => $classSession->id,
        'student_id' => $student->id,
        'qr_token_id' => $referencedToken->id,
        'status' => 'hadir',
    ]);

    $this->actingAs($lecturer)
        ->patch(route('dosen.sessions.close', $classSession))
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil ditutup.');

    expect($classSession->fresh()->status)->toBe('closed')
        ->and($classSession->qrTokens()->pluck('id')->all())->toBe([$referencedToken->id])
        ->and($classSession->qrTokens()->whereKey($unreferencedToken->getKey())->exists())->toBeFalse();
});

test('closing a session without QR tokens succeeds', function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:05:00', 'Asia/Jakarta'));
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $classSession = makeQrRotationClassSession($lecturer);

    $this->actingAs($lecturer)
        ->patch(route('dosen.sessions.close', $classSession))
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil ditutup.');

    expect($classSession->fresh()->status)->toBe('closed')
        ->and($classSession->qrTokens()->count())->toBe(0);
});
