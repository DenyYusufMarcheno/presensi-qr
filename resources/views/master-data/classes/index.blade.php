<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">Kelas</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        @if (session('status'))<p class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status"><span aria-hidden="true">✓ </span>{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert"><span aria-hidden="true">! </span>{{ $errors->first() }}</p>@endif
        <a class="mb-5 inline-flex min-h-11 items-center rounded-lg bg-indigo-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" href="{{ route('admin.master-data.classes.create') }}">Tambah kelas</a>
        <table><thead><tr><th>Mata kuliah</th><th>Kelas</th><th>Tahun ajaran</th><th>Semester</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($classes as $class)
                <tr class="border-t"><td class="py-2">{{ $class->course->kode }} — {{ $class->course->nama }}</td><td>{{ $class->nama_kelas }}</td><td>{{ $class->tahun_ajaran }}</td><td>{{ $class->semester }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.classes.edit', $class) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.classes.destroy', $class) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="5" class="py-3 text-slate-500">Belum ada data kelas.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $classes->links() }}</div>
    </div></div></div>
</x-app-layout>
