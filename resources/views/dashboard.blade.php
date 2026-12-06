<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Beranda</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="dashboard-title">
                    <div class="p-6 sm:p-8">
                        <p class="text-sm font-semibold text-indigo-800">Panel administrator</p>
                        <h1 id="dashboard-title" class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Administrasi data presensi</h1>
                        <p class="mt-2 text-slate-600">Pilih data induk yang ingin dikelola.</p>
                        <nav class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-label="Menu data induk">
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.rooms.index') }}">Ruang</a>
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.classes.index') }}">Kelas</a>
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.courses.index') }}">Mata kuliah</a>
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.schedules.index') }}">Jadwal</a>
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.enrollments.index') }}">Pendaftaran mahasiswa</a>
                            <a class="rounded-xl border border-slate-200 p-4 font-semibold text-indigo-900 hover:border-indigo-200 hover:bg-indigo-50" href="{{ route('admin.master-data.import.create') }}">Impor data</a>
                        </nav>
                    </div>
                </section>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Dosen)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="dashboard-title">
                    <div class="p-6 sm:p-8">
                        <p class="text-sm font-semibold text-indigo-800">Panel dosen</p>
                        <h1 id="dashboard-title" class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Sesi perkuliahan</h1>
                        <p class="mt-2 text-slate-600">Buka dan kelola sesi untuk jadwal yang Anda ampu.</p>
                        <a class="mt-5 inline-flex min-h-12 items-center rounded-lg bg-indigo-900 px-5 py-3 font-semibold text-white hover:bg-indigo-800" href="{{ route('dosen.sessions.index') }}">
                            Buka sesi saya
                        </a>
                    </div>
                </section>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="dashboard-title">
                    <div class="p-6 sm:p-8">
                        <p class="text-sm font-semibold text-indigo-800">Panel mahasiswa</p>
                        <h1 id="dashboard-title" class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Presensi perkuliahan</h1>
                        <p class="mt-2 text-slate-600">Lihat sesi yang sedang dibuka dan lakukan presensi.</p>
                        <a class="mt-5 flex min-h-14 w-full items-center justify-center rounded-xl bg-indigo-900 px-5 py-4 text-base font-semibold text-white hover:bg-indigo-800 sm:inline-flex sm:w-auto" href="{{ route('mahasiswa.attendance.index') }}">
                            Buka presensi
                        </a>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
