@props(['transit' => false])
<div class="mb-5">
    <a href="{{ route('checkins.index') }}" class="mb-3 inline-flex min-h-touch items-center gap-1 text-sm font-semibold text-slate-500"><x-icon name="chevron-left" class="h-4 w-4" /> Tamu Cekin</a>
    <nav class="grid grid-cols-2 gap-2 rounded-2xl border border-slate-200 bg-white p-1.5 sm:max-w-md" aria-label="Jenis cekin">
        <a href="{{ route('checkins.create', request()->only('guest', 'room')) }}" @if (!$transit) aria-current="page" @endif class="btn {{ !$transit ? 'bg-brand-500 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}"><x-icon name="arrow-in" /> Full Day</a>
        <a href="{{ route('transits.create', request()->only('guest', 'room')) }}" @if ($transit) aria-current="page" @endif class="btn {{ $transit ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}"><x-icon name="clock" /> Transit</a>
    </nav>
</div>
