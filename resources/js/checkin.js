import Alpine from 'alpinejs';

window.jamDenganPeriode = (value) => {
    if (!/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value || '')) return 'Pilih jam cekout terlebih dahulu.';
    const [hour, minute] = value.split(':').map(Number);
    const period = hour === 0 ? 'malam' : hour < 5 ? 'dini hari' : hour < 11 ? 'pagi' : hour < 15 ? 'siang' : hour < 19 ? 'sore' : 'malam';
    const clock = (hour % 12 || 12) + (minute ? '.' + String(minute).padStart(2, '0') : '');
    return value.replace(':', '.') + ' = ' + clock + ' ' + period + '.';
};

export const guestState = (initial, searchUrl) => ({
    form: { ...initial },
    q: '', results: [], loading: false, searched: false, searchError: '', searchVersion: 0,
    async search() {
        const version = ++this.searchVersion;
        const query = this.q.trim();
        this.results = [];
        this.searchError = '';
        this.searched = false;
        this.loading = false;
        if (!query) return;
        this.loading = true;
        try {
            const { data } = await window.axios.get(searchUrl, { params: { q: query } });
            if (version !== this.searchVersion) return;
            this.results = data;
            this.searched = true;
        } catch {
            if (version === this.searchVersion) this.searchError = 'Pencarian gagal. Coba lagi.';
        } finally {
            if (version === this.searchVersion) this.loading = false;
        }
    },
    pick(item) {
        this.form = {
            guest_id: item.id, id_type: item.id_type || 'KTP', id_number: item.id_number || '',
            name: item.name, address: item.address || '', phone: item.phone || '', guest_count: item.guest_count || 1,
        };
        this.guestSaved = false;
        this.clearSearch();
    },
    clearSearch() {
        this.searchVersion++;
        this.q = ''; this.results = []; this.loading = false; this.searched = false; this.searchError = '';
    },
    reset() {
        this.form = { guest_id: null, id_type: 'KTP', id_number: '', name: '', address: '', phone: '', guest_count: 1 };
        this.guestSaved = false;
        this.clearSearch();
    },
});

