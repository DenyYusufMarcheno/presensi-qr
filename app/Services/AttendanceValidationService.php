<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\AttendanceValidationException;
use App\Models\Attendance;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\QrToken;
use App\Models\User;
use Illuminate\Support\Carbon;

class AttendanceValidationService
{
    /**
     * @return array{
     *     session: ClassSession,
     *     token: QrToken,
     *     latitude: float,
     *     longitude: float,
     *     gps_accuracy: float,
     *     distance_m: float,
     *     radius_m: int
     * }
     */
    // FR-PR-04, FR-PR-05, FR-PR-06, KS-02
    public function validate(
        User $student,
        int $sessionId,
        string $plainToken,
        float $latitude,
        float $longitude,
        ?float $gpsAccuracy,
    ): array {
        $session = ClassSession::query()
            ->with(['schedule.room'])
            ->find($sessionId);

        if ($session === null) {
            throw new AttendanceValidationException(
                $sessionId,
                'session_not_found',
                ['student_id' => $student->id],
                'Sesi presensi tidak ditemukan.',
            );
        }

        $context = ['student_id' => $student->id];

        if ($student->role !== UserRole::Mahasiswa || ! ClassEnrollment::query()
            ->where('class_id', $session->schedule->class_id)
            ->where('student_id', $student->id)
            ->exists()) {
            throw new AttendanceValidationException(
                $sessionId,
                'not_enrolled',
                $context,
                'Anda tidak terdaftar pada kelas sesi ini.',
            );
        }

        if ($session->status !== 'open') {
            throw new AttendanceValidationException(
                $sessionId,
                'session_closed',
                $context,
                'Sesi presensi sudah ditutup atau tidak sedang menerima presensi.',
            );
        }

        if (! $session->acceptingAttendance()) {
            throw new AttendanceValidationException(
                $sessionId,
                'after_tolerance',
                $context,
                'Batas toleransi presensi telah berakhir.',
            );
        }

        $tokenHash = hash('sha256', $plainToken);
        $token = QrToken::query()
            ->whereTokenHash($tokenHash)
            ->first();

        if ($token === null) {
            throw new AttendanceValidationException(
                $sessionId,
                'token_unknown',
                $context,
                'Token QR tidak valid.',
            );
        }

        $context['qr_token_id'] = $token->id;

        if ((int) $token->session_id !== $sessionId) {
            throw new AttendanceValidationException(
                $sessionId,
                'token_other_session',
                $context,
                'QR ini bukan untuk sesi yang Anda pilih. Periksa kembali sesi Anda.',
            );
        }

        $expiresAt = Carbon::parse($token->getRawOriginal('expires_at'), 'Asia/Jakarta');

        if ($expiresAt->lessThanOrEqualTo(Carbon::now('Asia/Jakarta'))) {
            throw new AttendanceValidationException(
                $sessionId,
                'token_expired',
                $context,
                'Token QR telah kedaluwarsa',
            );
        }

        $maximumGpsAccuracy = (float) config('presensi.gps_max_accuracy_m');
        $context['gps_accuracy'] = $gpsAccuracy;

        if ($gpsAccuracy === null || $gpsAccuracy > $maximumGpsAccuracy) {
            throw new AttendanceValidationException(
                $sessionId,
                'accuracy_too_low',
                $context,
                "Akurasi lokasi tidak memadai. Pastikan akurasi GPS maksimal {$maximumGpsAccuracy} meter.",
            );
        }

        $room = $session->schedule->room;
        $radiusMeters = (int) $room->radius_meter;
        $distanceMeters = app(HaversineDistanceService::class)->distanceMeters(
            $latitude,
            $longitude,
            (float) $room->latitude,
            (float) $room->longitude,
        );

        $context['distance_m'] = $distanceMeters;
        $context['radius_m'] = $radiusMeters;

        if ($distanceMeters > $radiusMeters) {
            throw new AttendanceValidationException(
                $sessionId,
                'out_of_radius',
                $context,
                "Anda berada di luar radius kelas {$radiusMeters} meter",
            );
        }

        if (Attendance::query()
            ->where('session_id', $sessionId)
            ->where('student_id', $student->id)
            ->where('status', '!=', 'alpha')
            ->exists()) {
            throw new AttendanceValidationException(
                $sessionId,
                'already_recorded',
                $context,
                'Anda sudah melakukan presensi pada sesi ini.',
            );
        }

        return [
            'session' => $session,
            'token' => $token,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'gps_accuracy' => $gpsAccuracy,
            'distance_m' => $distanceMeters,
            'radius_m' => $radiusMeters,
        ];
    }
}
