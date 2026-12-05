<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (kamar tidak tersedia, bentrok booking, dll).
 * Otomatis diubah menjadi pesan error + kembali ke form (lihat bootstrap/app.php).
 */
class BusinessException extends RuntimeException
{
}
