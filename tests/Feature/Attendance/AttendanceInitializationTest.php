use App\Enums\UserRole;
use App\Exceptions\AttendanceValidationException;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\QrToken;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

function makeAlphaSession(Schedule $schedule, User $lecturer, array $attributes = []): ClassSession
{
    return $schedule->classSessions()->create(array_merge([
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'open',
        'opened_at' => Carbon::parse('2026-12-01 08:30:00', 'Asia/Jakarta'),
    ], $attributes));
}

function enrollAlphaSessionStudent(AcademicClass $academicClass, User $student): void
{
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);
}

function createAlphaAttendance(ClassSession $session, User $student, string $status = 'alpha'): Attendance
{
    return Attendance::query()->create([
        'session_id' => $session->id,
        'student_id' => $student->id,
        'status' => $status,
    ]);
}

function issueAlphaAttendanceToken(ClassSession $session, string $plainToken): QrToken
{
    return $session->qrTokens()->create([
        'token_hash' => hash('sha256', $plainToken),
        'issued_at' => Carbon::now('Asia/Jakarta'),
        'expires_at' => Carbon::now('Asia/Jakarta')->addSeconds(20),
    ]);
}

function recordAlphaAttendanceScan(
    User $student,
    ClassSession $session,
    string $plainToken,
): Attendance {
    return app(AttendanceService::class)->record(
        $student,
        $session->id,
        $plainToken,
        -7.2819,
        112.797,
        10,
        '192.0.2.10',
        'Attendance initialization feature test',
    );
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 08:35:00', 'Asia/Jakarta'));
    $this->lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $this->student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $course = Course::create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Pemrograman QR',
        'sks' => 3,
    ]);
    $this->academicClass = AcademicClass::create([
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
    $this->schedule = Schedule::create([
        'class_id' => $this->academicClass->id,
        'lecturer_id' => $this->lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
    ]);
});

test('opening a session initializes alpha attendances and writes one session audit', function () {
    $secondStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    enrollAlphaSessionStudent($this->academicClass, $secondStudent);
    $attendanceInserts = [];

    DB::listen(function (QueryExecuted $query) use (&$attendanceInserts): void {
        if (str_starts_with(strtolower($query->sql), 'insert ignore into `attendances`')) {
            $attendanceInserts[] = $query;
        }
    });

    $this->actingAs($this->lecturer)
        ->post(route('dosen.schedules.sessions.store', $this->schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi kelas berhasil dibuka.');

    $session = $this->schedule->classSessions()->firstOrFail();
    $attendances = Attendance::query()->where('session_id', $session->id)->get();
    $audit = AuditLog::query()->where('action', 'attendance.initialized')->firstOrFail();

    expect($attendances)->toHaveCount(2)
        ->and($attendances->pluck('status')->unique()->all())->toBe(['alpha'])
        ->and($attendanceInserts)->toHaveCount(1)
        ->and($audit->entity_type)->toBe('class_session')
        ->and($audit->entity_id)->toBe($session->id)
        ->and($audit->payload)->toBe(['created_count' => 2])
        ->and(AuditLog::query()->count())->toBe(1);
});

test('opening a partially initialized session audits only alpha rows inserted by insertOrIgnore', function () {
    $secondStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    enrollAlphaSessionStudent($this->academicClass, $secondStudent);
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    createAlphaAttendance($session, $this->student);
    $alphaCountBefore = Attendance::query()
        ->where('session_id', $session->id)
        ->where('status', 'alpha')
        ->count();

    $this->actingAs($this->lecturer)
        ->post(route('dosen.schedules.sessions.store', $this->schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ])
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.');

    $alphaCountAfter = Attendance::query()
        ->where('session_id', $session->id)
        ->where('status', 'alpha')
        ->count();
    $audit = AuditLog::query()->where('action', 'attendance.initialized')->firstOrFail();

    expect($audit->payload)->toBe(['created_count' => 1])
        ->and($audit->payload['created_count'])->toBe($alphaCountAfter - $alphaCountBefore)
        ->and($alphaCountAfter)->toBe(2)
        ->and(Attendance::query()
            ->where('session_id', $session->id)
            ->where('student_id', $this->student->id)
            ->count())->toBe(1)
        ->and(Attendance::query()
            ->where('session_id', $session->id)
            ->where('student_id', $secondStudent->id)
            ->count())->toBe(1);
});

test('opening a session rolls back partial alpha initialization when the alpha count is inconsistent', function () {
    $secondStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    enrollAlphaSessionStudent($this->academicClass, $secondStudent);
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    $existingAttendance = createAlphaAttendance($session, $this->student, 'hadir');
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->lecturer)
        ->post(route('dosen.schedules.sessions.store', $this->schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ]))
        ->toThrow(\RuntimeException::class, 'Jumlah baris Alpha tidak sesuai dengan jumlah mahasiswa terdaftar.');

    expect($existingAttendance->fresh()->status)->toBe('hadir')
        ->and(Attendance::query()
            ->where('session_id', $session->id)
            ->where('student_id', $secondStudent->id)
            ->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'attendance.initialized')->exists())->toBeFalse();
});

