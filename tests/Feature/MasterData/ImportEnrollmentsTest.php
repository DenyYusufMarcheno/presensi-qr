<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\ClassEnrollment;
use App\Models\Course;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function createEnrollmentImportClass(): AcademicClass
{
    $course = Course::create(['kode' => 'IF301', 'nama' => 'Pemrograman Web', 'sks' => 3]);

    return AcademicClass::create([
        'course_id' => $course->id,
        'nama_kelas' => 'A',
        'tahun_ajaran' => '2026/2027',
        'semester' => 'ganjil',
    ]);
}

test('participant import rejects an NPM belonging to a non-student role', function () {
    createEnrollmentImportClass();
    User::factory()->create(['role' => UserRole::Dosen, 'npm_nidn' => '0701018801']);
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'participants.csv',
        "kode_mk,nama_kelas,tahun_ajaran,semester,npm\n".
        "IF301,A,2026/2027,ganjil,0701018801\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'peserta', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [[
            'row' => 2,
            'message' => 'Mahasiswa 0701018801 tidak ditemukan',
        ]]);

    expect(ClassEnrollment::count())->toBe(0)
        ->and(ImportBatch::firstOrFail()->status)->toBe('failed');
});

test('valid participant import creates a class enrollment', function () {
    $class = createEnrollmentImportClass();
    $student = User::factory()->create([
        'role' => UserRole::Mahasiswa,
        'npm_nidn' => '21010001',
    ]);
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'participants.csv',
        "kode_mk,nama_kelas,tahun_ajaran,semester,npm\n".
        "IF301,A,2026/2027,ganjil,21010001\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'peserta', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 1 baris disimpan.');

    expect(ClassEnrollment::query()->where('class_id', $class->id)->where('student_id', $student->id)->exists())->toBeTrue()
        ->and(ImportBatch::firstOrFail()->status)->toBe('success');
});
