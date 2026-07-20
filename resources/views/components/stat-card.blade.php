@props(['label', 'value', 'icon' => 'dashboard', 'tone' => 'green', 'sub' => null, 'href' => null])
@php
$tones = [
    'green'  => ['bg' => 'bg-brand-600/10', 'fg' => 'text-brand-700', 'bar' => 'from-brand-500 to-brand-600'],
    'amber'  => ['bg' => 'bg-amber-500/10', 'fg' => 'text-amber-600', 'bar' => 'from-amber-400 to-amber-500'],
    'sky'    => ['bg' => 'bg-sky-500/10', 'fg' => 'text-sky-600', 'bar' => 'from-sky-400 to-sky-500'],
    'violet' => ['bg' => 'bg-violet-500/10', 'fg' => 'text-violet-600', 'bar' => 'from-violet-400 to-violet-500'],
    'rose'   => ['bg' => 'bg-rose-500/10', 'fg' => 'text-rose-600', 'bar' => 'from-rose-400 to-rose-500'],
];
$t = $tones[$tone] ?? $tones['green'];
$tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="card-clinical p-5 relative overflow-hidden group @if($href) hover:-translate-y-0.5 transition @endif">
    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $t['bar'] }}"></div>
    <div class="flex items-start justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</p>
            <p class="mt-2 text-3xl font-bold tabular text-brand-950">{{ $value }}</p>
            @if($sub)<p class="mt-1 text-xs text-slate-400">{{ $sub }}</p>@endif
        </div>
        <span class="grid place-items-center w-11 h-11 rounded-xl {{ $t['bg'] }} {{ $t['fg'] }}">
            <x-icon :name="$icon" class="w-6 h-6" />
        </span>
    </div>
</{{ $tag }}>
