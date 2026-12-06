<x-app-layout>
    {{-- FR-LP-03, KL-03 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Riwayat Presensi Saya</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @forelse ($reports as $report)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4">
                        <h3 class="text-lg font-semibold text-slate-900">{{ $report['mata_kuliah'] }} - Kelas {{ $report['nama_kelas'] }}</h3>
                        <p class="text-sm text-slate-600">
                            {{ $report['tahun_ajaran'] }} · Semester {{ ucfirst($report['semester']) }}
                        </p>
                    </div>
                    <dl class="mb-5 grid gap-3 sm:grid-cols-3">
                        <div><dt class="text-sm text-slate-600">Persentase kehadiran</dt><dd class="font-semibold">{{ number_format($report['persentase'], 1) }}%</dd></div>
                        <div><dt class="text-sm text-slate-600">Status ambang</dt><dd class="font-semibold">{{ $report['status_ambang'] }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Hadir / Izin / Sakit / Alpha</dt><dd class="font-semibold">{{ $report['hadir'] }} / {{ $report['izin'] }} / {{ $report['sakit'] }} / {{ $report['alpha'] }}</dd></div>
                    </dl>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left">
                                    <th class="px-3 py-2">Tanggal</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($report['riwayat'] as $attendance)
                                    <tr>
                                        <td class="px-3 py-2">{{ $attendance['tanggal'] }}</td>
                                        <td class="px-3 py-2">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                                {{ $attendance['status'] === 'hadir' ? 'bg-green-50 text-green-600' : '' }}
                                                {{ in_array($attendance['status'], ['izin', 'sakit'], true) ? 'bg-amber-50 text-amber-600' : '' }}
                                                {{ $attendance['status'] === 'alpha' ? 'bg-red-50 text-red-600' : '' }}">
                                                {{ ucfirst($attendance['status']) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="px-3 py-2 text-slate-600" colspan="2">Belum ada riwayat presensi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @empty
                <p class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-600 shadow-sm">Anda belum terdaftar pada kelas mana pun.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
