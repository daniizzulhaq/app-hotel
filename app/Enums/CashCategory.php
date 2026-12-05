<?php

namespace App\Enums;

/**
 * Kategori pemasukan otomatis. Kategori manual (pengeluaran, lain-lain)
 * disimpan sebagai string bebas di cash_transactions.category.
 */
enum CashCategory: string
{
    case Menginap = 'Menginap';
    case Transit = 'Transit';
    case Layanan = 'Layanan';
    case DpBooking = 'DP Booking';
    case LainLain = 'Lain-lain';
}
