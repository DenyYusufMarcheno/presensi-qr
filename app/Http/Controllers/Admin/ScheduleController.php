<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-AD-03
class ScheduleController extends Controller
{
    public function index(): View
    {
        return view('master-data.schedules.index', [
            'schedules' => Schedule::query()->with(['academicClass.course', 'lecturer', 'room'])->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('master-data.schedules.form', $this->formData(new Schedule));
    }

    public function store(Request $request): RedirectResponse
    {
        Schedule::create($this->validatedData($request));

        return to_route('admin.master-data.schedules.index')->with('status', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Schedule $schedule): View
    {
        return view('master-data.schedules.form', $this->formData($schedule));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($this->validatedData($request));

        return to_route('admin.master-data.schedules.index')->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        // FR-AD-04
        if ($schedule->classSessions()->exists()) {
            return back()->withErrors(['schedule' => 'Jadwal tidak dapat dihapus karena sudah memiliki sesi kelas.']);
        }

        $schedule->delete();

        return to_route('admin.master-data.schedules.index')->with('status', 'Jadwal berhasil dihapus.');
    }

    private function formData(Schedule $schedule): array
    {
        return [
            'schedule' => $schedule,
            'classes' => AcademicClass::query()->with('course')->orderBy('tahun_ajaran')->get(),
            'lecturers' => User::query()->where('role', UserRole::Dosen->value)->orderBy('name')->get(),
            'rooms' => Room::query()->orderBy('kode')->get(),
        ];
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'lecturer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Dosen->value)],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ]);

        return $validated;
    }
}
