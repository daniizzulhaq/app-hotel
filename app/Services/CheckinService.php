<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CashCategory;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Enums\StayType;
use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\HotelSetting;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use App\Support\TransactionCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CheckinService
{
    public function __construct(
        private readonly BillingCalculator $billing,
        private readonly PaymentService $payments,
        private readonly BookingService $bookings,
    ) {}

    /**
     * Cekin menginap walk-in.
     *
     * @return array{stay: Stay, change: int}
     */
    public function walkIn(array $data, User $user, array $serviceItems = []): array
    {
        return DB::transaction(function () use ($data, $user, $serviceItems) {
            $room = Room::query()->with('roomType')->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            if ($room->status !== RoomStatus::Tersedia) {
                throw new BusinessException("Kamar {$room->number} tidak tersedia (status: {$room->status->label()}).");
            }

            $nights = (int) $data['nights'];
            [$checkedInAt, $planned] = $this->schedule($room, $data, $nights);
            if (! empty($data['checkout_date'])) {
                $nights = $this->billing->nightsBetween($checkedInAt, $planned);
            }

            $servicesTotal = (int) array_sum(array_column($serviceItems, 'subtotal'));
            $nightlyRate = (int) ($data['nightly_rate'] ?? $room->roomType->price_per_night);
            $estimate = $this->billing->estimateMenginap(
                $room->roomType, $nights, $servicesTotal, $planned->format('H:i'), (int) ($data['discount_amount'] ?? 0), $nightlyRate,
                isset($data['checkout_extension_fee']) ? (int) $data['checkout_extension_fee'] : null,
            );
            $paid = (int) ($data['payment_amount'] ?? 0);
            $this->assertNotOverpaid($paid, $estimate['total']);

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $paid, isset($data['received']) ? (int) $data['received'] : null);

            $stay = Stay::query()->create([
                'code' => TransactionCode::next(TransactionCode::STAY, Stay::class),
                'guest_id' => $data['guest_id'],
                'room_id' => $room->id,
                'type' => StayType::Menginap,
                'checked_in_at' => $checkedInAt,
                'planned_checkout_at' => $planned,
                'duration' => $nights,
                'room_price' => $estimate['room_price'],
                'nightly_rate' => $nightlyRate,
                'checkout_extension_hours' => $estimate['checkout_extension_hours'],
                'checkout_extension_fee' => $estimate['checkout_extension_fee'],
                'discount_amount' => $estimate['discount_amount'],
                'tax' => $estimate['tax'],
                'service_charge' => $estimate['service_charge'],
                'total' => $estimate['total'],
                'down_payment' => $paid,
                'status' => StayStatus::Aktif,
                'created_by' => $user->id,
            ]);

            $stay->services()->createMany($serviceItems);

            $servicePaid = min($servicesTotal, max(0, $paid - ($estimate['total'] - $servicesTotal)));
            $this->payments->record($paid, $method, $user, [
                CashCategory::Menginap->value => $paid - $servicePaid,
                CashCategory::Layanan->value => $servicePaid,
            ], $stay, null,
                "Bayar cekin {$stay->code} - Kamar {$room->number}");

            $room->update(['status' => RoomStatus::Terisi]);

            return ['stay' => $stay, 'change' => $change];
        });
    }

    /**
     * Cekin dari booking: DP booking terbawa sebagai uang muka stay.
     *
     * @return array{stay: Stay, change: int}
     */
    public function fromBooking(Booking $booking, array $data, User $user): array
    {
        return DB::transaction(function () use ($booking, $data, $user) {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw new BusinessException('Booking ini sudah diproses atau dibatalkan.');
            }

            if ($booking->check_in_date->isFuture()) {
                throw new BusinessException('Booking belum bisa cekin sebelum tanggal '.tanggal($booking->check_in_date).'.');
            }

            if (! $booking->check_out_date->isFuture()) {
                throw new BusinessException('Tanggal keluar booking sudah lewat. Ubah tanggal booking terlebih dahulu.');
            }

            $room = Room::query()->with('roomType')->whereKey($booking->room_id)->lockForUpdate()->firstOrFail();

            if (! in_array($room->status, [RoomStatus::Tersedia, RoomStatus::Dipesan], true)) {
                throw new BusinessException("Kamar {$room->number} belum siap (status: {$room->status->label()}).");
            }

            $nights = max(1, (int) today()->diffInDays($booking->check_out_date));
            [$checkedInAt, $planned] = $this->schedule($room, $data, $nights, $booking->id);
            $estimate = $this->billing->estimateMenginap(
                $room->roomType, $nights, 0, $planned->format('H:i'), $booking->discount_amount, $booking->nightly_rate,
                isset($data['checkout_extension_fee']) ? (int) $data['checkout_extension_fee'] : null,
            );
            $extra = array_key_exists('settle_balance', $data)
                ? ($data['settle_balance'] ? max(0, $estimate['total'] - $booking->down_payment) : 0)
                : (int) ($data['payment_amount'] ?? 0);
            $this->assertNotOverpaid($booking->down_payment + $extra, $estimate['total']);

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $extra, isset($data['received']) ? (int) $data['received'] : null);

            $stay = Stay::query()->create([
                'code' => TransactionCode::next(TransactionCode::STAY, Stay::class),
                'booking_id' => $booking->id,
                'guest_id' => $booking->guest_id,
                'room_id' => $room->id,
                'type' => StayType::Menginap,
                'checked_in_at' => $checkedInAt,
                'planned_checkout_at' => $planned,
                'duration' => $nights,
                'room_price' => $estimate['room_price'],
                'nightly_rate' => $booking->nightly_rate ?? $room->roomType->price_per_night,
                'discount_amount' => $estimate['discount_amount'],
                'checkout_extension_hours' => $estimate['checkout_extension_hours'],
                'checkout_extension_fee' => $estimate['checkout_extension_fee'],
                'tax' => $estimate['tax'],
                'service_charge' => $estimate['service_charge'],
                'total' => $estimate['total'],
                'down_payment' => $booking->down_payment + $extra,
                'status' => StayStatus::Aktif,
                'created_by' => $user->id,
            ]);

            // Pembayaran DP booking ikut tampil di invoice stay.
            Payment::query()->where('booking_id', $booking->id)->update(['stay_id' => $stay->id]);

            $this->payments->record($extra, $method, $user, [CashCategory::Menginap->value => $extra], $stay, null,
                "Bayar cekin {$stay->code} - Kamar {$room->number}");

            $booking->update(['status' => BookingStatus::CheckedIn]);
            $room->update(['status' => RoomStatus::Terisi]);

            return ['stay' => $stay, 'change' => $change];
        });
    }

    /**
     * Ubah jadwal cekout tamu menginap yang masih aktif (mis. late checkout / tambah malam).
     * Jumlah malam & estimasi harga kamar dihitung ulang dari tanggal cekout baru.
     */
    public function reschedule(Stay $stay, string $date, string $time, ?int $extensionFee = null): Stay
    {
        return DB::transaction(function () use ($stay, $date, $time, $extensionFee) {
            $stay = Stay::query()->whereKey($stay->id)->lockForUpdate()->firstOrFail();

            if ($stay->status !== StayStatus::Aktif || $stay->type !== StayType::Menginap) {
                throw new BusinessException('Jadwal hanya bisa diubah untuk tamu menginap yang masih aktif.');
            }

            $room = Room::query()->with('roomType')->whereKey($stay->room_id)->lockForUpdate()->firstOrFail();
            $planned = Carbon::parse($date)->setTimeFromTimeString($time);
            $nights = $this->billing->nightsBetween($stay->checked_in_at, $planned);

            if ($planned->lessThanOrEqualTo(now())) {
                throw new BusinessException('Jadwal cekout baru harus setelah waktu sekarang.');
            }

            $this->assertScheduleFree($room, $stay->checked_in_at, $planned, $stay->booking_id);

            if ($extensionFee === null && $time === $stay->planned_checkout_at->format('H:i')) {
                $extensionFee = $stay->checkout_extension_fee;
            }

            $estimate = $this->billing->estimateMenginap(
                $room->roomType, $nights, (int) $stay->services()->sum('subtotal'), $time, $stay->discount_amount, $stay->nightlyRate(), $extensionFee,
            );
            $this->assertNotOverpaid($stay->down_payment, $estimate['total']);

            $stay->update([
                'planned_checkout_at' => $planned,
                'duration' => $nights,
                'room_price' => $estimate['room_price'],
                'checkout_extension_hours' => $estimate['checkout_extension_hours'],
                'checkout_extension_fee' => $estimate['checkout_extension_fee'],
                'tax' => $estimate['tax'],
                'service_charge' => $estimate['service_charge'],
                'total' => $estimate['total'],
            ]);

            return $stay;
        });
    }

    /**
     * Tentukan jam masuk & jadwal cekout. Default: jam sekarang & cekout pukul 12.00.
     * Tanggal masuk boleh dipilih; jam otomatis memakai waktu server. Jadwal cekout bisa dipilih sendiri.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function schedule(Room $room, array $data, int $nights, ?int $exceptBookingId = null): array
    {
        $checkedInAt = now();

        if (! empty($data['checkin_date'])) {
            $date = Carbon::createFromFormat('!Y-m-d', $data['checkin_date']);
            if ($date->isFuture()) {
                throw new BusinessException('Tanggal cekin tidak boleh setelah hari ini. Gunakan Booking untuk tanggal mendatang.');
            }
            $checkedInAt = $date->setTimeFromTimeString($checkedInAt->format('H:i:s'));
        }

        if (empty($data['automatic_checkin']) && ! empty($data['checkin_time'])) {
            $checkedInAt->setTimeFromTimeString($data['checkin_time']);

            if ($checkedInAt->greaterThan(now())) {
                throw new BusinessException('Jam masuk tidak boleh lebih dari jam sekarang ('.now()->format('H:i').').');
            }
        }

        $planned = ! empty($data['checkout_date'])
            ? Carbon::createFromFormat('!Y-m-d', $data['checkout_date'])->setTimeFromTimeString($data['checkout_time'] ?? '12:00')
            : $this->billing->plannedCheckout($checkedInAt, $nights, $data['checkout_time'] ?? null);

        if ($planned->lessThanOrEqualTo($checkedInAt)) {
            throw new BusinessException('Tanggal dan jam cekout harus setelah tanggal dan jam cekin.');
        }

        if ($this->billing->nightsBetween($checkedInAt, $planned) > 60) {
            throw new BusinessException('Lama menginap maksimal 60 malam.');
        }

        if ($planned->lessThanOrEqualTo(now())) {
            throw new BusinessException('Jadwal cekout ('.tanggal_jam($planned).') sudah lewat. Ubah tanggal atau jam cekout.');
        }

        $this->assertScheduleFree($room, $checkedInAt, $planned, $exceptBookingId);

        return [$checkedInAt, $planned];
    }

    /**
     * Tidak boleh bentrok dengan booking lain. Bila jam cekout diundur melewati jam cekin standar
     * pada hari tamu booking berikutnya datang, juga ditolak.
     */
    private function assertScheduleFree(Room $room, Carbon $from, Carbon $planned, ?int $exceptBookingId): void
    {
        $this->bookings->assertNoConflict($room, $from->copy()->startOfDay(), $planned, $exceptBookingId);

        $arrival = Booking::query()
            ->with('guest:id,name')
            ->where('room_id', $room->id)
            ->where('status', BookingStatus::Pending->value)
            ->whereDate('check_in_date', $planned->toDateString())
            ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
            ->first();

        $checkinHour = HotelSetting::current()->checkinHour();

        if ($arrival && $planned->format('H:i') > $checkinHour) {
            throw new BusinessException(sprintf(
                'Jam cekout %s melewati jam cekin %s. Kamar %s sudah dibooking %s yang datang %s (%s).',
                $planned->format('H:i'), $checkinHour, $room->number, $arrival->guest->name,
                tanggal($arrival->check_in_date), $arrival->code,
            ));
        }
    }

    private function assertNotOverpaid(int $paid, int $total): void
    {
        if ($paid > $total) {
            throw new BusinessException('Pembayaran ('.rupiah($paid).') melebihi total tagihan ('.rupiah($total).').');
        }
    }
}
