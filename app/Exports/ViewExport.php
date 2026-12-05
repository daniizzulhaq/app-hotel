<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * Export Excel dari tabel Blade (dipakai Laba Rugi & Riwayat).
 */
class ViewExport implements FromView, ShouldAutoSize
{
    public function __construct(private readonly string $view, private readonly array $data) {}

    public function view(): View
    {
        return view($this->view, $this->data);
    }
}