Alpine.data('reservation', options => ({
    ...guestState(options.guest, options.searchUrl),
    ...options,
    guestErrors: {},
    errors: options.validationErrors || {},
    savingGuest: false,
    submitting: false,
    editingRates: {},
    checkoutDate: options.checkoutDate || '',
    clockTimer: null,
    clockOffset: 0,
    init() {
        this.clockOffset = new Date(this.serverTime).getTime() - Date.now();
        this.refreshClock();
        this.clockTimer = setInterval(() => this.refreshClock(), 30000);
    },
    destroy() { clearInterval(this.clockTimer); },
    refreshClock() {
        const current = new Date(Date.now() + this.clockOffset);
        const previousToday = this.today;
        this.today = new Intl.DateTimeFormat('sv-SE', { timeZone: this.timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(current);
        if (this.checkinDate === previousToday) this.checkinDate = this.today;
        this.nowTime = new Intl.DateTimeFormat('en-GB', { timeZone: this.timezone, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(current);
    },
    headers() { return { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }; },
    messages(error) {
        return error.response?.data?.errors || { general: [error.response?.data?.message || 'Gagal menyimpan. Periksa koneksi dan coba lagi.'] };
    },
    async saveGuest() {
        if (this.savingGuest || this.guestSaved) return;
        this.savingGuest = true;
        this.guestErrors = {};
        try {
            const { data } = await window.axios.post(this.guestUrl, this.form, { headers: this.headers() });
            if (!data.guest?.id) throw new Error('Invalid guest response');
            this.form.guest_id = data.guest.id;
            this.guestSaved = true;
            this.today = data.today;
            this.nowTime = data.nowTime;
            this.$nextTick(() => this.$refs.roomHeading?.focus());
        } catch (error) {
            this.guestErrors = this.messages(error);
        } finally {
            this.savingGuest = false;
        }
    },
    get selectedRooms() { return this.rooms.filter(room => this.roomIds.includes(String(room.id))); },
    get firstRoom() { return this.selectedRooms[0]; },
    roomRate(room) { return this.roomRates[room.id] === undefined ? room.price_per_night : Number(this.roomRates[room.id]) || 0; },
    editRoomRate(room) {
        if (this.roomRates[room.id] === undefined) this.roomRates[room.id] = room.price_per_night;
        this.editingRates[room.id] = true;
        this.$nextTick(() => document.getElementById('room-rate-' + room.id)?.focus());
    },
    resetRoomRate(room) { delete this.roomRates[room.id]; delete this.editingRates[room.id]; },
    get validRoomRates() {
        return this.selectedRooms.every(room => this.roomRates[room.id] === undefined || (
            this.roomRates[room.id] !== '' && Number.isInteger(Number(this.roomRates[room.id]))
            && Number(this.roomRates[room.id]) >= 0 && Number(this.roomRates[room.id]) <= 1000000000
        ));
    },
    get safeNights() { return Math.min(60, Math.max(1, Number(this.nights) || 1)); },
    setNights(value) {
        this.nights = Math.min(60, Math.max(1, Number(value) || 1));
        this.checkoutDate = this.iso(this.dateFrom(this.safeNights));
    },
    get selectedServices() {
        return this.serviceItems.map(item => ({ ...item, service: this.services.find(service => String(service.id) === String(item.service_id)) }))
            .filter(item => item.service);
    },
    get servicesTotal() { return this.selectedServices.reduce((sum, item) => sum + item.service.price * (Number(item.qty) || 0), 0); },
    get roomPrice() { return this.selectedRooms.reduce((sum, room) => sum + this.roomRate(room) * this.safeNights, 0); },
    get extensionEnabled() { return this.checkoutTime > '12:00'; },
    get extensionHours() {
        if (!this.extensionEnabled || !this.checkoutTime) return 0;
        const [hour, minute] = this.checkoutTime.split(':').map(Number);
        return Math.max(0, Math.ceil((hour * 60 + minute - 720) / 60));
    },
    get hasCustomExtensionFee() { return this.customExtensionFee !== '' && this.customExtensionFee !== null; },
    get extensionFeePerRoom() {
        if (!this.extensionEnabled) return 0;
        return this.hasCustomExtensionFee ? Math.max(0, Number(this.customExtensionFee) || 0) : this.extensionHours * this.extensionRate;
    },
    get extensionTotal() { return this.extensionFeePerRoom * this.selectedRooms.length; },
    get grossTotal() { return this.roomPrice + this.servicesTotal + this.extensionTotal; },
    get discountAmount() {
        const value = Number(this.discountValue) || 0;
        return Math.round(this.discountType === 'persen' ? this.grossTotal * value / 100 : value);
    },
    get validDiscount() {
        const value = Number(this.discountValue) || 0;
        return value >= 0 && this.discountAmount <= this.grossTotal && (this.discountType !== 'persen' || value <= 100);
    },
    get total() { return Math.max(0, this.grossTotal - this.discountAmount); },
    get payAmount() { return this.paidInFull ? this.total : Math.max(0, Number(this.pay) || 0); },
    dateFrom(offset) {
        const [year, month, day] = (this.checkinDate || this.today).split('-').map(Number);
        return new Date(year, month - 1, day + offset);
    },
    iso(date) { return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`; },
    dateLabel(value) { return value.split('-').reverse().join('-'); },
    get checkoutIso() { return this.checkoutDate || this.iso(this.dateFrom(this.safeNights)); },
    set checkoutIso(value) {
        this.checkoutDate = value;
        this.syncNightsFromCheckout();
    },
    syncNightsFromCheckout() {
        if (!this.checkoutDate) return;
        const [year, month, day] = this.checkoutDate.split('-').map(Number);
        this.nights = Math.max(1, Math.round((new Date(year, month - 1, day) - this.dateFrom(0)) / 86400000));
    },
    get validSchedule() {
        return /^\d{4}-\d{2}-\d{2}$/.test(this.checkoutIso || '')
            && /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(this.checkoutTime || '')
            && this.checkoutIso >= this.checkinDate && this.checkoutIso <= this.iso(this.dateFrom(60))
            && `${this.checkoutIso}T${this.checkoutTime}` > `${this.today}T${this.nowTime}`;
    },
    get validDetails() {
        return this.guestSaved && this.selectedRooms.length > 0 && Number.isInteger(Number(this.nights)) && this.nights >= 1 && this.nights <= 60
            && /^\d{4}-\d{2}-\d{2}$/.test(this.checkinDate || '') && this.checkinDate <= this.today
            && this.validRoomRates && this.validSchedule
            && (!this.extensionEnabled || (this.extensionHours > 0 && (this.hasCustomExtensionFee
                ? Number.isInteger(Number(this.customExtensionFee)) && Number(this.customExtensionFee) >= 0 && Number(this.customExtensionFee) <= 1000000000
                : this.extensionRate > 0)))
            && this.selectedServices.length === this.serviceItems.length
            && this.serviceItems.every(item => Number.isInteger(Number(item.qty)) && item.qty >= 1 && item.qty <= 1000);
    },
    toggleService(service) {
        const index = this.serviceItems.findIndex(item => String(item.service_id) === String(service.id));
        if (index >= 0) this.serviceItems.splice(index, 1);
        else this.serviceItems.push({ service_id: String(service.id), qty: 1 });
    },
    hasService(id) { return this.serviceItems.some(item => String(item.service_id) === String(id)); },
    async complete(event) {
        if (!this.validDetails || !this.validDiscount || this.payAmount > this.total || this.submitting || !event.target.reportValidity()) return;
        this.submitting = true;
        this.errors = {};
        const fields = new FormData(event.target);
        const payload = {
            guest_id: this.form.guest_id, room_ids: this.roomIds, nights: this.nights,
            room_rates: Object.fromEntries(this.selectedRooms.filter(room => this.roomRates[room.id] !== undefined).map(room => [room.id, this.roomRates[room.id]])),
            automatic_checkin: true, checkin_date: this.checkinDate, checkout_date: this.checkoutIso, checkout_time: this.checkoutTime,
            checkout_extension_fee: this.extensionEnabled && this.hasCustomExtensionFee ? Number(this.customExtensionFee) : null,
            services: this.serviceItems.map(item => ({ service_id: item.service_id, qty: item.qty })),
            discount_type: this.discountType, discount_value: this.discountValue || 0,
            paid_in_full: this.paidInFull, payment_amount: this.payAmount,
            payment_method: fields.get('payment_method'), received: fields.get('received') || null,
        };
        try {
            const { data } = await window.axios.post(this.storeUrl, payload, { headers: this.headers() });
            if (!data.redirect) throw new Error('Invalid reservation response');
            window.location.assign(data.redirect);
        } catch (error) {
            this.errors = this.messages(error);
            this.submitting = false;
            this.$nextTick(() => this.$refs.reservationErrors.focus());
        }
    },
}));
