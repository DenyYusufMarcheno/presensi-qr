<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-AD-03
class AcademicClassController extends Controller
{
    public function index(): View
    {
        return view('master-data.classes.index', [
            'classes' => AcademicClass::query()->with('course')->orderBy('tahun_ajaran')->orderBy('nama_kelas')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('master-data.classes.form', [
            'academicClass' => new AcademicClass,
            'courses' => Course::query()->orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        AcademicClass::create($validated);

        return to_route('admin.master-data.classes.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function edit(AcademicClass $class): View
    {
        return view('master-data.classes.form', [
            'academicClass' => $class,
            'courses' => Course::query()->orderBy('kode')->get(),
        ]);
    }

    public function update(Request $request, AcademicClass $class): RedirectResponse
    {
        $class->update($this->validatedData($request));

        return to_route('admin.master-data.classes.index')->with('status', 'Kelas berhasil diperbarui.');
    }

    public function destroy(AcademicClass $class): RedirectResponse
    {
        // FR-AD-04
        if ($class->schedules()->whereHas('classSessions')->exists()) {
            return back()->withErrors(['class' => 'Kelas tidak dapat dihapus karena sudah memiliki sesi kelas.']);
        }

        DB::transaction(function () use ($class): void {
            $class->enrollments()->delete();
            $class->schedules()->delete();
            $class->delete();
        });

        return to_route('admin.master-data.classes.index')->with('status', 'Kelas berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'nama_kelas' => [
                'required',
                'string',
                'max:10',
                Rule::unique('classes', 'nama_kelas')
                    ->where('course_id', $request->input('course_id'))
                    ->where('tahun_ajaran', $request->input('tahun_ajaran'))
                    ->where('semester', $request->input('semester'))
                    ->ignore($request->route('class')),
            ],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:ganjil,genap'],
        ]);
    }
}
