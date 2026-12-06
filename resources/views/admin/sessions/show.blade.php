<x-app-layout>
    {{-- FR-LG-01, KAU-01 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Detail sesi kelas</h2>
    </x-slot>

    @php($academicClass = $classSession->schedule->academicClass)

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ $academicClass->course->nama }} - Kelas {{ $academicClass->nama_kelas }}</h3>
                        <p class="text-sm text-slate-600">Pertemuan {{ $classSession->tanggal->format('d/m/Y') }}</p>
                    </div>
                    <a class="text-sm font-semibold text-indigo-800 underline underline-offset-4 hover:text-indigo-950"
                       href="{{ route('admin.audit.index', ['entity_type' => 'class_session', 'entity_id' => $classSession->id]) }}">
                        Lihat audit sesi ini
                    </a>
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-600">Status</dt><dd class="font-medium">{{ $classSession->status }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Mode</dt><dd class="font-medium">{{ $classSession->mode }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Dosen pengampu</dt><dd class="font-medium">{{ $classSession->schedule->lecturer_id }}</dd></div>
                    <div><dt class="text-sm text-slate-600">ID sesi</dt><dd class="font-medium">{{ $classSession->id }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>
