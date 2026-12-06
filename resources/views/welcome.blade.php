<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Presensi QR</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
            <section class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-7 text-center shadow-lg sm:p-10" aria-labelledby="welcome-title">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-900 text-lg font-bold text-white" aria-hidden="true">PQ</div>
                <p class="mt-6 text-sm font-semibold uppercase tracking-wider text-indigo-800">Sistem Presensi Mahasiswa</p>
                <h1 id="welcome-title" class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Presensi QR</h1>
                <p class="mx-auto mt-4 max-w-md leading-7 text-slate-600">Kelola kehadiran perkuliahan dengan presensi QR yang praktis dan mudah diakses.</p>

                @if (Route::has('login'))
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
                        <a class="inline-flex min-h-12 items-center justify-center rounded-lg bg-indigo-900 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-800" href="{{ route('login') }}">
                            Masuk
                        </a>
                        @if (Route::has('register'))
                            <a class="inline-flex min-h-12 items-center justify-center rounded-lg border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('register') }}">
                                Buat akun
                            </a>
                        @endif
                    </div>
                @endif
            </section>
        </main>
    </body>
</html>
