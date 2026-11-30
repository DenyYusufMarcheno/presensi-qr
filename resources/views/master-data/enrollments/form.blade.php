<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $enrollment->exists ? 'Ubah Pendaftaran' : 'Tambah Pendaftaran' }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $enrollment->exists ? route('admin.master-data.enrollments.update', $enrollment) : route('admin.master-data.enrollments.store') }}">
            @csrf @if ($enrollment->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block">Kelas<select class="mt-1 block w-full rounded border-gray-300" name="class_id" required><option value="">Pilih kelas</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(old('class_id', $enrollment->class_id) == $class->id)>{{ $class->course->kode }}-{{ $class->nama_kelas }} ({{ $class->tahun_ajaran }})</option>@endforeach</select></label>
                <label class="block">Mahasiswa<select class="mt-1 block w-full rounded border-gray-300" name="student_id" required><option value="">Pilih mahasiswa</option>@foreach ($students as $student)<option value="{{ $student->id }}" @selected(old('student_id', $enrollment->student_id) == $student->id)>{{ $student->npm_nidn }} — {{ $student->name }}</option>@endforeach</select></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.enrollments.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
