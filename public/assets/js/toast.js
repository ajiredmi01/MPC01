// public/assets/js/toast.js
class ToastManager {
    constructor() {
        this.containerId = 'global-toast-container';
        this.ensureContainer();
    }

    ensureContainer() {
        if ($(`#${this.containerId}`).length === 0) {
            $('body').append(`
                <div id="${this.containerId}" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
                </div>
            `);
        }
    }

    show(message, type = 'success', delay = 10000, playSound = true) {
        const $container = $(`#${this.containerId}`);
        const id = 'toast-' + Date.now();
        const icons = {
            success: 'check-circle',
            danger: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        const icon = icons[type] || 'bell';

        const $toast = $(`
            <div id="${id}" class="toast align-items-center text-white bg-${type} border-0 shadow-sm" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-${icon} me-2"></i> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `);

        $container.append($toast);

        // Inisialisasi Bootstrap Toast
        const toast = new bootstrap.Toast($toast[0], { delay });
        toast.show();

        // Mainkan suara (opsional)
        if (playSound) {
            this.playSound(type);
        }

        // Hapus setelah selesai
        $toast.on('hidden.bs.toast', () => $toast.remove());
    }

    playSound(type) {
        const sounds = {
            success: 'data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjV...',
            danger: 'data:audio/wav;base64,UklGRkQFAABXQVZFZm10IBAAAAABAAEAIlYAAIAfAAABAAgAZGF0YQ...',
            info: 'data:audio/wav;base64,UklGRiQCAABXQVZFZm10IBAAAAABAAEARKwAAIAfAAABAAgAZGF0YQ...'
        };

        const audio = new Audio(sounds[type] || sounds.info);
        audio.volume = 0.9;
        audio.play().catch(() => {}); // ignore error jika autoplay diblok
    }
}

// Ekspor global
window.showToast = (message, type = 'success', delay = 3000, playSound = true) => {
    if (!window.toastManager) {
        window.toastManager = new ToastManager();
    }
    window.toastManager.show(message, type, delay, playSound);
};

// Auto-init saat file dimuat
$(() => {
    window.toastManager = new ToastManager();
});