import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Reusable live countdown synced with server timestamp.
 */
Alpine.data('serverCountdown', (deadlineIso, serverNowIso) => ({
    deadlineMs: new Date(deadlineIso).getTime(),
    offsetMs: new Date(serverNowIso).getTime() - Date.now(),
    ended: false,
    display: '',
    timer: null,

    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },

    destroy() {
        if (this.timer) {
            clearInterval(this.timer);
        }
    },

    tick() {
        const syncedNow = Date.now() + this.offsetMs;
        const diff = this.deadlineMs - syncedNow;

        if (diff <= 0) {
            this.ended = true;
            this.display = 'Waktu habis';
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
            return;
        }

        const totalSeconds = Math.floor(diff / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        const pad = (n) => String(n).padStart(2, '0');

        if (days > 0) {
            this.display = `${days}h ${pad(hours)}j ${pad(minutes)}m ${pad(seconds)}d`;
        } else {
            this.display = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
        }
    },
}));

Alpine.start();
