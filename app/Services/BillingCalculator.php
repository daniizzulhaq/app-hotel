<?php

namespace App\Services;

use App\Enums\StayType;
use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\HotelSetting;
use App\Models\RoomType;
use App\Models\Stay;
use App\Models\TransitPackage;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Semua perhitungan tagihan ada di sini (tanpa menyimpan ke database).
 *
 * Aturan:
 * - Menginap: kamar + layanan + perpanjangan cekout + denda, kemudian dikurangi diskon.
 *   Perpanjangan yang sudah dibayar tidak ditagih ulang.
 * - Transit: harga paket/jam sudah final (tanpa pajak & service). Lewat waktu dikenai
 *   jam tambahan = ceil(menit lewat ÷ 60) × harga jam tambahan tipe kamar.
 */
class BillingCalculator
{
    public function settings(): HotelSetting
    {
        return HotelSetting::current();
    }

    /** Total tanpa biaya pajak atau service. Field nol dipertahankan untuk kompatibilitas data. */
    public function charges(int $base): array
    {
        return ['tax' => 0, 'service_charge' => 0, 'total' => $base];
    }

    public function forBooking(Booking $booking): array
    {
        $booking->loadMissing('room.roomType');
        $estimate = $this->estimateMenginap($booking->room->roomType, $booking->nights(), discount: $booking->discount_amount, nightlyRate: $booking->nightly_rate);

        return $estimate + [
            'paid' => $booking->down_payment,
            'due' => max(0, $estimate['total'] - $booking->down_payment),
        ];
    }

    public function estimateMenginap(RoomType $type, int $nights, int $servicesTotal = 0, string $checkoutTime = '12:00', int $discount = 0, ?int $nightlyRate = null, ?int $extensionFee = null): array
    {
        $roomPrice = ($nightlyRate ?? $type->price_per_night) * $nights;
        $extension = $this->checkoutExtension($checkoutTime, $extensionFee);
        $charges = $this->charges($roomPrice + $servicesTotal + $extension['checkout_extension_fee']);

        if ($discount < 0 || $discount > $charges['total']) {
            throw new BusinessException('Diskon tidak boleh melebihi total tagihan.');
        }

        return ['room_price' => $roomPrice, 'discount_amount' => $discount, 'gross_total' => $charges['total']]
            + $extension + array_replace($charges, ['total' => $charges['total'] - $discount]);
    }

    public function checkoutExtension(string $time, ?int $fee = null): array
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $minutes = max(0, $hour * 60 + $minute - 12 * 60);

        $hours = (int) ceil($minutes / 60);
        if ($fee !== null) {
            if ($fee < 0 || ($hours === 0 && $fee > 0)) {
                throw new BusinessException('Biaya undur cekout hanya boleh diisi untuk jadwal setelah pukul 12.00.');
            }

            return ['checkout_extension_hours' => $hours, 'checkout_extension_fee' => $hours > 0 ? $fee : 0];
        }
        $rate = $this->settings()->late_fee_per_hour;
        if ($hours > 0 && $rate <= 0) {
            throw new BusinessException('Atur tarif perpanjangan cekout di Pengaturan sebelum mengundur jam cekout.');
        }

