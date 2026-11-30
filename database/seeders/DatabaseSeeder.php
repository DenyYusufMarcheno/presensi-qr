<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@presensi.test'],
            ['name' => 'Administrator', 'password' => 'password', 'role' => UserRole::Administrator, 'must_change_password' => false],
        );

        User::updateOrCreate(
            ['email' => 'dosen@presensi.test'],
            ['name' => 'Dosen', 'password' => 'password', 'role' => UserRole::Dosen, 'must_change_password' => false],
        );

        foreach (range(1, 3) as $number) {
            User::updateOrCreate(
                ['email' => "mahasiswa{$number}@presensi.test"],
                ['name' => "Mahasiswa {$number}", 'password' => 'password', 'role' => UserRole::Mahasiswa, 'must_change_password' => false],
            );
        }
    }
}
