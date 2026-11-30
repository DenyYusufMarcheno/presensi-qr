<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\ClassSession;
use App\Models\ClassEnrollment;
use App\Models\Course;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;

test('administrator can create update and delete rooms and classes', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $this->actingAs($administrator);

    $this->post(route('admin.master-data.rooms.store'), [
        'kode' => 'R-301',
        'nama' => 'Ruang 301',
        'latitude' => '-7.2819000',
        'longitude' => '112.7970000',
    ])->assertRedirect(route('admin.master-data.rooms.index'));

    $room = Room::query()->where('kode', 'R-301')->firstOrFail();
    expect($room->radius_meter)->toBe(config('presensi.radius_default'));

    $this->put(route('admin.master-data.rooms.update', $room), [
        'kode' => 'R-302',
        'nama' => 'Ruang 302',
        'latitude' => '-7.28',
        'longitude' => '112.79',
        'radius_meter' => 40,
    ])->assertRedirect(route('admin.master-data.rooms.index'));

    $this->delete(route('admin.master-data.rooms.destroy', $room))
        ->assertRedirect(route('admin.master-data.rooms.index'));
    $this->assertDatabaseMissing('rooms', ['id' => $room->id]);

    $course = Course::create(['kode' => 'IF301', 'nama' => 'Pemrograman Web', 'sks' => 3]);
    $this->post(route('admin.master-data.classes.store'), [
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ])->assertRedirect(route('admin.master-data.classes.index'));

    $class = AcademicClass::query()->firstOrFail();
    $this->put(route('admin.master-data.classes.update', $class), [
        'course_id' => $course->id,
        'nama_kelas' => 'B',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'genap',
    ])->assertRedirect(route('admin.master-data.classes.index'));

    $this->delete(route('admin.master-data.classes.destroy', $class))
        ->assertRedirect(route('admin.master-data.classes.index'));
    $this->assertDatabaseMissing('classes', ['id' => $class->id]);
});

test('lecturers and students cannot manage master data', function () {
    foreach ([UserRole::Dosen, UserRole::Mahasiswa] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('admin.master-data.rooms.index'))
            ->assertForbidden()
            ->assertSeeText('Akses ditolak');

        $this->actingAs($user)
            ->post(route('admin.master-data.classes.store'), [])
            ->assertForbidden();
    }
});

test('administrator can manage courses schedules and class enrollments', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $studentToReplace = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $this->actingAs($administrator);

    $this->post(route('admin.master-data.courses.store'), [
        'kode' => 'IF301',
        'nama' => 'Pemrograman Web',
        'sks' => 3,
    ])->assertRedirect(route('admin.master-data.courses.index'));

    $course = Course::query()->where('kode', 'IF301')->firstOrFail();
    $this->put(route('admin.master-data.courses.update', $course), [
        'kode' => 'IF302',
        'nama' => 'Pemrograman Lanjut',
        'sks' => 4,
    ])->assertRedirect(route('admin.master-data.courses.index'));

    $class = AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
    $room = Room::create([
        'kode' => 'R-302',
        'nama' => 'Ruang 302',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => config('presensi.radius_default'),
    ]);

    $this->get(route('admin.master-data.schedules.create'))->assertOk();
    $this->post(route('admin.master-data.schedules.store'), [
        'class_id' => $class->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Senin',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:40',
    ])->assertRedirect(route('admin.master-data.schedules.index'));

    $schedule = Schedule::query()->firstOrFail();
    $this->put(route('admin.master-data.schedules.update', $schedule), [
        'class_id' => $class->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Selasa',
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:40',
    ])->assertRedirect(route('admin.master-data.schedules.index'));
    $this->delete(route('admin.master-data.schedules.destroy', $schedule))
        ->assertRedirect(route('admin.master-data.schedules.index'));

    $this->get(route('admin.master-data.enrollments.create'))->assertOk();
    $this->post(route('admin.master-data.enrollments.store'), [
        'class_id' => $class->id,
        'student_id' => $student->id,
    ])->assertRedirect(route('admin.master-data.enrollments.index'));

    $enrollment = ClassEnrollment::query()->firstOrFail();
    $this->put(route('admin.master-data.enrollments.update', $enrollment), [
        'class_id' => $class->id,
        'student_id' => $studentToReplace->id,
    ])->assertRedirect(route('admin.master-data.enrollments.index'));
    $this->delete(route('admin.master-data.enrollments.destroy', $enrollment))
        ->assertRedirect(route('admin.master-data.enrollments.index'));

    $this->delete(route('admin.master-data.classes.destroy', $class))
        ->assertRedirect(route('admin.master-data.classes.index'));
    $this->delete(route('admin.master-data.courses.destroy', $course))
        ->assertRedirect(route('admin.master-data.courses.index'));

    $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    $this->assertDatabaseMissing('class_enrollments', ['id' => $enrollment->id]);
});

test('class deletion is rejected when any related class session exists', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $course = Course::create(['kode' => 'IF301', 'nama' => 'Pemrograman Web', 'sks' => 3]);
    $class = AcademicClass::create([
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
        'class_id' => $class->id,
        'lecturer_id' => $lecturer->id,
        'room_id' => $room->id,
        'hari' => 'Senin',
        'jam_mulai' => '08:00',
        'jam_selesai' => '09:40',
    ]);
    ClassSession::create([
        'schedule_id' => $schedule->id,
        'opened_by' => $lecturer->id,
        'tanggal' => '2026-11-30',
        'mode' => 'luring',
        'toleransi_menit' => 10,
        'status' => 'closed',
        'opened_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->delete(route('admin.master-data.classes.destroy', $class))
        ->assertSessionHasErrors('class');

    $this->assertDatabaseHas('classes', ['id' => $class->id]);
});