        return ['checkout_extension_hours' => $hours, 'checkout_extension_fee' => $hours * $rate];
    }

    /** Diskon dari total tagihan; disimpan sebagai nominal tetap. */
    public function discount(int $gross, ?string $type, float $value): int
    {
        if ($value < 0 || ($type === 'persen' && $value > 100)) {
            throw new BusinessException('Diskon persen harus antara 0 sampai 100.');
        }
        $discount = (int) round($type === 'persen' ? $gross * $value / 100 : $value);
        if ($discount > $gross) {
            throw new BusinessException('Diskon tidak boleh melebihi total tagihan.');
        }

        return $discount;
    }

    /**
     * Jadwal cekout menginap: tanggal cekin + N malam, pada jam cekout.
     * $time (format H:i) dipakai bila resepsionis mengisi jam cekout sendiri;
     * kosong = jam cekout standar pukul 12.00.
     */
    public function plannedCheckout(CarbonInterface $checkedInAt, int $nights, ?string $time = null): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', $time ?: '12:00'));

        return Carbon::parse($checkedInAt)->startOfDay()->addDays($nights)->setTime($h, $m);
    }

    /** Cekin dan cekout pada tanggal yang sama tetap dihitung satu malam. */
    public function nightsBetween(CarbonInterface|string $from, CarbonInterface|string $to): int
    {
        return max(1, (int) Carbon::parse($from)->startOfDay()->diffInDays(Carbon::parse($to)->startOfDay(), false));
    }

    /**
     * Harga transit: paket (harus milik tipe kamar & aktif) atau jam manual × harga/jam.
     *
     * @return array{hours: int, price: int, package: ?TransitPackage}
     */
    public function transitPrice(RoomType $type, ?int $packageId, ?int $hours): array
    {
        if ($packageId) {
            $package = $type->transitPackages()->whereKey($packageId)->where('is_active', true)->first();

            if (! $package) {
                throw new BusinessException('Paket transit tidak ditemukan untuk tipe kamar ini.');
            }

            return ['hours' => $package->hours, 'price' => $package->price, 'package' => $package];
        }

        if (! $hours || $hours < 1) {
            throw new BusinessException('Isi jumlah jam transit minimal 1 jam.');
        }

        return ['hours' => $hours, 'price' => $hours * $type->transit_price_per_hour, 'package' => null];
    }

    /** Menit lewat dari jadwal cekout (0 jika belum lewat). */
    public function overMinutes(Stay $stay, CarbonInterface $at): int
    {
        return max(0, (int) floor($stay->planned_checkout_at->diffInMinutes($at, false)));
    }

    /**
     * Rincian tagihan stay pada waktu $at.
     * Stay harus sudah memuat relasi room.roomType dan services.
     */
    public function forStay(Stay $stay, ?CarbonInterface $at = null): array
    {
        $at ??= now();
        $servicesTotal = (int) $stay->services->sum('subtotal');
        $overMinutes = $this->overMinutes($stay, $at);
        $overHours = $overMinutes > 0 ? (int) ceil($overMinutes / 60) : 0;

        if ($stay->type === StayType::Transit) {
            $extraFee = $overHours * $stay->room->roomType->extra_hour_price;
            $bill = [
                'extra_hours' => $overHours,
                'extra_hour_fee' => $extraFee,
                'late_hours' => 0,
                'late_fee' => 0,
                'tax' => 0,
                'service_charge' => 0,
                'total' => $stay->room_price + $servicesTotal + $extraFee,
            ];
        } else {
            // Jam perpanjangan yang sudah dibayar tidak ditagih dua kali saat cekout.
            $extensionMinutes = max(0, $stay->planned_checkout_at->hour * 60 + $stay->planned_checkout_at->minute - 720);
            $lateHours = $stay->checkout_extension_hours > 0
                ? max(0, (int) ceil(($extensionMinutes + $overMinutes) / 60) - $stay->checkout_extension_hours)
                : $overHours;
            $lateFee = $lateHours * $this->settings()->late_fee_per_hour;
            $bill = [
                'extra_hours' => 0,
                'extra_hour_fee' => 0,
                'late_hours' => $lateHours,
                'late_fee' => $lateFee,
            ] + $this->charges($stay->room_price + $servicesTotal + $stay->checkout_extension_fee + $lateFee);
            $bill['total'] = max(0, $bill['total'] - $stay->discount_amount);
        }

        return $bill + [
            'room_price' => $stay->room_price,
            'checkout_extension_hours' => $stay->checkout_extension_hours,
            'checkout_extension_fee' => $stay->checkout_extension_fee,
            'discount_amount' => $stay->discount_amount,
            'services_total' => $servicesTotal,
            'over_minutes' => $overMinutes,
            'paid' => $stay->down_payment,
            'due' => max(0, $bill['total'] - $stay->down_payment),
        ];
    }
}
