<nav x-data="{ open: false }" class="relative">
    @if (auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen)
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-800 bg-indigo-950 text-white lg:flex">
            <a class="border-b border-white/10 px-6 py-6" href="{{ route('dashboard') }}">
                <x-application-logo class="text-white" />
                <span class="mt-2 block text-xs font-medium text-indigo-200">
                    {{ auth()->user()->role === \App\Enums\UserRole::Administrator ? 'Panel administrator' : 'Panel dosen' }}
                </span>
            </a>
            <div class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
                <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('dashboard') }}">Beranda</a>
                @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('admin.master-data.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.master-data.index') }}">Data induk</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.rooms.index') }}">Ruang</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.classes.index') }}">Kelas</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.courses.index') }}">Mata kuliah</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.schedules.index') }}">Jadwal</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.enrollments.index') }}">Pendaftaran</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium text-indigo-100 hover:bg-white/10 hover:text-white" href="{{ route('admin.master-data.import.create') }}">Impor</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('admin.reports.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.reports.index') }}">Laporan</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('admin.audit.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.audit.index') }}">Audit</a>
                @else
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.sessions.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('dosen.sessions.index') }}">Sesi saya</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.leave-requests.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('dosen.leave-requests.index') }}">Pengajuan izin</a>
                    <a class="block rounded-lg px-4 py-3 text-sm font-medium {{ request()->routeIs('dosen.reports.*') ? 'bg-white/15 text-white' : 'text-indigo-100 hover:bg-white/10 hover:text-white' }}" href="{{ route('dosen.reports.index') }}">Laporan</a>
                @endif
            </div>
            <div class="border-t border-white/10 px-5 py-5">
                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                <p class="mt-1 truncate text-xs text-indigo-200">{{ auth()->user()->email }}</p>
                <a class="mt-4 inline-block text-sm font-medium text-indigo-100 underline decoration-white/40 underline-offset-4 hover:text-white" href="{{ route('profile.edit') }}">Profil</a>
                <form class="mt-3" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-sm font-medium text-indigo-100 hover:text-white" type="submit">Keluar</button>
                </form>
            </div>
        </aside>
    @endif

    <div class="sticky top-0 z-30 border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 {{ auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen ? 'lg:pl-64' : '' }}">
            <a class="shrink-0 lg:hidden" href="{{ route('dashboard') }}">
                <x-application-logo />
            </a>
            @if (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                <a class="hidden shrink-0 lg:inline-flex" href="{{ route('dashboard') }}">
                    <x-application-logo />
                </a>
            @endif

            @if (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                <div class="hidden items-center gap-1 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Beranda</x-nav-link>
                    <x-nav-link :href="route('mahasiswa.attendance.index')" :active="request()->routeIs('mahasiswa.attendance.*')">Presensi</x-nav-link>
                    <x-nav-link :href="route('mahasiswa.izin.index')" :active="request()->routeIs('mahasiswa.izin.*')">Izin dan sakit</x-nav-link>
                    <x-nav-link :href="route('mahasiswa.reports.history')" :active="request()->routeIs('mahasiswa.reports.*')">Riwayat presensi</x-nav-link>
                </div>
            @endif

            <div class="ml-auto flex items-center gap-2">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex max-w-44 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:ring-indigo-700">
                            <span class="hidden truncate sm:inline">{{ auth()->user()->name }}</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-900 sm:hidden" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                            <svg class="h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block w-full rounded-md px-4 py-2.5 text-start text-sm font-medium text-slate-700 hover:bg-slate-50" type="submit">Keluar</button>
                        </form>
                    </x-slot>
                </x-dropdown>

                @if (auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen)
                    <button @click="open = ! open" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 focus-visible:ring-indigo-700 lg:hidden" type="button" aria-label="Buka menu navigasi" :aria-expanded="open">
                        <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path :class="{ 'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{ 'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if (auth()->user()->role === \App\Enums\UserRole::Administrator || auth()->user()->role === \App\Enums\UserRole::Dosen)
        <div x-show="open" x-transition class="border-b border-slate-200 bg-white px-4 py-3 shadow-sm lg:hidden">
            <div class="space-y-1">
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Beranda</x-responsive-nav-link>
                @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                    <x-responsive-nav-link :href="route('admin.master-data.index')" :active="request()->routeIs('admin.master-data.*')">Data induk</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.rooms.index')">Ruang</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.classes.index')">Kelas</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.courses.index')">Mata kuliah</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.schedules.index')">Jadwal</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.enrollments.index')">Pendaftaran</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.master-data.import.create')">Impor</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">Laporan</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.audit.index')" :active="request()->routeIs('admin.audit.*')">Audit</x-responsive-nav-link>
                @else
                    <x-responsive-nav-link :href="route('dosen.sessions.index')" :active="request()->routeIs('dosen.sessions.*')">Sesi saya</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('dosen.leave-requests.index')" :active="request()->routeIs('dosen.leave-requests.*')">Pengajuan izin</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('dosen.reports.index')" :active="request()->routeIs('dosen.reports.*')">Laporan</x-responsive-nav-link>
                @endif
                <x-responsive-nav-link :href="route('profile.edit')">Profil</x-responsive-nav-link>
            </div>
        </div>
    @endif

    @if (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
        <div class="fixed inset-x-0 bottom-0 z-50 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,23,42,0.06)] sm:hidden">
            <div class="mx-auto grid max-w-xl grid-cols-4 px-2 py-2" aria-label="Navigasi bawah">
                <a class="flex flex-col items-center gap-1 rounded-lg px-1 py-2 text-[11px] font-semibold {{ request()->routeIs('mahasiswa.attendance.*') ? 'text-indigo-900' : 'text-slate-500' }}" href="{{ route('mahasiswa.attendance.index') }}" aria-current="{{ request()->routeIs('mahasiswa.attendance.*') ? 'page' : 'false' }}">
                    <span aria-hidden="true">⌖</span><span>Presensi</span>
                </a>
                <a class="flex flex-col items-center gap-1 rounded-lg px-1 py-2 text-[11px] font-semibold {{ request()->routeIs('mahasiswa.izin.*') ? 'text-indigo-900' : 'text-slate-500' }}" href="{{ route('mahasiswa.izin.index') }}" aria-current="{{ request()->routeIs('mahasiswa.izin.*') ? 'page' : 'false' }}">
                    <span aria-hidden="true">✓</span><span>Izin/sakit</span>
                </a>
                <a class="flex flex-col items-center gap-1 rounded-lg px-1 py-2 text-[11px] font-semibold {{ request()->routeIs('mahasiswa.reports.*') ? 'text-indigo-900' : 'text-slate-500' }}" href="{{ route('mahasiswa.reports.history') }}" aria-current="{{ request()->routeIs('mahasiswa.reports.*') ? 'page' : 'false' }}">
                    <span aria-hidden="true">◷</span><span>Riwayat</span>
                </a>
                <a class="flex flex-col items-center gap-1 rounded-lg px-1 py-2 text-[11px] font-semibold {{ request()->routeIs('profile.*') ? 'text-indigo-900' : 'text-slate-500' }}" href="{{ route('profile.edit') }}" aria-current="{{ request()->routeIs('profile.*') ? 'page' : 'false' }}">
                    <span aria-hidden="true">◉</span><span>Profil</span>
                </a>
            </div>
        </div>
    @endif
</nav>
