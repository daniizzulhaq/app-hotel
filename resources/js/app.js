import './bootstrap';

import Alpine from 'alpinejs';
import './checkin';
import './transit';
import './booking';

// Selisih jam server vs perangkat, supaya countdown tidak bergantung jam HP/tablet.
const serverTimeMeta = document.querySelector('meta[name="server-time"]');
const clockOffset = serverTimeMeta ? new Date(serverTimeMeta.content).getTime() - Date.now() : 0;
const serverNow = () => Date.now() + clockOffset;

// Perbarui daftar dan angka saat jadwal cekout berikutnya tiba.
Alpine.data('checkoutRefresh', deadline => ({
    timer: null,
    init() {
        const remaining = new Date(deadline).getTime() - serverNow();
        this.timer = setTimeout(() => window.location.reload(), Math.max(1000, Math.min(remaining + 100, 2147483647)));
    },
    destroy() { clearTimeout(this.timer); },
}));

const formatDuration = (totalSeconds) => {
    const h = Math.floor(totalSeconds / 3600);
    const m = Math.floor((totalSeconds % 3600) / 60);
    const s = totalSeconds % 60;
    if (h > 0) return `${h}j ${String(m).padStart(2, '0')}m`;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
};

/**
 * Countdown sisa waktu transit.
 * state: ok (hijau) | warn (≤ batas peringatan, kuning) | over (habis, merah)
 */
Alpine.data('countdown', (deadline, warnMinutes = 15) => ({
    remaining: 0,
    timer: null,
    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },
    destroy() {
        clearInterval(this.timer);
    },
    tick() {
        this.remaining = Math.floor((new Date(deadline).getTime() - serverNow()) / 1000);
    },
    get state() {
        if (this.remaining <= 0) return 'over';
        return this.remaining <= warnMinutes * 60 ? 'warn' : 'ok';
    },
    get text() {
        if (this.remaining <= 0) {
            const over = Math.max(1, Math.ceil(-this.remaining / 60));
            return over >= 60
                ? `Lewat ${Math.floor(over / 60)} jam ${over % 60} menit`
                : `Lewat ${over} menit`;
        }
        return `Sisa ${formatDuration(this.remaining)}`;
    },
    get classes() {
        return {
            ok: 'bg-emerald-100 text-emerald-700',
            warn: 'bg-amber-100 text-amber-800',
            over: 'bg-rose-600 text-white animate-pulse',
        }[this.state];
    },
}));

/** Format Rupiah di sisi browser: 150000 -> "Rp 150.000". */
window.rupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');

/**
 * Pemilih tamu: cari via JSON + tambah tamu baru dari modal.
 */
Alpine.data('guestPicker', (selected, searchUrl, storeUrl) => ({
    guest: selected,
    q: '',
    results: [],
    open: false,
    loading: false,
    modal: false,
    saving: false,
    form: {},
    errors: {},
    async search() {
        this.loading = true;
        try {
            const { data } = await window.axios.get(searchUrl, { params: { q: this.q } });
            this.results = data;
            this.open = true;
        } catch (e) {
            this.results = [];
        } finally {
            this.loading = false;
        }
    },
    pick(item) {
        this.guest = item;
        this.open = false;
        this.q = '';
        this.$dispatch('guest-selected', item);
    },
    openModal() {
        const isPhone = /^[0-9+\-\s]+$/.test(this.q.trim());
        this.form = { name: isPhone ? '' : this.q, phone: isPhone ? this.q : '', id_type: '', id_number: '', address: '' };
        this.errors = {};
        this.modal = true;
        this.$nextTick(() => document.getElementById('gp-name')?.focus());
    },
    async save() {
        this.saving = true;
        this.errors = {};
        try {
            const { data } = await window.axios.post(storeUrl, this.form);
            this.pick(data);
            this.modal = false;
        } catch (e) {
            const errs = e.response?.data?.errors;
            if (errs) {
                Object.keys(errs).forEach((k) => (this.errors[k] = errs[k][0]));
            } else {
                this.errors = { name: 'Gagal menyimpan tamu. Coba lagi.' };
            }
        } finally {
            this.saving = false;
        }
    },
}));

window.Alpine = Alpine;

Alpine.start();
