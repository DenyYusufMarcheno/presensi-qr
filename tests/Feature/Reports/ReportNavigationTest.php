<?php

use App\Enums\UserRole;
use App\Models\User;

test('each role sees only its report navigation entry', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $this->actingAs($administrator)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('admin.reports.index'), false)
        ->assertDontSee(route('mahasiswa.reports.history'), false);

    $lecturer = User::factory()->create(['role' => UserRole::Dosen]);
    $this->actingAs($lecturer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('dosen.reports.index'), false)
        ->assertDontSee(route('admin.reports.index'), false)
        ->assertDontSee(route('mahasiswa.reports.history'), false);

    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('mahasiswa.reports.history'), false)
        ->assertDontSee(route('admin.reports.index'), false)
        ->assertDontSee(route('dosen.reports.index'), false);
});
