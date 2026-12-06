<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use Illuminate\View\View;

class ClassSessionController extends Controller
{
    // FR-LG-01, KAU-01
    public function show(ClassSession $classSession): View
    {
        $classSession->load('schedule.academicClass.course');

        return view('admin.sessions.show', [
            'classSession' => $classSession,
        ]);
    }
}
