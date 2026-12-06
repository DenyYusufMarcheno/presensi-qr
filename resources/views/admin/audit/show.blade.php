<x-app-layout>
    {{-- FR-LG-01 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Detail audit #{{ $auditLog->id }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-semibold">Informasi entri</h3>
                    <a class="text-indigo-700 underline" href="{{ route('admin.audit.index') }}">Kembali ke daftar audit</a>
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-600">Waktu (WIB)</dt><dd class="font-medium">{{ \Illuminate\Support\Carbon::parse($auditLog->getRawOriginal('created_at'), 'Asia/Jakarta')->format('d/m/Y H:i:s') }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Aksi</dt><dd class="font-medium">{{ $auditLog->action }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Pengguna</dt><dd class="font-medium">{{ $auditLog->user_id ?? '—' }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Objek</dt><dd class="font-medium">{{ $auditLog->entity_type }}{{ $auditLog->entity_id ? ' #'.$auditLog->entity_id : '' }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Alamat IP</dt><dd class="font-medium">{{ $auditLog->ip_address }}</dd></div>
                    <div><dt class="text-sm text-slate-600">User-Agent</dt><dd class="break-words font-medium">{{ $auditLog->user_agent }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h3 class="mb-3 text-lg font-semibold">Payload</h3>
                <pre class="overflow-x-auto rounded-md bg-slate-50 p-4 text-sm">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            </section>
        </div>
    </div>
</x-app-layout>
