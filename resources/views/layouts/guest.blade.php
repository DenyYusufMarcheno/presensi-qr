<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Presensi QR</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
            <a class="mb-6" href="/">
                <x-application-logo />
            </a>
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white px-6 py-8 shadow-lg sm:px-9">
                {{ $slot }}
            </div>
            <p class="mt-6 text-center text-xs text-slate-500">Sistem Presensi Mahasiswa</p>
        </main>
    </body>
</html>
