<?php

namespace App\Services;

use App\Imports\RawMasterDataImport;
use App\Enums\UserRole;
use App\Mail\StudentTemporaryPasswordMail;
use App\Models\AcademicClass;
use App\Models\ClassEnrollment;
use App\Models\Course;
use App\Models\ImportBatch;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class MasterDataImportService
{
    private const HEADERS = [
        'ruang' => ['kode_ruang', 'nama_ruang', 'latitude', 'longitude', 'radius_meter'],
        'kelas' => ['kode_mk', 'nama_mk', 'sks', 'nama_kelas', 'tahun_ajaran', 'semester'],
        'mahasiswa' => ['nama', 'email', 'npm', 'telegram_chat_id'],
        'jadwal' => ['kode_mk', 'nama_kelas', 'tahun_ajaran', 'semester', 'kode_ruang', 'nidn_dosen', 'hari', 'jam_mulai', 'jam_selesai'],
        'peserta' => ['kode_mk', 'nama_kelas', 'tahun_ajaran', 'semester', 'npm'],
    ];

    /**
     * Import a validated master-data file and persist its result as an import batch.
     *
     * @return array{count: int, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $type, UploadedFile $file, int $uploadedBy): array
    {
        $rawImport = new RawMasterDataImport;
        Excel::import($rawImport, $file);

        $parsed = $this->parseRows($type, $rawImport->rows);
        $errors = $parsed['errors'];

        // FR-AD-02
        if ($errors === []) {
            $errors = match ($type) {
                'ruang' => $this->validateRooms($parsed['rows']),
                'kelas' => $this->validateClasses($parsed['rows']),
                'mahasiswa' => $this->validateStudents($parsed['rows']),
                'jadwal' => $this->validateSchedules($parsed['rows']),
                'peserta' => $this->validateEnrollments($parsed['rows']),
                default => [['row' => 1, 'message' => 'Jenis impor tidak dikenal.']],
            };
        }

        if ($errors !== []) {
            $this->recordBatch($uploadedBy, $type, $file->getClientOriginalName(), 'failed', $errors);

            return ['count' => 0, 'errors' => $errors];
        }

        // FR-AD-05
        $temporaryPasswords = [];
        $count = DB::transaction(function () use ($type, $parsed, $uploadedBy, $file, &$temporaryPasswords): int {
            if ($type === 'ruang') {
                foreach ($parsed['rows'] as $row) {
                    Room::create([
                        'kode' => $row['values']['kode_ruang'],
                        'nama' => $row['values']['nama_ruang'],
                        'latitude' => $row['values']['latitude'],
                        'longitude' => $row['values']['longitude'],
                        'radius_meter' => $row['values']['radius_meter'] === ''
                            ? config('presensi.radius_default')
                            : $row['values']['radius_meter'],
                    ]);
                }
            }

            if ($type === 'kelas') {
                $courses = [];

                foreach ($parsed['rows'] as $row) {
                    $values = $row['values'];
                    $courses[$values['kode_mk']] = [
                        'nama' => $values['nama_mk'],
                        'sks' => $values['sks'],
                    ];
                }

                foreach ($courses as $code => $data) {
                    Course::firstOrCreate(['kode' => $code], $data);
                }

                foreach ($parsed['rows'] as $row) {
                    $values = $row['values'];
                    $course = Course::query()->where('kode', $values['kode_mk'])->firstOrFail();

                    AcademicClass::create([
                        'course_id' => $course->id,
                        'nama_kelas' => $values['nama_kelas'],
                        'tahun_ajaran' => $values['tahun_ajaran'],
                        'semester' => $values['semester'],
                    ]);
                }
            }

            if ($type === 'mahasiswa') {
                foreach ($parsed['rows'] as $row) {
                    $values = $row['values'];
                    $temporaryPassword = Str::password();

                    User::create([
                        'name' => $values['nama'],
                        'email' => $values['email'],
                        'password' => $temporaryPassword,
                        'role' => UserRole::Mahasiswa,
                        'npm_nidn' => $values['npm'],
                        'telegram_chat_id' => $values['telegram_chat_id'] === '' ? null : $values['telegram_chat_id'],
                        'must_change_password' => true,
                    ]);

                    $temporaryPasswords[] = [
                        'email' => $values['email'],
                        'password' => $temporaryPassword,
                    ];
                }
            }

            if ($type === 'jadwal') {
                foreach ($parsed['rows'] as $row) {
                    $values = $row['values'];
                    $class = AcademicClass::query()
                        ->where('nama_kelas', $values['nama_kelas'])
                        ->where('tahun_ajaran', $values['tahun_ajaran'])
                        ->where('semester', $values['semester'])
                        ->whereHas('course', fn ($query) => $query->where('kode', $values['kode_mk']))
                        ->firstOrFail();
                    $room = Room::query()->where('kode', $values['kode_ruang'])->firstOrFail();
                    $lecturer = User::query()
                        ->where('npm_nidn', $values['nidn_dosen'])
                        ->where('role', UserRole::Dosen->value)
                        ->firstOrFail();

                    Schedule::create([
                        'class_id' => $class->id,
                        'lecturer_id' => $lecturer->id,
                        'room_id' => $room->id,
                        'hari' => $values['hari'],
                        'jam_mulai' => $values['jam_mulai'],
                        'jam_selesai' => $values['jam_selesai'],
                    ]);
                }
            }

            if ($type === 'peserta') {
                foreach ($parsed['rows'] as $row) {
                    $values = $row['values'];
                    $class = AcademicClass::query()
                        ->where('nama_kelas', $values['nama_kelas'])
                        ->where('tahun_ajaran', $values['tahun_ajaran'])
                        ->where('semester', $values['semester'])
                        ->whereHas('course', fn ($query) => $query->where('kode', $values['kode_mk']))
                        ->firstOrFail();
                    $student = User::query()
                        ->where('npm_nidn', $values['npm'])
                        ->where('role', UserRole::Mahasiswa->value)
                        ->firstOrFail();

                    ClassEnrollment::create([
                        'class_id' => $class->id,
                        'student_id' => $student->id,
                    ]);
                }
            }

            $this->recordBatch($uploadedBy, $type, $file->getClientOriginalName(), 'success', []);

            return count($parsed['rows']);
        });

        foreach ($temporaryPasswords as $credentials) {
            Mail::mailer('log')->to($credentials['email'])->send(
                new StudentTemporaryPasswordMail($credentials['password']),
            );
        }

        return ['count' => $count, 'errors' => []];
    }

    /**
     * @param  array<int, array<int, mixed>>  $rawRows
     * @return array{rows: array<int, array{row: int, values: array<string, string>}>, errors: array<int, array{row: int, message: string}>}
     */
    private function parseRows(string $type, array $rawRows): array
    {
        $expected = self::HEADERS[$type] ?? [];
        $errors = [];
        $dataRows = [];
        $headers = null;

        foreach ($rawRows as $line => $rawRow) {
            if ($headers !== null && $this->isBlankRow($rawRow)) {
                continue;
            }

            if ($headers === null) {
                $headers = array_map(fn (mixed $value): string => is_scalar($value) ? (string) $value : '', array_values($rawRow));
                if (isset($headers[0])) {
                    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];
                }

                if ($expected === [] || count($headers) !== count($expected) || count(array_unique($headers)) !== count($expected) || array_diff($headers, $expected) !== [] || array_diff($expected, $headers) !== []) {
                    $errors[] = [
                        'row' => $line,
                        'message' => 'Header tidak sesuai. Kolom yang diharapkan: '.implode(', ', $expected),
                    ];

                    return ['rows' => [], 'errors' => $errors];
                }

                continue;
            }

            $cells = array_values($rawRow);
            $values = [];
            foreach ($headers as $index => $header) {
                $cell = $cells[$index] ?? '';
                $values[$header] = is_scalar($cell) ? trim((string) $cell) : '';
            }

            $dataRows[] = ['row' => $line, 'values' => $values];
        }

        if ($headers === null) {
            $errors[] = ['row' => 1, 'message' => 'Header tidak sesuai. Kolom yang diharapkan: '.implode(', ', $expected)];
        }

        return ['rows' => $dataRows, 'errors' => $errors];
    }

    /**
     * @param  array<int, array{row: int, values: array<string, string>}>  $rows
     * @return array<int, array{row: int, message: string}>
     */
    private function validateRooms(array $rows): array
    {
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            $line = $row['row'];
            $rowErrors = [];

            foreach (['kode_ruang', 'nama_ruang', 'latitude', 'longitude'] as $required) {
                if ($values[$required] === '') {
                    $rowErrors[] = "Kolom {$required} wajib diisi";
                }
            }

            $this->validateText($values, 'kode_ruang', 20, 'R-301', $rowErrors);
            $this->validateText($values, 'nama_ruang', 100, 'Ruang Lab 301', $rowErrors);
            $this->validateCoordinate($values['latitude'], 'latitude', -90, 90, '-7.2819000', $rowErrors);
            $this->validateCoordinate($values['longitude'], 'longitude', -180, 180, '112.7970000', $rowErrors);
            if ($values['radius_meter'] !== '' && ! ctype_digit($values['radius_meter'])) {
                $rowErrors[] = 'Format radius_meter tidak valid, contoh: 25';
            } elseif ($values['radius_meter'] !== '' && ((int) $values['radius_meter'] < 1 || (int) $values['radius_meter'] > 500)) {
                $rowErrors[] = 'Nilai radius_meter di luar rentang 1–500';
            }

            if ($values['kode_ruang'] !== '') {
                $key = $values['kode_ruang'];
                if (isset($seen[$key])) {
                    $rowErrors[] = 'Data duplikat dengan baris '.$seen[$key];
                } else {
                    $seen[$key] = $line;
                }

                if ($rowErrors === [] && Room::query()->where('kode', $key)->exists()) {
                    $rowErrors[] = 'Data sudah ada di database';
                }
            }

            foreach ($rowErrors as $message) {
                $errors[] = ['row' => $line, 'message' => $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, array{row: int, values: array<string, string>}>  $rows
     * @return array<int, array{row: int, message: string}>
     */
    private function validateClasses(array $rows): array
    {
        $errors = [];
        $seenClasses = [];
        $seenCourses = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            $line = $row['row'];
            $rowErrors = [];

            foreach (['kode_mk', 'nama_mk', 'sks', 'nama_kelas', 'tahun_ajaran', 'semester'] as $required) {
                if ($values[$required] === '') {
                    $rowErrors[] = "Kolom {$required} wajib diisi";
                }
            }

            $this->validateText($values, 'kode_mk', 20, 'IF301', $rowErrors);
            $this->validateText($values, 'nama_mk', 150, 'Pemrograman Web', $rowErrors);
            $this->validateText($values, 'nama_kelas', 10, 'A', $rowErrors);
            if ($values['sks'] !== '' && ! ctype_digit($values['sks'])) {
                $rowErrors[] = 'Format sks tidak valid, contoh: 3';
            } elseif ($values['sks'] !== '' && ((int) $values['sks'] < 1 || (int) $values['sks'] > 6)) {
                $rowErrors[] = 'Nilai sks di luar rentang 1–6';
            }
            if ($values['tahun_ajaran'] !== '' && ! preg_match('/^\d{4}\/\d{4}$/', $values['tahun_ajaran'])) {
                $rowErrors[] = 'Format tahun_ajaran tidak valid, contoh: 2026/2027';
            }
            if ($values['semester'] !== '' && ! in_array($values['semester'], ['ganjil', 'genap'], true)) {
                $rowErrors[] = 'Format semester tidak valid, contoh: ganjil';
            }

            $hasClassKey = $values['kode_mk'] !== ''
                && $values['nama_kelas'] !== ''
                && $values['tahun_ajaran'] !== ''
                && $values['semester'] !== '';
            $classKey = implode('|', [
                $values['kode_mk'],
                $values['nama_kelas'],
                $values['tahun_ajaran'],
                $values['semester'],
            ]);
            $duplicateClass = false;
            if ($hasClassKey) {
                if (isset($seenClasses[$classKey])) {
                    $rowErrors[] = 'Data duplikat dengan baris '.$seenClasses[$classKey];
                    $duplicateClass = true;
                } else {
                    $seenClasses[$classKey] = $line;
                }
            }

            if ($values['kode_mk'] !== '' && $values['nama_mk'] !== '' && ctype_digit($values['sks'])) {
                $courseKey = $values['kode_mk'];
                $courseValues = [$values['nama_mk'], (int) $values['sks']];
                if (! isset($seenCourses[$courseKey])) {
                    $seenCourses[$courseKey] = ['row' => $line, 'values' => $courseValues];
                } elseif (! Course::query()->where('kode', $courseKey)->exists() && $seenCourses[$courseKey]['values'] !== $courseValues) {
                    $rowErrors[] = 'Data duplikat dengan baris '.$seenCourses[$courseKey]['row'];
                }
            }

            if ($rowErrors === [] && ! $duplicateClass) {
                $courseKey = $values['kode_mk'];
                $course = Course::query()->where('kode', $courseKey)->first();

                if ($course && ($course->nama !== $values['nama_mk'] || (int) $course->sks !== (int) $values['sks'])) {
                    $rowErrors[] = 'Data sudah ada di database';
                } elseif ($course && AcademicClass::query()
                    ->where('course_id', $course->id)
                    ->where('nama_kelas', $values['nama_kelas'])
                    ->where('tahun_ajaran', $values['tahun_ajaran'])
                    ->where('semester', $values['semester'])
                    ->exists()) {
                    $rowErrors[] = 'Data sudah ada di database';
                }
            }

            foreach ($rowErrors as $message) {
                $errors[] = ['row' => $line, 'message' => $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, array{row: int, values: array<string, string>}>  $rows
     * @return array<int, array{row: int, message: string}>
     */
    private function validateStudents(array $rows): array
    {
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            $line = $row['row'];
            $rowErrors = [];

            foreach (['nama', 'email', 'npm'] as $required) {
                if ($values[$required] === '') {
                    $rowErrors[] = "Kolom {$required} wajib diisi";
                }
            }

            $this->validateText($values, 'nama', 120, 'Budi Santoso', $rowErrors);
            if ($values['email'] !== '' && (! filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 255)) {
                $rowErrors[] = 'Format email tidak valid, contoh: nama@student.example.ac.id';
            }
            if ($values['npm'] !== '' && (! ctype_digit($values['npm']) || strlen($values['npm']) < 8 || strlen($values['npm']) > 15)) {
                $rowErrors[] = 'Format npm tidak valid, contoh: 21010001';
            }
            if ($values['telegram_chat_id'] !== '' && ! ctype_digit($values['telegram_chat_id'])) {
                $rowErrors[] = 'Format telegram_chat_id tidak valid, contoh: 123456789';
            }

            $duplicateLine = null;
            foreach (['email', 'npm'] as $key) {
                $value = $values[$key];
                if ($value === '') {
                    continue;
                }

                $identity = $key.':'.$value;
                if (isset($seen[$identity])) {
                    $duplicateLine = $duplicateLine === null
                        ? $seen[$identity]
                        : min($duplicateLine, $seen[$identity]);
                } else {
                    $seen[$identity] = $line;
                }
            }

            if ($duplicateLine !== null) {
                $rowErrors[] = 'Data duplikat dengan baris '.$duplicateLine;
            } elseif ($rowErrors === [] && User::query()
                ->where('email', $values['email'])
                ->orWhere('npm_nidn', $values['npm'])
                ->exists()) {
                $rowErrors[] = 'Data sudah ada di database';
            }

            foreach ($rowErrors as $message) {
                $errors[] = ['row' => $line, 'message' => $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, array{row: int, values: array<string, string>}>  $rows
     * @return array<int, array{row: int, message: string}>
     */
    private function validateSchedules(array $rows): array
    {
        $errors = [];
        $seen = [];
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        foreach ($rows as $row) {
            $values = $row['values'];
            $line = $row['row'];
            $rowErrors = [];

            foreach (self::HEADERS['jadwal'] as $required) {
                if ($values[$required] === '') {
                    $rowErrors[] = "Kolom {$required} wajib diisi";
                }
            }

            if ($values['tahun_ajaran'] !== '' && ! preg_match('/^\d{4}\/\d{4}$/', $values['tahun_ajaran'])) {
                $rowErrors[] = 'Format tahun_ajaran tidak valid, contoh: 2026/2027';
            }
            if ($values['semester'] !== '' && ! in_array($values['semester'], ['ganjil', 'genap'], true)) {
                $rowErrors[] = 'Format semester tidak valid, contoh: ganjil';
            }
            if ($values['hari'] !== '' && ! in_array($values['hari'], $days, true)) {
                $rowErrors[] = 'Format hari tidak valid, contoh: Senin';
            }
            foreach (['jam_mulai', 'jam_selesai'] as $timeColumn) {
                if ($values[$timeColumn] !== '' && ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $values[$timeColumn])) {
                    $rowErrors[] = "Format {$timeColumn} tidak valid, contoh: 08:00";
                }
            }
            if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $values['jam_mulai'])
                && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $values['jam_selesai'])
                && $values['jam_selesai'] <= $values['jam_mulai']) {
                $rowErrors[] = 'Jam selesai harus lebih besar dari jam mulai';
            }

            $academicClass = null;
            if ($values['kode_mk'] !== '' && $values['nama_kelas'] !== '' && $values['tahun_ajaran'] !== '' && $values['semester'] !== '') {
                $academicClass = AcademicClass::query()
                    ->where('nama_kelas', $values['nama_kelas'])
                    ->where('tahun_ajaran', $values['tahun_ajaran'])
                    ->where('semester', $values['semester'])
                    ->whereHas('course', fn ($query) => $query->where('kode', $values['kode_mk']))
                    ->first();

                if (! $academicClass) {
                    $rowErrors[] = 'Kelas '.$values['kode_mk'].'-'.$values['nama_kelas'].' tidak ditemukan';
                }
            }

            $room = null;
            if ($values['kode_ruang'] !== '') {
                $room = Room::query()->where('kode', $values['kode_ruang'])->first();
                if (! $room) {
                    $rowErrors[] = 'Ruang '.$values['kode_ruang'].' tidak ditemukan';
                }
            }

            $lecturer = null;
            if ($values['nidn_dosen'] !== '') {
                $lecturer = User::query()
                    ->where('npm_nidn', $values['nidn_dosen'])
                    ->where('role', UserRole::Dosen->value)
                    ->first();
                if (! $lecturer) {
                    $rowErrors[] = 'NIDN dosen '.$values['nidn_dosen'].' tidak ditemukan';
                }
            }

            $key = implode('|', array_map(fn (string $column): string => $values[$column], self::HEADERS['jadwal']));
            if (! in_array('', array_map(fn (string $column): string => $values[$column], self::HEADERS['jadwal']), true)) {
                if (isset($seen[$key])) {
                    $rowErrors[] = 'Data duplikat dengan baris '.$seen[$key];
                } else {
                    $seen[$key] = $line;
                }
            }

            if ($rowErrors === [] && $academicClass && $room && $lecturer) {
                if (Schedule::query()
                    ->where('class_id', $academicClass->id)
                    ->where('lecturer_id', $lecturer->id)
                    ->where('room_id', $room->id)
                    ->where('hari', $values['hari'])
                    ->where('jam_mulai', $values['jam_mulai'])
                    ->where('jam_selesai', $values['jam_selesai'])
                    ->exists()) {
                    $rowErrors[] = 'Data sudah ada di database';
                }
            }

            foreach ($rowErrors as $message) {
                $errors[] = ['row' => $line, 'message' => $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, array{row: int, values: array<string, string>}>  $rows
     * @return array<int, array{row: int, message: string}>
     */
    private function validateEnrollments(array $rows): array
    {
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            $line = $row['row'];
            $rowErrors = [];

            foreach (self::HEADERS['peserta'] as $required) {
                if ($values[$required] === '') {
                    $rowErrors[] = "Kolom {$required} wajib diisi";
                }
            }
            if ($values['tahun_ajaran'] !== '' && ! preg_match('/^\d{4}\/\d{4}$/', $values['tahun_ajaran'])) {
                $rowErrors[] = 'Format tahun_ajaran tidak valid, contoh: 2026/2027';
            }
            if ($values['semester'] !== '' && ! in_array($values['semester'], ['ganjil', 'genap'], true)) {
                $rowErrors[] = 'Format semester tidak valid, contoh: ganjil';
            }

            $academicClass = null;
            if ($values['kode_mk'] !== '' && $values['nama_kelas'] !== '' && $values['tahun_ajaran'] !== '' && $values['semester'] !== '') {
                $academicClass = AcademicClass::query()
                    ->where('nama_kelas', $values['nama_kelas'])
                    ->where('tahun_ajaran', $values['tahun_ajaran'])
                    ->where('semester', $values['semester'])
                    ->whereHas('course', fn ($query) => $query->where('kode', $values['kode_mk']))
                    ->first();

                if (! $academicClass) {
                    $rowErrors[] = 'Kelas '.$values['kode_mk'].'-'.$values['nama_kelas'].' tidak ditemukan';
                }
            }

            $student = null;
            if ($values['npm'] !== '') {
                $student = User::query()
                    ->where('npm_nidn', $values['npm'])
                    ->where('role', UserRole::Mahasiswa->value)
                    ->first();
                if (! $student) {
                    $rowErrors[] = 'Mahasiswa '.$values['npm'].' tidak ditemukan';
                }
            }

            if ($academicClass && $student) {
                $key = $academicClass->id.'|'.$student->id;
                if (isset($seen[$key])) {
                    $rowErrors[] = 'Data duplikat dengan baris '.$seen[$key];
                } else {
                    $seen[$key] = $line;
                }

                if ($rowErrors === [] && ClassEnrollment::query()
                    ->where('class_id', $academicClass->id)
                    ->where('student_id', $student->id)
                    ->exists()) {
                    $rowErrors[] = 'Data sudah ada di database';
                }
            }

            foreach ($rowErrors as $message) {
                $errors[] = ['row' => $line, 'message' => $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<int, string>  $errors
     */
    private function validateText(array $values, string $column, int $maxLength, string $example, array &$errors): void
    {
        if ($values[$column] !== '' && mb_strlen($values[$column]) > $maxLength) {
            $errors[] = "Format {$column} tidak valid, contoh: {$example}";
        }
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateCoordinate(string $value, string $column, int $min, int $max, string $example, array &$errors): void
    {
        if ($value !== '' && ! is_numeric($value)) {
            $errors[] = "Format {$column} tidak valid, contoh: {$example}";
        } elseif ($value !== '' && ((float) $value < $min || (float) $value > $max)) {
            $errors[] = "Nilai {$column} di luar rentang {$min}–{$max}";
        }
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array{row: int, message: string}>  $errors
     */
    private function recordBatch(int $uploadedBy, string $type, string $fileName, string $status, array $errors): void
    {
        ImportBatch::create([
            'uploaded_by' => $uploadedBy,
            'jenis' => $type,
            'nama_file' => $fileName,
            'status' => $status,
            'baris_gagal' => array_map(fn (array $error): array => [
                'nomor_baris' => $error['row'],
                'pesan' => $error['message'],
            ], $errors),
            'created_at' => now(),
        ]);
    }
}
