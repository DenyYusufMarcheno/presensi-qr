<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Kelas</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if (session('status'))<p class="mb-4 text-green-700">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <a class="inline-block mb-4 text-indigo-700 underline" href="{{ route('admin.master-data.classes.create') }}">Tambah kelas</a>
        <table class="w-full text-left"><thead><tr><th>Mata kuliah</th><th>Kelas</th><th>Tahun ajaran</th><th>Semester</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($classes as $class)
                <tr class="border-t"><td class="py-2">{{ $class->course->kode }} — {{ $class->course->nama }}</td><td>{{ $class->nama_kelas }}</td><td>{{ $class->tahun_ajaran }}</td><td>{{ $class->semester }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.classes.edit', $class) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.classes.destroy', $class) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="5" class="py-3">Belum ada kelas.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $classes->links() }}</div>
    </div></div></div>
</x-app-layout>
