<x-guest-layout>
    <header class="mb-7 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat akun</h1>
        <p class="mt-2 text-sm text-slate-500">Daftarkan akun untuk menggunakan Presensi QR.</p>
    </header>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" class="mt-1.5 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1.5 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi kata sandi" />
            <x-text-input id="password_confirmation" class="mt-1.5 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 space-y-4">
            <x-primary-button class="w-full">Daftar</x-primary-button>
            <p class="text-center text-sm text-slate-600">
                Sudah memiliki akun?
                <a class="font-semibold text-indigo-800 underline underline-offset-4 hover:text-indigo-950" href="{{ route('login') }}">Masuk</a>
            </p>
        </div>
    </form>
</x-guest-layout>
