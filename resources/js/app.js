import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);

/* Tiny global helpers used across pages */
window.Alpine = Alpine;
Alpine.data('countdown', (targetIso) => ({
    target: new Date(targetIso).getTime(),
    days: '00', hours: '00', mins: '00', secs: '00',
    timer: null,
    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },
    tick() {
        let diff = this.target - Date.now();
        if (diff < 0) diff = 0;
        const d = Math.floor(diff / 86400000);
        const h = Math.floor((diff % 86400000) / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        this.days = String(d).padStart(2, '0');
        this.hours = String(h).padStart(2, '0');
        this.mins = String(m).padStart(2, '0');
        this.secs = String(s).padStart(2, '0');
    },
}));

Alpine.data('counter', (target, suffix = '') => ({
    value: 0,
    target: Number(target) || 0,
    suffix,
    started: false,
    init() {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !this.started) {
                    this.started = true;
                    this.animate();
                    obs.disconnect();
                }
            });
        }, { threshold: 0.3 });
        obs.observe(this.$el);
    },
    animate() {
        const duration = 1600;
        const start = performance.now();
        const step = (now) => {
            const p = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            this.value = Math.round(this.target * eased);
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    },
    display() {
        if (! this.started) return this.format(this.target);
        return this.format(this.value);
    },
    format(n) {
        // 10000 -> "10K", 1500 -> "1.5K", else the plain number.
        if (n >= 1000) {
            const k = n / 1000;
            return Number.isInteger(k) ? `${k}K` : k.toFixed(1).replace(/\.0$/, '') + 'K';
        }
        return n.toLocaleString();
    },
}));

/* VIP status checker — posts to /vip/check and shows only Active / Not found.
   The API never reveals whether the account id or the email was the wrong one. */
Alpine.data('vipChecker', () => ({
    form: { broker: 'exness', account_id: '', email: '' },
    result: null,
    loading: false,
    async check() {
        this.loading = true;
        this.result = null;
        try {
            const res = await fetch('/vip/check', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(this.form),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.result = { status: 'error', message: data.message || 'Something went wrong. Please try again.' };
                return;
            }
            this.result = data;
        } catch (e) {
            this.result = { status: 'error', message: 'Network error. Please check your connection and try again.' };
        } finally {
            this.loading = false;
        }
    },
}));

/* Scroll reveal: any .reveal element fades up when it enters the viewport */
document.addEventListener('DOMContentLoaded', () => {
    const els = document.querySelectorAll('.reveal');
    if (!els.length) return;
    const obs = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach((el) => obs.observe(el));
});

Alpine.start();
