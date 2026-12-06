<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/LeaveRequestTestSupport.php';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 11:00:00', 'Asia/Jakarta'));
    $this->context = createLeaveRequestContext();
    $this->session = createLeaveRequestSession($this->context['schedule']);
    $this->leaveRequest = createPendingLeaveRequest($this->session, $this->context['student'], [
        'type' => 'sakit',
        'bukti_path' => 'leave-evidence/12345678-1234-4234-8234-123456789012.pdf',
    ]);
    Storage::fake('local');
    Storage::disk('local')->put($this->leaveRequest->bukti_path, "%PDF-1.4\nsurat medis");
});

test('student can download their own evidence', function () {
    $this->actingAs($this->context['student'])
        ->get(route('mahasiswa.izin.evidence', $this->leaveRequest))
        ->assertOk();
});

test('student cannot download evidence attached to another students request', function () {
    $anotherStudent = User::factory()->create(['role' => UserRole::Mahasiswa]);

    $this->actingAs($anotherStudent)
        ->get(route('mahasiswa.izin.evidence', $this->leaveRequest))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});

test('lecturer can download evidence for a request from their session', function () {
    $this->actingAs($this->context['lecturer'])
        ->get(route('dosen.leave-requests.evidence', $this->leaveRequest))
        ->assertOk();
});

test('lecturer cannot download evidence for another lecturers session', function () {
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);

    $this->actingAs($otherLecturer)
        ->get(route('dosen.leave-requests.evidence', $this->leaveRequest))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});
