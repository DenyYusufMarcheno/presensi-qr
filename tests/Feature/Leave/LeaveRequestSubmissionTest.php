<?php

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require_once __DIR__.'/LeaveRequestTestSupport.php';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-01 09:00:00', 'Asia/Jakarta'));
    $this->context = createLeaveRequestContext();
    $this->session = createLeaveRequestSession($this->context['schedule']);
    enrollLeaveRequestStudent($this->context['academicClass'], $this->context['student']);
});

function submitLeaveRequest($test, array $data = [])
{
    return $test->actingAs($test->context['student'])
        ->post(route('mahasiswa.izin.store'), array_merge([
            'session_id' => $test->session->id,
            'type' => 'izin',
            'alasan' => 'Keperluan keluarga',
        ], $data));
}

test('enrolled student can submit a request while the session is open', function () {
    submitLeaveRequest($this)
        ->assertRedirect(route('mahasiswa.izin.index'))
        ->assertSessionHas('status', 'Pengajuan berhasil dikirim.');

    expect(LeaveRequest::query()->where('session_id', $this->session->id)
        ->where('student_id', $this->context['student']->id)
        ->value('status'))->toBe('pending');
});

test('submission is accepted within 24 hours after session closure', function () {
    $this->session->update([
        'status' => 'closed',
        'closed_at' => Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'),
    ]);

    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));

    expect(LeaveRequest::query()->count())->toBe(1);
});

test('submission after 24 hours from closure is rejected with a clear message', function () {
    $this->session->update([
        'status' => 'closed',
        'closed_at' => Carbon::parse('2026-11-29 08:00:00', 'Asia/Jakarta'),
    ]);

    submitLeaveRequest($this)
        ->assertSessionHasErrors([
            'session_id' => 'Batas waktu pengajuan izin atau sakit untuk sesi ini telah berakhir.',
        ]);

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('closed session without closed_at uses scheduled end plus 24 hours', function () {
    $this->session->update(['status' => 'closed', 'closed_at' => null]);
    $this->travelTo(Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));

    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));

    $this->travelTo(Carbon::parse('2026-12-02 10:00:01', 'Asia/Jakarta'));
    submitLeaveRequest($this)->assertSessionHasErrors([
        'session_id' => 'Batas waktu pengajuan izin atau sakit untuk sesi ini telah berakhir.',
    ]);

    expect(LeaveRequest::query()->count())->toBe(1);
});

test('student not enrolled in the session class cannot submit', function () {
    $this->context['student']->enrollments()->delete();

    submitLeaveRequest($this)
        ->assertSessionHasErrors([
            'session_id' => 'Anda tidak terdaftar pada kelas sesi ini.',
        ]);

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('student marked hadir cannot submit and attendance remains unchanged', function () {
    $attendance = Attendance::query()->create([
        'session_id' => $this->session->id,
        'student_id' => $this->context['student']->id,
        'status' => 'hadir',
    ]);

    submitLeaveRequest($this)
        ->assertSessionHasErrors([
            'session_id' => 'Pengajuan ditolak karena status kehadiran Anda sudah hadir.',
        ]);

    expect($attendance->fresh()->status)->toBe('hadir')
        ->and(LeaveRequest::query()->count())->toBe(0);
});

test('only one pending or approved request is allowed and rejected request can be resubmitted', function () {
    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));
    submitLeaveRequest($this)->assertSessionHasErrors('session_id');

    $request = LeaveRequest::query()->firstOrFail();
    $request->update(['status' => 'rejected']);
    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));

    expect(LeaveRequest::query()->count())->toBe(2)
        ->and(LeaveRequest::query()->orderByDesc('id')->value('status'))->toBe('pending');

    $secondRequest = LeaveRequest::query()->orderByDesc('id')->firstOrFail();
    $secondRequest->update(['status' => 'approved']);
    submitLeaveRequest($this)->assertSessionHasErrors('session_id');

    expect(LeaveRequest::query()->count())->toBe(2);
});

test('sick request requires evidence while permission request does not', function () {
    submitLeaveRequest($this, ['type' => 'sakit'])
        ->assertSessionHasErrors([
            'bukti' => 'Bukti surat wajib diunggah untuk pengajuan sakit.',
        ]);

    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));

    expect(LeaveRequest::query()->count())->toBe(1)
        ->and(LeaveRequest::query()->value('bukti_path'))->toBeNull();
});

test('evidence must have an accepted actual MIME type and be no larger than 2 MB', function () {
    Storage::fake('local');
    $fakeMime = UploadedFile::fake()->createWithContent('surat.pdf', 'bukan berkas PDF');

    submitLeaveRequest($this, ['type' => 'sakit', 'bukti' => $fakeMime])
        ->assertSessionHasErrors('bukti');

    $oversizedPdf = UploadedFile::fake()->createWithContent(
        'surat.pdf',
        "%PDF-1.4\n".str_repeat('x', 2 * 1024 * 1024),
    );

    submitLeaveRequest($this, ['type' => 'sakit', 'bukti' => $oversizedPdf])
        ->assertSessionHasErrors([
            'bukti' => 'Ukuran bukti maksimal 2 MB.',
        ]);

    expect(LeaveRequest::query()->count())->toBe(0);
});

test('valid evidence is stored privately with a UUID name and excluded from audit payload', function () {
    Storage::fake('local');
    $contents = "%PDF-1.4\nbukti medis rahasia";
    $evidence = UploadedFile::fake()->createWithContent('nama-asli.png', $contents);

    submitLeaveRequest($this, ['type' => 'sakit', 'bukti' => $evidence])
        ->assertRedirect(route('mahasiswa.izin.index'));

    $leaveRequest = LeaveRequest::query()->firstOrFail();
    $audit = AuditLog::query()->where('entity_type', 'leave_request')->firstOrFail();
    $path = $leaveRequest->bukti_path;
    $fileName = pathinfo($path, PATHINFO_FILENAME);

    Storage::disk('local')->assertExists($path);

    expect($path)->toStartWith('leave-evidence/')
        ->and($fileName)->not->toBe('nama-asli')
        ->and(Str::isUuid($fileName))->toBeTrue()
        ->and(pathinfo($path, PATHINFO_EXTENSION))->toBe('pdf')
        ->and($audit->payload)->toBe(['type' => 'sakit', 'decision' => 'pending'])
        ->and(json_encode($audit->payload))->not->toContain($contents);
});

test('submission audit identifies the leave request without storing evidence contents', function () {
    submitLeaveRequest($this)->assertRedirect(route('mahasiswa.izin.index'));

    $leaveRequest = LeaveRequest::query()->firstOrFail();
    $audit = AuditLog::query()->where('entity_type', 'leave_request')->firstOrFail();

    expect($audit->entity_id)->toBe($leaveRequest->id)
        ->and($audit->payload)->toBe(['type' => 'izin', 'decision' => 'pending']);
});
