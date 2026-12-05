import { Html5Qrcode } from 'html5-qrcode';

const page = document.querySelector('[data-attendance-scanner]');
const sessionSelect = document.getElementById('attendance-session');
const startButton = document.getElementById('attendance-start');
const stopButton = document.getElementById('attendance-stop');
const result = document.getElementById('attendance-result');
const readerId = 'qr-reader';
let scanner;
let scanHandled = false;

function showResult(message, success = false) {
    result.textContent = message;
    result.classList.toggle('bg-emerald-50', success);
    result.classList.toggle('text-emerald-800', success);
    result.classList.toggle('bg-rose-50', !success);
    result.classList.toggle('text-rose-800', !success);
}

function updateButtons() {
    startButton.disabled = !window.isSecureContext
        || !sessionSelect.value
        || Boolean(scanner?.isScanning);
    stopButton.disabled = !scanner?.isScanning;
}

async function stopScanner() {
    if (scanner?.isScanning) {
        await scanner.stop();
    }

    updateButtons();
}

async function submitAttendance(token, coordinates) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    try {
        const response = await fetch(page.dataset.storeUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                session_id: sessionSelect.value,
                token,
                latitude: coordinates.latitude,
                longitude: coordinates.longitude,
                accuracy: Number.isFinite(coordinates.accuracy) ? coordinates.accuracy : null,
            }),
        });
        const payload = await response.json();

        if (!response.ok) {
            showResult(payload.message || 'Presensi gagal divalidasi.');
            scanHandled = false;
            updateButtons();
            return;
        }

        showResult(`${payload.message} Waktu presensi: ${payload.checked_at}.`, true);
    } catch {
        showResult('Presensi gagal dikirim. Periksa koneksi internet, lalu coba kembali.');
        scanHandled = false;
        updateButtons();
    }
}

async function handleScan(decodedText) {
    if (scanHandled) {
        return;
    }

    scanHandled = true;
    showResult('QR terbaca. Meminta izin lokasi...');

    try {
        await stopScanner();
    } catch {
        showResult('Kamera tidak dapat dihentikan. Muat ulang halaman untuk mencoba kembali.');
        return;
    }

    if (!navigator.geolocation) {
        showResult('Perangkat ini tidak mendukung layanan lokasi.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => submitAttendance(decodedText, position.coords),
        () => {
            showResult('Lokasi tidak dapat diakses. Izinkan penggunaan lokasi, lalu coba kembali.');
            scanHandled = false;
            updateButtons();
        },
        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0,
        },
    );
}

async function startScanner() {
    if (!window.isSecureContext) {
        showResult('Kamera dan lokasi hanya bisa dipakai lewat HTTPS');
        updateButtons();
        return;
    }

    if (!sessionSelect.value) {
        showResult('Pilih sesi presensi terlebih dahulu.');
        return;
    }

    scanHandled = false;
    scanner = new Html5Qrcode(readerId);
    showResult('Menyalakan kamera...');

    try {
        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            (decodedText) => handleScan(decodedText),
            () => {},
        );
        updateButtons();
        showResult('Arahkan kamera ke kode QR sesi yang dipilih.');
    } catch {
        showResult('Kamera tidak dapat dibuka. Pastikan izin kamera diberikan dan halaman memakai HTTPS.');
        scanner = undefined;
        updateButtons();
    }
}

sessionSelect.addEventListener('change', () => {
    scanHandled = false;
    updateButtons();
});

startButton.addEventListener('click', startScanner);
stopButton.addEventListener('click', async () => {
    try {
        await stopScanner();
        showResult('Pemindaian dihentikan.');
    } catch {
        showResult('Kamera tidak dapat dihentikan. Muat ulang halaman untuk mencoba kembali.');
    }
});

if (!window.isSecureContext) {
    showResult('Kamera dan lokasi hanya bisa dipakai lewat HTTPS');
}

updateButtons();
