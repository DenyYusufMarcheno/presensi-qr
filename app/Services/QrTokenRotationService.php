<?php

namespace App\Services;

use App\Models\ClassSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QrTokenRotationService
{
    // FR-QR-01, KS-02, KS-03
    public function rotateIfDue(ClassSession $classSession): bool
    {
        $interval = $this->rotationInterval();

        $issuedToken = DB::transaction(function () use ($classSession, $interval): ?array {
            $lockedSession = ClassSession::query()
                ->with('schedule')
                ->lockForUpdate()
                ->findOrFail($classSession->getKey());

            if (! $lockedSession->acceptingAttendance()) {
                return null;
            }

            $now = Carbon::now('Asia/Jakarta');
            $latestToken = $lockedSession->qrTokens()
                ->orderByDesc('issued_at')
                ->first();

            if ($latestToken !== null
                && Carbon::parse($latestToken->getRawOriginal('issued_at'), 'Asia/Jakarta')
                    ->addSeconds($interval)
                    ->greaterThan($now)) {
                return null;
            }

            $plainToken = bin2hex(random_bytes(32));
            $expiresAt = $now->copy()->addSeconds($interval);

            $lockedSession->qrTokens()->create([
                'token_hash' => hash('sha256', $plainToken),
                'issued_at' => $now,
                'expires_at' => $expiresAt,
            ]);

            return [
                'plain_token' => $plainToken,
                'expires_at' => $expiresAt,
            ];
        });

        if ($issuedToken === null) {
            return false;
        }

        Cache::store('file')->put(
            $this->cacheKey($classSession),
            Crypt::encryptString($issuedToken['plain_token']),
            $issuedToken['expires_at'],
        );

        return true;
    }

    public function currentToken(ClassSession $classSession): ?string
    {
        if (! $classSession->acceptingAttendance()) {
            return null;
        }

        $latestToken = $classSession->qrTokens()
            ->where('expires_at', '>', Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'))
            ->orderByDesc('issued_at')
            ->first();

        if ($latestToken === null) {
            return null;
        }

        $encryptedToken = Cache::store('file')->get($this->cacheKey($classSession));

        if (! is_string($encryptedToken)) {
            return null;
        }

        $plainToken = Crypt::decryptString($encryptedToken);

        return hash_equals($latestToken->token_hash, hash('sha256', $plainToken))
            ? $plainToken
            : null;
    }

    public function forgetCachedToken(ClassSession $classSession): void
    {
        Cache::store('file')->forget($this->cacheKey($classSession));
    }

    private function rotationInterval(): int
    {
        $interval = config('presensi.qr_rotation_seconds');
        $validatedInterval = is_numeric($interval)
            && (float) $interval === floor((float) $interval)
                ? (int) $interval
                : false;

        if ($validatedInterval === false || $validatedInterval < 15 || $validatedInterval > 30) {
            throw new InvalidArgumentException('Interval rotasi QR harus bernilai antara 15 dan 30 detik.');
        }

        return $validatedInterval;
    }

    private function cacheKey(ClassSession $classSession): string
    {
        return 'presensi:qr-token:session:'.$classSession->getKey();
    }
}
