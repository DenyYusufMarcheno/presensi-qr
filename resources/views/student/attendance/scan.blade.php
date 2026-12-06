<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Presensi Mahasiswa
        </h2>
    </x-slot>

    <main
        data-attendance-scanner
        data-store-url="{{ route('mahasiswa.attendance.store') }}"
        class="mx-auto min-h-screen max-w-3xl bg-slate-50 px-4 pb-28 pt-6 sm:px-6"
    >
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Presensi kelas</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Pemindaian QR</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Pilih sesi yang akan diikuti. Setelah QR terbaca, izinkan akses lokasi untuk memvalidasi presensi.
            </p>

            <label for="attendance-session" class="mt-6 block text-sm font-medium text-slate-700">
                Sesi presensi
            </label>
            <select
                id="attendance-session"
                class="mt-2 block w-full rounded-xl border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                @disabled($sessions->isEmpty())
            >
                <option value="">Pilih sesi presensi</option>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}">
                        {{ $session->schedule->academicClass->course->nama }}
                        — {{ $session->schedule->academicClass->nama_kelas }}
                        — {{ $session->tanggal->format('d/m/Y') }}
                    </option>
                @endforeach
            </select>

            @if ($sessions->isEmpty())
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900" role="status">
                    Belum ada sesi kelas terdaftar yang menerima presensi.
                </p>
            @endif

            <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-slate-950 p-2">
                <div id="qr-reader" class="min-h-64 w-full" aria-label="Pemindai kode QR"></div>
            </div>

            <div class="mt-4 flex gap-3">
                <button
                    id="attendance-start"
                    type="button"
                    @disabled($sessions->isEmpty())
                    class="flex-1 rounded-xl bg-indigo-700 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Mulai pemindaian
                </button>
                <button
                    id="attendance-stop"
                    type="button"
                    disabled
                    class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Hentikan
                </button>
            </div>

            <p
                id="attendance-result"
                class="mt-4 rounded-xl bg-slate-100 p-4 text-sm text-slate-800"
                role="status"
                aria-live="polite"
            >
                Pilih sesi, lalu mulai pemindaian.
            </p>
        </section>
    </main>

    <nav class="fixed inset-x-0 bottom-0 z-10 border-t border-slate-200 bg-white px-6 pb-[env(safe-area-inset-bottom)] shadow-lg">
        <div class="mx-auto flex max-w-3xl items-center justify-around py-3">
            <a href="{{ route('mahasiswa.attendance.index') }}" class="flex flex-col items-center text-sm font-semibold text-indigo-700">
                <span aria-hidden="true">⌖</span>
                <span>Presensi</span>
            </a>
            <a href="{{ route('mahasiswa.izin.index') }}" class="flex flex-col items-center text-sm font-medium text-slate-600">
                <span aria-hidden="true">✓</span>
                <span>Izin dan sakit</span>
            </a>
            <a href="{{ route('profile.edit') }}" class="flex flex-col items-center text-sm font-medium text-slate-600">
                <span aria-hidden="true">◉</span>
                <span>Profil</span>
            </a>
        </div>
    </nav>
</x-app-layout>
