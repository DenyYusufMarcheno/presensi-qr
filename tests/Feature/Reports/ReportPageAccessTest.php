<?php

use App\Enums\UserRole;
use App\Exports\SemesterAttendanceExport;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceReportService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

function createAccessReportClass(User $lecturer, string $courseName): array
{
    $course = Course::query()->create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => $courseName,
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
        'nama' => 'Ruang Laporan',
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

    return [$academicClass, $schedule];
}

function createAccessReportSession(Schedule $schedule, string $date = '2026-12-01'): ClassSession
{
    return $schedule->classSessions()->create([
        'opened_by' => $schedule->lecturer_id,
        'tanggal' => $date,
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'closed',
        'opened_at' => $date.' 08:00:00',
    ]);
}

test('lecturer can export assigned class but another lecturer cannot access its report or export', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123456',
    ]);
    [$academicClass, $schedule] = createAccessReportClass($lecturer, 'Laporan Pengampu');
    $session = createAccessReportSession($schedule);
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);
    Attendance::query()->create([
        'session_id' => $session->id,
        'student_id' => $student->id,
        'status' => 'hadir',
    ]);

    $this->actingAs($lecturer)
        ->get(route('dosen.reports.index'))
        ->assertOk()
        ->assertSeeText('Laporan Pengampu')
        ->assertSeeText('100.0%');

    $this->actingAs($lecturer)
        ->get(route('dosen.reports.sessions.show', $session))
        ->assertOk()
        ->assertSeeText('23123456');

    $exportResponse = $this->actingAs($lecturer)
        ->get(route('dosen.reports.classes.export', [$academicClass, 'csv']));

    $exportResponse->assertOk()->assertDownload();

    $audit = AuditLog::query()->where('action', 'report.exported')->sole();
    expect($audit->entity_type)->toBe('class')
        ->and($audit->entity_id)->toBe($academicClass->id)
        ->and($audit->payload)->toBe([
            'format' => 'csv',
            'semester' => 'ganjil',
            'jumlah_baris' => 1,
        ]);

    $this->actingAs($otherLecturer)
        ->get(route('dosen.reports.sessions.show', $session))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');

    $this->actingAs($otherLecturer)
        ->get(route('dosen.reports.classes.export', [$academicClass, 'xlsx']))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');

    expect(AuditLog::query()->where('action', 'report.exported')->count())->toBe(1);
});

test('administrator can view reports and export any class', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    [$academicClass] = createAccessReportClass($lecturer, 'Laporan Admin');

    $this->actingAs($administrator)
        ->get(route('admin.reports.index', ['semester' => 'ganjil']))
        ->assertOk()
        ->assertSeeText('Laporan Admin');

    $this->actingAs($administrator)
        ->get(route('admin.reports.classes.export', [$academicClass, 'xlsx']))
        ->assertOk()
        ->assertDownload();

    $audit = AuditLog::query()->where('action', 'report.exported')->sole();
    expect($audit->user_id)->toBe($administrator->id)
        ->and($audit->entity_id)->toBe($academicClass->id)
        ->and($audit->payload)->toBe([
            'format' => 'xlsx',
            'semester' => 'ganjil',
            'jumlah_baris' => 0,
        ]);
});

test('student history only returns the authenticated students classes', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123457',
    ]);
    $otherStudent = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123458',
    ]);
    [$ownClass, $ownSchedule] = createAccessReportClass($lecturer, 'Mata Kuliah Milik Saya');
    [$otherClass, $otherSchedule] = createAccessReportClass($lecturer, 'Mata Kuliah Mahasiswa Lain');
    $ownSession = createAccessReportSession($ownSchedule);
    $otherSession = createAccessReportSession($otherSchedule);
    ClassEnrollment::query()->create([
        'class_id' => $ownClass->id,
        'student_id' => $student->id,
    ]);
    ClassEnrollment::query()->create([
        'class_id' => $otherClass->id,
        'student_id' => $otherStudent->id,
    ]);
    Attendance::query()->create([
        'session_id' => $ownSession->id,
        'student_id' => $student->id,
        'status' => 'hadir',
    ]);
    Attendance::query()->create([
        'session_id' => $otherSession->id,
        'student_id' => $otherStudent->id,
        'status' => 'alpha',
    ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.reports.history', ['student_id' => $otherStudent->id]))
        ->assertOk()
        ->assertSeeText('Mata Kuliah Milik Saya')
        ->assertDontSeeText('Mata Kuliah Mahasiswa Lain')
        ->assertSeeText('100.0%');

    $this->actingAs($student)
        ->get(route('admin.reports.index'))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});

test('unsupported report export formats are not routed', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    [$academicClass] = createAccessReportClass($lecturer, 'Format Tidak Didukung');

    $this->actingAs($lecturer)
        ->get("/dosen/laporan/kelas/{$academicClass->id}/ekspor/pdf")
        ->assertNotFound();

    $this->actingAs(User::factory()->create(['role' => UserRole::Administrator]))
        ->get("/admin/laporan/kelas/{$academicClass->id}/ekspor/pdf")
        ->assertNotFound();
});

test('semester percentage rounding is consistent in lecturer view and exported rows', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123459',
    ]);
    [$academicClass, $schedule] = createAccessReportClass($lecturer, 'Pembulatan Presensi');
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);

    foreach ([
        ['2026-12-01', 'hadir'],
        ['2026-12-08', 'izin'],
        ['2026-12-15', 'alpha'],
    ] as [$date, $status]) {
        $session = createAccessReportSession($schedule, $date);
        Attendance::query()->create([
            'session_id' => $session->id,
            'student_id' => $student->id,
            'status' => $status,
        ]);
    }

    $this->actingAs($lecturer)
        ->get(route('dosen.reports.sessions.show', ClassSession::query()->firstOrFail()))
        ->assertOk()
        ->assertSeeText('33.3%');

    $csv = Excel::raw(
        new SemesterAttendanceExport(app(AttendanceReportService::class)->semesterRows($academicClass)),
        ExcelFormat::CSV,
    );

    expect($csv)->toContain('33.3');
});
