<?php

use App\Enums\UserRole;
use App\Jobs\SendTelegramNotification;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\LeaveRequest;
use App\Models\NotificationLog;
use App\Models\QrToken;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LeaveRequestService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

function createTelegramNotificationTestContext(?string $studentChatId = '1122334455', ?string $lecturerChatId = '9988776655'): array
{
    $lecturer = User::factory()->create([
        'role' => UserRole::Dosen,
        'telegram_chat_id' => $lecturerChatId,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'telegram_chat_id' => $studentChatId,
    ]);
    $course = Course::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Pemrograman Web',
        'sks' => 3,
    ]);
    $academicClass = AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'IF-A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Ruang 301',
        'latitude' => -7.2819000,
        'longitude' => 112.7970000,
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
    $session = ClassSession::create([
        'schedule_id' => $schedule->id,
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 08:30:00', 'Asia/Jakarta'),
    ]);

    ClassEnrollment::create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);

    return compact('lecturer', 'student', 'course', 'academicClass', 'room', 'schedule', 'session');
}

function issueTelegramNotificationQrToken(ClassSession $session, string $plainToken): QrToken
{
    return $session->qrTokens()->create([
        'token_hash' => hash('sha256', $plainToken),
        'issued_at' => Carbon::now('Asia/Jakarta'),
        'expires_at' => Carbon::now('Asia/Jakarta')->addSeconds(20),
    ]);
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:35:00', 'Asia/Jakarta'));
    Config::set('services.telegram.bot_token', '999999:DUMMY_TELEGRAM_TOKEN_FOR_TEST');
});

test('successful attendance queues a telegram notification with minimal content and no coordinates or raw token', function () {
    Queue::fake();

    $context = createTelegramNotificationTestContext();
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'alpha',
    ]);
    $plainToken = 'secret-qr-plain-token';
    issueTelegramNotificationQrToken($context['session'], $plainToken);

    app(AttendanceService::class)->record(
        $context['student'],
        $context['session']->id,
        $plainToken,
        -7.2819,
        112.797,
        10,
        '192.0.2.10',
        'Notification test agent',
    );

    Queue::assertPushed(SendTelegramNotification::class, 1);
    Queue::assertPushed(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($context, $attendance, $plainToken): bool {
        return $job->userId === $context['student']->id
            && $job->attendanceId === $attendance->id
            && $job->jenis === 'presensi'
            && str_contains($job->message, 'Pemrograman Web')
            && str_contains($job->message, 'IF-A')
            && str_contains($job->message, '08:00 - 10:00')
            && str_contains($job->message, 'Hadir')
            && ! str_contains($job->message, '-7.2819')
            && ! str_contains($job->message, '112.797')
            && ! str_contains($job->message, $plainToken);
    });
});

test('leave request decision queues a telegram notification with decision status and without reason or evidence filename', function () {
    Queue::fake();

    $context = createTelegramNotificationTestContext();
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'alpha',
    ]);
    $approvedRequest = LeaveRequest::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'type' => 'sakit',
        'alasan' => 'Demam tinggi sejak semalam',
        'bukti_path' => 'leave-evidence/surat-dokter-rahasia.pdf',
        'status' => 'pending',
    ]);

    app(LeaveRequestService::class)->decide(
        $context['lecturer'],
        $approvedRequest,
        true,
        null,
        '192.0.2.10',
        'Notification test agent',
    );

    Queue::assertPushed(SendTelegramNotification::class, 1);
    Queue::assertPushed(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($context, $attendance): bool {
        return $job->userId === $context['student']->id
            && $job->attendanceId === $attendance->id
            && $job->jenis === 'izin'
            && str_contains($job->message, 'Pemrograman Web')
            && str_contains($job->message, 'IF-A')
            && str_contains($job->message, '08:00 - 10:00')
            && str_contains($job->message, 'Sakit - Disetujui')
            && ! str_contains($job->message, 'Demam tinggi')
            && ! str_contains($job->message, 'surat-dokter-rahasia.pdf');
    });

    Queue::fake();

    $secondStudent = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'telegram_chat_id' => '5544332211',
    ]);
    ClassEnrollment::create([
        'class_id' => $context['academicClass']->id,
        'student_id' => $secondStudent->id,
    ]);
    $rejectedRequest = LeaveRequest::create([
        'session_id' => $context['session']->id,
        'student_id' => $secondStudent->id,
        'type' => 'izin',
        'alasan' => 'Urusan keluarga mendadak',
        'bukti_path' => 'leave-evidence/lampiran-keluarga.png',
        'status' => 'pending',
    ]);

    app(LeaveRequestService::class)->decide(
        $context['lecturer'],
        $rejectedRequest,
        false,
        'Dokumen tidak terbaca',
        '192.0.2.10',
        'Notification test agent',
    );

    Queue::assertPushed(SendTelegramNotification::class, 1);
    Queue::assertPushed(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($secondStudent): bool {
        return $job->userId === $secondStudent->id
            && $job->attendanceId === null
            && $job->jenis === 'izin'
            && str_contains($job->message, 'Izin - Ditolak')
            && ! str_contains($job->message, 'Urusan keluarga')
            && ! str_contains($job->message, 'lampiran-keluarga.png')
            && ! str_contains($job->message, 'Dokumen tidak terbaca');
    });
});

