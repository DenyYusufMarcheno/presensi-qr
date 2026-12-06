<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">{{ $course->exists ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah' }}</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @if ($errors->any())<p class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $course->exists ? route('admin.master-data.courses.update', $course) : route('admin.master-data.courses.store') }}">
            @csrf @if ($course->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Kode mata kuliah<input class="mt-1.5 block w-full" name="kode" maxlength="20" required value="{{ old('kode', $course->kode) }}" aria-invalid="{{ $errors->has('kode') ? 'true' : 'false' }}">@error('kode')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Nama mata kuliah<input class="mt-1.5 block w-full" name="nama" maxlength="150" required value="{{ old('nama', $course->nama) }}" aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}">@error('nama')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">SKS<input class="mt-1.5 block w-full" name="sks" type="number" min="1" max="6" required value="{{ old('sks', $course->sks) }}" aria-invalid="{{ $errors->has('sks') ? 'true' : 'false' }}">@error('sks')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row"><button class="min-h-11 rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Simpan</button><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('admin.master-data.courses.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
