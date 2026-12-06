@extends('layouts.lecturer')

@section('content')
    <div class="mx-auto max-w-6xl">
        <header class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-900">Panel dosen</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-900">Pengajuan izin dan sakit</h1>
            @if ($classSession)
                <p class="mt-2 text-slate-600">
                    {{ $classSession->schedule->academicClass->course->nama }}
                    · Sesi {{ $classSession->tanggal->format('d/m/Y') }}
                </p>
            @else
                <p class="mt-2 text-slate-600">Pengajuan untuk sesi yang Anda ampu.</p>
            @endif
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

        <div class="space-y-4">
            @forelse ($leaveRequests as $leaveRequest)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">
                                {{ $leaveRequest->student->name }} — {{ ucfirst($leaveRequest->type) }}
                            </h2>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $leaveRequest->session->schedule->academicClass->course->nama }}
                                · Kelas {{ $leaveRequest->session->schedule->academicClass->nama_kelas }}
                                · {{ $leaveRequest->session->tanggal->format('d/m/Y') }}
                            </p>
                            <p class="mt-3 text-slate-700">{{ $leaveRequest->alasan }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-sm font-medium
                            {{ $leaveRequest->status === 'approved' ? 'bg-green-50 text-green-600' : '' }}
                            {{ $leaveRequest->status === 'rejected' ? 'bg-red-50 text-red-600' : '' }}
                            {{ $leaveRequest->status === 'pending' ? 'bg-amber-50 text-amber-600' : '' }}">
                            {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$leaveRequest->status] }}
                        </span>
                    </div>

                    @if ($leaveRequest->bukti_path)
                        <a class="mt-4 inline-block text-sm font-medium text-indigo-700 underline"
                           href="{{ route('dosen.leave-requests.evidence', $leaveRequest) }}">
                            Lihat bukti surat
                        </a>
                    @endif

                    @if ($leaveRequest->status === 'pending')
                        <div class="mt-5 flex flex-wrap items-end gap-3">
                            <form method="POST" action="{{ route('dosen.leave-requests.approve', $leaveRequest) }}">
                                @csrf
                                @method('PATCH')
                                <button class="rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800" type="submit">
                                    Setujui
                                </button>
                            </form>
                            <form class="flex flex-wrap items-end gap-2" method="POST" action="{{ route('dosen.leave-requests.reject', $leaveRequest) }}">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="block text-xs font-medium text-slate-700" for="reason-{{ $leaveRequest->id }}">Alasan penolakan</label>
                                    <input class="mt-1.5 rounded-lg border-slate-300 text-sm" id="reason-{{ $leaveRequest->id }}" name="alasan_penolakan" required>
                                </div>
                                <button class="rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-800" type="submit">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center text-slate-500">
                    Belum ada data pengajuan pada sesi ini.
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $leaveRequests->links() }}</div>
    </div>
@endsection
