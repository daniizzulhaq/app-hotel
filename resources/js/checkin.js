import Alpine from 'alpinejs';

Alpine.data('checkinGuest', (initial, searchUrl) => ({
    form: { ...initial },
    q: '',
    results: [],
    loading: false,
    searched: false,
    searchError: '',
    submitting: false,
    searchVersion: 0,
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
        this.clearSearch();
    },
    clearSearch() {
        this.searchVersion++;
        this.q = '';
        this.results = [];
        this.loading = false;
        this.searched = false;
        this.searchError = '';
    },
    reset() {
        this.form = { guest_id: null, id_type: 'KTP', id_number: '', name: '', address: '', phone: '', guest_count: 1 };
        this.clearSearch();
    },
}));

Alpine.data('fullDayCheckin', (options) => ({
    ...options,
    step: options.paymentStep ? 3 : 2,
    submitting: false,
    get selectedRooms() { return this.rooms.filter(room => this.roomIds.includes(String(room.id))); },
    get firstRoom() { return this.selectedRooms[0]; },
    get safeNights() { return Math.min(60, Math.max(1, Number(this.nights) || 1)); },
    get selectedServices() {
        return this.serviceItems.map(item => ({ ...item, service: this.services.find(service => String(service.id) === String(item.service_id)) }))
            .filter(item => item.service);
    },
    get servicesTotal() { return this.selectedServices.reduce((sum, item) => sum + item.service.price * (Number(item.qty) || 0), 0); },
    get roomPrice() { return this.selectedRooms.reduce((sum, room) => sum + room.price_per_night * this.safeNights, 0); },
    charge(percent) {
        return this.selectedRooms.reduce((sum, room, index) => sum + Math.round((room.price_per_night * this.safeNights + (index === 0 ? this.servicesTotal : 0)) * percent / 100), 0);
    },
    get tax() { return this.charge(this.taxPercent); },
    get serviceCharge() { return this.charge(this.servicePercent); },
    get total() { return this.roomPrice + this.servicesTotal + this.tax + this.serviceCharge; },
    get payAmount() { return Math.max(0, Number(this.pay) || 0); },
    dateFrom(offset) {
        const [year, month, day] = this.today.split('-').map(Number);
        return new Date(year, month - 1, day + offset);
    },
    iso(date) { return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`; },
    get checkoutIso() { return this.iso(this.dateFrom(this.safeNights)); },
    set checkoutIso(value) {
        if (!value) return;
        const [year, month, day] = value.split('-').map(Number);
        this.nights = Math.min(60, Math.max(1, Math.round((new Date(year, month - 1, day) - this.dateFrom(0)) / 86400000)));
    },
    get futureCheckin() { return this.checkinAt > this.nowTime; },
    get validDetails() {
        return this.selectedRooms.length > 0 && Number.isInteger(Number(this.nights)) && this.nights >= 1 && this.nights <= 60
            && this.checkinAt && this.checkoutTime && !this.futureCheckin
            && this.selectedServices.length === this.serviceItems.length
            && this.serviceItems.every(item => Number.isInteger(Number(item.qty)) && item.qty >= 1 && item.qty <= 1000);
    },
    toggleService(service) {
        const index = this.serviceItems.findIndex(item => String(item.service_id) === String(service.id));
        if (index >= 0) this.serviceItems.splice(index, 1);
        else this.serviceItems.push({ service_id: String(service.id), qty: 1 });
    },
    hasService(id) { return this.serviceItems.some(item => String(item.service_id) === String(id)); },
    next() {
        if (!this.validDetails) {
            this.$root.reportValidity();
            return;
        }
        this.step = 3;
        this.$nextTick(() => this.$refs.paymentHeading.focus());
    },
    submit(event) {
        if (this.step !== 3 || !this.validDetails || this.payAmount > this.total || this.submitting) {
            event.preventDefault();
            if (this.step === 2) this.next();
            else if (!this.validDetails) this.step = 2;
            return;
        }
        this.submitting = true;
    },
}));
