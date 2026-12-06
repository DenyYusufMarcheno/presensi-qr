<x-app-layout>
    {{-- FR-LP-01, FR-LP-02 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Rincian Laporan Presensi</h2>
    </x-slot>

    @php($academicClass = $classSession->schedule->academicClass)

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ $academicClass->course->nama }} - Kelas {{ $academicClass->nama_kelas }}</h3>
                        <p class="text-sm text-slate-600">Pertemuan {{ $classSession->tanggal->format('d-m-Y') }}</p>
                    </div>
                    <a class="text-indigo-700 underline" href="{{ route('dosen.reports.index') }}">Kembali ke daftar laporan</a>
                </div>

                <dl class="grid gap-3 sm:grid-cols-3">
                    <div><dt class="text-sm text-slate-600">Jumlah presensi</dt><dd class="font-semibold">{{ $summary['jumlah_mahasiswa'] }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Persentase hadir</dt><dd class="font-semibold">{{ number_format($summary['persentase'], 1) }}%</dd></div>
                    <div><dt class="text-sm text-slate-600">Status ambang</dt><dd class="font-semibold">{{ $summary['status_ambang'] }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <h3 class="mb-4 text-lg font-semibold">Presensi per mahasiswa pada pertemuan ini</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="px-3 py-2">NPM</th>
                                <th class="px-3 py-2">Nama</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($summary['mahasiswa'] as $student)
                                <tr>
                                    <td class="px-3 py-2">{{ $student['npm'] }}</td>
                                    <td class="px-3 py-2">{{ $student['nama'] }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $student['status'] === 'hadir' ? 'bg-green-50 text-green-600' : '' }}
                                            {{ in_array($student['status'], ['izin', 'sakit'], true) ? 'bg-amber-50 text-amber-600' : '' }}
                                            {{ $student['status'] === 'alpha' ? 'bg-red-50 text-red-600' : '' }}">
                                            {{ ucfirst($student['status']) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="px-3 py-2 text-slate-500" colspan="3">Belum ada data presensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-semibold">Rekap semester per mahasiswa</h3>
                    <div class="flex gap-3">
                        <a class="text-indigo-700 underline" href="{{ route('dosen.reports.classes.export', [$academicClass, 'xlsx']) }}">Ekspor XLSX</a>
                        <a class="text-indigo-700 underline" href="{{ route('dosen.reports.classes.export', [$academicClass, 'csv']) }}">Ekspor CSV</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="px-3 py-2">NPM</th>
                                <th class="px-3 py-2">Nama</th>
                                <th class="px-3 py-2">Pertemuan</th>
                                <th class="px-3 py-2">Hadir</th>
                                <th class="px-3 py-2">Izin</th>
                                <th class="px-3 py-2">Sakit</th>
                                <th class="px-3 py-2">Alpha</th>
                                <th class="px-3 py-2">Persentase</th>
                                <th class="px-3 py-2">Status ambang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($semesterRows as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ $row['npm'] }}</td>
                                    <td class="px-3 py-2">{{ $row['nama'] }}</td>
                                    <td class="px-3 py-2">{{ $row['jumlah_pertemuan'] }}</td>
                                    <td class="px-3 py-2 font-semibold text-green-600">{{ $row['hadir'] }}</td>
                                    <td class="px-3 py-2 font-semibold text-amber-600">{{ $row['izin'] }}</td>
                                    <td class="px-3 py-2 font-semibold text-amber-600">{{ $row['sakit'] }}</td>
                                    <td class="px-3 py-2 font-semibold text-red-600">{{ $row['alpha'] }}</td>
                                    <td class="px-3 py-2">{{ number_format($row['persentase'], 1) }}%</td>
                                    <td class="px-3 py-2">{{ $row['status_ambang'] }}</td>
                                </tr>
                            @empty
                                <tr><td class="px-3 py-2 text-slate-500" colspan="9">Belum ada data mahasiswa terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
