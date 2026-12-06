@extends('layouts.lecturer')

@section('content')
    <div class="mx-auto max-w-6xl">
        <header class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-900">Panel dosen</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">Jadwal dan sesi kelas</h1>
            <p class="mt-2 text-slate-600">Kelola sesi pada jadwal yang Anda ampu. Tanggal hari ini: {{ $today }}.</p>
        </header>

        @if (session('status'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status">
                <span aria-hidden="true">✓</span>
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">
                <span aria-hidden="true">!</span>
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
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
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
                            <div class="min-w-64 rounded-xl border border-slate-200 {{ $todaySession->status === 'open' ? 'bg-green-50' : 'bg-slate-50' }} p-4">
                                <p class="font-semibold {{ $todaySession->status === 'open' ? 'text-green-600' : 'text-slate-700' }}">
                                    Sesi {{ $todaySession->status === 'open' ? 'terbuka' : 'ditutup' }}
                                </p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Mode {{ ucfirst($todaySession->mode) }} · Toleransi {{ $todaySession->toleransi_menit }} menit
                                </p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Dibuka pukul {{ $todaySession->opened_at }}
                                </p>
                                @if ($todaySession->status === 'open')
                                    <a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-indigo-900 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800"
                                       href="{{ route('dosen.sessions.projector', $todaySession) }}">
                                        Proyektor
                                    </a>
                                    <form class="mt-4" method="POST" action="{{ route('dosen.sessions.close', $todaySession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800" type="submit">
                                            Tutup sesi
                                        </button>
                                    </form>
                                @elseif ($todaySession->status === 'closed')
                                    <p class="mt-3 text-sm text-slate-500">Sesi hari ini tidak dapat dibuka kembali.</p>
                                @endif
                                <a class="mt-4 inline-flex items-center rounded-lg border border-indigo-300 px-4 py-2.5 text-sm font-semibold text-indigo-900 hover:bg-indigo-50"
                                   href="{{ route('dosen.sessions.leave-requests', $todaySession) }}">
                                    Lihat pengajuan izin
                                </a>
                            </div>
                        @else
                            <form class="grid w-full gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 lg:max-w-xl lg:grid-cols-3"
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
                                    <button class="min-h-11 w-full rounded-lg bg-indigo-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">
                                        Buka sesi
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center text-slate-500">
                    Belum ada data jadwal yang Anda ampu.
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $schedules->links() }}</div>
    </div>
@endsection
