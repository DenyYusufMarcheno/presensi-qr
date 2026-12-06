<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\OpenClassSessionRequest;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Schedule;
use App\Services\QrTokenCleanupService;
use App\Services\TelegramNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClassSessionController extends Controller
{
    public function index(): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tomorrow = Carbon::parse($today, 'Asia/Jakarta')->addDay()->toDateString();

        return view('lecturer.sessions.index', [
            'schedules' => Schedule::query()
                ->where('lecturer_id', auth()->id())
                ->with([
                    'academicClass.course',
                    'room',
                    'classSessions' => fn ($query) => $query
                        ->where('tanggal', '>=', $today)
                        ->where('tanggal', '<', $tomorrow),
                ])
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->paginate(15),
            'today' => $today,
        ]);
    }

    // FR-DS-01, FR-DS-02, FR-DS-03
    public function store(OpenClassSessionRequest $request, Schedule $schedule): RedirectResponse
    {
        abort_unless((int) $schedule->lecturer_id === (int) $request->user()->id, 403, 'Akses ditolak');

        $now = Carbon::now('Asia/Jakarta');
        $weekdayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        if ($schedule->hari !== $weekdayNames[$now->dayOfWeekIso]) {
            return back()->withErrors([
                'schedule' => 'Sesi hanya dapat dibuka pada hari yang sesuai dengan jadwal.',
            ]);
        }

        $openingTime = Carbon::parse($now->toDateString().' '.$schedule->jam_mulai, 'Asia/Jakarta')
            ->subMinutes((int) config('presensi.opening_grace_minutes'));
        $closingTime = Carbon::parse($now->toDateString().' '.$schedule->jam_selesai, 'Asia/Jakarta');

        if ($now->lessThan($openingTime) || $now->greaterThan($closingTime)) {
            $graceMinutes = config('presensi.opening_grace_minutes');

            return back()->withErrors([
                'schedule' => "Sesi hanya dapat dibuka mulai {$graceMinutes} menit sebelum jadwal hingga jam selesai.",
            ]);
        }

        $session = DB::transaction(function () use ($schedule, $request, $now): ?ClassSession {
            $lockedSchedule = Schedule::query()
                ->whereKey($schedule->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $existingSession = $lockedSchedule->classSessions()
                ->where('tanggal', '>=', $now->toDateString())
                ->where('tanggal', '<', $now->copy()->addDay()->toDateString())
                ->first();

            if ($existingSession !== null) {
                $this->initializeAttendances($existingSession, $request, $now);

                return null;
            }

            $session = $lockedSchedule->classSessions()->create([
                'opened_by' => $request->user()->id,
                'tanggal' => $now->toDateString(),
                'mode' => $request->validated('mode'),
                'toleransi_menit' => $request->validated('toleransi_menit'),
                'status' => 'open',
                'opened_at' => $now,
            ]);

            $this->initializeAttendances($session, $request, $now);

            return $session;
        });

        if ($session === null) {
            return to_route('dosen.sessions.index')->with(
                'status',
                'Sesi hari ini sudah tersedia. Silakan lanjutkan sesi yang ditampilkan.',
            );
        }

        return to_route('dosen.sessions.index')->with('status', 'Sesi kelas berhasil dibuka.');
    }

    // FR-DS-03
    private function initializeAttendances(
        ClassSession $session,
        OpenClassSessionRequest $request,
        Carbon $openedAt,
    ): void {
        if (AuditLog::query()
            ->where('action', 'attendance.initialized')
            ->where('entity_type', 'class_session')
            ->where('entity_id', $session->id)
            ->exists()) {
            return;
        }

        $studentIds = ClassEnrollment::query()
            ->where('class_id', $session->schedule->class_id)
            ->pluck('student_id');
        $attendanceRows = $studentIds->map(fn (int $studentId): array => [
            'session_id' => $session->id,
            'student_id' => $studentId,
            'status' => 'alpha',
        ])->all();

        $createdCount = $attendanceRows === []
            ? 0
            : DB::table('attendances')->insertOrIgnore($attendanceRows);
        $alphaCount = DB::table('attendances')
            ->where('session_id', $session->id)
            ->where('status', 'alpha')
            ->count();

        if ($alphaCount !== $studentIds->count()) {
            throw new \RuntimeException('Jumlah baris Alpha tidak sesuai dengan jumlah mahasiswa terdaftar.');
        }

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'attendance.initialized',
            'entity_type' => 'class_session',
            'entity_id' => $session->id,
            'payload' => ['created_count' => $createdCount],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $openedAt,
        ]);
    }

    // FR-QR-01, KS-02, KS-03, FROT-04
    public function close(
        ClassSession $classSession,
        QrTokenCleanupService $cleanupService,
        TelegramNotificationService $telegramNotifications,
    ): RedirectResponse {
        abort_unless(
            (int) $classSession->schedule()->value('lecturer_id') === (int) auth()->id(),
            403,
            'Akses ditolak',
        );

        $closed = DB::transaction(function () use ($classSession, $cleanupService, $telegramNotifications): bool {
            $lockedSession = ClassSession::query()
                ->whereKey($classSession->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSession->status !== 'open') {
                return false;
            }

            $lockedSession->update([
                'status' => 'closed',
                'closed_at' => Carbon::now('Asia/Jakarta'),
            ]);

            $cleanupService->cleanup($lockedSession);

            // FROT-04, KA-02
            $telegramNotifications->queueSessionClosedRecap($lockedSession);

            return true;
        });

        if (! $closed) {
            return back()->withErrors(['session' => 'Sesi sudah ditutup.']);
        }

        return to_route('dosen.sessions.index')->with('status', 'Sesi kelas berhasil ditutup.');
    }
}
