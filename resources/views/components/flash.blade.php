{{-- Pesan sukses / error dari session --}}
@foreach (['success' => ['bg-emerald-50 border-emerald-200 text-emerald-800', 'check-circle'], 'error' => ['bg-rose-50 border-rose-200 text-rose-800', 'exclamation']] as $key => [$classes, $icon])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-transition
             x-init="setTimeout(() => show = false, {{ $key === 'success' ? 5000 : 10000 }})"
             class="mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $classes }}" role="alert">
            <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
            <p class="flex-1">{{ session($key) }}</p>
            <button type="button" @click="show = false" class="-m-2 p-2 opacity-60 hover:opacity-100" aria-label="Tutup">
                <x-icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach
