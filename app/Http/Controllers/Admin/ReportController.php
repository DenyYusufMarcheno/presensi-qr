<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AuditLog;
use App\Services\AttendanceReportService;
use App\Services\SemesterAttendanceExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    // FR-LP-01: Administrators can inspect reports for every class.
    public function index(Request $request, AttendanceReportService $reportService): View
    {
        $filters = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'semester' => ['nullable', 'in:ganjil,genap'],
        ]);

        $classQuery = AcademicClass::query()->with('course')->orderBy('nama_kelas');

        if (isset($filters['class_id'])) {
            $classQuery->whereKey($filters['class_id']);
        }

        if (isset($filters['semester'])) {
            $classQuery->where('semester', $filters['semester']);
        }

        $reports = $classQuery->get()->map(fn (AcademicClass $academicClass): array => [
            'class' => $academicClass,
            'rows' => $reportService->semesterRows($academicClass),
        ]);

        return view('admin.reports.index', [
            'classes' => AcademicClass::query()->with('course')->orderBy('nama_kelas')->get(),
            'reports' => $reports,
            'filters' => $filters,
        ]);
    }

    public function export(
        Request $request,
        AcademicClass $class,
        string $format,
        AttendanceReportService $reportService,
        SemesterAttendanceExportService $exportService,
    ): BinaryFileResponse {
        $rows = $reportService->semesterRows($class);
        $response = $exportService->download(
            $rows,
            $format,
            'rekap-'.$class->id.'-'.$class->semester.'.'.$format,
        );

        // FR-LP-02: Store export metadata only, never the report contents.
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'report.exported',
            'entity_type' => 'class',
            'entity_id' => $class->id,
            'payload' => [
                'format' => $format,
                'semester' => $class->semester,
                'jumlah_baris' => $rows->count(),
            ],
            'ip_address' => (string) $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => now(),
        ]);

        return $response;
    }
}
