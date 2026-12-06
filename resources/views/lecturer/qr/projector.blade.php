<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Dynamic QR - Presensi Kelas</title>
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-screen bg-indigo-950 font-sans text-white">
        <main class="mx-auto flex min-h-screen max-w-5xl flex-col items-center justify-center px-6 py-10 text-center">
            <p class="text-sm font-semibold uppercase tracking-[0.25em] text-indigo-200">Presensi QR</p>
            <h1 class="mt-3 text-3xl font-bold md:text-5xl">Dynamic QR</h1>
            <p class="mt-3 text-slate-300">Arahkan kamera ke kode QR yang sedang ditampilkan.</p>

            <div class="my-8 flex min-h-72 w-full max-w-xl items-center justify-center rounded-2xl bg-white p-6 shadow-2xl md:min-h-[30rem]">
                <img id="qr-image" class="hidden h-auto max-h-[26rem] w-full max-w-[26rem]" alt="Kode QR presensi">
                <p id="qr-placeholder" class="text-lg font-semibold text-slate-700">
                    {{ $isActive ? 'Kode QR sedang disiapkan.' : 'Sesi tidak aktif. Kode QR tidak tersedia.' }}
                </p>
            </div>

            <p id="qr-status" class="text-lg font-medium {{ $isActive ? 'text-emerald-300' : 'text-amber-300' }}" role="status">
                {{ $isActive ? 'Menunggu kode QR.' : 'Sesi tidak aktif.' }}
            </p>
            <p id="qr-expiry" class="mt-2 text-sm text-slate-400"></p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <button id="fullscreen-button" class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold hover:bg-indigo-500 focus-visible:ring-white" type="button">
                    Masuk layar penuh
                </button>
                <a class="rounded-lg border border-slate-500 px-5 py-3 font-semibold hover:bg-slate-800" href="{{ $sessionsUrl }}">
                    Kembali ke sesi
                </a>
            </div>
        </main>

        <script>
            const pollUrl = @json($pollUrl);
            const qrImage = document.getElementById('qr-image');
            const qrPlaceholder = document.getElementById('qr-placeholder');
            const qrStatus = document.getElementById('qr-status');
            const qrExpiry = document.getElementById('qr-expiry');
            let expiryTimer;

            function hideQr(message) {
                window.clearTimeout(expiryTimer);
                qrImage.classList.add('hidden');
                qrPlaceholder.classList.remove('hidden');
                qrPlaceholder.textContent = message;
                qrStatus.textContent = message;
                qrExpiry.textContent = '';
            }

            async function refreshQr() {
                try {
                    const response = await fetch(pollUrl, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });

                    if (!response.ok) {
                        hideQr('Kode QR tidak dapat diperbarui.');
                        return;
                    }

                    const data = await response.json();

                    if (!data.active || !data.svg) {
                        hideQr(data.message || 'Sesi tidak aktif. Kode QR tidak tersedia.');
                        return;
                    }

                    if (data.expires_in_ms <= 0) {
                        hideQr('Kode QR telah kedaluwarsa. Menunggu kode baru.');
                        return;
                    }

                    window.clearTimeout(expiryTimer);
                    qrImage.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(data.svg)}`;
                    qrImage.classList.remove('hidden');
                    qrPlaceholder.classList.add('hidden');
                    qrStatus.textContent = 'Kode QR aktif. Silakan pindai sekarang.';
                    qrExpiry.textContent = `Berlaku hingga ${data.expires_at}`;
                    expiryTimer = window.setTimeout(
                        () => hideQr('Kode QR telah kedaluwarsa. Menunggu kode baru.'),
                        data.expires_in_ms,
                    );
                } catch {
                    hideQr('Kode QR tidak dapat diperbarui. Periksa koneksi.');
                }
            }

            document.getElementById('fullscreen-button').addEventListener('click', async () => {
                if (!document.fullscreenElement) {
                    await document.documentElement.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            });

            refreshQr();
            window.setInterval(refreshQr, 5000);
        </script>
    </body>
</html>