test('reopening a session does not duplicate its alpha attendances or initialization audit', function () {
    $secondStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    enrollAlphaSessionStudent($this->academicClass, $secondStudent);
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    createAlphaAttendance($session, $this->student);
    createAlphaAttendance($session, $secondStudent, 'hadir');
    $openSession = fn () => $this->actingAs($this->lecturer)
        ->post(route('dosen.schedules.sessions.store', $this->schedule), [
            'mode' => 'luring',
            'toleransi_menit' => 10,
        ]);

    $openSession()
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.');
    $openSession()
        ->assertRedirect(route('dosen.sessions.index'))
        ->assertSessionHas('status', 'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.');

    $audit = AuditLog::query()->where('action', 'attendance.initialized')->firstOrFail();

    expect(Attendance::query()->where('session_id', $session->id)->count())->toBe(2)
        ->and(Attendance::query()->where('session_id', $session->id)->value('status'))->toBe('alpha')
        ->and(Attendance::query()
            ->where('session_id', $session->id)
            ->where('student_id', $secondStudent->id)
            ->value('status'))->toBe('hadir')
        ->and(AuditLog::query()->where('action', 'attendance.initialized')->count())->toBe(1)
        ->and($audit->payload)->toBe(['created_count' => 0]);
});

test('a valid scan changes alpha to hadir and stores an audit without the raw token', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-initialization-raw-token';
    $token = issueAlphaAttendanceToken($session, $plainToken);

    $recorded = recordAlphaAttendanceScan($this->student, $session, $plainToken);
    $audit = AuditLog::query()->where('action', 'attendance.recorded')->firstOrFail();

    expect($recorded->id)->toBe($attendance->id)
        ->and($recorded->status)->toBe('hadir')
        ->and($recorded->qr_token_id)->toBe($token->id)
        ->and($audit->entity_type)->toBe('attendance')
        ->and($audit->entity_id)->toBe($attendance->id)
        ->and(json_encode($audit->payload))->not->toContain($plainToken);
});

test('a second scan is rejected as already recorded without changing the existing row', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-duplicate-raw-token';
    issueAlphaAttendanceToken($session, $plainToken);
    recordAlphaAttendanceScan($this->student, $session, $plainToken);

    try {
        recordAlphaAttendanceScan($this->student, $session, $plainToken);
        test()->fail('Expected the second attendance scan to be rejected.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('already_recorded');
    }

    expect(Attendance::query()->where('session_id', $session->id)->count())->toBe(1)
        ->and($attendance->fresh()->status)->toBe('hadir')
        ->and(AuditLog::query()->where('action', 'attendance.recorded')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'attendance.rejected')->value('payload->reason'))
        ->toBe('already_recorded');
});

test('a scan after tolerance is rejected and leaves the attendance alpha', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-after-tolerance-token';
    issueAlphaAttendanceToken($session, $plainToken);
    $this->travelTo(Carbon::parse('2026-12-01 08:41:00', 'Asia/Jakarta'));

    try {
        recordAlphaAttendanceScan($this->student, $session, $plainToken);
        test()->fail('Expected a scan after tolerance to be rejected.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('after_tolerance');
    }

    expect($attendance->fresh()->status)->toBe('alpha')
        ->and(AuditLog::query()->where('action', 'attendance.rejected')->value('payload->reason'))
        ->toBe('after_tolerance');
});

