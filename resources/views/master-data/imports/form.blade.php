<x-app-layout>
    <x-slot name="header"><h2 class="text-lg font-semibold text-slate-900">Impor Data Induk</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @if (session('status'))<p class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status"><span aria-hidden="true">✓ </span>{{ session('status') }}</p>@endif
        @if (session('import_errors'))
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4" role="alert">
                <h3 class="font-semibold text-red-800">Baris yang gagal</h3>
                <ul class="mt-2 list-disc ps-6 text-red-800">
                    @foreach (session('import_errors') as $error)
                        <li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($errors->any())<p class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('admin.master-data.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Jenis data<select class="mt-1.5 block w-full" name="jenis" required>@foreach ($types as $value => $label)<option value="{{ $value }}" @selected(old('jenis') === $value)>{{ $label }}</option>@endforeach</select>@error('jenis')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Berkas CSV atau Excel<input class="mt-1.5 block w-full" type="file" name="file" accept=".csv,.xlsx" required>@error('file')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row"><button class="min-h-11 rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Impor</button><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('admin.master-data.index') }}">Kembali</a></div>
        </form>
    </div></div></div>
</x-app-layout>
