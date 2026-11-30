<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $course->exists ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah' }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $course->exists ? route('admin.master-data.courses.update', $course) : route('admin.master-data.courses.store') }}">
            @csrf @if ($course->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block">Kode mata kuliah<input class="mt-1 block w-full rounded border-gray-300" name="kode" maxlength="20" required value="{{ old('kode', $course->kode) }}"></label>
                <label class="block">Nama mata kuliah<input class="mt-1 block w-full rounded border-gray-300" name="nama" maxlength="150" required value="{{ old('nama', $course->nama) }}"></label>
                <label class="block">SKS<input class="mt-1 block w-full rounded border-gray-300" name="sks" type="number" min="1" max="6" required value="{{ old('sks', $course->sks) }}"></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.courses.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
