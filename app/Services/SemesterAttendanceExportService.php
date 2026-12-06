<?php

namespace App\Services;

use App\Exports\SemesterAttendanceExport;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SemesterAttendanceExportService
{
    public function download(Collection $rows, string $format, string $filename): BinaryFileResponse
    {
        $excelFormat = match ($format) {
            'xlsx' => ExcelFormat::XLSX,
            'csv' => ExcelFormat::CSV,
            default => throw new InvalidArgumentException('Format ekspor tidak didukung.'),
        };

        return Excel::download(new SemesterAttendanceExport($rows), $filename, $excelFormat);
    }
}
