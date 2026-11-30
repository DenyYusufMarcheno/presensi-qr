<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $schedule->exists ? 'Ubah Jadwal' : 'Tambah Jadwal' }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $schedule->exists ? route('admin.master-data.schedules.update', $schedule) : route('admin.master-data.schedules.store') }}">
            @csrf @if ($schedule->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block">Kelas<select class="mt-1 block w-full rounded border-gray-300" name="class_id" required><option value="">Pilih kelas</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(old('class_id', $schedule->class_id) == $class->id)>{{ $class->course->kode }}-{{ $class->nama_kelas }} ({{ $class->tahun_ajaran }} {{ $class->semester }})</option>@endforeach</select></label>
                <label class="block">Dosen<select class="mt-1 block w-full rounded border-gray-300" name="lecturer_id" required><option value="">Pilih dosen</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected(old('lecturer_id', $schedule->lecturer_id) == $lecturer->id)>{{ $lecturer->name }} ({{ $lecturer->npm_nidn }})</option>@endforeach</select></label>
                <label class="block">Ruang<select class="mt-1 block w-full rounded border-gray-300" name="room_id" required><option value="">Pilih ruang</option>@foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id', $schedule->room_id) == $room->id)>{{ $room->kode }} — {{ $room->nama }}</option>@endforeach</select></label>
                <label class="block">Hari<select class="mt-1 block w-full rounded border-gray-300" name="hari" required>@foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)<option value="{{ $day }}" @selected(old('hari', $schedule->hari) === $day)>{{ $day }}</option>@endforeach</select></label>
                <label class="block">Jam mulai<input class="mt-1 block w-full rounded border-gray-300" name="jam_mulai" type="time" required value="{{ old('jam_mulai', $schedule->jam_mulai ? substr($schedule->jam_mulai, 0, 5) : '') }}"></label>
                <label class="block">Jam selesai<input class="mt-1 block w-full rounded border-gray-300" name="jam_selesai" type="time" required value="{{ old('jam_selesai', $schedule->jam_selesai ? substr($schedule->jam_selesai, 0, 5) : '') }}"></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.schedules.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
