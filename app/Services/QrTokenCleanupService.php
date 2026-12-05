<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\QrToken;
use Illuminate\Support\Facades\DB;

class QrTokenCleanupService
{
    // FR-QR-01, KS-02, KS-03
    public function cleanup(ClassSession $classSession): int
    {
        $deletedCount = QrToken::query()
            ->where('session_id', $classSession->getKey())
            ->whereNotIn(
                'id',
                DB::table('attendances')
                    ->whereNotNull('qr_token_id')
                    ->select('qr_token_id'),
            )
            ->delete();

        DB::afterCommit(
            fn () => app(QrTokenRotationService::class)->forgetCachedToken($classSession),
        );

        return $deletedCount;
    }
}
