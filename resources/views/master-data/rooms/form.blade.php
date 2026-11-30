<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $room->exists ? 'Ubah Ruang' : 'Tambah Ruang' }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $room->exists ? route('admin.master-data.rooms.update', $room) : route('admin.master-data.rooms.store') }}">
            @csrf @if ($room->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block">Kode ruang<input class="mt-1 block w-full rounded border-gray-300" name="kode" maxlength="20" required value="{{ old('kode', $room->kode) }}"></label>
                <label class="block">Nama ruang<input class="mt-1 block w-full rounded border-gray-300" name="nama" maxlength="100" required value="{{ old('nama', $room->nama) }}"></label>
                <label class="block">Latitude<input class="mt-1 block w-full rounded border-gray-300" name="latitude" type="number" step="any" min="-90" max="90" required value="{{ old('latitude', $room->latitude) }}"></label>
                <label class="block">Longitude<input class="mt-1 block w-full rounded border-gray-300" name="longitude" type="number" step="any" min="-180" max="180" required value="{{ old('longitude', $room->longitude) }}"></label>
                <label class="block">Radius (meter)<input class="mt-1 block w-full rounded border-gray-300" name="radius_meter" type="number" min="1" max="500" value="{{ old('radius_meter', $room->radius_meter ?? config('presensi.radius_default')) }}"></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.rooms.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
