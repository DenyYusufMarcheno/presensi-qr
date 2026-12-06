<x-guest-layout>
    <header class="mb-7 text-center">
        <h1 class="text-2xl font-bold text-slate-900">Lupa kata sandi?</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Masukkan alamat email Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>
    </header>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="mt-6 w-full">Kirim tautan pengaturan ulang</x-primary-button>
    </form>
</x-guest-layout>
