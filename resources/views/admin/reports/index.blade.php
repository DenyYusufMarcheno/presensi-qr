<x-app-layout>
    {{-- FR-LP-01, FR-LP-02 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Laporan Presensi</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700" for="class_id">Pilih kelas</label>
                    <select class="w-full rounded-lg border-slate-300 sm:min-w-64" id="class_id" name="class_id">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $academicClass)
                            <option value="{{ $academicClass->id }}" @selected(($filters['class_id'] ?? '') == $academicClass->id)>
                                {{ $academicClass->course->nama }} - {{ $academicClass->nama_kelas }} ({{ $academicClass->tahun_ajaran }} {{ $academicClass->semester }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700" for="semester">Pilih semester</label>
                    <select class="w-full rounded-lg border-slate-300 sm:min-w-48" id="semester" name="semester">
                        <option value="">Semua semester</option>
                        <option value="ganjil" @selected(($filters['semester'] ?? '') === 'ganjil')>Ganjil</option>
                        <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                    </select>
                </div>
                <button class="min-h-11 rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Tampilkan</button>
            </form>

            @forelse ($reports as $report)
                @php($academicClass = $report['class'])
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold">{{ $academicClass->course->nama }} - Kelas {{ $academicClass->nama_kelas }}</h3>
                            <p class="text-sm text-slate-600">{{ $academicClass->tahun_ajaran }} · Semester {{ ucfirst($academicClass->semester) }}</p>
                        </div>
                        <div class="flex gap-3">
                            <a class="text-indigo-700 underline" href="{{ route('admin.reports.classes.export', [$academicClass, 'xlsx']) }}">Ekspor XLSX</a>
                            <a class="text-indigo-700 underline" href="{{ route('admin.reports.classes.export', [$academicClass, 'csv']) }}">Ekspor CSV</a>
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
                                @forelse ($report['rows'] as $row)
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
            @empty
                <p class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-600 shadow-sm">Belum ada data kelas untuk pilihan tersebut.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
