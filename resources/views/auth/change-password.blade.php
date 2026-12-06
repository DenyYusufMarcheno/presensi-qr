<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Ganti Kata Sandi</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8"><div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="mb-6 text-sm text-slate-600">Untuk melanjutkan, ganti kata sandi sementara Anda.</p>
        @if ($errors->any())<ul class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <form class="space-y-5" method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Kata sandi saat ini<input class="mt-1.5 block w-full" type="password" name="current_password" required autocomplete="current-password"></label>
                <label class="block text-sm font-semibold text-slate-700">Kata sandi baru<input class="mt-1.5 block w-full" type="password" name="password" required autocomplete="new-password"></label>
                <label class="block text-sm font-semibold text-slate-700">Konfirmasi kata sandi baru<input class="mt-1.5 block w-full" type="password" name="password_confirmation" required autocomplete="new-password"></label>
            </div>
            <button class="mt-6 w-full rounded-lg bg-indigo-900 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-800 sm:w-auto" type="submit">Ganti kata sandi</button>
        </form>
    </div></div></div>
</x-app-layout>
