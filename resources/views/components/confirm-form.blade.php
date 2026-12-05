{{--
    Tombol + dialog konfirmasi (pengganti confirm() bawaan browser).
    <x-confirm-form :action="route(...)" method="DELETE" title="Hapus?" message="..." confirm="Hapus">Hapus</x-confirm-form>
--}}
@props(['action', 'method' => 'DELETE', 'title' => 'Yakin?', 'message' => '', 'confirm' => 'Ya, lanjutkan', 'tone' => 'danger', 'buttonClass' => 'btn-sm bg-rose-50 text-rose-700 hover:bg-rose-100'])
<div x-data="{ open: false }" class="inline">
    <button type="button" @click="open = true" class="{{ $buttonClass }}" {{ $attributes }}>{{ $slot }}</button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-slate-900/50" @click="open = false"></div>
            <div x-show="open" x-transition class="relative w-full max-w-sm rounded-2xl bg-white p-6 text-left shadow-xl" role="dialog" aria-modal="true">
                <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full {{ $tone === 'danger' ? 'bg-rose-100 text-rose-600' : 'bg-brand-100 text-brand-600' }}">
                    <x-icon name="exclamation" class="h-6 w-6" />
                </div>
                <h3 class="text-lg font-bold text-slate-900">{{ $title }}</h3>
                @if ($message)
                    <p class="mt-1 text-sm text-slate-600">{{ $message }}</p>
                @endif
                <form method="POST" action="{{ $action }}" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    @csrf
                    @method($method)
                    <button type="button" class="btn-secondary" @click="open = false">Batal</button>
                    <button type="submit" class="{{ $tone === 'danger' ? 'btn-danger' : 'btn-primary' }}">{{ $confirm }}</button>
                </form>
            </div>
        </div>
    </template>
</div>
