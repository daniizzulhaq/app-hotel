{{-- Dipakai untuk PDF (dompdf) dan Excel (FromView). Hanya HTML tabel sederhana. --}}
@if ($pdf)
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 16px; margin: 0; } p { margin: 2px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
    .r { text-align: right; } .b { font-weight: bold; } .sec td { background: #E8F8FB; font-weight: bold; }
    .profit td { border-top: 2px solid #1e293b; font-size: 13px; font-weight: bold; }
</style></head><body>
@endif
<table>
    <tr><td colspan="2"><h1>{{ $hotel->name }}</h1></td></tr>
    <tr><td colspan="2" class="b">LAPORAN LABA RUGI</td></tr>
    <tr><td colspan="2">Periode: {{ $period->label() }}</td></tr>
</table>
<table>
    <thead><tr><th>Keterangan</th><th class="r">Jumlah (Rp)</th></tr></thead>
    <tbody>
        <tr class="sec"><td colspan="2">PEMASUKAN</td></tr>
        @foreach ($income as $cat => $value)
            <tr><td>{{ $cat }}</td><td class="r">{{ $pdf ? rupiah($value, false) : $value }}</td></tr>
        @endforeach
        <tr><td class="b">Total Pemasukan</td><td class="r b">{{ $pdf ? rupiah($totalIncome, false) : $totalIncome }}</td></tr>

        <tr class="sec"><td colspan="2">PENGELUARAN</td></tr>
        @forelse ($expense as $cat => $value)
            <tr><td>{{ $cat }}</td><td class="r">{{ $pdf ? rupiah($value, false) : $value }}</td></tr>
        @empty
            <tr><td>-</td><td class="r">0</td></tr>
        @endforelse
        <tr><td class="b">Total Pengeluaran</td><td class="r b">{{ $pdf ? rupiah($totalExpense, false) : $totalExpense }}</td></tr>

        <tr class="profit"><td>{{ $profit >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</td><td class="r">{{ $pdf ? rupiah($profit, false) : $profit }}</td></tr>
    </tbody>
</table>
@if ($pdf)
<p style="margin-top: 16px; color: #64748b;">Dicetak {{ tanggal_jam(now()) }}</p>
</body></html>
@endif
