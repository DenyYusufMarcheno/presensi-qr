<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;

test('master data models expose their configured relationships', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $course = Course::create(['kode' => 'IF301', 'nama' => 'Pemrograman Web', 'sks' => 3]);
    $academicClass = AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::create([
        'kode' => 'R-301',
        'nama' => 'Ruang 301',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => config('presensi.radius_default'),
    ]);
    $schedule = Schedule::create([
        'class_id' => $academicClass->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Senin',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:40',
    ]);
    $session = ClassSession::create([
        'schedule_id' => $schedule->id,
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-11-30',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'open',
        'opened_at' => now(),
    ]);

    expect($academicClass->course->is($course))->toBeTrue()
        ->and($schedule->academicClass->is($academicClass))->toBeTrue()
        ->and($schedule->lecturer->is($lecturer))->toBeTrue()
        ->and($schedule->room->is($room))->toBeTrue()
        ->and($schedule->classSessions->first()->is($session))->toBeTrue()
        ->and(config('presensi.radius_default'))->toBe(25);
});
