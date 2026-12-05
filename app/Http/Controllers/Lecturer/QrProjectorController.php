<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\QrTokenRotationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrProjectorController extends Controller
{
    public function show(Request $request, ClassSession $classSession): View
    {
        $this->ensureSessionOwner($request, $classSession);

        return view('lecturer.qr.projector', [
            'classSession' => $classSession,
            'isActive' => $classSession->acceptingAttendance(),
            'pollUrl' => route('dosen.sessions.qr-token', $classSession),
            'sessionsUrl' => route('dosen.sessions.index'),
        ]);
    }

    // FR-QR-01, FR-QR-03, KS-02, KS-03
    public function token(
        Request $request,
        ClassSession $classSession,
        QrTokenRotationService $rotationService,
    ): JsonResponse {
        $this->ensureSessionOwner($request, $classSession);

        if (! $classSession->acceptingAttendance()) {
            return response()->json([
                'active' => false,
                'token' => null,
                'svg' => null,
                'expires_at' => null,
                'message' => 'Sesi tidak aktif.',
            ])->header('Cache-Control', 'no-store, private');
        }

        $plainToken = $rotationService->currentToken($classSession);

        if ($plainToken === null) {
            return response()->json([
                'active' => true,
                'token' => null,
                'svg' => null,
                'expires_at' => null,
                'message' => 'Kode QR sedang disiapkan.',
            ])->header('Cache-Control', 'no-store, private');
        }

        $token = $classSession->qrTokens()
            ->where('token_hash', hash('sha256', $plainToken))
            ->firstOrFail();
        $expiresAt = Carbon::parse($token->getRawOriginal('expires_at'), 'Asia/Jakarta');
        $expiresInMilliseconds = $expiresAt->valueOf() - Carbon::now('Asia/Jakarta')->valueOf();

        if ($expiresInMilliseconds <= 0) {
            return response()->json([
                'active' => true,
                'token' => null,
                'svg' => null,
                'expires_at' => null,
                'expires_in_ms' => 0,
                'message' => 'Kode QR sedang disiapkan.',
            ])->header('Cache-Control', 'no-store, private');
        }

        return response()->json([
            'active' => true,
            'token' => $plainToken,
            'svg' => (string) QrCode::format('svg')->size(420)->generate($plainToken),
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in_ms' => $expiresInMilliseconds,
            'message' => null,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function ensureSessionOwner(Request $request, ClassSession $classSession): void
    {
        abort_unless(
            (int) $classSession->schedule()->value('lecturer_id') === (int) $request->user()->id,
            403,
            'Akses ditolak',
        );
    }
}
