<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">{{ $enrollment->exists ? 'Ubah Pendaftaran' : 'Tambah Pendaftaran' }}</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @if ($errors->any())<p class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ $enrollment->exists ? route('admin.master-data.enrollments.update', $enrollment) : route('admin.master-data.enrollments.store') }}">
            @csrf @if ($enrollment->exists) @method('PUT') @endif
            <div class="space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Kelas<select class="mt-1.5 block w-full" name="class_id" required aria-invalid="{{ $errors->has('class_id') ? 'true' : 'false' }}"><option value="">Pilih kelas</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(old('class_id', $enrollment->class_id) == $class->id)>{{ $class->course->kode }}-{{ $class->nama_kelas }} ({{ $class->tahun_ajaran }})</option>@endforeach</select>@error('class_id')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Mahasiswa<select class="mt-1.5 block w-full" name="student_id" required aria-invalid="{{ $errors->has('student_id') ? 'true' : 'false' }}"><option value="">Pilih mahasiswa</option>@foreach ($students as $student)<option value="{{ $student->id }}" @selected(old('student_id', $enrollment->student_id) == $student->id)>{{ $student->npm_nidn }} — {{ $student->name }}</option>@endforeach</select>@error('student_id')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row"><button class="min-h-11 rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Simpan</button><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('admin.master-data.enrollments.index') }}">Batal</a></div>
        </form>
    </div></div></div>
</x-app-layout>
