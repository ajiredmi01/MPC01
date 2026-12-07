// public/assets/js/session-timer.js

// SESSION TIMER & AUTO SHOW MODAL

$(document).ready(function() {
    const remaining = parseInt($('#sessionTimer').data('remaining') || 0);
    if (remaining <= 0) return;

    let timeLeft = remaining;

    const timerInterval = setInterval(function() {
        timeLeft--;
        const mins = Math.floor(timeLeft / 60);
        const secs = timeLeft % 60;
        $('#sessionTimer').text(`${mins}m ${secs}s`);

        // Tampilkan modal 60 detik sebelum habis
        if (timeLeft <= 60) {
            $('#countdown').text(timeLeft);
            if (!$('#sessionExpireModal').hasClass('show')) {
                const modal = new bootstrap.Modal('#sessionExpireModal', { backdrop: 'static' });
                modal.show();
            }
        }

        // Jika sudah habis → force logout
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            window.location.href = '192.168.0.100:8897/logout';
        }
    }, 1000);

    // Update countdown di modal
    $('#sessionExpireModal').on('show.bs.modal', function() {
        const updateCountdown = () => {
            const display = Math.max(0, timeLeft);
            $('#countdown').text(display);
            if (display === 0) clearInterval(countdownInterval);
        };
        const countdownInterval = setInterval(updateCountdown, 1000);
        updateCountdown();
    });
});

