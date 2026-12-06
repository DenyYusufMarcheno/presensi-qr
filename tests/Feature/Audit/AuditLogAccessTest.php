<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('lecturers and students cannot access audit routes', function () {
    foreach ([UserRole::Dosen, UserRole::Mahasiswa] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('admin.audit.index'))
            ->assertForbidden()
            ->assertSeeText('Akses ditolak');
    }
});

test('audit routes are registered with GET only', function () {
    foreach (['admin.audit.index', 'admin.audit.show', 'admin.sessions.show'] as $name) {
        $methods = Route::getRoutes()->getByName($name)->methods();

        expect($methods)->toContain('GET')
            ->and($methods)->not->toContain('POST', 'PUT', 'PATCH', 'DELETE');
    }
});
