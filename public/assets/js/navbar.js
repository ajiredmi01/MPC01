/**
 * public/assets/js/navbar.js
 * Navbar-specific JavaScript
 * - Session timer countdown
 * - Show modal 60 seconds before expiry
 * - Auto redirect on session end
 */

$(document).ready(function () {
    const $timerEl = $('#sessionTimer');
    const $countdownEl = $('#countdown');
    const $modalEl = $('#sessionExpireModal');
    const logoutUrl = $('meta[name="base-url"]').attr('content') + 'logout'; // fallback
    const baseUrl = document.documentElement.dataset.apiBaseurl || '';

    // Ambil remaining dari data attribute (PHP inject di <html>)
    const remaining = parseInt($timerEl.data('remaining') || 0, 10);

    if (remaining <= 0) return;

    let totalSeconds = remaining;
    let warningShown = false;
    const modal = new bootstrap.Modal($modalEl[0], { backdrop: 'static', keyboard: false });

    const updateTimer = () => {
        if (totalSeconds <= 0) {
            window.location.href = baseUrl + 'logout';
            return;
        }

        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        $timerEl.text(`${minutes}m ${seconds}s`);

        // Tampilkan modal saat 60 detik tersisa
        if (totalSeconds === 60 && !warningShown) {
            warningShown = true;
            $countdownEl.text('60');
            modal.show();

            const countdownInterval = setInterval(() => {
                const current = parseInt($countdownEl.text(), 10);
                if (current <= 1) {
                    clearInterval(countdownInterval);
                    window.location.href = baseUrl + 'logout';
                } else {
                    $countdownEl.text(current - 1);
                }
            }, 1000);
        }

        totalSeconds--;
    };

    // Jalankan sekali dulu
    updateTimer();
    // Update tiap detik
    setInterval(updateTimer, 1000);
});