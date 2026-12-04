// Escáner integrado: solo acepta QR de mesas de esta misma aplicación (/p/<token>).
import QrScanner from 'qr-scanner';
import { t } from './i18n';

export async function initScanner(box) {
    const video = box.querySelector('video');
    const status = box.querySelector('[data-scan-status]');
    const fallback = document.querySelector('[data-scan-fallback]');
    const fail = () => { box.hidden = true; fallback.hidden = false; };

    if (!window.isSecureContext || !(await QrScanner.hasCamera())) return fail();

    const scanner = new QrScanner(video, ({ data }) => {
        try {
            const url = new URL(data);
            if (url.origin === location.origin && /^\/p\/[A-Za-z0-9]{32}$/.test(url.pathname)) {
                scanner.stop();
                status.textContent = t('Puesto encontrado');
                location.href = url.href;
                return;
            }
        } catch {}
        status.textContent = t('Ese código no es de una mesa de la oficina');
    }, { preferredCamera: 'environment', highlightScanRegion: false, returnDetailedScanResult: true });

    try {
        await scanner.start();
        status.textContent = t('Buscando un código QR…');
    } catch {
        fail();
    }
}
