<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Definisi menu aplikasi (sidebar desktop, grid menu HP, bottom nav).
 * Menu yang route-nya belum dibuat tampil sebagai "Segera".
 */
class Menu
{
    private const A = UserRole::Admin;

    private const R = UserRole::Resepsionis;

    private const H = UserRole::Housekeeping;

    private static function definition(): array
    {
        return [
            'Utama' => [
                ['Dashboard', 'dashboard', 'home', [self::A, self::R]],
                ['Status Kamar', 'board.index', 'key', [self::A, self::R]],
                ['Housekeeping', 'housekeeping.index', 'sparkles', [self::A, self::H]],
            ],
            'Kelola' => [
                ['Buku Tamu', 'guests.index', 'book-open', [self::A, self::R]],
                ['Booking', 'bookings.index', 'calendar-days', [self::A, self::R]],
                ['Cekin', 'checkins.index', 'arrow-in', [self::A, self::R]],
                ['Cekout', 'checkouts.index', 'arrow-out', [self::A, self::R]],
                ['Transit', 'transits.index', 'bolt', [self::A, self::R]],
                ['Layanan Tamu', 'stay-services.index', 'plus-circle', [self::A, self::R]],
            ],
            'Keuangan' => [
                ['Pemasukan', 'incomes.index', 'trending-up', [self::A]],
                ['Pengeluaran', 'expenses.index', 'trending-down', [self::A]],
                ['Uang Tunai', 'cash.index', 'wallet', [self::A]],
                ['Laba Rugi', 'profit-loss.index', 'chart-bar', [self::A]],
                ['Riwayat', 'history.index', 'document-text', [self::A, self::R]],
            ],
            'Lanjutan' => [
                ['Hotel', 'hotel.edit', 'building-office', [self::A]],
                ['Karyawan', 'users.index', 'users', [self::A]],
                ['Tipe Kamar', 'room-types.index', 'tag', [self::A]],
                ['Kamar', 'rooms.index', 'squares', [self::A]],
                ['Layanan', 'services.index', 'shopping-bag', [self::A]],
                ['Kinerja', 'performance.index', 'star', [self::A, self::H]],
                ['Pengaturan', 'settings.edit', 'cog', [self::A]],
                ['Info', 'info', 'information-circle', [self::A, self::R, self::H]],
                ['Status', 'app-status', 'shield-check', [self::A]],
            ],
        ];
    }

    /**
     * Grup menu yang boleh dilihat user.
     *
     * @return array<int, array{label: string, items: array<int, array{label: string, route: string, icon: string, available: bool, active: bool, url: ?string, badge: int}>}>
     */
    public static function groupsFor(User $user): array
    {
        $groups = [];

        foreach (self::definition() as $groupLabel => $items) {
            $visible = [];

            foreach ($items as [$label, $route, $icon, $roles]) {
                if (! in_array($user->role, $roles, true)) {
                    continue;
                }

                $visible[] = self::item($label, $route, $icon);
            }

            if ($visible !== []) {
                $groups[] = ['label' => $groupLabel, 'items' => $visible];
            }
        }

        return $groups;
    }

    /**
     * Grid ikon di Home (HP). Urutan & nama mengikuti desain aplikasi mobile.
     * "Layanan" = master layanan untuk admin; untuk resepsionis = layanan tamu.
     */
    public static function homeGridFor(User $user): array
    {
        $isAdmin = $user->role === self::A;

        $definition = [
            'Kelola' => [
                ['Hotel', 'hotel.edit', 'hotel', [self::A]],
                ['Karyawan', 'users.index', 'karyawan', [self::A]],
                ['Tipe', 'room-types.index', 'tipe', [self::A]],
                ['Kamar', 'rooms.index', 'kamar', [self::A]],
                ['Layanan', $isAdmin ? 'services.index' : 'stay-services.index', 'layanan', [self::A, self::R]],
                ['Transit', 'transits.index', 'transit', [self::A, self::R]],
                ['Buku Tamu', 'guests.index', 'buku-tamu', [self::A, self::R]],
                ['Booking', 'bookings.index', 'booking', [self::A, self::R]],
                ['Cekin', 'checkins.index', 'cekin', [self::A, self::R]],
                ['Cekout', 'checkouts.index', 'cekout', [self::A, self::R]],
                ['Riwayat', 'history.index', 'riwayat', [self::A, self::R]],
                ['Kinerja', 'performance.index', 'kinerja', [self::A, self::H]],
            ],
            'Keuangan' => [
                ['Uang Tunai', 'cash.index', 'uang-tunai', [self::A]],
                ['Pemasukan', 'incomes.index', 'pemasukan', [self::A]],
                ['Pengeluaran', 'expenses.index', 'pengeluaran', [self::A]],
                ['Laba Rugi', 'profit-loss.index', 'laba-rugi', [self::A]],
            ],
            'Lanjutan' => [
                ['Pengaturan', 'settings.edit', 'pengaturan', [self::A]],
                ['Info', 'info', 'info', [self::A, self::R, self::H]],
                ['Status', 'app-status', 'status', [self::A]],
            ],
        ];

        $groups = [];

        foreach ($definition as $groupLabel => $items) {
            $visible = [];

            foreach ($items as [$label, $route, $icon, $roles]) {
                if (in_array($user->role, $roles, true)) {
                    $visible[] = self::item($label, $route, $icon);
                }
            }

            if ($visible !== []) {
                $groups[] = ['label' => $groupLabel, 'items' => $visible];
            }
        }

        return $groups;
    }

    /** Navigasi bawah untuk tampilan HP. */
    public static function bottomNavFor(User $user): array
    {
        $home = self::item('Home', $user->homeRoute(), 'home');

        $middle = $user->role === UserRole::Housekeeping
            ? self::item('Kinerja', 'performance.index', 'kinerja')
            : self::item('Kamar', 'board.index', 'pintu');

        return [$home, $middle, self::item('Profil', 'profile.edit', 'profil')];
    }

    private static function item(string $label, string $route, string $icon): array
    {
        $available = Route::has($route);
        $pattern = Str::contains($route, '.') ? Str::before($route, '.').'.*' : $route;

        return [
            'label' => $label,
            'route' => $route,
            'icon' => $icon,
            'available' => $available,
            'active' => request()->routeIs($pattern),
            'url' => $available ? route($route) : null,
            'badge' => $route === 'bookings.index' ? Booking::query()->where('status', BookingStatus::Pending->value)->count() : 0,
        ];
    }
}
