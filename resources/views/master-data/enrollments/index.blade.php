<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">Pendaftaran Mahasiswa</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        @if (session('status'))<p class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status"><span aria-hidden="true">✓ </span>{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert"><span aria-hidden="true">! </span>{{ $errors->first() }}</p>@endif
        <a class="mb-5 inline-flex min-h-11 items-center rounded-lg bg-indigo-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" href="{{ route('admin.master-data.enrollments.create') }}">Tambah pendaftaran</a>
        <table><thead><tr><th>Kelas</th><th>Mahasiswa</th><th>NPM</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($enrollments as $enrollment)
                <tr class="border-t"><td class="py-2">{{ $enrollment->academicClass->course->kode }}-{{ $enrollment->academicClass->nama_kelas }} ({{ $enrollment->academicClass->tahun_ajaran }})</td><td>{{ $enrollment->student->name }}</td><td>{{ $enrollment->student->npm_nidn }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.enrollments.edit', $enrollment) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.enrollments.destroy', $enrollment) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="4" class="py-3 text-slate-500">Belum ada data pendaftaran.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $enrollments->links() }}</div>
    </div></div></div>
</x-app-layout>
