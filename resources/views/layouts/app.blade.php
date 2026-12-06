<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Sistem Kehadiran Mahasiswa</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="min-h-screen">
            @include('layouts.navigation')

            @isset($header)
                <header class="border-b border-slate-200 bg-white {{ auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen ? 'lg:pl-64' : '' }}">
                    <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="pb-24 lg:pb-8 {{ auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen ? 'lg:pl-64' : '' }}">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
