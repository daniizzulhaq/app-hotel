<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CashCategory;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\StayStatus;
use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use App\Support\TransactionCode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly BillingCalculator $billing,
    ) {}

    /**
     * Kamar yang bisa dibooking untuk rentang [from, to): tidak perbaikan,
     * tidak ada booking aktif yang beririsan, dan tidak ada tamu aktif yang
     * jadwal cekoutnya melewati tanggal masuk.
     */
    public function availableRooms(string $from, string $to, ?int $exceptBookingId = null): Collection
    {
        return Room::query()
            ->with('roomType:id,name,price_per_night,capacity')
            ->where('status', '!=', RoomStatus::Perbaikan->value)
            ->whereDoesntHave('bookings', fn (Builder $q) => $q->overlapping($from, $to)
                ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId)))
            ->whereDoesntHave('stays', fn (Builder $q) => $q->where('status', StayStatus::Aktif->value)
                ->whereDate('planned_checkout_at', '>', $from))
            ->orderBy('floor')
            ->orderBy('number')
            ->get()
            ->sortBy('roomType.price_per_night')->values();
    }

    /**
     * Simpan semua kamar dan data tamu sekaligus; DP dibagi sesuai nilai setiap kamar.
     *
     * @return array{bookings: Collection<int, Booking>, change: int}
     */
    public function createMany(array $data, User $user): array
    {
        return DB::transaction(function () use ($data, $user) {
            $ids = $data['room_ids'] ?? [$data['room_id']];
            $rooms = Room::query()->with('roomType')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($rooms->isEmpty() || $rooms->count() !== count($ids)) {
                throw new BusinessException('Pilihan kamar tidak valid. Pilih kembali kamar yang tersedia.');
            }

            $nights = (int) Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
            $prices = $rooms->mapWithKeys(function (Room $room) use ($data, $nights) {
                $this->assertRoomBookable($room, $data['check_in_date'], $data['check_out_date']);

                return [$room->id => $this->billing->estimateMenginap($room->roomType, $nights)['total']];
            });
            $grossTotal = (int) $prices->sum();
            $discount = $this->billing->discount($grossTotal, $data['discount_type'] ?? 'nominal', (float) ($data['discount_value'] ?? 0));
            $total = $grossTotal - $discount;
            $dp = (int) ($data['down_payment'] ?? 0);
            if ($dp > $total) {
                throw new BusinessException('DP tidak boleh melebihi total tagihan booking.');
            }
            $change = $dp > 0 ? $this->payments->change(
                PaymentMethod::from($data['payment_method']), $dp,
                isset($data['received']) ? (int) $data['received'] : null,
            ) : 0;

            $guestId = $data['guest_id'] ?? null;
            if (! empty($data['name'])) {
                $guest = $guestId ? Guest::query()->whereKey($guestId)->lockForUpdate()->firstOrFail() : new Guest;
                $guest->fill(array_intersect_key($data, array_flip($guest->getFillable())))->save();
                $guestId = $guest->id;
            }

            $bookings = new Collection;
            $invoiceGroup = $rooms->count() > 1 ? (string) Str::uuid() : null;
            $cumulativePrice = 0;
            $allocatedDiscount = 0;
            $allocated = 0;
            foreach ($rooms as $room) {
                $cumulativePrice += $prices[$room->id];
                $cumulativeDiscount = $grossTotal > 0 ? (int) round($discount * $cumulativePrice / $grossTotal) : 0;
                $roomDiscount = $cumulativeDiscount - $allocatedDiscount;
                $allocatedDiscount = $cumulativeDiscount;
                $cumulativeDp = $total > 0 ? (int) round($dp * ($cumulativePrice - $cumulativeDiscount) / $total) : 0;
                $allocation = $cumulativeDp - $allocated;
                $allocated = $cumulativeDp;
                $bookings->push($this->create(array_replace($data, [
                    'guest_id' => $guestId, 'room_id' => $room->id,
                    'invoice_group' => $invoiceGroup,
                    'discount_amount' => $roomDiscount,
                    'down_payment' => $allocation, 'received' => $allocation,
                ]), $user));
            }

            return ['bookings' => $bookings, 'change' => $change];
        });
    }

    /** Booking aktif lain yang bentrok dengan kamar & rentang tanggal ini. */
    public function conflict(int $roomId, string $from, string $to, ?int $exceptBookingId = null): ?Booking
    {
        return Booking::query()
            ->where('room_id', $roomId)
            ->overlapping($from, $to)
            ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
            ->with('guest:id,name')
            ->first();
    }

    public function assertNoConflict(Room $room, CarbonInterface|string $from, CarbonInterface|string $to, ?int $exceptBookingId = null): void
    {
        $from = Carbon::parse($from)->toDateString();
        $to = Carbon::parse($to)->toDateString();

        if ($from === $to) {
            $to = Carbon::parse($to)->addDay()->toDateString();
        }

        if ($booking = $this->conflict($room->id, $from, $to, $exceptBookingId)) {
            throw new BusinessException(sprintf(
                'Kamar %s sudah dibooking %s (%s s/d %s, %s).',
                $room->number, $booking->guest->name, tanggal($booking->check_in_date, 'j M'),
                tanggal($booking->check_out_date, 'j M Y'), $booking->code,
            ));
        }
    }

    private function assertRoomBookable(Room $room, string $from, string $to, ?int $exceptBookingId = null): void
    {
        if ($room->status === RoomStatus::Perbaikan) {
            throw new BusinessException("Kamar {$room->number} sedang perbaikan.");
        }

        $this->assertNoConflict($room, $from, $to, $exceptBookingId);

        $busy = $room->stays()
            ->where('status', StayStatus::Aktif->value)
            ->whereDate('planned_checkout_at', '>', $from)
            ->exists();

        if ($busy) {
            throw new BusinessException("Kamar {$room->number} masih ditempati tamu pada tanggal tersebut.");
        }
    }

    public function create(array $data, User $user): Booking
    {
        return DB::transaction(function () use ($data, $user) {
            $room = Room::query()->with('roomType')->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $this->assertRoomBookable($room, $data['check_in_date'], $data['check_out_date']);

            $dp = (int) ($data['down_payment'] ?? 0);

            $nights = (int) Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
            $gross = $this->billing->estimateMenginap($room->roomType, $nights)['total'];
            $discount = $data['discount_amount'] ?? $this->billing->discount(
                $gross, $data['discount_type'] ?? 'nominal', (float) ($data['discount_value'] ?? 0),
            );

            $booking = Booking::query()->create([
                'code' => TransactionCode::next(TransactionCode::BOOKING, Booking::class),
                'invoice_group' => $data['invoice_group'] ?? null,
                'nightly_rate' => $room->roomType->price_per_night,
                'discount_amount' => $discount,
                'guest_id' => $data['guest_id'],
                'room_id' => $room->id,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'down_payment' => $dp,
                'status' => BookingStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $booking->setRelation('room', $room);
            if ($dp > $this->billing->forBooking($booking)['total']) {
                throw new BusinessException('DP tidak boleh melebihi total tagihan booking.');
            }

            if ($dp > 0) {
                $this->payments->change(PaymentMethod::from($data['payment_method']), $dp, isset($data['received']) ? (int) $data['received'] : null);
                $this->payments->record(
                    $dp, PaymentMethod::from($data['payment_method']), $user,
                    [CashCategory::DpBooking->value => $dp], null, $booking,
                    "DP booking {$booking->code} - Kamar {$room->number}",
                );
            }

            $this->syncRoom($room);

            return $booking;
        });
    }

    public function update(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw new BusinessException('Hanya booking berstatus menunggu yang bisa diubah.');
            }

            $data += $booking->only(['guest_id', 'room_id', 'notes']);

            $oldRoomId = $booking->room_id;
            $rooms = Room::query()->with('roomType')->whereIn('id', array_unique([$oldRoomId, (int) $data['room_id']]))->lockForUpdate()->get()->keyBy('id');
            $room = $rooms[(int) $data['room_id']];

            $this->assertRoomBookable($room, $data['check_in_date'], $data['check_out_date'], $booking->id);

            $nightlyRate = $oldRoomId === $room->id ? $booking->nightly_rate : $room->roomType->price_per_night;
            $discount = $booking->discount_amount;
            if (array_key_exists('discount_value', $data)) {
                $nights = (int) Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
                $gross = $this->billing->estimateMenginap($room->roomType, $nights, nightlyRate: $nightlyRate)['total'];
                $discount = $this->billing->discount($gross, $data['discount_type'] ?? 'nominal', (float) ($data['discount_value'] ?? 0));
            }

            $booking->update([
                'guest_id' => $data['guest_id'],
                'room_id' => $room->id,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'notes' => $data['notes'] ?? null,
                'nightly_rate' => $nightlyRate,
                'discount_amount' => $discount,
            ]);

            // Reload the selected room if the booking was moved to another room.
            $booking->setRelation('room', $room);
            if ($booking->down_payment > $this->billing->forBooking($booking)['total']) {
                throw new BusinessException('Total booking baru kurang dari pembayaran yang sudah diterima. Periksa tanggal, pilihan kamar, atau diskon.');
            }

            $rooms->each(fn (Room $r) => $this->syncRoom($r));

            return $booking;
        });
    }

    public function pay(Booking $booking, array $data, User $user): array
    {
        return DB::transaction(function () use ($booking, $data, $user) {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw new BusinessException('Pembayaran booking hanya bisa dilakukan sebelum tamu cekin dan selama booking belum dibatalkan.');
            }

            $bill = $this->billing->forBooking($booking);
            $amount = (int) $data['payment_amount'];
            if ($amount <= 0 || $amount > $bill['due']) {
                throw new BusinessException('Jumlah bayar harus lebih dari nol dan tidak boleh melebihi sisa tagihan '.rupiah($bill['due']).'.');
            }

            $method = PaymentMethod::from($data['payment_method']);
            $change = $this->payments->change($method, $amount, isset($data['received']) ? (int) $data['received'] : null);

            $this->payments->record($amount, $method, $user, [CashCategory::DpBooking->value => $amount], null, $booking,
                "Pembayaran booking {$booking->code} - Kamar {$booking->room->number}");
            $booking->increment('down_payment', $amount);

            return ['booking' => $booking, 'change' => $change];
        });
    }

    /** Batalkan booking. DP yang sudah dibayar tetap tercatat sebagai pemasukan (hangus). */
    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw new BusinessException('Booking ini tidak bisa dibatalkan.');
            }

            $booking->update(['status' => BookingStatus::Cancelled]);

            $room = Room::query()->whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $this->syncRoom($room);
        });
    }

    /**
     * Sinkronkan status kamar dengan booking hari ini:
     * tersedia ⇄ dipesan (status lain tidak disentuh).
     */
    public function syncRoom(Room $room): void
    {
        $hasArrival = $room->bookings()->overlapping(today()->toDateString(), today()->addDay()->toDateString())->exists();

        if ($room->status === RoomStatus::Tersedia && $hasArrival) {
            $room->update(['status' => RoomStatus::Dipesan]);
        } elseif ($room->status === RoomStatus::Dipesan && ! $hasArrival) {
            $room->update(['status' => RoomStatus::Tersedia]);
        }
    }

    /** Dipanggil scheduler harian & saat dashboard dibuka. */
    public function syncAllRooms(): int
    {
        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();
        $arrival = fn (Builder $q) => $q->overlapping($today, $tomorrow);

        $booked = Room::query()->where('status', RoomStatus::Tersedia->value)->whereHas('bookings', $arrival)
            ->update(['status' => RoomStatus::Dipesan->value]);

        $released = Room::query()->where('status', RoomStatus::Dipesan->value)->whereDoesntHave('bookings', $arrival)
            ->update(['status' => RoomStatus::Tersedia->value]);

        return $booked + $released;
    }
}
