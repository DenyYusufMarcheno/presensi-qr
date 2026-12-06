<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;

require_once __DIR__.'/LeaveRequestTestSupport.php';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 11:00:00', 'Asia/Jakarta'));
    $this->context = createLeaveRequestContext();
    $this->session = createLeaveRequestSession($this->context['schedule']);
    $this->leaveRequest = createPendingLeaveRequest($this->session, $this->context['student']);
});

test('student sees their own leave request status and enrolled sessions', function () {
    enrollLeaveRequestStudent($this->context['academicClass'], $this->context['student']);

    $this->actingAs($this->context['student'])
        ->get(route('mahasiswa.izin.index'))
        ->assertOk()
        ->assertSeeText('Riwayat pengajuan')
        ->assertSeeText('Menunggu')
        ->assertSeeText('Mata Kuliah Fase 6');
});

test('lecturer sees requests for their own sessions', function () {
    $this->actingAs($this->context['lecturer'])
        ->get(route('dosen.sessions.leave-requests', $this->session))
        ->assertOk()
        ->assertSeeText($this->context['student']->name)
        ->assertSeeText('Menunggu');
});

test('another lecturer cannot view requests for a session they do not teach', function () {
    $otherLecturer = User::factory()->create(['role' => UserRole::Dosen]);

    $this->actingAs($otherLecturer)
        ->get(route('dosen.sessions.leave-requests', $this->session))
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});
