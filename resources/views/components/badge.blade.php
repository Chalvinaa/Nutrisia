@props(['color' => 'slate', 'dot' => false])
@php
$map = [
    'green'  => 'bg-brand-50 text-brand-700 ring-brand-600/20',
    'amber'  => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'red'    => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    'blue'   => 'bg-sky-50 text-sky-700 ring-sky-600/20',
    'slate'  => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
];
$dotMap = [
    'green' => 'bg-brand-500','amber' => 'bg-amber-500','red' => 'bg-rose-500',
    'blue' => 'bg-sky-500','slate' => 'bg-slate-400','violet' => 'bg-violet-500',
];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.($map[$color] ?? $map['slate'])]) }}>
    @if($dot)<span class="w-1.5 h-1.5 rounded-full {{ $dotMap[$color] ?? $dotMap['slate'] }}"></span>@endif
    {{ $slot }}
</span>
