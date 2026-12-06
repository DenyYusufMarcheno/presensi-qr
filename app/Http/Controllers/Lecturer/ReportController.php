<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Services\AttendanceReportService;
use App\Services\SemesterAttendanceExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    // FR-LP-01: Lecturers only see classes and sessions from their assigned schedules.
    public function index(Request $request, AttendanceReportService $reportService): View
    {
        $lecturerId = $request->user()->id;
        $classes = AcademicClass::query()
            ->whereHas('schedules', fn ($query) => $query->where('lecturer_id', $lecturerId))
            ->with([
                'course',
                'schedules' => fn ($query) => $query
                    ->where('lecturer_id', $lecturerId)
                    ->with(['classSessions' => fn ($sessions) => $sessions->orderByDesc('tanggal')]),
            ])
            ->orderBy('nama_kelas')
            ->get()
            ->map(function (AcademicClass $academicClass) use ($reportService): array {
                $meetings = $academicClass->schedules
                    ->flatMap(fn ($schedule) => $schedule->classSessions)
                    ->sortByDesc(fn (ClassSession $session) => $session->tanggal)
                    ->values()
                    ->map(fn (ClassSession $session): array => [
                        'session' => $session,
                        'summary' => $reportService->sessionSummary($session),
                    ]);

                return [
                    'class' => $academicClass,
                    'meetings' => $meetings,
                ];
            });

        return view('lecturer.reports.index', [
            'reports' => $classes,
        ]);
    }

    public function show(
        Request $request,
        ClassSession $classSession,
        AttendanceReportService $reportService,
    ): View {
        abort_unless(
            $classSession->schedule()->where('lecturer_id', $request->user()->id)->exists(),
            403,
            'Akses ditolak',
        );

        $classSession->load('schedule.academicClass.course');
        $academicClass = $classSession->schedule->academicClass;

        return view('lecturer.reports.session', [
            'classSession' => $classSession,
            'summary' => $reportService->sessionSummary($classSession),
            'semesterRows' => $reportService->semesterRows($academicClass),
        ]);
    }

    public function export(
        Request $request,
        AcademicClass $class,
        string $format,
        AttendanceReportService $reportService,
        SemesterAttendanceExportService $exportService,
    ): BinaryFileResponse {
        abort_unless(
            $class->schedules()->where('lecturer_id', $request->user()->id)->exists(),
            403,
            'Akses ditolak',
        );

        $rows = $reportService->semesterRows($class);

        return $this->downloadAndAudit($request, $class, $rows, $format, $exportService);
    }

    private function downloadAndAudit(
        Request $request,
        AcademicClass $class,
        Collection $rows,
        string $format,
        SemesterAttendanceExportService $exportService,
    ): BinaryFileResponse {
        // FR-LP-02: Export on demand without persisting the report to public storage.
        $response = $exportService->download(
            $rows,
            $format,
            'rekap-'.$class->id.'-'.$class->semester.'.'.$format,
        );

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
