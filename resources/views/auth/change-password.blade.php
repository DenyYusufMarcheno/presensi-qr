<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Ganti Kata Sandi</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <p class="mb-4">Untuk melanjutkan, ganti kata sandi sementara Anda.</p>
        @if ($errors->any())<ul class="mb-4 list-disc ps-6 text-red-700">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <label class="block">Kata sandi saat ini<input class="mt-1 block w-full rounded border-gray-300" type="password" name="current_password" required autocomplete="current-password"></label>
                <label class="block">Kata sandi baru<input class="mt-1 block w-full rounded border-gray-300" type="password" name="password" required autocomplete="new-password"></label>
                <label class="block">Konfirmasi kata sandi baru<input class="mt-1 block w-full rounded border-gray-300" type="password" name="password_confirmation" required autocomplete="new-password"></label>
            </div>
            <button class="mt-6 rounded bg-indigo-700 px-4 py-2 text-white" type="submit">Ganti Kata Sandi</button>
        </form>
    </div></div></div>
</x-app-layout>
