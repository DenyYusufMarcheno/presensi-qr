<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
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
    public function index(Request $request): View
    {
        return $this->leaveRequestList($request);
    }

    public function sessionIndex(Request $request, ClassSession $classSession): View
    {
        $this->authorizeSession($request, $classSession);

        return $this->leaveRequestList($request, $classSession);
    }

    // FR-IZ-03, FR-IZ-04
    public function approve(
        Request $request,
        LeaveRequest $leaveRequest,
        LeaveRequestService $leaveRequestService,
    ): RedirectResponse {
        $this->authorizeRequest($request, $leaveRequest);

        $leaveRequestService->decide(
            $request->user(),
            $leaveRequest,
            true,
            null,
            (string) $request->ip(),
            (string) $request->userAgent(),
        );

        return to_route('dosen.sessions.leave-requests', $leaveRequest->session_id)
            ->with('status', 'Pengajuan berhasil disetujui.');
    }

    // FR-IZ-03
    public function reject(
        Request $request,
        LeaveRequest $leaveRequest,
        LeaveRequestService $leaveRequestService,
    ): RedirectResponse {
        $this->authorizeRequest($request, $leaveRequest);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $leaveRequestService->decide(
            $request->user(),
            $leaveRequest,
            false,
            $validated['alasan_penolakan'],
            (string) $request->ip(),
            (string) $request->userAgent(),
        );

        return to_route('dosen.sessions.leave-requests', $leaveRequest->session_id)
            ->with('status', 'Pengajuan berhasil ditolak.');
    }

    public function downloadEvidence(Request $request, LeaveRequest $leaveRequest): StreamedResponse
    {
        $this->authorizeRequest($request, $leaveRequest);
        abort_if($leaveRequest->bukti_path === null, 404);

        return Storage::disk('local')->download($leaveRequest->bukti_path);
    }

    private function leaveRequestList(Request $request, ?ClassSession $classSession = null): View
    {
        $query = LeaveRequest::query()
            ->with(['student', 'session.schedule.academicClass.course'])
            ->whereHas('session.schedule', fn ($query) => $query->where('lecturer_id', $request->user()->id));

        if ($classSession !== null) {
            $query->where('session_id', $classSession->id);
        }

        return view('lecturer.leave.index', [
            'leaveRequests' => $query->orderByDesc('id')->paginate(15),
            'classSession' => $classSession,
        ]);
    }

    private function authorizeSession(Request $request, ClassSession $classSession): void
    {
        abort_unless(
            (int) $classSession->schedule()->value('lecturer_id') === (int) $request->user()->id,
            403,
            'Akses ditolak',
        );
    }

    private function authorizeRequest(Request $request, LeaveRequest $leaveRequest): void
    {
        $leaveRequest->loadMissing('session.schedule');

        abort_unless(
            (int) $leaveRequest->session->schedule->lecturer_id === (int) $request->user()->id,
            403,
            'Akses ditolak',
        );
    }
}
