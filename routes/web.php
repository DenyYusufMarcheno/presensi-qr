<?php

use App\Http\Controllers\Admin\AcademicClassController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClassEnrollmentController;
use App\Http\Controllers\Admin\ClassSessionController as AdminClassSessionController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\MasterDataImportController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Lecturer\ClassSessionController;
use App\Http\Controllers\Lecturer\LeaveRequestController as LecturerLeaveRequestController;
use App\Http\Controllers\Lecturer\QrProjectorController;
use App\Http\Controllers\Lecturer\ReportController as LecturerReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AttendanceController;
use App\Http\Controllers\Student\AttendanceHistoryController;
use App\Http\Controllers\Student\LeaveRequestController as StudentLeaveRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:administrator'])
    ->prefix('admin/master-data')
    ->name('admin.master-data.')
    ->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::get('import', [MasterDataImportController::class, 'create'])->name('import.create');
        Route::post('import', [MasterDataImportController::class, 'store'])->name('import.store');
        Route::resource('courses', CourseController::class)->except('show');
        Route::resource('classes', AcademicClassController::class)->except('show');
        Route::resource('rooms', RoomController::class)->except('show');
        Route::resource('schedules', ScheduleController::class)->except('show');
        Route::resource('enrollments', ClassEnrollmentController::class)->except('show');
    });

Route::middleware(['auth', 'role:administrator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('audit/{auditLog}', [AuditLogController::class, 'show'])->name('audit.show');
        Route::get('sesi/{classSession}', [AdminClassSessionController::class, 'show'])
            ->whereNumber('classSession')
            ->name('sessions.show');
        Route::get('laporan', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/kelas/{class}/ekspor/{format}', [AdminReportController::class, 'export'])
            ->whereNumber('class')
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('reports.classes.export');
    });

Route::middleware(['auth', 'role:dosen'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {
        Route::get('sesi', [ClassSessionController::class, 'index'])->name('sessions.index');
        Route::get('izin', [LecturerLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::get('sesi/{classSession}/izin', [LecturerLeaveRequestController::class, 'sessionIndex'])
            ->name('sessions.leave-requests');
        Route::patch('izin/{leaveRequest}/setujui', [LecturerLeaveRequestController::class, 'approve'])
            ->name('leave-requests.approve');
        Route::patch('izin/{leaveRequest}/tolak', [LecturerLeaveRequestController::class, 'reject'])
            ->name('leave-requests.reject');
        Route::get('izin/{leaveRequest}/bukti', [LecturerLeaveRequestController::class, 'downloadEvidence'])
            ->name('leave-requests.evidence');
        Route::post('jadwal/{schedule}/sesi', [ClassSessionController::class, 'store'])->name('schedules.sessions.store');
        Route::patch('sesi/{classSession}/tutup', [ClassSessionController::class, 'close'])->name('sessions.close');
        Route::get('sesi/{classSession}/proyektor', [QrProjectorController::class, 'show'])->name('sessions.projector');
        Route::get('sesi/{classSession}/qr-token', [QrProjectorController::class, 'token'])->name('sessions.qr-token');
        Route::get('laporan', [LecturerReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/kelas/{class}/ekspor/{format}', [LecturerReportController::class, 'export'])
            ->whereNumber('class')
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('reports.classes.export');
        Route::get('laporan/{classSession}', [LecturerReportController::class, 'show'])
            ->whereNumber('classSession')
            ->name('reports.sessions.show');
    });

Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function () {
        Route::get('presensi', [AttendanceController::class, 'index'])
            ->name('attendance.index');
        Route::get('riwayat', [AttendanceHistoryController::class, 'index'])
            ->name('reports.history');
        Route::post('presensi', [AttendanceController::class, 'store'])
            ->middleware('throttle:attendance')
            ->name('attendance.store');
        Route::get('izin', [StudentLeaveRequestController::class, 'index'])->name('izin.index');
        Route::post('izin', [StudentLeaveRequestController::class, 'store'])->name('izin.store');
        Route::get('izin/{leaveRequest}/bukti', [StudentLeaveRequestController::class, 'downloadEvidence'])
            ->name('izin.evidence');
    });

require __DIR__.'/auth.php';
