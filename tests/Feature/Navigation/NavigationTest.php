<?php

use App\Enums\UserRole;
use App\Models\User;

test('administrator sees master data navigation without attendance navigation', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);

    $this->actingAs($administrator)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Data induk')
        ->assertSeeText('Ruang')
        ->assertSeeText('Kelas')
        ->assertSeeText('Mata kuliah')
        ->assertSeeText('Jadwal')
        ->assertSeeText('Pendaftaran')
        ->assertSeeText('Impor')
        ->assertSeeText('Audit')
        ->assertDontSeeText('Presensi')
        ->assertDontSeeText('Sesi saya');
});

test('lecturer sees session navigation without administrator navigation', function () {
    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);

    $this->actingAs($lecturer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Sesi saya')
        ->assertDontSeeText('Data induk')
        ->assertDontSeeText('Mata kuliah')
        ->assertDontSeeText('Presensi');
});

test('student sees attendance navigation without administrator or lecturer navigation', function () {
    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Presensi')
        ->assertDontSeeText('Data induk')
        ->assertDontSeeText('Ruang')
        ->assertDontSeeText('Mata kuliah')
        ->assertDontSeeText('Sesi saya');
});

test('role navigation links open without forbidden responses', function () {
    $roleRoutes = [
        UserRole::Administrator->value => 'admin.master-data.index',
        UserRole::Dosen->value => 'dosen.sessions.index',
        UserRole::Mahasiswa->value => 'mahasiswa.attendance.index',
    ];

    foreach ($roleRoutes as $role => $routeName) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertOk();
    }
});
