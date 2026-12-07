import Alpine from 'alpinejs';
import { guestState } from './checkin';

Alpine.data('bookingReservation', options => ({
    ...guestState(options.guest, options.searchUrl),
    ...options,
    loadingRooms: false,
    roomError: '',
    roomNotice: '',
    roomSearchVersion: 0,
    submitting: false,
    get datesKey() { return this.checkIn + '/' + this.checkOut; },
    dateStamp(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return NaN;
        const [year, month, day] = value.split('-').map(Number);
        const stamp = Date.UTC(year, month - 1, day);
        return new Date(stamp).toISOString().slice(0, 10) === value ? stamp : NaN;
    },
    get nights() { return Math.max(0, Math.round((this.dateStamp(this.checkOut) - this.dateStamp(this.checkIn)) / 86400000)) || 0; },
    get minCheckout() {
        const stamp = this.dateStamp(this.checkIn);
        return Number.isFinite(stamp) ? new Date(stamp + 86400000).toISOString().slice(0, 10) : '';
    },
    get validDates() { return this.checkIn >= this.today && this.nights > 0; },
    get availabilityCurrent() { return this.validDates && !this.loadingRooms && !this.roomError && this.searchedDates === this.datesKey; },
    get selectedRooms() { return this.rooms.filter(room => this.roomIds.includes(String(room.id))); },
    get total() { return this.selectedRooms.reduce((sum, room) => sum + room.price_per_night * this.nights, 0); },
    get dpAmount() { return Math.max(0, Number(this.dp) || 0); },
    get validDp() { return Number.isInteger(Number(this.dp || 0)) && Number(this.dp || 0) >= 0 && this.dpAmount <= this.total; },
    get balance() { return Math.max(0, this.total - this.dpAmount); },
    get canSubmit() { return this.availabilityCurrent && this.selectedRooms.length > 0 && this.validDp && !this.submitting; },
    pick(item) {
        this.form = {
            guest_id: item.id, id_type: item.id_type || '', id_number: item.id_number || '',
            name: item.name, address: item.address || '', phone: item.phone || '', guest_count: item.guest_count || 1,
        };
        this.clearSearch();
    },
    clearGuest() { this.reset(); this.form.id_type = ''; },
    async refreshRooms() {
        const version = ++this.roomSearchVersion;
        this.roomError = '';
        this.roomNotice = '';
        this.loadingRooms = false;
        if (!this.validDates) return;
        this.loadingRooms = true;
        const key = this.datesKey;
        try {
            const { data } = await window.axios.get(this.roomsUrl, { params: { check_in_date: this.checkIn, check_out_date: this.checkOut } });
            if (version !== this.roomSearchVersion || key !== this.datesKey) return;
            const previousCount = this.roomIds.length;
            this.rooms = data.rooms;
            this.roomIds = this.roomIds.filter(id => this.rooms.some(room => String(room.id) === id));
            if (this.roomIds.length < previousCount) this.roomNotice = 'Ada kamar pilihan yang tidak tersedia pada tanggal baru. Silakan pilih kamar pengganti.';
            this.searchedDates = key;
        } catch (error) {
            if (version === this.roomSearchVersion) this.roomError = error.response?.data?.message || 'Gagal mencari kamar. Periksa koneksi dan coba lagi.';
        } finally {
            if (version === this.roomSearchVersion) this.loadingRooms = false;
        }
    },
    changeCheckin() {
        if (this.checkOut <= this.checkIn) this.checkOut = this.minCheckout;
        return this.refreshRooms();
    },
    submit(event) {
        if (!this.canSubmit) { event.preventDefault(); return; }
        this.submitting = true;
    },
}));
