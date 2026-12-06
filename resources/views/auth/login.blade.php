<x-guest-layout>
    <header class="mb-7 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
        <p class="mt-2 text-sm text-slate-500">Gunakan akun Presensi QR untuk melanjutkan.</p>
    </header>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1.5 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4 flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" name="remember">
                <span class="ms-2 text-sm text-slate-600">Ingat saya</span>
            </label>
            @if (Route::has('password.request'))
                <a class="rounded-md text-sm font-medium text-indigo-800 underline underline-offset-4 hover:text-indigo-950 focus-visible:ring-indigo-700" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <x-primary-button class="mt-6 w-full">Masuk</x-primary-button>
    </form>
</x-guest-layout>
