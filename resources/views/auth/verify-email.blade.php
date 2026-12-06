<x-guest-layout>
    <header class="mb-7 text-center">
        <h1 class="text-2xl font-bold text-slate-900">Verifikasi email</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Klik tautan verifikasi yang kami kirim ke email Anda. Jika belum menerimanya, kirim ulang tautan verifikasi.</p>
    </header>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700" role="status">
            <span aria-hidden="true">✓</span>
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full">Kirim ulang email verifikasi</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="w-full rounded-lg px-4 py-3 text-sm font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-900 focus-visible:ring-indigo-700">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
