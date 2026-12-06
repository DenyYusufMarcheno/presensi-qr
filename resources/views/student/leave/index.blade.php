<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Pengajuan Izin dan Sakit
        </h2>
    </x-slot>

    <main class="mx-auto max-w-4xl space-y-8 px-4 py-6 sm:px-6">
        @if (session('status'))
            <div class="mb-1 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status">
                <span aria-hidden="true">✓</span>
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-1 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">
                <span aria-hidden="true">!</span>
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h1 class="text-2xl font-bold text-slate-900">Ajukan izin atau sakit</h1>
            <p class="mt-2 text-sm text-slate-600">
                Bukti surat wajib untuk pengajuan sakit dan opsional untuk izin. Format PDF, JPG, atau PNG, maksimal 2 MB.
            </p>

            @if ($sessions->isEmpty())
                <p class="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-900" role="status">
                    Saat ini tidak ada sesi terdaftar yang dapat diajukan.
                </p>
            @else
                <form class="mt-6 space-y-5" method="POST" action="{{ route('mahasiswa.izin.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="session_id">Sesi kelas</label>
                        <select class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="session_id" name="session_id" required>
                            <option value="">Pilih sesi</option>
                            @foreach ($sessions as $session)
                                <option value="{{ $session->id }}" @selected(old('session_id') == $session->id)>
                                    {{ $session->schedule->academicClass->course->nama }}
                                    — {{ $session->schedule->academicClass->nama_kelas }}
                                    — {{ $session->tanggal->format('d/m/Y') }}
                                </option>
                            @endforeach
                        </select>
                        @error('session_id')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="type">Jenis pengajuan</label>
                        <select class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="type" name="type" required>
                            <option value="">Pilih jenis</option>
                            <option value="izin" @selected(old('type') === 'izin')>Izin</option>
                            <option value="sakit" @selected(old('type') === 'sakit')>Sakit</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="alasan">Alasan</label>
                        <textarea class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="alasan" name="alasan" rows="4" required>{{ old('alasan') }}</textarea>
                        @error('alasan')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="bukti">Bukti surat</label>
                        <input class="mt-1 block w-full text-sm text-slate-700" id="bukti" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        @error('bukti')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="min-h-12 w-full rounded-lg bg-indigo-900 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-800 sm:w-auto" type="submit">
                        Kirim pengajuan
                    </button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-xl font-bold text-slate-900">Riwayat pengajuan</h2>
            <div class="mt-4 space-y-3">
                @forelse ($leaveRequests as $leaveRequest)
                    <article class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-slate-900">
                                    {{ $leaveRequest->type === 'izin' ? 'Izin' : 'Sakit' }}
                                    — {{ $leaveRequest->session->schedule->academicClass->course->nama }}
                                </h3>
                                <p class="mt-1 text-sm text-slate-600">
                                    Sesi {{ $leaveRequest->session->tanggal->format('d/m/Y') }}
                                    · {{ $leaveRequest->alasan }}
                                </p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-sm font-medium
                                {{ $leaveRequest->status === 'approved' ? 'bg-green-50 text-green-600' : '' }}
                                {{ $leaveRequest->status === 'rejected' ? 'bg-red-50 text-red-600' : '' }}
                                {{ $leaveRequest->status === 'pending' ? 'bg-amber-50 text-amber-600' : '' }}">
                                {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$leaveRequest->status] }}
                            </span>
                        </div>
                        @if ($leaveRequest->bukti_path)
                            <a class="mt-3 inline-block text-sm font-medium text-indigo-700 underline"
                               href="{{ route('mahasiswa.izin.evidence', $leaveRequest) }}">
                                Unduh bukti surat
                            </a>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-600">Belum ada riwayat pengajuan.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $leaveRequests->links() }}</div>
        </section>
    </main>
</x-app-layout>
