<?php

namespace App\Services;

use App\Jobs\SendTelegramNotification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\NotificationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotificationService
{
    // FROT-02
    public function queueAttendanceRecorded(Attendance $attendance): void
    {
        $attendance->loadMissing('session.schedule.academicClass.course');

        $session = $attendance->session;
        $schedule = $session->schedule;
        $academicClass = $schedule->academicClass;
        $course = $academicClass->course;

        $message = implode("\n", [
            'Notifikasi Presensi',
            "Mata Kuliah: {$course->nama}",
            "Kelas: {$academicClass->nama_kelas}",
            'Jam: '.$this->formatScheduleTime($schedule->jam_mulai, $schedule->jam_selesai),
            'Status: Hadir',
        ]);

        $this->dispatchAfterCommit(
            (int) $attendance->student_id,
            (int) $attendance->id,
            'presensi',
            $message,
        );
    }

    // FROT-03
    public function queueLeaveDecision(LeaveRequest $leaveRequest, ?int $attendanceId = null): void
    {
        $leaveRequest->loadMissing('session.schedule.academicClass.course');

        $session = $leaveRequest->session;
        $schedule = $session->schedule;
        $academicClass = $schedule->academicClass;
        $course = $academicClass->course;

        $typeLabel = $leaveRequest->type === 'sakit' ? 'Sakit' : 'Izin';
        $decisionLabel = $leaveRequest->status === 'approved' ? 'Disetujui' : 'Ditolak';

        $message = implode("\n", [
            'Notifikasi Perizinan',
            "Mata Kuliah: {$course->nama}",
            "Kelas: {$academicClass->nama_kelas}",
            'Jam: '.$this->formatScheduleTime($schedule->jam_mulai, $schedule->jam_selesai),
            "Status: {$typeLabel} - {$decisionLabel}",
        ]);

        $this->dispatchAfterCommit(
            (int) $leaveRequest->student_id,
            $attendanceId,
            'izin',
            $message,
        );
    }

    // FROT-04
    public function queueSessionClosedRecap(ClassSession $session): void
    {
        $session->loadMissing('schedule.academicClass.course');

        $schedule = $session->schedule;
        $academicClass = $schedule->academicClass;
        $course = $academicClass->course;

        $counts = Attendance::query()
            ->where('session_id', $session->id)
            ->get(['status'])
            ->countBy('status');

        $hadirCount = (int) $counts->get('hadir', 0);
        $izinCount = (int) $counts->get('izin', 0);
        $sakitCount = (int) $counts->get('sakit', 0);
        $alphaCount = (int) $counts->get('alpha', 0);

        $message = implode("\n", [
            'Rekap Sesi Kelas',
            "Mata Kuliah: {$course->nama}",
            "Kelas: {$academicClass->nama_kelas}",
            'Jam: '.$this->formatScheduleTime($schedule->jam_mulai, $schedule->jam_selesai),
            'Status: Sesi Ditutup',
            "Hadir: {$hadirCount}",
            "Izin: {$izinCount}",
            "Sakit: {$sakitCount}",
            "Alpha: {$alphaCount}",
        ]);

        $this->dispatchAfterCommit(
            (int) $schedule->lecturer_id,
            null,
            'rekap',
            $message,
        );
    }

    private function formatScheduleTime(string $start, string $end): string
    {
        return substr($start, 0, 5).' - '.substr($end, 0, 5);
    }

    private function dispatchAfterCommit(int $userId, ?int $attendanceId, string $jenis, string $message): void
    {
        DB::afterCommit(static function () use ($userId, $attendanceId, $jenis, $message): void {
            try {
                SendTelegramNotification::dispatch($userId, $attendanceId, $jenis, $message);
            } catch (Throwable $exception) {
                Log::error('Failed to enqueue Telegram notification.', [
                    'user_id' => $userId,
                    'attendance_id' => $attendanceId,
                    'jenis' => $jenis,
                    'exception' => $exception::class,
                ]);

                NotificationLog::query()->create([
                    'user_id' => $userId,
                    'attendance_id' => $attendanceId,
                    'jenis' => $jenis,
                    'status' => 'failed',
                    'pesan_error' => TelegramClient::sanitizeError($exception->getMessage()),
                    'created_at' => Carbon::now('Asia/Jakarta'),
                ]);
            }
        });
    }
}
