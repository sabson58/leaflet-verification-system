import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

/**
 * Public QR scanner. Only URLs that point to this portal's own /v/{token}
 * route are followed — any other QR content is rejected, so a malicious QR
 * cannot redirect the visitor elsewhere.
 */
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('qr-reader');
    if (!container) return;

    const startBtn = document.getElementById('scan-start');
    const stopBtn = document.getElementById('scan-stop');
    const fileInput = document.getElementById('scan-file');
    const status = document.getElementById('scan-status');
    const verifyBase = container.dataset.verifyBase; // e.g. https://host/v/
    let scanner = null;
    let handled = false;

    const say = (msg, tone = 'muted') => {
        status.className = `small mt-2 text-${tone}`;
        status.innerHTML = msg;
    };

    const handle = (text) => {
        if (handled) return;
        let url;
        try { url = new URL(text.trim()); } catch { url = null; }

        const base = new URL(verifyBase);
        const ok = url && url.origin === base.origin && url.pathname.startsWith(base.pathname)
            && /^[A-Za-z0-9_-]{32,64}$/.test(url.pathname.slice(base.pathname.length));

        if (!ok) {
            say('<i class="bi bi-exclamation-triangle"></i> This QR code is not an official verification code from this portal. Treat the leaflet with caution, or enter its reference number instead.', 'danger');
            return;
        }
        handled = true;
        say('<span class="spinner-border spinner-border-sm me-1"></span> Code recognised — verifying…', 'success');
        stop().finally(() => { window.location.href = url.href; });
    };

    const stop = async () => {
        if (scanner && scanner.isScanning) {
            try { await scanner.stop(); } catch { /* already stopped */ }
        }
        startBtn.classList.remove('d-none');
        stopBtn.classList.add('d-none');
    };

    const config = { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false };

    startBtn?.addEventListener('click', async () => {
        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            say('Camera access requires a secure (HTTPS) connection. Please upload a photo of the QR code or enter the reference number.', 'warning');
            return;
        }
        handled = false;
        container.innerHTML = '';
        scanner = scanner || new Html5Qrcode('qr-reader', config);
        say('<span class="spinner-border spinner-border-sm me-1"></span> Requesting camera permission…');
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.7); return { width: s, height: s }; } },
                handle,
                () => {},
            );
            startBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
            say('Point your camera at the QR code printed on the leaflet.');
        } catch (err) {
            const name = err?.name || String(err);
            if (/NotAllowed|Permission/i.test(name)) {
                say('<i class="bi bi-camera-video-off"></i> Camera permission was denied. Allow camera access in your browser settings, upload a photo of the QR code, or enter the reference number.', 'danger');
            } else if (/NotFound|Overconstrained|Devices/i.test(name)) {
                say('<i class="bi bi-camera-video-off"></i> No camera was found on this device. Upload a photo of the QR code or enter the reference number.', 'warning');
            } else {
                say('The camera could not be started. Upload a photo of the QR code or enter the reference number instead.', 'warning');
            }
            container.innerHTML = '<div class="text-center p-4"><i class="bi bi-qr-code-scan fs-1 d-block mb-2"></i>Camera unavailable</div>';
        }
    });

    stopBtn?.addEventListener('click', () => { stop(); say('Scanner stopped.'); });

    fileInput?.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        await stop();
        handled = false;
        scanner = scanner || new Html5Qrcode('qr-reader', config);
        say('<span class="spinner-border spinner-border-sm me-1"></span> Reading QR code from image…');
        try {
            const text = await scanner.scanFile(file, true);
            handle(text);
        } catch {
            say('No QR code could be read from that image. Try a clearer, well-lit photo or enter the reference number.', 'danger');
        } finally {
            fileInput.value = '';
        }
    });

    // Stop the camera when the user switches to the manual tab.
    document.querySelectorAll('[data-bs-toggle="pill"]').forEach((tab) => tab.addEventListener('shown.bs.tab', () => {
        if (tab.dataset.bsTarget !== '#pane-scan') stop();
    }));
});
