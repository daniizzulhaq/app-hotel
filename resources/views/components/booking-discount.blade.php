<fieldset class="space-y-3 rounded-xl border border-slate-200 p-3">
    <legend class="px-1 text-sm font-semibold text-slate-900">Diskon (opsional)</legend>
    <div class="grid min-w-0 grid-cols-3 gap-3">
        <div class="min-w-0">
            <label for="discount_type" class="mb-1.5 block text-sm font-medium">Jenis</label>
            <select id="discount_type" name="discount_type" x-model="discountType" class="form-input">
                <option value="nominal">Rupiah</option>
                <option value="persen">Persen</option>
            </select>
            <x-input-error :messages="$errors->get('discount_type')" />
        </div>
        <div class="col-span-2 min-w-0">
            <label for="discount_value" class="mb-1.5 block text-sm font-medium">Nilai diskon</label>
            <input id="discount_value" name="discount_value" type="number" min="0" :max="discountType === 'persen' ? 100 : grossTotal" step="0.01" x-model="discountValue" placeholder="0" class="form-input">
            <x-input-error :messages="$errors->get('discount_value')" />
        </div>
    </div>
    <p x-show="!validDiscount" x-cloak class="text-sm text-rose-600" role="alert">Diskon harus minimal nol, maksimal 100% atau sebesar total harga kamar.</p>
</fieldset>
