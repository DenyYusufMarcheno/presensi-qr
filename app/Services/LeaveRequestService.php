<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LeaveRequestService
{
    public function __construct(
        private readonly TelegramNotificationService $telegramNotifications,
    ) {}

    // FR-IZ-01, FR-IZ-02
    public function canSubmit(ClassSession $session, ?Carbon $now = null): bool
    {
        if ($session->status === 'open') {
            return true;
        }

        $now ??= Carbon::now('Asia/Jakarta');
        $closedAt = $session->getRawOriginal('closed_at');

        if ($closedAt !== null) {
            $deadline = Carbon::parse($closedAt, 'Asia/Jakarta')->addHours(24);
        } else {
            $scheduledEnd = Carbon::parse(
                $session->tanggal->toDateString().' '.$session->schedule->jam_selesai,
                'Asia/Jakarta',
            );
            $deadline = $scheduledEnd->addHours(24);
        }

        return $now->lessThanOrEqualTo($deadline);
    }

    // FR-IZ-01, FR-IZ-02, FR-LG-01
    public function submit(
        User $student,
        int $sessionId,
        string $type,
        string $reason,
        ?UploadedFile $evidence,
        string $ipAddress,
        string $userAgent,
    ): LeaveRequest {
        $path = $this->storeEvidence($evidence);

        try {
            return DB::transaction(function () use (
                $student,
                $sessionId,
                $type,
                $reason,
                $path,
                $ipAddress,
                $userAgent,
            ): LeaveRequest {
                $session = ClassSession::query()
                    ->whereKey($sessionId)
                    ->lockForUpdate()
                    ->first();

                if ($session === null) {
                    throw ValidationException::withMessages([
                        'session_id' => 'Sesi yang dipilih tidak ditemukan.',
                    ]);
                }

                if (! $this->canSubmit($session)) {
                    throw ValidationException::withMessages([
                        'session_id' => 'Batas waktu pengajuan izin atau sakit untuk sesi ini telah berakhir.',
                    ]);
                }

                $isEnrolled = ClassEnrollment::query()
                    ->where('class_id', $session->schedule->class_id)
                    ->where('student_id', $student->id)
                    ->exists();

                if (! $isEnrolled) {
                    throw ValidationException::withMessages([
                        'session_id' => 'Anda tidak terdaftar pada kelas sesi ini.',
                    ]);
                }

                $attendance = Attendance::query()
                    ->where('session_id', $session->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                if ($attendance?->status === 'hadir') {
                    throw ValidationException::withMessages([
                        'session_id' => 'Pengajuan ditolak karena status kehadiran Anda sudah hadir.',
                    ]);
                }

                $activeRequest = LeaveRequest::query()
                    ->where('session_id', $session->id)
                    ->where('student_id', $student->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->lockForUpdate()
                    ->first();

                if ($activeRequest !== null) {
                    throw ValidationException::withMessages([
                        'session_id' => 'Anda masih memiliki pengajuan izin atau sakit yang aktif untuk sesi ini.',
                    ]);
                }

                $leaveRequest = LeaveRequest::query()->create([
                    'session_id' => $session->id,
                    'student_id' => $student->id,
                    'type' => $type,
                    'alasan' => $reason,
                    'bukti_path' => $path,
                    'status' => 'pending',
                ]);

                AuditLog::query()->create([
                    'user_id' => $student->id,
                    'action' => 'leave_request.submitted',
                    'entity_type' => 'leave_request',
                    'entity_id' => $leaveRequest->id,
                    'payload' => [
                        'type' => $type,
                        'decision' => 'pending',
                    ],
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'created_at' => Carbon::now('Asia/Jakarta'),
                ]);

                return $leaveRequest;
            });
        } catch (\Throwable $exception) {
            if ($path !== null && ! Storage::disk('local')->delete($path)) {
                Log::error('Failed to remove evidence after a rejected leave request transaction.', [
                    'path' => $path,
                    'exception' => $exception::class,
                ]);
            }

            throw $exception;
        }
    }

    // FR-IZ-03, FR-IZ-04, FR-LG-01
    public function decide(
        User $lecturer,
        LeaveRequest $leaveRequest,
        bool $approve,
        ?string $rejectionReason,
        string $ipAddress,
        string $userAgent,
    ): LeaveRequest {
        return DB::transaction(function () use (
            $lecturer,
            $leaveRequest,
            $approve,
            $rejectionReason,
            $ipAddress,
            $userAgent,
        ): LeaveRequest {
            $session = ClassSession::query()
                ->whereKey($leaveRequest->session_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRequest = LeaveRequest::query()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $session->schedule()->value('lecturer_id') !== (int) $lecturer->id) {
                abort(403, 'Akses ditolak');
            }

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'leave_request' => 'Pengajuan ini sudah diputuskan.',
                ]);
            }

            if ($approve) {
                $attendanceId = $this->approveAttendance($session, $lockedRequest);
            } else {
                $attendanceId = Attendance::query()
                    ->where('session_id', $session->id)
                    ->where('student_id', $lockedRequest->student_id)
                    ->value('id');
            }

            $decision = $approve ? 'approved' : 'rejected';
            $decidedAt = Carbon::now('Asia/Jakarta');

            $lockedRequest->update([
                'decided_by' => $lecturer->id,
                'decided_at' => $decidedAt,
                'status' => $decision,
            ]);

            $payload = [
                'type' => $lockedRequest->type,
                'decision' => $decision,
            ];

            if (! $approve) {
                $payload['rejection_reason'] = $rejectionReason;
            }

            AuditLog::query()->create([
                'user_id' => $lecturer->id,
                'action' => 'leave_request.'.$decision,
                'entity_type' => 'leave_request',
                'entity_id' => $lockedRequest->id,
                'payload' => $payload,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'created_at' => $decidedAt,
            ]);

            $decidedRequest = $lockedRequest->refresh();

            // FROT-03, KA-02
            $this->telegramNotifications->queueLeaveDecision(
                $decidedRequest,
                $attendanceId !== null ? (int) $attendanceId : null,
            );

            return $decidedRequest;
        });
    }

    private function approveAttendance(ClassSession $session, LeaveRequest $leaveRequest): int
    {
        $attendance = Attendance::query()
            ->where('session_id', $session->id)
            ->where('student_id', $leaveRequest->student_id)
            ->lockForUpdate()
            ->first();

        if ($attendance === null) {
            $createdAttendance = Attendance::query()->create([
                'session_id' => $session->id,
                'student_id' => $leaveRequest->student_id,
                'status' => $leaveRequest->type,
                'checked_at' => null,
            ]);

            return (int) $createdAttendance->id;
        }

        if ($attendance->status === 'hadir') {
            throw ValidationException::withMessages([
                'leave_request' => 'Status kehadiran sudah hadir dan tidak dapat diubah menjadi izin atau sakit.',
            ]);
        }

        if ($attendance->status !== 'alpha') {
            throw ValidationException::withMessages([
                'leave_request' => 'Status kehadiran sudah berubah dan tidak dapat diperbarui.',
            ]);
        }

        Attendance::query()
            ->whereKey($attendance->id)
            ->where('status', 'alpha')
            ->update([
                'status' => $leaveRequest->type,
                'checked_at' => null,
            ]);

        return (int) $attendance->id;
    }

    private function storeEvidence(?UploadedFile $evidence): ?string
    {
        if ($evidence === null) {
            return null;
        }

        $extensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($evidence->getRealPath());
        $extension = $extensions[$mimeType] ?? null;

        if ($extension === null) {
            throw ValidationException::withMessages([
                'bukti' => 'Bukti harus berformat PDF, JPG, atau PNG.',
            ]);
        }

        $path = Storage::disk('local')->putFileAs(
            'leave-evidence',
            $evidence,
            Str::uuid().'.'.$extension,
        );

        if ($path === false) {
            throw new RuntimeException('Bukti pengajuan gagal disimpan.');
        }

        return $path;
    }
}
