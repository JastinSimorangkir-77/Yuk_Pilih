import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Live countdown synced with server timestamp.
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

/**
 * Live WIB clock synchronized with server timestamp.
 */
Alpine.data('serverClock', (serverNowIso) => ({
    offsetMs: new Date(serverNowIso).getTime() - Date.now(),
    timeText: '',
    dateText: '',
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
        const now = new Date(Date.now() + this.offsetMs);
        try {
            this.timeText = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).format(now).replace(/\./g, ':') + ' WIB';

            this.dateText = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'short',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            }).format(now);
        } catch {
            this.timeText = now.toTimeString().slice(0, 8) + ' WIB';
            this.dateText = now.toLocaleDateString('id-ID');
        }
    },
}));

Alpine.start();
