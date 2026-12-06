<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SemesterAttendanceExport implements FromCollection, WithHeadings, WithStrictNullComparison
{
    /**
     * @param Collection<int, array{
     *     npm: string|null,
     *     nama: string,
     *     jumlah_pertemuan: int,
     *     hadir: int,
     *     izin: int,
     *     sakit: int,
     *     alpha: int,
     *     persentase: float,
     *     status_ambang: string
     * }> $rows
     */
    public function __construct(private readonly Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $row): array => [
            $row['npm'],
            $row['nama'],
            $row['jumlah_pertemuan'],
            $row['hadir'],
            $row['izin'],
            $row['sakit'],
            $row['alpha'],
            $row['persentase'],
            $row['status_ambang'],
        ]);
    }

    public function headings(): array
    {
        // FR-LP-02: Export only the approved student attendance summary columns.
        return [
            'NPM',
            'Nama',
            'Jumlah pertemuan',
            'Hadir',
            'Izin',
            'Sakit',
            'Alpha',
            'Persentase (%)',
            'Status ambang',
        ];
    }
}
