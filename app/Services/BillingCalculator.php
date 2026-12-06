<?php

namespace App\Services;

use App\Enums\StayType;
use App\Exceptions\BusinessException;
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
 * - Menginap: kamar (harga/malam × malam) + layanan + denda telat, lalu pajak & service
 *   dihitung dari jumlah tersebut. Denda telat = jam telat (dibulatkan ke atas) × denda/jam.
 * - Transit: harga paket/jam sudah final (tanpa pajak & service). Lewat waktu dikenai
 *   jam tambahan = ceil(menit lewat ÷ 60) × harga jam tambahan tipe kamar.
 */
class BillingCalculator
{
    public function settings(): HotelSetting
    {
        return HotelSetting::current();
    }

    /** Pajak + service dari sebuah dasar pengenaan. */
    public function charges(int $base): array
    {
        $settings = $this->settings();
        $tax = (int) round($base * $settings->tax_percent / 100);
        $service = (int) round($base * $settings->service_percent / 100);

        return ['tax' => $tax, 'service_charge' => $service, 'total' => $base + $tax + $service];
    }

    public function estimateMenginap(RoomType $type, int $nights, int $servicesTotal = 0): array
    {
        $roomPrice = $type->price_per_night * $nights;

        return ['room_price' => $roomPrice] + $this->charges($roomPrice + $servicesTotal);
    }

    /**
     * Jadwal cekout menginap: tanggal cekin + N malam, pada jam cekout.
     * $time (format H:i) dipakai bila resepsionis mengisi jam cekout sendiri;
     * kosong = jam cekout standar dari Pengaturan.
     */
    public function plannedCheckout(CarbonInterface $checkedInAt, int $nights, ?string $time = null): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', substr($time ?: (string) $this->settings()->checkout_time, 0, 5)));

        return Carbon::parse($checkedInAt)->startOfDay()->addDays($nights)->setTime($h, $m);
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
            $lateFee = $overHours * $this->settings()->late_fee_per_hour;
            $bill = [
                'extra_hours' => 0,
                'extra_hour_fee' => 0,
                'late_hours' => $overHours,
                'late_fee' => $lateFee,
            ] + $this->charges($stay->room_price + $servicesTotal + $lateFee);
        }

        return $bill + [
            'room_price' => $stay->room_price,
            'services_total' => $servicesTotal,
            'over_minutes' => $overMinutes,
            'paid' => $stay->down_payment,
            'due' => max(0, $bill['total'] - $stay->down_payment),
        ];
    }
}
