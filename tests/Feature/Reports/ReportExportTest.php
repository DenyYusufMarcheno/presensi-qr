<?php

use App\Exports\SemesterAttendanceExport;
use App\Services\SemesterAttendanceExportService;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

function reportExportFixture(): SemesterAttendanceExport
{
    return new SemesterAttendanceExport(collect([
        [
            'npm' => '23123456',
            'nama' => 'Mahasiswa Uji',
            'jumlah_pertemuan' => 3,
            'hadir' => 2,
            'izin' => 1,
            'sakit' => 0,
            'alpha' => 0,
            'persentase' => 66.7,
            'status_ambang' => 'belum memenuhi',
        ],
    ]));
}

test('CSV export contains the approved headings and rows without sensitive columns', function () {
    $csv = Excel::raw(reportExportFixture(), ExcelFormat::CSV);
    $rows = array_map(
        fn (string $line): array => str_getcsv($line),
        array_filter(explode("\n", trim($csv))),
    );
    $rows[0][0] = ltrim($rows[0][0], "\xEF\xBB\xBF");

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe([
            'NPM',
            'Nama',
            'Jumlah pertemuan',
            'Hadir',
            'Izin',
            'Sakit',
            'Alpha',
            'Persentase (%)',
            'Status ambang',
        ])
        ->and($rows[1])->toBe([
            '23123456',
            'Mahasiswa Uji',
            '3',
            '2',
            '1',
            '0',
            '0',
            '66.7',
            'belum memenuhi',
        ])
        ->and(strtolower($csv))->not->toContain('email', 'telegram_chat_id', 'latitude', 'longitude', 'ip_address', 'token');
});

test('XLSX export contains the approved headings and rows without sensitive columns', function () {
    $xlsx = Excel::raw(reportExportFixture(), ExcelFormat::XLSX);
    $path = tempnam(sys_get_temp_dir(), 'attendance-report-');

    try {
        file_put_contents($path, $xlsx);
        $rows = IOFactory::load($path)->getActiveSheet()->toArray();
    } finally {
        unlink($path);
    }

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe([
            'NPM',
            'Nama',
            'Jumlah pertemuan',
            'Hadir',
            'Izin',
            'Sakit',
            'Alpha',
            'Persentase (%)',
            'Status ambang',
        ])
        ->and($rows[1])->toBe([
            '23123456',
            'Mahasiswa Uji',
            '3',
            '2',
            '1',
            '0',
            '0',
            '66.7',
            'belum memenuhi',
        ])
        ->and(strtolower(implode(',', $rows[0])))->not->toContain('email', 'telegram_chat_id', 'latitude', 'longitude', 'ip_address', 'token');
});

test('export service sends supported formats as immediate downloads and rejects other formats', function () {
    foreach (['xlsx' => ExcelFormat::XLSX, 'csv' => ExcelFormat::CSV] as $extension => $format) {
        Excel::fake();

        app(SemesterAttendanceExportService::class)->download(
            collect(),
            $extension,
            'rekap.'.$extension,
        );

        Excel::assertDownloaded('rekap.'.$extension);
    }

    expect(fn () => app(SemesterAttendanceExportService::class)->download(
        collect(),
        'pdf',
        'rekap.pdf',
    ))->toThrow(InvalidArgumentException::class, 'Format ekspor tidak didukung.');
});
