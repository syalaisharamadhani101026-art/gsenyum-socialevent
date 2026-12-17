document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('snap-pay');
    const form = document.getElementById('payment-check');
    const message = document.getElementById('snap-message');
    if (!button || !form) return;
    let checking = false;
    const checkBackend = () => {
        if (checking) return;
        checking = true;
        message.textContent = 'Memeriksa status melalui backend…';
        form.requestSubmit();
    };
    button.addEventListener('click', () => {
        if (!window.snap) {
            message.textContent = 'Snap belum dapat dimuat. Muat ulang halaman atau periksa status pembayaran.';
            return;
        }
        button.disabled = true;
        window.snap.pay(button.dataset.snapToken, {
            onSuccess: checkBackend,
            onPending: checkBackend,
            onError: checkBackend,
            onClose: () => { button.disabled = false; checkBackend(); }
        });
    });
});
