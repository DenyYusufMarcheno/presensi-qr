<?php

use App\Models\AcademicClass;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\LeaveRequest;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Str;

function createLeaveRequestContext(): array
{
    $lecturer = User::factory()->create(['role' => 'dosen']);
    $student = User::factory()->create(['role' => 'mahasiswa']);
    $course = Course::query()->create([
        'kode' => Str::upper(Str::random(6)),
        'nama' => 'Mata Kuliah Fase 6',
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
        'nama' => 'Ruang Fase 6',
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

    return compact('lecturer', 'student', 'academicClass', 'schedule');
}

function enrollLeaveRequestStudent(AcademicClass $academicClass, User $student): void
{
    ClassEnrollment::query()->create([
        'class_id' => $academicClass->id,
        'student_id' => $student->id,
    ]);
}

function createLeaveRequestSession(Schedule $schedule, array $attributes = []): ClassSession
{
    return $schedule->classSessions()->create(array_merge([
        'opened_by' => $schedule->lecturer_id,
        'tanggal' => '2026-12-01',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'open',
        'opened_at' => '2026-12-01 08:00:00',
        'closed_at' => null,
    ], $attributes));
}

function createPendingLeaveRequest(ClassSession $session, User $student, array $attributes = []): LeaveRequest
{
    return LeaveRequest::query()->create(array_merge([
        'session_id' => $session->id,
        'student_id' => $student->id,
        'type' => 'izin',
        'alasan' => 'Keperluan keluarga',
        'status' => 'pending',
    ], $attributes));
}
