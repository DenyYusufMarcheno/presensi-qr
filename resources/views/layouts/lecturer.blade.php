<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Sesi Kelas - {{ config('app.name', 'Laravel') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900">
        <div class="min-h-screen md:flex">
            <aside class="w-full bg-slate-900 text-white md:fixed md:inset-y-0 md:flex md:w-64 md:flex-col">
                <div class="border-b border-slate-700 px-6 py-6">
                    <a href="{{ route('dosen.sessions.index') }}" class="text-lg font-semibold">Presensi Kelas</a>
                    <p class="mt-1 text-sm text-slate-300">Panel dosen</p>
                </div>
                <nav class="flex-1 space-y-2 px-4 py-6">
                    <a href="{{ route('dosen.sessions.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.sessions.*') || request()->routeIs('dosen.schedules.sessions.*') ? 'bg-slate-700 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Jadwal dan sesi kelas
                    </a>
                    <a href="{{ route('dosen.leave-requests.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.leave-requests.*') ? 'bg-slate-700 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Pengajuan izin
                    </a>
                    <a href="{{ route('dosen.reports.index') }}"
                       class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.reports.*') ? 'bg-slate-700 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Laporan
                    </a>
                </nav>
                <div class="border-t border-slate-700 px-6 py-5">
                    <p class="font-medium">{{ auth()->user()->name }}</p>
                    <p class="mt-1 truncate text-sm text-slate-300">{{ auth()->user()->email }}</p>
                    <form class="mt-4" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-sm text-slate-300 underline hover:text-white" type="submit">Keluar</button>
                    </form>
                </div>
            </aside>
            <main class="min-w-0 flex-1 px-4 py-8 md:ml-64 md:px-8">
                @yield('content')
            </main>
        </div>
    </body>
</html>
