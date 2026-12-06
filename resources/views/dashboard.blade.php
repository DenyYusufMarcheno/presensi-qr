<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Beranda</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                <section class="bg-white overflow-hidden shadow-sm sm:rounded-lg" aria-labelledby="dashboard-title">
                    <div class="p-6 text-gray-900">
                        <h1 id="dashboard-title" class="text-xl font-semibold">Administrasi data presensi</h1>
                        <p class="mt-2 text-gray-600">Pilih data induk yang ingin dikelola.</p>
                        <nav class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-label="Menu data induk">
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.rooms.index') }}">Ruang</a>
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.classes.index') }}">Kelas</a>
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.courses.index') }}">Mata kuliah</a>
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.schedules.index') }}">Jadwal</a>
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.enrollments.index') }}">Pendaftaran mahasiswa</a>
                            <a class="rounded-md bg-indigo-50 p-4 font-medium text-indigo-800 hover:bg-indigo-100" href="{{ route('admin.master-data.import.create') }}">Impor data</a>
                        </nav>
                    </div>
                </section>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Dosen)
                <section class="bg-white overflow-hidden shadow-sm sm:rounded-lg" aria-labelledby="dashboard-title">
                    <div class="p-6 text-gray-900">
                        <h1 id="dashboard-title" class="text-xl font-semibold">Sesi perkuliahan</h1>
                        <p class="mt-2 text-gray-600">Buka dan kelola sesi untuk jadwal yang Anda ampu.</p>
                        <a class="mt-5 inline-flex rounded-md bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-600" href="{{ route('dosen.sessions.index') }}">
                            Buka sesi saya
                        </a>
                    </div>
                </section>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                <section class="bg-white overflow-hidden shadow-sm sm:rounded-lg" aria-labelledby="dashboard-title">
                    <div class="p-6 text-gray-900">
                        <h1 id="dashboard-title" class="text-xl font-semibold">Presensi perkuliahan</h1>
                        <p class="mt-2 text-gray-600">Lihat sesi yang sedang dibuka dan lakukan presensi.</p>
                        <a class="mt-5 inline-flex rounded-md bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-600" href="{{ route('mahasiswa.attendance.index') }}">
                            Buka presensi
                        </a>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
