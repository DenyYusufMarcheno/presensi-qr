<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-AD-03
class CourseController extends Controller
{
    public function index(): View
    {
        return view('master-data.courses.index', [
            'courses' => Course::query()->orderBy('kode')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('master-data.courses.form', ['course' => new Course]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:courses,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'between:1,6'],
        ]);

        Course::create($validated);

        return to_route('admin.master-data.courses.index')->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function edit(Course $course): View
    {
        return view('master-data.courses.form', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:courses,kode,'.$course->id],
            'nama' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'between:1,6'],
        ]);

        $course->update($validated);

        return to_route('admin.master-data.courses.index')->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->classes()->exists()) {
            return back()->withErrors(['course' => 'Mata kuliah masih digunakan oleh kelas.']);
        }

        $course->delete();

        return to_route('admin.master-data.courses.index')->with('status', 'Mata kuliah berhasil dihapus.');
    }
}
