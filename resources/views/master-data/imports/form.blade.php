<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Impor Data Induk</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        @if (session('status'))<p class="mb-4 text-indigo-800">{{ session('status') }}</p>@endif
        @if (session('import_errors'))
            <div class="mb-4 rounded border border-red-300 bg-red-50 p-4" role="alert">
                <h3 class="font-semibold text-red-800">Baris yang gagal</h3>
                <ul class="mt-2 list-disc ps-6 text-red-800">
                    @foreach (session('import_errors') as $error)
                        <li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($errors->any())<p class="mb-4 text-red-700">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('admin.master-data.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-4">
                <label class="block">Jenis data<select class="mt-1 block w-full rounded border-gray-300" name="jenis" required>@foreach ($types as $value => $label)<option value="{{ $value }}" @selected(old('jenis') === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="block">Berkas CSV atau Excel<input class="mt-1 block w-full rounded border-gray-300" type="file" name="file" accept=".csv,.xlsx" required></label>
            </div>
            <div class="mt-6 flex gap-4"><button class="rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Impor</button><a class="py-2 text-indigo-700 underline" href="{{ route('admin.master-data.index') }}">Kembali</a></div>
        </form>
    </div></div></div>
</x-app-layout>
