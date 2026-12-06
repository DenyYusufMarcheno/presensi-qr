<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    public function minimumAttendancePct(): float
    {
        return (float) config('presensi.minimum_attendance_pct');
    }

    public function percentage(int $presentCount, int $attendanceCount): float
    {
        // FR-LP-01: Attendance percentages use present rows over all attendance rows and round to one decimal.
        return $attendanceCount === 0
            ? 0.0
            : round(($presentCount / $attendanceCount) * 100, 1);
    }

    public function thresholdStatus(float $percentage): string
    {
        // KL-03: The minimum attendance threshold is read from configuration.
        return $percentage >= $this->minimumAttendancePct()
            ? 'memenuhi'
            : 'belum memenuhi';
    }

    public function sessionSummary(ClassSession $classSession): array
    {
        $attendances = Attendance::query()
            ->with('student:id,name,npm_nidn')
            ->where('session_id', $classSession->id)
            ->orderBy('student_id')
            ->get(['session_id', 'student_id', 'status']);

        $counts = $this->statusCounts($attendances);
        $percentage = $this->percentage($counts['hadir'], $attendances->count());

        return [
            ...$counts,
            'jumlah_mahasiswa' => $attendances->count(),
            'persentase' => $percentage,
            'status_ambang' => $this->thresholdStatus($percentage),
            'mahasiswa' => $attendances->map(fn (Attendance $attendance): array => [
                'npm' => $attendance->student->npm_nidn,
                'nama' => $attendance->student->name,
                'status' => $attendance->status,
            ]),
        ];
    }

    public function semesterRows(AcademicClass $academicClass): Collection
    {
        $sessionIds = ClassSession::query()
            ->whereHas('schedule', fn ($query) => $query->where('class_id', $academicClass->id))
            ->pluck('id');

        $attendancesByStudent = Attendance::query()
            ->whereIn('session_id', $sessionIds)
            ->get(['student_id', 'status'])
            ->groupBy('student_id');

        return $academicClass->enrollments()
            ->with('student:id,name,npm_nidn')
            ->orderBy('student_id')
            ->get()
            ->map(function (ClassEnrollment $enrollment) use ($attendancesByStudent, $sessionIds): array {
                $attendances = $attendancesByStudent->get($enrollment->student_id, collect());
                $counts = $this->statusCounts($attendances);
                $percentage = $this->percentage($counts['hadir'], $attendances->count());

                return [
                    'npm' => $enrollment->student->npm_nidn,
                    'nama' => $enrollment->student->name,
                    'jumlah_pertemuan' => $sessionIds->count(),
                    ...$counts,
                    'persentase' => $percentage,
                    'status_ambang' => $this->thresholdStatus($percentage),
                ];
            });
    }

    public function studentHistory(User $student): Collection
    {
        $enrollments = $student->enrollments()
            ->with('academicClass.course')
            ->get();
        $classIds = $enrollments->pluck('class_id');

        $attendancesByClass = Attendance::query()
            ->with('session.schedule')
            ->where('student_id', $student->id)
            ->whereHas('session.schedule', fn ($query) => $query->whereIn('class_id', $classIds))
            ->get(['session_id', 'status'])
            ->sortByDesc(fn (Attendance $attendance): string => $attendance->session->tanggal->format('Y-m-d'))
            ->groupBy(fn (Attendance $attendance): int => $attendance->session->schedule->class_id);

        return $enrollments->map(function (ClassEnrollment $enrollment) use ($attendancesByClass): array {
            $academicClass = $enrollment->academicClass;
            $attendances = $attendancesByClass->get($academicClass->id, collect());
            $counts = $this->statusCounts($attendances);
            $percentage = $this->percentage($counts['hadir'], $attendances->count());

            return [
                'mata_kuliah' => $academicClass->course->nama,
                'nama_kelas' => $academicClass->nama_kelas,
                'tahun_ajaran' => $academicClass->tahun_ajaran,
                'semester' => $academicClass->semester,
                ...$counts,
                'persentase' => $percentage,
                'status_ambang' => $this->thresholdStatus($percentage),
                'riwayat' => $attendances->map(fn (Attendance $attendance): array => [
                    'tanggal' => $attendance->session->tanggal->format('d-m-Y'),
                    'status' => $attendance->status,
                ]),
            ];
        });
    }

    private function statusCounts(Collection $attendances): array
    {
        return [
            'hadir' => $attendances->where('status', 'hadir')->count(),
            'izin' => $attendances->where('status', 'izin')->count(),
            'sakit' => $attendances->where('status', 'sakit')->count(),
            'alpha' => $attendances->where('status', 'alpha')->count(),
        ];
    }
}
