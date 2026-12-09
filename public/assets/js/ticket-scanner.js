(() => {
    const scanner = document.querySelector('[data-scanner]');
    const form = scanner?.querySelector('[data-check-in-form]');
    if (!form) return;

    const status = scanner.querySelector('[data-scan-status]');
    const start = scanner.querySelector('[data-camera-start]');
    const stop = scanner.querySelector('[data-camera-stop]');
    const video = scanner.querySelector('[data-camera-video]');
    const field = form.elements.namedItem('credential');
    const token = form.querySelector('input[type="hidden"]');
    const submit = form.querySelector('button');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let frame = 0;
    let busy = false;
    let lastFrame = 0;

    const feedback = (message, style = 'secondary') => {
        status.textContent = message;
        status.className = 'mt-3 mb-0 text-' + style;
    };

    const send = async () => {
        if (busy) return;
        busy = true;
        submit.disabled = true;
        feedback('Memeriksa tiket…');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
            });
            if (!response.ok || response.redirected) throw new Error('request');
            const result = await response.json();
            token.value = result.csrf;
            feedback(result.message, result.code === 'accepted' ? 'success' : 'danger');
            if (result.code === 'accepted') {
                const checked = document.querySelector('[data-attendance-checked]');
                const remaining = document.querySelector('[data-attendance-remaining]');
                checked.textContent = Number(checked.textContent) + 1;
                remaining.textContent = Math.max(0, Number(remaining.textContent) - 1);
                field.value = '';
            }
        } catch {
            feedback('Check-in belum dapat dikonfirmasi. Segarkan halaman sebelum mencoba lagi.', 'danger');
        } finally {
            busy = false;
            submit.disabled = false;
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send();
    });

    const closeCamera = () => {
        cancelAnimationFrame(frame);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        stop.hidden = true;
        start.hidden = false;
        start.disabled = false;
    };

    const scan = (now) => {
        if (!stream) return;
        if (video.readyState >= 2 && now - lastFrame >= 110) {
            lastFrame = now;
            canvas.width = Math.min(640, video.videoWidth);
            canvas.height = Math.round(video.videoHeight * canvas.width / video.videoWidth);
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
            const result = window.jsQR(pixels.data, pixels.width, pixels.height, { inversionAttempts: 'dontInvert' });
            if (result?.data) {
                closeCamera();
                field.value = result.data.slice(0, 100);
                send();
                return;
            }
        }
        frame = requestAnimationFrame(scan);
    };

    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia || !window.jsQR || !context) {
        feedback('Kamera tidak tersedia. Masukkan kode tiket secara manual.');
        return;
    }
    start.hidden = false;
    start.addEventListener('click', async () => {
        if (busy || stream) return;
        start.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            await video.play();
            video.hidden = false;
            start.hidden = true;
            stop.hidden = false;
            feedback('Arahkan kamera ke QR pada tiket.');
            frame = requestAnimationFrame(scan);
        } catch {
            closeCamera();
            feedback('Kamera tidak dapat digunakan. Periksa izin atau masukkan kode secara manual.', 'danger');
        }
    });
    stop.addEventListener('click', () => {
        closeCamera();
        feedback('Kamera dimatikan.');
    });
    window.addEventListener('pagehide', closeCamera);
})();
