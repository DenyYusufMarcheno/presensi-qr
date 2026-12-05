<?php

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Course;
use App\Models\ImportBatch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;

test('valid room import saves all rows and records a successful batch', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'rooms.csv',
        "longitude,kode_ruang,nama_ruang,radius_meter,latitude\n".
        "112.7970000,R-301,Ruang Lab 301,,-7.2819000\n".
        "112.7974000,R-AULA,Aula Utama,40,-7.2822000\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 2 baris disimpan.');

    expect(Room::count())->toBe(2)
        ->and(Room::where('kode', 'R-301')->value('radius_meter'))->toBe(config('presensi.radius_default'))
        ->and(ImportBatch::firstOrFail()->only(['jenis', 'nama_file', 'status', 'baris_gagal']))->toMatchArray([
            'jenis' => 'ruang',
            'nama_file' => 'rooms.csv',
            'status' => 'success',
            'baris_gagal' => [],
        ]);
});

test('a room row error rejects the whole file and displays its physical row number', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'rooms.csv',
        "kode_ruang,nama_ruang,latitude,longitude,radius_meter\n".
        "R-301,Ruang 301,-91,112.797,\n".
        "R-302,Ruang 302,-7.28,112.79,25\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [[
            'row' => 2,
            'message' => 'Nilai latitude di luar rentang -90–90',
        ]]);

    $this->get(route('admin.master-data.import.create'))
        ->assertOk()
        ->assertSeeText('Baris 2: Nilai latitude di luar rentang -90–90');

    expect(Room::count())->toBe(0)
        ->and(ImportBatch::firstOrFail()->status)->toBe('failed')
        ->and(ImportBatch::firstOrFail()->baris_gagal)->toEqual([[
            'nomor_baris' => 2,
            'pesan' => 'Nilai latitude di luar rentang -90–90',
        ]]);
});

test('the supplied invalid room CSV reports the third data row as an out-of-range latitude', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'ruang_salah.csv',
        "kode_ruang,nama_ruang,latitude,longitude,radius_meter\n".
        "R-A1,Ruang A1,-7.2800,112.7900,\n".
        "R-A2,Ruang A2,-7.2801,112.7901,\n".
        "R-A3,Ruang A3,95.0000,112.7902,\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [[
            'row' => 4,
            'message' => 'Nilai latitude di luar rentang -90–90',
        ]]);

    expect(Room::count())->toBe(0);
});

test('failed PHP uploads show an actionable Indonesian message', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $temporaryFile = UploadedFile::fake()->createWithContent('temporary.csv', 'contents');
    $failedUpload = new UploadedFile(
        $temporaryFile->getPathname(),
        'ruang_salah.csv',
        'text/csv',
        UPLOAD_ERR_INI_SIZE,
        true,
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $failedUpload])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHasErrors([
            'file' => 'Berkas melebihi batas upload PHP (2M).',
        ]);
});

test('an incorrect import header rejects the file and records the error', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'wrong-header.csv',
        "kode,nama,latitude,longitude,radius_meter\nR-301,Ruang 301,-7.28,112.79,25\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors[0] === [
            'row' => 1,
            'message' => 'Header tidak sesuai. Kolom yang diharapkan: kode_ruang, nama_ruang, latitude, longitude, radius_meter',
        ]);

    expect(Room::count())->toBe(0)
        ->and(ImportBatch::firstOrFail()->status)->toBe('failed');
});

test('a blank first row is rejected instead of being treated as an ignorable empty row', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'blank-header.csv',
        "\n".
        "kode_ruang,nama_ruang,latitude,longitude,radius_meter\n".
        "R-301,Ruang 301,-7.28,112.79,25\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors[0]['row'] === 1);

    expect(Room::count())->toBe(0);
});

test('class import creates a course once for multiple valid classes', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'classes.csv',
        "kode_mk,nama_mk,sks,nama_kelas,tahun_ajaran,semester\n".
        "IF301,Pemrograman Web,3,A,2026/2027,ganjil\n".
        "IF301,Pemrograman Web,3,B,2026/2027,ganjil\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'kelas', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 2 baris disimpan.');

    expect(Course::count())->toBe(1)
        ->and(AcademicClass::count())->toBe(2)
        ->and(ImportBatch::firstOrFail()->status)->toBe('success');
});

test('xlsx files are read with the same strict header and row validation', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $content = Excel::raw(new class implements FromArray
    {
        public function array(): array
        {
            return [
                ['kode_ruang', 'nama_ruang', 'latitude', 'longitude', 'radius_meter'],
                ['R-301', 'Ruang 301', '-7.28', '112.79', ''],
            ];
        }
    }, \Maatwebsite\Excel\Excel::XLSX);
    $file = UploadedFile::fake()->createWithContent('rooms.xlsx', $content);

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 1 baris disimpan.');

    expect(Room::where('kode', 'R-301')->exists())->toBeTrue();
});

test('duplicate room rows in one file are reported with the first duplicate row', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'duplicate-rows.csv',
        "kode_ruang,nama_ruang,latitude,longitude,radius_meter\n".
        "R-301,Ruang 301,-7.28,112.79,25\n".
        "R-301,Ruang 301 lain,-7.29,112.78,30\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [[
            'row' => 3,
            'message' => 'Data duplikat dengan baris 2',
        ]]);

    expect(Room::count())->toBe(0);
});

test('database room duplicates reject all rows without overwriting existing data', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    Room::create([
        'kode' => 'R-301',
        'nama' => 'Nama Lama',
        'latitude' => -7.2819,
        'longitude' => 112.797,
        'radius_meter' => 25,
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'duplicate.csv',
        "kode_ruang,nama_ruang,latitude,longitude,radius_meter\n".
        "R-301,Nama Baru,-7.28,112.79,40\n".
        "R-302,Ruang Baru,-7.29,112.78,30\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'ruang', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors === [[
            'row' => 2,
            'message' => 'Data sudah ada di database',
        ]]);

    expect(Room::count())->toBe(1)
        ->and(Room::query()->where('kode', 'R-301')->value('nama'))->toBe('Nama Lama')
        ->and(ImportBatch::firstOrFail()->status)->toBe('failed');
});
