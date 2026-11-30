<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-AD-03
class RoomController extends Controller
{
    public function index(): View
    {
        return view('master-data.rooms.index', [
            'rooms' => Room::query()->orderBy('kode')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('master-data.rooms.form', ['room' => new Room]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $validated['radius_meter'] ??= config('presensi.radius_default');

        Room::create($validated);

        return to_route('admin.master-data.rooms.index')->with('status', 'Ruang berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('master-data.rooms.form', compact('room'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $validated['radius_meter'] ??= config('presensi.radius_default');
        $room->update($validated);

        return to_route('admin.master-data.rooms.index')->with('status', 'Ruang berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        // FR-AD-04
        if ($room->schedules()->whereHas('classSessions')->exists()) {
            return back()->withErrors(['room' => 'Ruang tidak dapat dihapus karena sudah memiliki sesi kelas.']);
        }

        DB::transaction(function () use ($room): void {
            $room->schedules()->delete();
            $room->delete();
        });

        return to_route('admin.master-data.rooms.index')->with('status', 'Ruang berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('rooms', 'kode')->ignore($request->route('room'))],
            'nama' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['nullable', 'integer', 'between:1,500'],
        ]);
    }
}
