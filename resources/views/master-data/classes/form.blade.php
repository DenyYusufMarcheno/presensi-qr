<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $academicClass->exists ? 'Ubah Kelas' : 'Tambah Kelas' }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $academicClass->exists ? route('admin.master-data.classes.update', $academicClass) : route('admin.master-data.classes.store') }}">
            @csrf @if ($academicClass->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block">Mata kuliah<select class="mt-1 block w-full rounded border-gray-300" name="course_id" required><option value="">Pilih mata kuliah</option>@foreach ($courses as $course)<option value="{{ $course->id }}" @selected(old('course_id', $academicClass->course_id) == $course->id)>{{ $course->kode }} — {{ $course->nama }}</option>@endforeach</select></label>
                <label class="block">Nama kelas<input class="mt-1 block w-full rounded border-gray-300" name="nama_kelas" maxlength="10" required value="{{ old('nama_kelas', $academicClass->nama_kelas) }}"></label>
                <label class="block">Tahun ajaran<input class="mt-1 block w-full rounded border-gray-300" name="tahun_ajaran" placeholder="2026/2027" required value="{{ old('tahun_ajaran', $academicClass->tahun_ajaran) }}"></label>
                <label class="block">Semester<select class="mt-1 block w-full rounded border-gray-300" name="semester" required><option value="ganjil" @selected(old('semester', $academicClass->semester) === 'ganjil')>Ganjil</option><option value="genap" @selected(old('semester', $academicClass->semester) === 'genap')>Genap</option></select></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.classes.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
