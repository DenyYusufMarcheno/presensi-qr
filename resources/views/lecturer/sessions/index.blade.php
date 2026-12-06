@extends('layouts.lecturer')

@section('content')
    <div class="mx-auto max-w-6xl">
        <header class="mb-8">
            <p class="text-sm font-medium uppercase tracking-wide text-indigo-700">Panel dosen</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">Jadwal dan sesi kelas</h1>
            <p class="mt-2 text-slate-600">Kelola sesi pada jadwal yang Anda ampu. Tanggal hari ini: {{ $today }}.</p>
        </header>

        @if (session('status'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="space-y-5">
            @forelse ($schedules as $schedule)
                @php($todaySession = $schedule->classSessions->first())
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                        <div>
                            <h2 class="text-xl font-semibold text-slate-900">
                                {{ $schedule->academicClass->course->kode }} — {{ $schedule->academicClass->course->nama }}
                            </h2>
                            <p class="mt-1 text-slate-600">
                                Kelas {{ $schedule->academicClass->nama_kelas }} · Ruang {{ $schedule->room->kode }}
                            </p>
                            <p class="mt-2 text-sm text-slate-500">
                                {{ $schedule->hari }}, {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }}
                            </p>
                        </div>

                        @if ($todaySession)
                            <div class="min-w-64 rounded-lg {{ $todaySession->status === 'open' ? 'bg-emerald-50' : 'bg-slate-100' }} p-4">
                                <p class="font-semibold {{ $todaySession->status === 'open' ? 'text-emerald-800' : 'text-slate-700' }}">
                                    Sesi {{ $todaySession->status === 'open' ? 'terbuka' : 'ditutup' }}
                                </p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Mode {{ ucfirst($todaySession->mode) }} · Toleransi {{ $todaySession->toleransi_menit }} menit
                                </p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Dibuka pukul {{ $todaySession->opened_at }}
                                </p>
                                @if ($todaySession->status === 'open')
                                    <a class="mt-4 inline-flex rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-600"
                                       href="{{ route('dosen.sessions.projector', $todaySession) }}">
                                        Proyektor
                                    </a>
                                    <form class="mt-4" method="POST" action="{{ route('dosen.sessions.close', $todaySession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" type="submit">
                                            Tutup sesi
                                        </button>
                                    </form>
                                @elseif ($todaySession->status === 'closed')
                                    <p class="mt-3 text-sm text-slate-500">Sesi hari ini tidak dapat dibuka kembali.</p>
                                @endif
                                <a class="mt-4 inline-flex rounded-md border border-indigo-700 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50"
                                   href="{{ route('dosen.sessions.leave-requests', $todaySession) }}">
                                    Lihat pengajuan izin
                                </a>
                            </div>
                        @else
                            <form class="grid w-full gap-4 rounded-lg bg-slate-50 p-4 lg:max-w-xl lg:grid-cols-3"
                                  method="POST"
                                  action="{{ route('dosen.schedules.sessions.store', $schedule) }}">
                                @csrf
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="mode-{{ $schedule->id }}">Mode sesi</label>
                                    <select class="w-full rounded-md border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            id="mode-{{ $schedule->id }}" name="mode" required>
                                        <option value="luring">Luring</option>
                                        <option value="daring">Daring</option>
                                        <option value="asinkron">Asinkron</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="tolerance-{{ $schedule->id }}">Toleransi (menit)</label>
                                    <input class="w-full rounded-md border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                           id="tolerance-{{ $schedule->id }}"
                                           name="toleransi_menit"
                                           type="number"
                                           min="{{ config('presensi.minimum_tolerance_minutes') }}"
                                           max="{{ config('presensi.maximum_tolerance_minutes') }}"
                                           value="{{ old('toleransi_menit', config('presensi.default_tolerance_minutes')) }}"
                                           required>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Rentang {{ config('presensi.minimum_tolerance_minutes') }} sampai {{ config('presensi.maximum_tolerance_minutes') }} menit.
                                    </p>
                                </div>
                                <div class="flex items-end">
                                    <button class="w-full rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-600" type="submit">
                                        Buka sesi
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white px-6 py-10 text-center text-slate-600">
                    Belum ada jadwal yang Anda ampu.
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $schedules->links() }}</div>
    </div>
@endsection
