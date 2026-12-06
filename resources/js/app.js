

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

if (document.querySelector('[data-attendance-scanner]')) {
    import('./attendance-scanner.js');
}

if (document.querySelector('[data-room-map]')) {
    import('./room-map.js');
}
