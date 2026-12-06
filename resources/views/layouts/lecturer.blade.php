<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Presensi QR</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="min-h-screen md:flex">
            <aside class="w-full bg-indigo-950 text-white md:fixed md:inset-y-0 md:flex md:w-64 md:flex-col">
                <div class="border-b border-white/10 px-6 py-6">
                    <a href="{{ route('dosen.sessions.index') }}" class="text-lg font-semibold">Presensi QR</a>
                    <p class="mt-1 text-sm text-indigo-200">Panel dosen</p>
                </div>
                <nav class="flex-1 space-y-2 px-4 py-6">
                    <a href="{{ route('dosen.sessions.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.sessions.*') || request()->routeIs('dosen.schedules.sessions.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}">
                        Jadwal dan sesi kelas
                    </a>
                    <a href="{{ route('dosen.leave-requests.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.leave-requests.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}">
                        Pengajuan izin
                    </a>
                    <a href="{{ route('dosen.reports.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.reports.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}">
                        Laporan
                    </a>
                </nav>
                <div class="border-t border-white/10 px-6 py-5">
                    <p class="font-medium">{{ auth()->user()->name }}</p>
                    <p class="mt-1 truncate text-sm text-indigo-200">{{ auth()->user()->email }}</p>
                    <form class="mt-4" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-sm text-indigo-100 underline hover:text-white" type="submit">Keluar</button>
                    </form>
                </div>
            </aside>
            <main class="min-w-0 flex-1 px-4 py-8 md:ml-64 md:px-8">
                @yield('content')
            </main>
        </div>
    </body>
</html>
