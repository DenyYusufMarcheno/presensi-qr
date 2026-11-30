<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Induk</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-4">Kelola Data</h3>
                <p class="mb-4"><a class="text-indigo-700 underline" href="{{ route('admin.master-data.import.create') }}">Impor data</a></p>
                <ul class="list-disc ps-6 space-y-2">
                    <li><a class="text-indigo-700 underline" href="{{ route('admin.master-data.courses.index') }}">Mata kuliah</a></li>
                    <li><a class="text-indigo-700 underline" href="{{ route('admin.master-data.classes.index') }}">Kelas</a></li>
                    <li><a class="text-indigo-700 underline" href="{{ route('admin.master-data.rooms.index') }}">Ruang</a></li>
                    <li><a class="text-indigo-700 underline" href="{{ route('admin.master-data.schedules.index') }}">Jadwal</a></li>
                    <li><a class="text-indigo-700 underline" href="{{ route('admin.master-data.enrollments.index') }}">Pendaftaran mahasiswa</a></li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