test('closing a class session queues a recap notification matching attendances counts without attendance_id', function () {
    Queue::fake();

    $context = createTelegramNotificationTestContext();

    $students = User::factory()->count(5)->create(['role' => UserRole::Mahasiswa]);
    $statuses = ['hadir', 'hadir', 'izin', 'sakit', 'alpha'];

    Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'alpha',
    ]);

    foreach ($students as $index => $extraStudent) {
        Attendance::create([
            'session_id' => $context['session']->id,
            'student_id' => $extraStudent->id,
            'status' => $statuses[$index],
        ]);
    }

    $this->actingAs($context['lecturer'])
        ->patch(route('dosen.sessions.close', $context['session']))
        ->assertRedirect(route('dosen.sessions.index'));

    Queue::assertPushed(SendTelegramNotification::class, 1);
    Queue::assertPushed(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($context): bool {
        return $job->userId === $context['lecturer']->id
            && $job->attendanceId === null
            && $job->jenis === 'rekap'
            && str_contains($job->message, 'Pemrograman Web')
            && str_contains($job->message, 'IF-A')
            && str_contains($job->message, '08:00 - 10:00')
            && str_contains($job->message, 'Sesi Ditutup')
            && str_contains($job->message, 'Hadir: 2')
            && str_contains($job->message, 'Izin: 1')
            && str_contains($job->message, 'Sakit: 1')
            && str_contains($job->message, 'Alpha: 2');
    });
});

test('empty telegram chat id skips http requests and logs one failed notification row', function () {
    Http::fake();

    $context = createTelegramNotificationTestContext(studentChatId: null);
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'hadir',
    ]);

    SendTelegramNotification::dispatchSync(
        $context['student']->id,
        $attendance->id,
        'presensi',
        "Notifikasi Presensi\nMata Kuliah: Pemrograman Web\nKelas: IF-A\nJam: 08:00 - 10:00\nStatus: Hadir",
    );

    Http::assertNothingSent();

    $log = NotificationLog::query()->firstOrFail();

    expect(NotificationLog::query()->count())->toBe(1)
        ->and($log->user_id)->toBe($context['student']->id)
        ->and($log->attendance_id)->toBe($attendance->id)
        ->and($log->jenis)->toBe('presensi')
        ->and($log->status)->toBe('failed')
        ->and($log->pesan_error)->toBe('chat ID belum tertaut');
});

test('successful telegram delivery sends http request and records one sent notification log', function () {
    Http::fake([
        'https://api.telegram.org/*' => Http::response([
            'ok' => true,
            'result' => ['message_id' => 101],
        ], 200),
    ]);

    $context = createTelegramNotificationTestContext(studentChatId: '1122334455');
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'hadir',
    ]);

    $message = "Notifikasi Presensi\nMata Kuliah: Pemrograman Web\nKelas: IF-A\nJam: 08:00 - 10:00\nStatus: Hadir";

    SendTelegramNotification::dispatchSync(
        $context['student']->id,
        $attendance->id,
        'presensi',
        $message,
    );

    Http::assertSentCount(1);
    Http::assertSent(function ($request) use ($message): bool {
        return $request->url() === 'https://api.telegram.org/bot999999:DUMMY_TELEGRAM_TOKEN_FOR_TEST/sendMessage'
            && $request['chat_id'] === '1122334455'
            && $request['text'] === $message;
    });

    $log = NotificationLog::query()->firstOrFail();

    expect(NotificationLog::query()->count())->toBe(1)
        ->and($log->user_id)->toBe($context['student']->id)
        ->and($log->attendance_id)->toBe($attendance->id)
        ->and($log->jenis)->toBe('presensi')
        ->and($log->status)->toBe('sent')
        ->and($log->pesan_error)->toBeNull();
});

