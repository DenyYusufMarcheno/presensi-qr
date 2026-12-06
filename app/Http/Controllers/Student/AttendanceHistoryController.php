<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\AttendanceReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceHistoryController extends Controller
{
    // FR-LP-03: Build the report from the authenticated student's enrollments only.
    public function index(Request $request, AttendanceReportService $reportService): View
    {
        return view('student.attendance.history', [
            'reports' => $reportService->studentHistory($request->user()),
        ]);
    }
}
