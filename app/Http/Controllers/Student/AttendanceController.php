<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\AttendanceValidationException;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\AttendanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $enrolledClassIds = $request->user()->enrollments()->select('class_id');
        $sessions = ClassSession::query()
            ->with(['schedule.academicClass.course', 'schedule.room'])
            ->where('status', 'open')
            ->whereHas('schedule', function (Builder $query) use ($enrolledClassIds): void {
                $query->whereIn('class_id', $enrolledClassIds);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('opened_at')
            ->get()
            ->filter(fn (ClassSession $session): bool => $session->acceptingAttendance())
            ->values();

        return view('student.attendance.scan', [
            'sessions' => $sessions,
        ]);
    }

    // FR-PR-01, FR-PR-02, FR-PR-07
    public function store(Request $request, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'integer', 'min:1'],
            'token' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $attendance = $attendanceService->record(
                $request->user(),
                (int) $validated['session_id'],
                $validated['token'],
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
                (string) $request->ip(),
                (string) $request->userAgent(),
            );
        } catch (AttendanceValidationException $exception) {
            $status = $exception->reason === 'session_not_found' ? 404 : 422;

            return response()->json([
                'message' => $exception->getMessage(),
            ], $status);
        }

        $checkedAt = Carbon::parse($attendance->getRawOriginal('checked_at'), 'Asia/Jakarta');

        return response()->json([
            'message' => 'Presensi berhasil dicatat.',
            'checked_at' => $checkedAt->format('H:i'),
        ]);
    }
}
