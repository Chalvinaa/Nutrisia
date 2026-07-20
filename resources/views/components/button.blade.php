@props(['variant' => 'primary', 'type' => 'button', 'href' => null, 'icon' => null])

@php
$base = 'inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-medium tracking-wide transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';
$styles = [
    'primary'  => 'bg-accent-500 text-brand-950 shadow-sm hover:bg-accent-600',
    'secondary'=> 'bg-transparent text-accent-700 border border-accent-500 hover:bg-accent-50',
    'ghost'    => 'text-brand-600 hover:bg-accent-50',
    'danger'   => 'bg-white text-rose-700 border border-rose-200 hover:bg-rose-50',
    'accent'   => 'bg-accent-500 text-brand-950 shadow-sm hover:bg-accent-600',
    'dark'     => 'bg-brand-800 text-white hover:bg-brand-900',
];
$cls = $base.' '.($styles[$variant] ?? $styles['primary']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>
        @if($icon)<x-icon :name="$icon" class="w-4 h-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>
        @if($icon)<x-icon :name="$icon" class="w-4 h-4" />@endif
        {{ $slot }}
    </button>
@endif
