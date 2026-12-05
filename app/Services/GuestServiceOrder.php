<?php

namespace App\Services;

use App\Enums\StayStatus;
use App\Exceptions\BusinessException;
use App\Models\Service;
use App\Models\Stay;
use App\Models\StayService;
use Illuminate\Support\Facades\DB;

/**
 * Layanan tamu (sarapan, laundry, dll) untuk stay aktif. Dibayar saat cekout.
 */
class GuestServiceOrder
{
    public function add(Stay $stay, Service $service, int $qty): StayService
    {
        return DB::transaction(function () use ($stay, $service, $qty) {
            $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();

            if ($stay->status !== StayStatus::Aktif) {
                throw new BusinessException('Layanan hanya bisa ditambahkan ke tamu yang masih aktif.');
            }

            if (! $service->is_active) {
                throw new BusinessException("Layanan {$service->name} sedang tidak aktif.");
            }

            return $stay->services()->create([
                'service_id' => $service->id,
                'qty' => $qty,
                'price' => $service->price,
                'subtotal' => $service->price * $qty,
            ]);
        });
    }

    public function remove(StayService $item): void
    {
        DB::transaction(function () use ($item) {
            $stay = Stay::query()->whereKey($item->stay_id)->lockForUpdate()->firstOrFail();

            if ($stay->status !== StayStatus::Aktif) {
                throw new BusinessException('Layanan pada stay yang sudah cekout tidak bisa dihapus.');
            }

            $item->delete();
        });
    }
}
