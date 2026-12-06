<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceReportService;
use Illuminate\Support\Str;

function createReportFixture(): array
{
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $course = Course::query()->create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Pemrograman Laporan',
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

function createReportSession(Schedule $schedule, string $date): ClassSession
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

function createReportAttendance(ClassSession $session, User $student, string $status): Attendance
{
    return Attendance::query()->create([
        'session_id' => $session->id,
        'student_id' => $student->id,
        'status' => $status,
    ]);
}

test('minimum attendance threshold defaults to 80 percent', function () {
    expect(config('presensi.minimum_attendance_pct'))->toBe(80)
        ->and(app(AttendanceReportService::class)->minimumAttendancePct())->toBe(80.0);
});

test('session report counts attendance statuses and calculates the percentage from all attendance rows', function () {
    [$academicClass, $schedule] = createReportFixture();
    $session = createReportSession($schedule, '2026-12-01');
    $statuses = ['hadir', 'hadir', 'izin', 'sakit', 'alpha'];

    foreach ($statuses as $status) {
        $student = User::factory()->create([
            'role' => UserRole::Mahasiswa,
            'npm_nidn' => Str::upper(Str::random(8)),
        ]);
        ClassEnrollment::query()->create([
            'class_id' => $academicClass->id,
            'student_id' => $student->id,
        ]);
        createReportAttendance($session, $student, $status);
    }

    $summary = app(AttendanceReportService::class)->sessionSummary($session);

    expect($summary['hadir'])->toBe(2)
        ->and($summary['izin'])->toBe(1)
        ->and($summary['sakit'])->toBe(1)
        ->and($summary['alpha'])->toBe(1)
        ->and($summary['jumlah_mahasiswa'])->toBe(5)
        ->and($summary['persentase'])->toBe(40.0);
});

test('semester rows use configured threshold, count meetings, and round consistently', function () {
    [$academicClass, $schedule] = createReportFixture();
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123456',
    ]);
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);
    $firstSession = createReportSession($schedule, '2026-12-01');
    $secondSession = createReportSession($schedule, '2026-12-08');
    createReportAttendance($firstSession, $student, 'hadir');
    createReportAttendance($secondSession, $student, 'izin');

    config()->set('presensi.minimum_attendance_pct', 50);
    $service = app(AttendanceReportService::class);
    $row = $service->semesterRows($academicClass)->sole();

    expect($row['jumlah_pertemuan'])->toBe(2)
        ->and($row['hadir'])->toBe(1)
        ->and($row['izin'])->toBe(1)
        ->and($row['persentase'])->toBe(50.0)
        ->and($row['status_ambang'])->toBe('memenuhi');

    config()->set('presensi.minimum_attendance_pct', 50.1);
    expect($service->semesterRows($academicClass)->sole()['status_ambang'])->toBe('belum memenuhi')
        ->and($service->percentage(1, 3))->toBe(33.3);
});

test('class without sessions reports zero attendance without division by zero', function () {
    [$academicClass] = createReportFixture();
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '23123457',
    ]);
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);

    $service = app(AttendanceReportService::class);
    $row = $service->semesterRows($academicClass)->sole();

    expect($service->percentage(0, 0))->toBe(0.0)
        ->and($row['jumlah_pertemuan'])->toBe(0)
        ->and($row['persentase'])->toBe(0.0)
        ->and($row['status_ambang'])->toBe('belum memenuhi');
});
