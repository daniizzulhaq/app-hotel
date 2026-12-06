import Alpine from 'alpinejs';
import { guestState } from './checkin';

Alpine.data('transitReservation', options => ({
    ...guestState(options.guest, options.searchUrl),
    ...options,
    guestSaved: false,
    savingGuest: false,
    guestErrors: {},
    errors: options.validationErrors || {},
    submitting: false,
    editingPrices: {},
    previousStart: null,
    clockOffset: 0,
    init() {
        this.clockOffset = new Date(this.serverTime).getTime() - Date.now();
        this.previousStart = this.startStamp;
        this.initPackages();
        this.$watch('roomIds', () => this.initPackages());
        this.$watch('startDate', () => this.moveStart());
        this.$watch('startTime', () => this.moveStart());
    },
    initPackages() {
        for (const room of this.selectedRooms) {
            if (!this.packageIds[room.id] && room.packages.length) this.packageIds[room.id] = String(room.packages[0].id);
        }
    },
    headers() { return { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }; },
    messages(error) { return error.response?.data?.errors || { general: [error.response?.data?.message || 'Gagal menyimpan. Periksa koneksi dan coba lagi.'] }; },
    async saveGuest() {
        if (this.savingGuest || this.guestSaved) return;
        this.savingGuest = true;
        this.guestErrors = {};
        try {
            const { data } = await window.axios.post(this.guestUrl, { guest_id: this.form.guest_id, name: this.form.name, phone: this.form.phone }, { headers: this.headers() });
            if (!data.guest?.id) throw Error('Invalid guest response');
            this.form.guest_id = data.guest.id;
            this.guestSaved = true;
            this.$nextTick(() => this.$refs.roomHeading.focus());
        } catch (error) {
            this.guestErrors = this.messages(error);
        } finally {
            this.savingGuest = false;
        }
    },
    get selectedRooms() { return this.rooms.filter(room => this.roomIds.includes(String(room.id))); },
    get firstRoom() { return this.selectedRooms[0]; },
    stamp(date, time) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(date || '') || !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(time || '')) return NaN;
        const [year, month, day] = date.split('-').map(Number), [hour, minute] = time.split(':').map(Number);
        return Date.UTC(year, month - 1, day, hour, minute);
    },
    dateString(stamp) {
        if (!Number.isFinite(stamp)) return '';
        const date = new Date(stamp);
        return `${date.getUTCFullYear()}-${String(date.getUTCMonth() + 1).padStart(2, '0')}-${String(date.getUTCDate()).padStart(2, '0')}`;
    },
    timeString(stamp) {
        if (!Number.isFinite(stamp)) return '';
        const date = new Date(stamp);
        return `${String(date.getUTCHours()).padStart(2, '0')}:${String(date.getUTCMinutes()).padStart(2, '0')}`;
    },
    dateLabel(value) { return value ? value.split('-').reverse().join('-') : ''; },
    get startStamp() { return this.stamp(this.startDate, this.startTime); },
    get endStamp() {
        const end = this.stamp(this.startDate, this.endTime);
        return end <= this.startStamp ? end + 86400000 : end;
    },
    get endDate() { return this.dateString(this.endStamp); },
    get endsNextDay() { return Number.isFinite(this.endStamp) && this.endDate !== this.startDate; },
    setEnd(stamp) { this.endTime = this.timeString(stamp); },
    setHours(hours) { if (Number.isFinite(this.startStamp)) this.setEnd(this.startStamp + hours * 3600000); },
    moveStart() {
        if (!Number.isFinite(this.startStamp)) return;
        const oldEnd = this.stamp(this.dateString(this.previousStart), this.endTime);
        const duration = (oldEnd <= this.previousStart ? oldEnd + 86400000 : oldEnd) - this.previousStart;
        this.setEnd(this.startStamp + (duration > 0 && duration <= 86400000 ? duration : 3 * 3600000));
        this.previousStart = this.startStamp;
    },
    get minutes() { return Math.round((this.endStamp - this.startStamp) / 60000); },
    get billableHours() { return Math.max(0, Math.ceil(this.minutes / 60)) || 0; },
    get durationLabel() {
        if (!Number.isFinite(this.minutes) || this.minutes <= 0) return 'Periksa tanggal dan jam selesai';
        const hours = Math.floor(this.minutes / 60), minutes = this.minutes % 60;
        return [hours ? hours + ' jam' : '', minutes ? minutes + ' menit' : ''].filter(Boolean).join(' ');
    },
    pkg(room) { return room.packages.find(pkg => String(pkg.id) === String(this.packageIds[room.id])); },
    roomEnd(room) { return this.mode === 'paket' ? this.startStamp + (this.pkg(room)?.hours || 0) * 3600000 : this.endStamp; },
    endLabel(room) { const stamp = this.roomEnd(room); return this.timeString(stamp) + (this.dateString(stamp) !== this.startDate ? ' (keesokan hari)' : ''); },
    standardPrice(room) { return this.mode === 'paket' ? this.pkg(room)?.price || 0 : this.billableHours * room.transit_price_per_hour; },
    roomPrice(room) { return this.roomPrices[room.id] === undefined ? this.standardPrice(room) : Number(this.roomPrices[room.id]) || 0; },
    editRoomPrice(room) {
        if (this.roomPrices[room.id] === undefined) this.roomPrices[room.id] = this.standardPrice(room);
        this.editingPrices[room.id] = true;
        this.$nextTick(() => document.getElementById('transit-price-' + room.id)?.focus());
    },
    resetRoomPrice(room) { delete this.roomPrices[room.id]; delete this.editingPrices[room.id]; },
    get selectedServices() {
        return this.serviceItems.map(item => ({ ...item, service: this.services.find(service => String(service.id) === String(item.service_id)) })).filter(item => item.service);
    },
    toggleService(service) {
        const index = this.serviceItems.findIndex(item => String(item.service_id) === String(service.id));
        if (index >= 0) this.serviceItems.splice(index, 1);
        else this.serviceItems.push({ service_id: String(service.id), qty: 1 });
    },
    hasService(id) { return this.serviceItems.some(item => String(item.service_id) === String(id)); },
    get roomTotal() { return this.selectedRooms.reduce((sum, room) => sum + this.roomPrice(room), 0); },
    get servicesTotal() { return this.selectedServices.reduce((sum, item) => sum + item.service.price * (Number(item.qty) || 0), 0); },
    get total() { return this.roomTotal + this.servicesTotal; },
    get scheduleError() {
        const now = Date.now() + this.clockOffset + this.timezoneOffset * 60000;
        if (!Number.isFinite(this.startStamp)) return 'Isi tanggal dan jam masuk.';
        if (this.startStamp > now) return 'Jam masuk transit tidak boleh melebihi waktu sekarang.';
        if (this.mode === 'manual' && (!Number.isFinite(this.endStamp) || this.minutes <= 0 || this.minutes > 1440)) return 'Isi jam masuk dan jam keluar, dengan durasi maksimal 24 jam.';
        if (this.mode === 'paket' && this.selectedRooms.some(room => !this.pkg(room))) return 'Pilih paket transit untuk setiap kamar.';
        if (this.selectedRooms.some(room => this.roomEnd(room) <= now)) return 'Tanggal dan jam selesai harus setelah waktu sekarang.';
        return '';
    },
    get ready() {
        return this.guestSaved && this.selectedRooms.length > 0 && !this.scheduleError
            && this.selectedRooms.every(room => this.roomPrices[room.id] === undefined || (this.roomPrices[room.id] !== '' && Number.isInteger(Number(this.roomPrices[room.id])) && Number(this.roomPrices[room.id]) >= 0 && Number(this.roomPrices[room.id]) <= 1000000000))
            && this.selectedServices.length === this.serviceItems.length
            && this.serviceItems.every(item => Number.isInteger(Number(item.qty)) && item.qty >= 1 && item.qty <= 1000);
    },
    async complete(event) {
        if (this.submitting) return;
        if (!this.ready) {
            this.errors = { general: [this.scheduleError || 'Periksa data tamu, pilihan kamar, harga, dan layanan tambahan.'] };
            this.$nextTick(() => this.$refs.reservationErrors.focus());
            return;
        }
        if (!event.target.reportValidity()) return;
        this.submitting = true;
        this.errors = {};
        const fields = new FormData(event.target);
        const payload = {
            guest_id: this.form.guest_id, room_ids: this.roomIds, mode: this.mode,
            started_at: this.startDate + ' ' + this.startTime,
            room_prices: Object.fromEntries(this.selectedRooms.filter(room => this.roomPrices[room.id] !== undefined).map(room => [room.id, this.roomPrices[room.id]])),
            services: this.serviceItems.map(item => ({ service_id: item.service_id, qty: item.qty })),
            payment_method: fields.get('payment_method'), received: fields.get('received') || null,
        };
        if (this.mode === 'manual') { payload.ends_at = this.endDate + ' ' + this.endTime; payload.hours = this.billableHours; }
        else payload.packages = Object.fromEntries(this.selectedRooms.map(room => [room.id, this.packageIds[room.id]]));
        try {
            const { data } = await window.axios.post(this.storeUrl, payload, { headers: this.headers() });
            if (!data.redirect) throw Error('Invalid transit response');
            window.location.assign(data.redirect);
        } catch (error) {
            this.errors = this.messages(error);
            this.submitting = false;
            this.$nextTick(() => this.$refs.reservationErrors.focus());
        }
    },
}));
