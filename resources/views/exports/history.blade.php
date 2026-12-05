{{-- Dipakai untuk PDF (dompdf) dan Excel (FromView). --}}
@if ($pdf)
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
    h1 { font-size: 14px; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .data { margin-top: 10px; }
    .data th, .data td { padding: 4px 5px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    .data th { background: #f1f5f9; text-transform: uppercase; font-size: 8px; }
    .r { text-align: right !important; } .b { font-weight: bold; }
</style></head><body>
@endif
<table>
    <tr><td colspan="10"><h1>{{ $hotel->name }}</h1></td></tr>
    <tr><td colspan="10" class="b">RIWAYAT TRANSAKSI MENGINAP DAN TRANSIT</td></tr>
    <tr><td colspan="10">Periode: {{ $period->label() }} · {{ $stays->count() }} transaksi</td></tr>
</table>
<table class="data">
    <thead>
        <tr>
            <th>Kode</th><th>Tamu</th><th>No. HP</th><th>Kamar</th><th>Jenis</th><th>Durasi</th>
            <th>Cekin</th><th>Cekout</th><th>Status</th><th class="r">Total (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($stays as $stay)
            <tr>
                <td>{{ $stay->code }}</td>
                <td>{{ $stay->guest->name }}</td>
                <td>{{ $stay->guest->phone }}</td>
                <td>{{ $stay->room->number }}</td>
                <td>{{ $stay->type->label() }}</td>
                <td>{{ $stay->duration }} {{ $stay->type->unit() }}</td>
                <td>{{ $stay->checked_in_at->format('d/m/Y H:i') }}</td>
                <td>{{ $stay->checked_out_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td>{{ $stay->status->label() }}</td>
                <td class="r">{{ $pdf ? rupiah($stay->total, false) : $stay->total }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="9" class="b r">TOTAL</td>
            <td class="r b">{{ $pdf ? rupiah($total, false) : $total }}</td>
        </tr>
    </tbody>
</table>
@if ($pdf)
<p style="margin-top: 12px; color: #64748b;">Dicetak {{ tanggal_jam(now()) }}</p>
</body></html>
@endif
