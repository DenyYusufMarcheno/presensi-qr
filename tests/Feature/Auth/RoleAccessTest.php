<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;

test('only users with the required role can access the route', function () {
    foreach (UserRole::cases() as $requiredRole) {
        $path = '/role-access/'.$requiredRole->value;

        Route::get($path, fn () => response('Akses diizinkan'))
            ->middleware(['auth', 'role:'.$requiredRole->value]);

        foreach (UserRole::cases() as $userRole) {
            $user = User::factory()->create(['role' => $userRole]);

            $response = $this->actingAs($user)->get($path);

            if ($userRole === $requiredRole) {
                $response->assertOk()->assertSeeText('Akses diizinkan');
            } else {
                $response->assertForbidden()->assertSeeText('Akses ditolak');
            }
        }
    }
});

test('middleware accepts multiple allowed roles', function () {
    Route::get('/role-access/multiple', fn () => response('Akses diizinkan'))
        ->middleware(['auth', 'role:administrator,dosen']);

    foreach ([UserRole::Administrator, UserRole::Dosen] as $userRole) {
        $user = User::factory()->create(['role' => $userRole]);

        $this->actingAs($user)
            ->get('/role-access/multiple')
            ->assertOk()
            ->assertSeeText('Akses diizinkan');
    }

    $student = User::factory()->create(['role' => UserRole::Mahasiswa]);

    $this->actingAs($student)
        ->get('/role-access/multiple')
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});

test('database seeder creates one administrator, one lecturer, and three students', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(5)
        ->and(User::where('role', UserRole::Administrator->value)->count())->toBe(1)
        ->and(User::where('role', UserRole::Dosen->value)->count())->toBe(1)
        ->and(User::where('role', UserRole::Mahasiswa->value)->count())->toBe(3);
});
