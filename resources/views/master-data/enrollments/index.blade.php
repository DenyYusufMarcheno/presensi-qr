<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Pendaftaran Mahasiswa</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if (session('status'))<p class="mb-4 text-green-700">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <a class="inline-block mb-4 text-indigo-700 underline" href="{{ route('admin.master-data.enrollments.create') }}">Tambah pendaftaran</a>
        <table class="w-full text-left"><thead><tr><th>Kelas</th><th>Mahasiswa</th><th>NPM</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($enrollments as $enrollment)
                <tr class="border-t"><td class="py-2">{{ $enrollment->academicClass->course->kode }}-{{ $enrollment->academicClass->nama_kelas }} ({{ $enrollment->academicClass->tahun_ajaran }})</td><td>{{ $enrollment->student->name }}</td><td>{{ $enrollment->student->npm_nidn }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.enrollments.edit', $enrollment) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.enrollments.destroy', $enrollment) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="4" class="py-3">Belum ada pendaftaran.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $enrollments->links() }}</div>
    </div></div></div>
</x-app-layout>
