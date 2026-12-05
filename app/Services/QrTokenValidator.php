<?php

namespace App\Services;

use App\Models\ClassSession;
use Illuminate\Support\Carbon;

class QrTokenValidator
{
    /**
     * @return array{status: 'valid'|'expired'|'unknown', message: ?string}
     */
    // FR-QR-02, KS-02, KS-03
    public function validate(ClassSession $classSession, string $plainToken): array
    {
        $token = $classSession->qrTokens()
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if ($token === null) {
            return ['status' => 'unknown', 'message' => null];
        }

        $expiresAt = Carbon::parse($token->getRawOriginal('expires_at'), 'Asia/Jakarta');

        if ($expiresAt->lessThanOrEqualTo(Carbon::now('Asia/Jakarta'))) {
            return ['status' => 'expired', 'message' => 'Token QR telah kedaluwarsa'];
        }

        if (! $classSession->acceptingAttendance()) {
            return ['status' => 'unknown', 'message' => null];
        }

        return ['status' => 'valid', 'message' => null];
    }
}
