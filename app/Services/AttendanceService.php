<?php

namespace App\Services;

use App\Exceptions\AttendanceValidationException;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AttendanceService
{
    public function __construct(
        private readonly AttendanceValidationService $validationService,
        private readonly TelegramNotificationService $telegramNotifications,
    ) {}

    // FR-PR-07, FR-LG-01, KA-01
    public function record(
        User $student,
        int $sessionId,
        string $plainToken,
        float $latitude,
        float $longitude,
        ?float $gpsAccuracy,
        string $ipAddress,
        string $userAgent,
    ): Attendance {
        try {
            return DB::transaction(function () use (
                $student,
                $sessionId,
                $plainToken,
                $latitude,
                $longitude,
                $gpsAccuracy,
                $ipAddress,
                $userAgent,
            ): Attendance {
                ClassSession::query()
                    ->whereKey($sessionId)
                    ->lockForUpdate()
                    ->first();

                $validated = $this->validationService->validate(
                    $student,
                    $sessionId,
                    $plainToken,
                    $latitude,
                    $longitude,
                    $gpsAccuracy,
                );

                DB::table('attendances')->insertOrIgnore([
                    [
                        'session_id' => $sessionId,
                        'student_id' => $student->id,
                        'status' => 'alpha',
                    ],
                ]);

                $attendance = Attendance::query()
                    ->where('session_id', $sessionId)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $checkedAt = Carbon::now('Asia/Jakarta');
                $updatedCount = Attendance::query()
                    ->whereKey($attendance->id)
                    ->where('status', 'alpha')
                    ->update([
                        'qr_token_id' => $validated['token']->id,
                        'status' => 'hadir',
                        'checked_at' => $checkedAt,
                        'latitude' => $validated['latitude'],
                        'longitude' => $validated['longitude'],
                        'gps_accuracy' => $validated['gps_accuracy'],
                        'distance_m' => $validated['distance_m'],
                    ]);

                if ($updatedCount === 0) {
                    throw new AttendanceValidationException(
                        $sessionId,
                        'already_recorded',
                        [
                            'student_id' => $student->id,
                            'qr_token_id' => $validated['token']->id,
                        ],
                        'Anda sudah melakukan presensi pada sesi ini.',
                    );
                }

                $attendance->refresh();

                AuditLog::query()->create([
                    'user_id' => $student->id,
                    'action' => 'attendance.recorded',
                    'entity_type' => 'attendance',
                    'entity_id' => $attendance->id,
                    'payload' => [
                        'student_id' => $student->id,
                        'qr_token_id' => $validated['token']->id,
                        'status' => 'hadir',
                        'checked_at' => $checkedAt->toIso8601String(),
                        'latitude' => $validated['latitude'],
                        'longitude' => $validated['longitude'],
                        'gps_accuracy' => $validated['gps_accuracy'],
                        'distance_m' => $validated['distance_m'],
                    ],
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'created_at' => $checkedAt,
                ]);

                // FROT-02, KA-02
                $this->telegramNotifications->queueAttendanceRecorded($attendance);

                return $attendance;
            });
        } catch (AttendanceValidationException $exception) {
            $this->auditValidationFailure($student, $exception, $ipAddress, $userAgent);

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Attendance transaction failed.', [
                'session_id' => $sessionId,
                'student_id' => $student->id,
                'exception' => $exception::class,
            ]);

            AuditLog::query()->create([
                'user_id' => $student->id,
                'action' => 'attendance.exception',
                'entity_type' => 'class_session',
                'entity_id' => $sessionId,
                'payload' => [
                    'reason' => 'transaction_failed',
                    'student_id' => $student->id,
                ],
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);

            throw $exception;
        }
    }

    private function auditValidationFailure(
        User $student,
        AttendanceValidationException $exception,
        string $ipAddress,
        string $userAgent,
    ): void {
        if ($exception->reason === 'session_not_found') {
            Log::warning('Attendance rejected because the selected session was not found.', [
                'reason' => $exception->reason,
                'session_id' => $exception->sessionId,
                'student_id' => $student->id,
            ]);

            return;
        }

        AuditLog::query()->create([
            'user_id' => $student->id,
            'action' => 'attendance.rejected',
            'entity_type' => 'class_session',
            'entity_id' => $exception->sessionId,
            'payload' => [
                'reason' => $exception->reason,
                ...$exception->context,
            ],
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);
    }
}
