<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreLeaveRequestRequest;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    public function index(Request $request, LeaveRequestService $leaveRequestService): View
    {
        $student = $request->user();
        $enrolledClassIds = $student->enrollments()->select('class_id');
        $activeSessionIds = $student->leaveRequests()
            ->whereIn('status', ['pending', 'approved'])
            ->select('session_id')
            ->pluck('session_id')
            ->map(fn ($sessionId): int => (int) $sessionId)
            ->all();
        $presentSessionIds = Attendance::query()
            ->where('student_id', $student->id)
            ->where('status', 'hadir')
            ->pluck('session_id')
            ->map(fn ($sessionId): int => (int) $sessionId)
            ->all();

        $sessions = ClassSession::query()
            ->with(['schedule.academicClass.course', 'schedule.room'])
            ->whereHas('schedule', fn ($query) => $query->whereIn('class_id', $enrolledClassIds))
            ->orderByDesc('tanggal')
            ->orderByDesc('opened_at')
            ->get()
            ->filter(fn (ClassSession $session): bool => $leaveRequestService->canSubmit($session))
            ->reject(fn (ClassSession $session): bool => in_array($session->id, $activeSessionIds, true)
                || in_array($session->id, $presentSessionIds, true))
            ->values();

        return view('student.leave.index', [
            'sessions' => $sessions,
            'leaveRequests' => $student->leaveRequests()
                ->with(['session.schedule.academicClass.course', 'decidedBy'])
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    // FR-IZ-01, FR-IZ-02
    public function store(
        StoreLeaveRequestRequest $request,
        LeaveRequestService $leaveRequestService,
    ): RedirectResponse {
        $validated = $request->validated();

        $leaveRequestService->submit(
            $request->user(),
            (int) $validated['session_id'],
            $validated['type'],
            $validated['alasan'],
            $request->file('bukti'),
            (string) $request->ip(),
            (string) $request->userAgent(),
        );

        return to_route('mahasiswa.izin.index')->with('status', 'Pengajuan berhasil dikirim.');
    }

    // FR-IZ-02
    public function downloadEvidence(Request $request, LeaveRequest $leaveRequest): StreamedResponse
    {
        abort_unless((int) $leaveRequest->student_id === (int) $request->user()->id, 403, 'Akses ditolak');
        abort_if($leaveRequest->bukti_path === null, 404);

        return Storage::disk('local')->download($leaveRequest->bukti_path);
    }
}
