<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Jadwal</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if (session('status'))<p class="mb-4 text-green-700">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <a class="inline-block mb-4 text-indigo-700 underline" href="{{ route('admin.master-data.schedules.create') }}">Tambah jadwal</a>
        <table class="w-full text-left"><thead><tr><th>Kelas</th><th>Dosen</th><th>Ruang</th><th>Hari</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($schedules as $schedule)
                <tr class="border-t"><td class="py-2">{{ $schedule->academicClass->course->kode }}-{{ $schedule->academicClass->nama_kelas }}</td><td>{{ $schedule->lecturer->name }}</td><td>{{ $schedule->room->kode }}</td><td>{{ $schedule->hari }}</td><td>{{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.schedules.edit', $schedule) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.schedules.destroy', $schedule) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="6" class="py-3">Belum ada jadwal.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $schedules->links() }}</div>
    </div></div></div>
</x-app-layout>
