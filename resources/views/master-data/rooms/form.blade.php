<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">{{ $room->exists ? 'Ubah Ruang' : 'Tambah Ruang' }}</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @if ($errors->any())<p class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $room->exists ? route('admin.master-data.rooms.update', $room) : route('admin.master-data.rooms.store') }}">
            @csrf @if ($room->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Kode ruang<input class="mt-1.5 block w-full" name="kode" maxlength="20" required value="{{ old('kode', $room->kode) }}" aria-invalid="{{ $errors->has('kode') ? 'true' : 'false' }}">@error('kode')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Nama ruang<input class="mt-1.5 block w-full" name="nama" maxlength="100" required value="{{ old('nama', $room->nama) }}" aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}">@error('nama')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Latitude<input class="mt-1.5 block w-full" name="latitude" type="number" step="any" min="-90" max="90" required value="{{ old('latitude', $room->latitude) }}" aria-invalid="{{ $errors->has('latitude') ? 'true' : 'false' }}">@error('latitude')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Longitude<input class="mt-1.5 block w-full" name="longitude" type="number" step="any" min="-180" max="180" required value="{{ old('longitude', $room->longitude) }}" aria-invalid="{{ $errors->has('longitude') ? 'true' : 'false' }}">@error('longitude')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Radius (meter)<input class="mt-1.5 block w-full" name="radius_meter" type="number" min="1" max="500" value="{{ old('radius_meter', $room->radius_meter ?? config('presensi.radius_default')) }}" aria-invalid="{{ $errors->has('radius_meter') ? 'true' : 'false' }}">@error('radius_meter')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row"><button class="min-h-11 rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Simpan</button><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('admin.master-data.rooms.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
