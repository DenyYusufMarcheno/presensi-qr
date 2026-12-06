<x-app-layout>
    {{-- FR-LP-01, FR-LP-02 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Laporan Presensi</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @forelse ($reports as $report)
                @php($academicClass = $report['class'])
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold">{{ $academicClass->course->nama }} - Kelas {{ $academicClass->nama_kelas }}</h3>
                            <p class="text-sm text-slate-600">
                                {{ $academicClass->tahun_ajaran }} · Semester {{ ucfirst($academicClass->semester) }}
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <a class="text-indigo-700 underline" href="{{ route('dosen.reports.classes.export', [$academicClass, 'xlsx']) }}">Ekspor XLSX</a>
                            <a class="text-indigo-700 underline" href="{{ route('dosen.reports.classes.export', [$academicClass, 'csv']) }}">Ekspor CSV</a>
                        </div>
                    </div>

                    @if ($report['meetings']->isEmpty())
                        <p class="text-sm text-slate-600">Belum ada pertemuan untuk kelas ini.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead>
                                    <tr class="text-left">
                                        <th class="px-3 py-2">Tanggal</th>
                                        <th class="px-3 py-2">Hadir</th>
                                        <th class="px-3 py-2">Izin</th>
                                        <th class="px-3 py-2">Sakit</th>
                                        <th class="px-3 py-2">Alpha</th>
                                        <th class="px-3 py-2">Persentase hadir</th>
                                        <th class="px-3 py-2">Status ambang</th>
                                        <th class="px-3 py-2">Rincian</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($report['meetings'] as $meeting)
                                        <tr>
                                            <td class="px-3 py-2">{{ $meeting['session']->tanggal->format('d-m-Y') }}</td>
                                            <td class="px-3 py-2 font-semibold text-green-600">{{ $meeting['summary']['hadir'] }}</td>
                                            <td class="px-3 py-2 font-semibold text-amber-600">{{ $meeting['summary']['izin'] }}</td>
                                            <td class="px-3 py-2 font-semibold text-amber-600">{{ $meeting['summary']['sakit'] }}</td>
                                            <td class="px-3 py-2 font-semibold text-red-600">{{ $meeting['summary']['alpha'] }}</td>
                                            <td class="px-3 py-2">{{ number_format($meeting['summary']['persentase'], 1) }}%</td>
                                            <td class="px-3 py-2">{{ $meeting['summary']['status_ambang'] }}</td>
                                            <td class="px-3 py-2">
                                                <a class="text-indigo-700 underline" href="{{ route('dosen.reports.sessions.show', $meeting['session']) }}">Lihat</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @empty
                <p class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-600 shadow-sm">Belum ada data kelas yang Anda ampu.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