test('a 180-minute tolerance still rejects a scan after the earlier scheduled end', function () {
    $this->schedule->update(['jam_selesai' => '08:35']);
    $session = makeAlphaSession($this->schedule, $this->lecturer, ['toleransi_menit' => 180]);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-scheduled-end-token';
    issueAlphaAttendanceToken($session, $plainToken);
    $this->travelTo(Carbon::parse('2026-12-01 08:36:00', 'Asia/Jakarta'));

    expect($session->fresh()->acceptingAttendance())->toBeFalse();

    try {
        recordAlphaAttendanceScan($this->student, $session, $plainToken);
        test()->fail('Expected a scan after scheduled end to be rejected.');
    } catch (AttendanceValidationException $exception) {
        expect($exception->reason)->toBe('after_tolerance');
    }

    expect($attendance->fresh()->status)->toBe('alpha');
});

test('a late enrollee gets an alpha row during the successful scan transaction', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $lateStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $plainToken = 'alpha-late-enrollee-token';
    issueAlphaAttendanceToken($session, $plainToken);
    enrollAlphaSessionStudent($this->academicClass, $lateStudent);
    $attendanceQueries = [];

    DB::listen(function (QueryExecuted $query) use (&$attendanceQueries): void {
        $sql = strtolower($query->sql);

        if (str_contains($sql, 'attendances')
            && (str_starts_with($sql, 'insert ignore') || str_starts_with($sql, 'update'))) {
            $attendanceQueries[] = [
                'sql' => $sql,
                'transaction_level' => $query->connection->transactionLevel(),
            ];
        }
    });

    $attendance = recordAlphaAttendanceScan($lateStudent, $session, $plainToken);

    expect($attendance->status)->toBe('hadir')
        ->and($attendanceQueries)->toHaveCount(2)
        ->and($attendanceQueries[0]['sql'])->toStartWith('insert ignore')
        ->and($attendanceQueries[1]['sql'])->toStartWith('update')
        ->and(collect($attendanceQueries)->every(
            fn (array $query): bool => $query['transaction_level'] > 0,
        ))->toBeTrue();
});

test('competing scans for the same student allow only one attendance update', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-competing-scans-token';
    issueAlphaAttendanceToken($session, $plainToken);

    $successfulScans = 0;
    $rejectedReasons = [];

    foreach ([1, 2] as $attempt) {
        try {
            recordAlphaAttendanceScan($this->student, $session, $plainToken);
            $successfulScans++;
        } catch (AttendanceValidationException $exception) {
            $rejectedReasons[] = $exception->reason;
        }
    }

    expect($successfulScans)->toBe(1)
        ->and($rejectedReasons)->toBe(['already_recorded'])
        ->and(Attendance::query()->where('session_id', $session->id)->count())->toBe(1)
        ->and($attendance->fresh()->status)->toBe('hadir');
});

test('a failure after updating attendance rolls back to alpha', function () {
    $session = makeAlphaSession($this->schedule, $this->lecturer);
    enrollAlphaSessionStudent($this->academicClass, $this->student);
    $attendance = createAlphaAttendance($session, $this->student);
    $plainToken = 'alpha-rollback-raw-token';
    issueAlphaAttendanceToken($session, $plainToken);
    $auditAttempts = 0;
    Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$auditAttempts): void {
        if ($auditAttempts++ === 0) {
            throw new RuntimeException('Simulated audit failure.');
        }
    });

    expect(fn () => recordAlphaAttendanceScan($this->student, $session, $plainToken))
        ->toThrow(RuntimeException::class, 'Simulated audit failure.');

    expect($attendance->fresh()->status)->toBe('alpha')
        ->and($attendance->fresh()->checked_at)->toBeNull()
        ->and(AuditLog::query()->where('action', 'attendance.recorded')->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'attendance.exception')->count())->toBe(1)
        ->and(json_encode(AuditLog::query()->firstOrFail()->payload))->not->toContain($plainToken);
});