test('http failure preserves attendance, retries up to 3 attempts, writes one sanitized failed log, and never leaks token', function () {
    $dummyToken = '999999:DUMMY_TELEGRAM_TOKEN_FOR_TEST';
    Config::set('queue.default', 'database');
    Config::set('services.telegram.bot_token', $dummyToken);

    $loggedMessages = [];
    Log::listen(function ($entry) use (&$loggedMessages): void {
        $loggedMessages[] = $entry->message.' '.json_encode($entry->context);
    });

    Http::fake([
        'https://api.telegram.org/*' => Http::response([
            'ok' => false,
            'description' => "Unauthorized for {$dummyToken}",
        ], 401),
    ]);

    $context = createTelegramNotificationTestContext(studentChatId: '1122334455');
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'alpha',
    ]);
    $plainToken = 'scan-token-http-failure';
    issueTelegramNotificationQrToken($context['session'], $plainToken);

    $recorded = app(AttendanceService::class)->record(
        $context['student'],
        $context['session']->id,
        $plainToken,
        -7.2819,
        112.797,
        10,
        '192.0.2.10',
        'Notification test agent',
    );

    expect($recorded->status)->toBe('hadir')
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and(NotificationLog::query()->count())->toBe(0);

    Artisan::call('queue:work', [
        'connection' => 'database',
        '--stop-when-empty' => true,
    ]);

    Http::assertSentCount(3);

    $log = NotificationLog::query()->firstOrFail();

    expect(NotificationLog::query()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1)
        ->and($attendance->fresh()->status)->toBe('hadir')
        ->and($log->user_id)->toBe($context['student']->id)
        ->and($log->attendance_id)->toBe($attendance->id)
        ->and($log->jenis)->toBe('presensi')
        ->and($log->status)->toBe('failed')
        ->and($log->pesan_error)->not->toContain($dummyToken)
        ->and($log->pesan_error)->toContain('[REDACTED]')
        ->and(implode("\n", $loggedMessages))->not->toContain($dummyToken);
});

test('connection exception sanitizes bot token in final failed notification log', function () {
    $dummyToken = '999999:DUMMY_TELEGRAM_TOKEN_FOR_TEST';
    Config::set('queue.default', 'database');
    Config::set('services.telegram.bot_token', $dummyToken);

    $attemptCount = 0;

    Http::fake(function () use (&$attemptCount, $dummyToken): void {
        $attemptCount++;

        throw new ConnectionException(
            "cURL error 28: Timeout connecting to https://api.telegram.org/bot{$dummyToken}/sendMessage",
        );
    });

    $context = createTelegramNotificationTestContext(lecturerChatId: '9988776655');

    SendTelegramNotification::dispatch(
        $context['lecturer']->id,
        null,
        'rekap',
        "Rekap Sesi Kelas\nMata Kuliah: Pemrograman Web\nKelas: IF-A\nJam: 08:00 - 10:00\nStatus: Sesi Ditutup\nHadir: 0\nIzin: 0\nSakit: 0\nAlpha: 0",
    );

    Artisan::call('queue:work', [
        'connection' => 'database',
        '--stop-when-empty' => true,
    ]);

    $log = NotificationLog::query()->firstOrFail();

    expect($attemptCount)->toBe(3)
        ->and(NotificationLog::query()->count())->toBe(1)
        ->and($log->attendance_id)->toBeNull()
        ->and($log->jenis)->toBe('rekap')
        ->and($log->status)->toBe('failed')
        ->and($log->pesan_error)->not->toContain($dummyToken)
        ->and($log->pesan_error)->toContain('[REDACTED]');
});

test('telegram job is not dispatched when transaction rolls back and is dispatched when transaction commits', function () {
    Queue::fake();

    $context = createTelegramNotificationTestContext();
    $attendance = Attendance::create([
        'session_id' => $context['session']->id,
        'student_id' => $context['student']->id,
        'status' => 'alpha',
    ]);
    $plainToken = 'after-commit-qr-token';
    issueTelegramNotificationQrToken($context['session'], $plainToken);

    try {
        DB::transaction(function () use ($context, $plainToken): void {
            app(AttendanceService::class)->record(
                $context['student'],
                $context['session']->id,
                $plainToken,
                -7.2819,
                112.797,
                10,
                '192.0.2.10',
                'Rollback test agent',
            );

            throw new RuntimeException('Simulated outer transaction rollback.');
        });
        test()->fail('Expected outer transaction rollback exception.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated outer transaction rollback.');
    }

    Queue::assertNothingPushed();
    expect($attendance->fresh()->status)->toBe('alpha')
        ->and(AuditLog::query()->where('action', 'attendance.recorded')->count())->toBe(0);

    DB::transaction(function () use ($context, $plainToken): void {
        app(AttendanceService::class)->record(
            $context['student'],
            $context['session']->id,
            $plainToken,
            -7.2819,
            112.797,
            10,
            '192.0.2.10',
            'Commit test agent',
        );
    });

    Queue::assertPushed(SendTelegramNotification::class, 1);
    expect($attendance->fresh()->status)->toBe('hadir');
});
