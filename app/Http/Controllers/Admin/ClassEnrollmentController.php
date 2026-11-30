<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassEnrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-AD-03
class ClassEnrollmentController extends Controller
{
    public function index(): View
    {
        return view('master-data.enrollments.index', [
            'enrollments' => ClassEnrollment::query()->with(['academicClass.course', 'student'])->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('master-data.enrollments.form', $this->formData(new ClassEnrollment));
    }

    public function store(Request $request): RedirectResponse
    {
        ClassEnrollment::create($this->validatedData($request));

        return to_route('admin.master-data.enrollments.index')->with('status', 'Pendaftaran mahasiswa berhasil ditambahkan.');
    }

    public function edit(ClassEnrollment $enrollment): View
    {
        return view('master-data.enrollments.form', $this->formData($enrollment));
    }

    public function update(Request $request, ClassEnrollment $enrollment): RedirectResponse
    {
        $enrollment->update($this->validatedData($request, $enrollment));

        return to_route('admin.master-data.enrollments.index')->with('status', 'Pendaftaran mahasiswa berhasil diperbarui.');
    }

    public function destroy(ClassEnrollment $enrollment): RedirectResponse
    {
        $enrollment->delete();

        return to_route('admin.master-data.enrollments.index')->with('status', 'Pendaftaran mahasiswa berhasil dihapus.');
    }

    private function formData(ClassEnrollment $enrollment): array
    {
        return [
            'enrollment' => $enrollment,
            'classes' => AcademicClass::query()->with('course')->orderBy('tahun_ajaran')->get(),
            'students' => User::query()->where('role', UserRole::Mahasiswa->value)->orderBy('name')->get(),
        ];
    }

    private function validatedData(Request $request, ?ClassEnrollment $enrollment = null): array
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Mahasiswa->value)],
        ]);

        validator($validated, [
            'class_id' => [Rule::unique('class_enrollments', 'class_id')
                ->where('student_id', $validated['student_id'])
                ->ignore($enrollment?->id)],
        ])->validate();

        return $validated;
    }
}
