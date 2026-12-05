<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Course;
use App\Models\ImportBatch;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function createScheduleImportReferences(): array
{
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
    $lecturer = User::factory()->create([
        'role' => UserRole::Dosen,
        'npm_nidn' => '0701018801',
    ]);

    return [$academicClass, $room, $lecturer];
}

test('schedule import rejects missing room and lecturer references without saving rows', function () {
    createScheduleImportReferences();
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'schedules.csv',
        "kode_mk,nama_kelas,tahun_ajaran,semester,kode_ruang,nidn_dosen,hari,jam_mulai,jam_selesai\n".
        "IF301,A,2026/2027,ganjil,R-404,0701018801,Senin,08:00,09:00\n".
        "IF301,A,2026/2027,ganjil,R-301,9999999999,Selasa,08:00,09:00\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'jadwal', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [
            ['row' => 2, 'message' => 'Ruang R-404 tidak ditemukan'],
            ['row' => 3, 'message' => 'NIDN dosen 9999999999 tidak ditemukan'],
        ]);

    expect(Schedule::count())->toBe(0)
        ->and(ImportBatch::firstOrFail()->status)->toBe('failed')
        ->and(ImportBatch::firstOrFail()->baris_gagal)->toHaveCount(2)
        ->and(array_column(ImportBatch::firstOrFail()->baris_gagal, 'nomor_baris'))->toBe([2, 3]);
});

test('valid schedule import resolves existing class room and lecturer', function () {
    createScheduleImportReferences();
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'schedules.csv',
        "kode_mk,nama_kelas,tahun_ajaran,semester,kode_ruang,nidn_dosen,hari,jam_mulai,jam_selesai\n".
        "IF301,A,2026/2027,ganjil,R-301,0701018801,Senin,08:00,09:40\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'jadwal', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 1 baris disimpan.');

    expect(Schedule::count())->toBe(1)
        ->and(ImportBatch::firstOrFail()->status)->toBe('success');
});
