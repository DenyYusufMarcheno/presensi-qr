<x-guest-layout>
    <header class="mb-7 text-center">
        <h1 class="text-2xl font-bold text-slate-900">Konfirmasi kata sandi</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Ini adalah area aman. Konfirmasi kata sandi Anda untuk melanjutkan.</p>
    </header>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1.5 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="mt-6 w-full">Konfirmasi</x-primary-button>
    </form>
</x-guest-layout>
