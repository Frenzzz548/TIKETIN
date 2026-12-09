const selection = document.querySelector('[data-ticket-selection]');
if (selection) {
    const update = () => {
        let cents = 0n;
        for (const input of selection.querySelectorAll('[data-price-cents]')) {
            cents += BigInt(input.dataset.priceCents) * BigInt(Math.max(0, Number.parseInt(input.value, 10) || 0));
        }
        const decimals = cents % 100n;
        selection.querySelector('[data-ticket-subtotal]').textContent =
            'Rp ' + (cents / 100n).toLocaleString('id-ID') + (decimals ? ',' + decimals.toString().padStart(2, '0') : '');
    };
    selection.addEventListener('input', update);
    update();
}
document.querySelector('[data-copy-buyer]')?.addEventListener('click', (event) => {
    document.querySelector('[data-participant-name]').value = event.currentTarget.dataset.name;
    document.querySelector('[data-participant-email]').value = event.currentTarget.dataset.email;
});
document.querySelector('[data-booking-form]')?.addEventListener('submit', (event) => {
    if (event.submitter) {
        event.submitter.disabled = true;
        event.submitter.textContent = 'Menyimpan…';
    }
});
document.querySelector('[data-booking-confirm]')?.addEventListener('submit', (event) => {
    if (!window.confirm('Batalkan pemesanan ini?')) event.preventDefault();
});
document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());
const countdown = document.querySelector('[data-countdown]');
const refresh = document.querySelector('[data-payment-refresh]');
if (countdown) {
    const end = performance.now() + Number(countdown.dataset.countdown) * 1000;
    const tick = () => {
        const left = Math.max(0, Math.ceil((end - performance.now()) / 1000));
        countdown.textContent = 'Sisa waktu ' + Math.floor(left / 60) + ':' + (left % 60).toString().padStart(2, '0');
        if (left === 0) {
            document.querySelectorAll('[data-needs-time]').forEach((element) => {
                element.removeAttribute('href');
                element.disabled = true;
            });
            if (refresh) refresh.requestSubmit();
            else window.location.reload();
        } else {
            window.setTimeout(tick, 500);
        }
    };
    window.setTimeout(tick, 0);
}
if (refresh && new URLSearchParams(window.location.search).has('order_id')) {
    refresh.requestSubmit();
}
