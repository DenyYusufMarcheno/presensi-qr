<x-app-layout>
    {{-- FR-LG-01, KAU-01 --}}
    <x-slot name="header">
        <h2 class="text-lg font-semibold leading-tight text-slate-900">Audit</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @if (filled($filters['entity_type'] ?? null) && filled($filters['entity_id'] ?? null))
                    <p class="mb-4 text-sm text-slate-600">
                        Menampilkan audit untuk {{ $filters['entity_type'] }} #{{ $filters['entity_id'] }}.
                    </p>
                @endif
                <form method="GET" action="{{ route('admin.audit.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @if (filled($filters['entity_type'] ?? null))
                        <input name="entity_type" type="hidden" value="{{ $filters['entity_type'] }}">
                    @endif
                    @if (filled($filters['entity_id'] ?? null))
                        <input name="entity_id" type="hidden" value="{{ $filters['entity_id'] }}">
                    @endif
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="action">Jenis aksi</label>
                        <select class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="action" name="action">
                            <option value="">Semua aksi</option>
                            @foreach ($actions as $action)
                                <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="date_from">Dari tanggal</label>
                        <input class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="date_to">Sampai tanggal</label>
                        <input class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="user_id">Pengguna</label>
                        <select class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" id="user_id" name="user_id">
                            <option value="">Semua pengguna</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>
                                    {{ $user->name }} (ID {{ $user->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-3">
                        <button class="rounded-md bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-600" type="submit">Filter</button>
                        <a class="text-indigo-700 underline" href="{{ route('admin.audit.index') }}">Reset</a>
                    </div>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="px-3 py-2">Waktu (WIB)</th>
                                <th class="px-3 py-2">Aksi</th>
                                <th class="px-3 py-2">Objek</th>
                                <th class="px-3 py-2">User ID</th>
                                <th class="px-3 py-2">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($auditLogs as $auditLog)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2">
                                        {{ \Illuminate\Support\Carbon::parse($auditLog->getRawOriginal('created_at'), 'Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="px-3 py-2">{{ $auditLog->action }}</td>
                                    <td class="px-3 py-2">{{ $auditLog->entity_type }}{{ $auditLog->entity_id ? ' #'.$auditLog->entity_id : '' }}</td>
                                    <td class="px-3 py-2">{{ $auditLog->user_id ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <a class="text-indigo-700 underline" href="{{ route('admin.audit.show', $auditLog) }}">Lihat</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="px-3 py-2 text-slate-500" colspan="5">Belum ada data audit.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $auditLogs->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
