@props(['room'])
<x-confirm-form :action="route('board.clean', $room)" method="PATCH" tone="brand"
    :title="'Kamar '.$room->number.' sudah dibersihkan?'"
    message="Kamar akan kembali Tersedia dan bisa dipakai tamu berikutnya. Jika ada booking hari ini, kamar akan berstatus Dipesan."
    confirm="Ya, sudah dibersihkan"
    button-class="btn w-full bg-emerald-600 px-2 text-xs text-white hover:bg-emerald-700 focus:ring-emerald-500">
    <x-icon name="check-circle" class="h-4 w-4 shrink-0" /> Sudah dibersihkan
</x-confirm-form>
