<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Services\QrTokenRotationService;
use Illuminate\Console\Command;

class RotateQrTokens extends Command
{
    protected $signature = 'presensi:rotate-qr-tokens';

    protected $description = 'Rotate QR tokens for active class sessions';

    // FR-QR-01, KS-02, KS-03
    public function handle(QrTokenRotationService $rotationService): int
    {
        $rotatedCount = 0;

        ClassSession::query()
            ->where('status', 'open')
            ->with('schedule')
            ->each(function (ClassSession $classSession) use ($rotationService, &$rotatedCount): void {
                if ($rotationService->rotateIfDue($classSession)) {
                    $rotatedCount++;
                }
            });

        $this->info("Rotasi token QR selesai. Token baru dibuat untuk {$rotatedCount} sesi.");

        return self::SUCCESS;
    }
}
