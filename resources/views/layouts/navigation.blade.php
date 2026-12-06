<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Beranda
                    </x-nav-link>

                    @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                        <x-nav-link :href="route('admin.master-data.index')" :active="request()->routeIs('admin.master-data.*')">
                            Data induk
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.rooms.index')" :active="request()->routeIs('admin.master-data.rooms.*')">
                            Ruang
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.classes.index')" :active="request()->routeIs('admin.master-data.classes.*')">
                            Kelas
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.courses.index')" :active="request()->routeIs('admin.master-data.courses.*')">
                            Mata kuliah
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.schedules.index')" :active="request()->routeIs('admin.master-data.schedules.*')">
                            Jadwal
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.enrollments.index')" :active="request()->routeIs('admin.master-data.enrollments.*')">
                            Pendaftaran
                        </x-nav-link>
                        <x-nav-link :href="route('admin.master-data.import.create')" :active="request()->routeIs('admin.master-data.import.*')">
                            Impor
                        </x-nav-link>
                        <x-nav-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">
                            Laporan
                        </x-nav-link>
                        <x-nav-link :href="route('admin.audit.index')" :active="request()->routeIs('admin.audit.*')">
                            Audit
                        </x-nav-link>
                    @elseif (auth()->user()->role === \App\Enums\UserRole::Dosen)
                        <x-nav-link :href="route('dosen.sessions.index')" :active="request()->routeIs('dosen.sessions.*')">
                            Sesi saya
                        </x-nav-link>
                        <x-nav-link :href="route('dosen.leave-requests.index')" :active="request()->routeIs('dosen.leave-requests.*')">
                            Pengajuan izin
                        </x-nav-link>
                        <x-nav-link :href="route('dosen.reports.index')" :active="request()->routeIs('dosen.reports.*')">
                            Laporan
                        </x-nav-link>
                    @elseif (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                        <x-nav-link :href="route('mahasiswa.attendance.index')" :active="request()->routeIs('mahasiswa.attendance.*')">
                            Presensi
                        </x-nav-link>
                        <x-nav-link :href="route('mahasiswa.izin.index')" :active="request()->routeIs('mahasiswa.izin.*')">
                            Izin dan sakit
                        </x-nav-link>
                        <x-nav-link :href="route('mahasiswa.reports.history')" :active="request()->routeIs('mahasiswa.reports.*')">
                            Riwayat presensi
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ auth()->user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:bg-gray-100 transition duration-150 ease-in-out" type="submit">
                                Keluar
                            </button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <span class="sr-only">Buka menu navigasi</span>
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Beranda
            </x-responsive-nav-link>

            @if (auth()->user()->role === \App\Enums\UserRole::Administrator)
                <x-responsive-nav-link :href="route('admin.master-data.index')" :active="request()->routeIs('admin.master-data.*')">
                    Data induk
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.rooms.index')">Ruang</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.classes.index')">Kelas</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.courses.index')">Mata kuliah</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.schedules.index')">Jadwal</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.enrollments.index')">Pendaftaran</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.master-data.import.create')">Impor</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">
                    Laporan
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.audit.index')" :active="request()->routeIs('admin.audit.*')">
                    Audit
                </x-responsive-nav-link>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Dosen)
                <x-responsive-nav-link :href="route('dosen.sessions.index')" :active="request()->routeIs('dosen.sessions.*')">
                    Sesi saya
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('dosen.leave-requests.index')" :active="request()->routeIs('dosen.leave-requests.*')">
                    Pengajuan izin
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('dosen.reports.index')" :active="request()->routeIs('dosen.reports.*')">
                    Laporan
                </x-responsive-nav-link>
            @elseif (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
                <x-responsive-nav-link :href="route('mahasiswa.attendance.index')" :active="request()->routeIs('mahasiswa.attendance.*')">
                    Presensi
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('mahasiswa.izin.index')" :active="request()->routeIs('mahasiswa.izin.*')">
                    Izin dan sakit
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('mahasiswa.reports.history')" :active="request()->routeIs('mahasiswa.reports.*')">
                    Riwayat presensi
                </x-responsive-nav-link>
            @endif
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ auth()->user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil
                </x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:bg-gray-100 transition duration-150 ease-in-out" type="submit">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    @if (auth()->user()->role === \App\Enums\UserRole::Mahasiswa)
        <div class="fixed inset-x-0 bottom-0 z-50 border-t border-gray-200 bg-white sm:hidden">
            <nav class="mx-auto flex max-w-7xl justify-center px-4 py-3" aria-label="Navigasi bawah">
                <a class="flex flex-col items-center text-sm font-semibold {{ request()->routeIs('mahasiswa.attendance.*') ? 'text-indigo-700' : 'text-slate-600' }}"
                   href="{{ route('mahasiswa.attendance.index') }}"
                   aria-current="{{ request()->routeIs('mahasiswa.attendance.*') ? 'page' : 'false' }}">
                    <span>Presensi</span>
                </a>
                <a class="flex flex-col items-center text-sm font-semibold {{ request()->routeIs('mahasiswa.izin.*') ? 'text-indigo-700' : 'text-slate-600' }}"
                   href="{{ route('mahasiswa.izin.index') }}"
                   aria-current="{{ request()->routeIs('mahasiswa.izin.*') ? 'page' : 'false' }}">
                    <span>Izin dan sakit</span>
                </a>
                <a class="flex flex-col items-center text-sm font-semibold {{ request()->routeIs('mahasiswa.reports.*') ? 'text-indigo-700' : 'text-slate-600' }}"
                   href="{{ route('mahasiswa.reports.history') }}"
                   aria-current="{{ request()->routeIs('mahasiswa.reports.*') ? 'page' : 'false' }}">
                    <span>Riwayat</span>
                </a>
            </nav>
        </div>
    @endif
</nav>
