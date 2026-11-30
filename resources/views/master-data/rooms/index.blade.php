<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Ruang</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if (session('status'))<p class="mb-4 text-green-700">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <a class="inline-block mb-4 text-indigo-700 underline" href="{{ route('admin.master-data.rooms.create') }}">Tambah ruang</a>
        <table class="w-full text-left"><thead><tr><th>Kode</th><th>Nama</th><th>Latitude</th><th>Longitude</th><th>Radius (m)</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($rooms as $room)
                <tr class="border-t"><td class="py-2">{{ $room->kode }}</td><td>{{ $room->nama }}</td><td>{{ $room->latitude }}</td><td>{{ $room->longitude }}</td><td>{{ $room->radius_meter }}</td><td class="space-x-3">
                    <a class="text-indigo-700 underline" href="{{ route('admin.master-data.rooms.edit', $room) }}">Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.master-data.rooms.destroy', $room) }}">@csrf @method('DELETE')<button class="text-red-700 underline" type="submit">Hapus</button></form>
                </td></tr>
            @empty<tr><td colspan="6" class="py-3">Belum ada ruang.</td></tr>@endforelse
        </tbody></table>
        <div class="mt-4">{{ $rooms->links() }}</div>
    </div></div></div>
</x-app-layout>
