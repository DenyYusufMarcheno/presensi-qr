<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Data Induk</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h3 class="mb-4 text-lg font-semibold text-slate-900">Kelola Data</h3>
                <p class="mb-4"><a class="font-semibold text-indigo-900 underline underline-offset-4" href="{{ route('admin.master-data.import.create') }}">Impor data</a></p>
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
