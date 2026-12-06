import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

const DEFAULT_CAMPUS_COORDINATES = [-7.3350359, 112.7883185];
const DEFAULT_RADIUS_METERS = 25;

L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
});

const mapElement = document.querySelector('[data-room-map]');

if (mapElement) {
    const form = mapElement.closest('form');
    const latitudeInput = form.elements.namedItem('latitude');
    const longitudeInput = form.elements.namedItem('longitude');
    const radiusInput = form.elements.namedItem('radius_meter');
    const locationButton = form.querySelector('[data-room-use-location]');
    const messageElement = form.querySelector('[data-room-map-message]');

    const parseCoordinate = (input) => {
        const normalized = input.value.trim().replace(/,/g, '.');

        if (input.value !== normalized) {
            input.value = normalized;
        }

        if (normalized === '') {
            return null;
        }

        const value = Number(normalized);

        return Number.isFinite(value) ? value : null;
    };

    const getRadius = () => {
        const radius = Number(radiusInput.value);

        return Number.isFinite(radius) && radius > 0 ? radius : DEFAULT_RADIUS_METERS;
    };

    const showMessage = (message, isError = false) => {
        messageElement.textContent = message;
        messageElement.classList.toggle('bg-red-50', isError);
        messageElement.classList.toggle('text-red-700', isError);
        messageElement.classList.toggle('bg-slate-50', !isError);
        messageElement.classList.toggle('text-slate-600', !isError);
    };

    const initialLatitude = parseCoordinate(latitudeInput);
    const initialLongitude = parseCoordinate(longitudeInput);
    const hasInitialCoordinates = initialLatitude !== null
        && initialLongitude !== null
        && initialLatitude >= -90
        && initialLatitude <= 90
        && initialLongitude >= -180
        && initialLongitude <= 180;
    const initialCoordinates = hasInitialCoordinates
        ? [initialLatitude, initialLongitude]
        : DEFAULT_CAMPUS_COORDINATES;

    const map = L.map(mapElement).setView(initialCoordinates, 16);
    const marker = L.marker(initialCoordinates).addTo(map);
    const radiusCircle = L.circle(initialCoordinates, {
        color: '#312e81',
        fillColor: '#6366f1',
        fillOpacity: 0.12,
        radius: getRadius(),
        weight: 2,
    }).addTo(map);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const updateCoordinates = (latitude, longitude, updateInputs = false) => {
        const coordinates = [latitude, longitude];

        if (updateInputs) {
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);
        }

        marker.setLatLng(coordinates);
        radiusCircle.setLatLng(coordinates);
        radiusCircle.setRadius(getRadius());
        map.panTo(coordinates);
    };

    const syncCoordinatesFromInputs = () => {
        const latitude = parseCoordinate(latitudeInput);
        const longitude = parseCoordinate(longitudeInput);

        if (latitude === null || longitude === null) {
            showMessage('Masukkan latitude dan longitude dalam format angka desimal.', true);
            return;
        }

        if (latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
            showMessage('Latitude harus antara -90 sampai 90 dan longitude antara -180 sampai 180.', true);
            return;
        }

        updateCoordinates(latitude, longitude);
        showMessage('Penanda peta mengikuti koordinat yang dimasukkan.');
    };

    map.on('click', (event) => {
        updateCoordinates(event.latlng.lat, event.latlng.lng, true);
        showMessage('Koordinat lokasi berhasil diperbarui dari peta.');
    });

    latitudeInput.addEventListener('input', syncCoordinatesFromInputs);
    longitudeInput.addEventListener('input', syncCoordinatesFromInputs);
    radiusInput.addEventListener('input', () => {
        radiusCircle.setRadius(getRadius());
    });

    form.addEventListener('submit', () => {
        [latitudeInput, longitudeInput].forEach((input) => {
            const value = parseCoordinate(input);

            if (value !== null) {
                input.value = value.toFixed(7);
            }
        });
    });

    locationButton.addEventListener('click', () => {
        const isLocalhost = ['localhost', '127.0.0.1', '::1', '[::1]'].includes(window.location.hostname);
        const isSecure = window.location.protocol === 'https:' || isLocalhost;

        if (!isSecure) {
            showMessage('Lokasi hanya bisa dipakai lewat HTTPS', true);
            return;
        }

        if (!navigator.geolocation) {
            showMessage('Peramban ini tidak mendukung layanan lokasi.', true);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                updateCoordinates(coords.latitude, coords.longitude, true);
                showMessage('Lokasi perangkat berhasil digunakan.');
            },
            (error) => {
                const messages = {
                    1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk melanjutkan.',
                    2: 'Lokasi perangkat tidak dapat ditentukan.',
                    3: 'Waktu permintaan lokasi habis. Silakan coba lagi.',
                };

                showMessage(messages[error.code] || 'Lokasi perangkat gagal diperoleh.', true);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
        );
    });

    if (hasInitialCoordinates) {
        showMessage('Penanda menunjukkan koordinat ruang yang tersimpan.');
    } else {
        showMessage('Klik peta atau masukkan koordinat untuk menentukan lokasi ruang.');
    }

    requestAnimationFrame(() => map.invalidateSize());
}
