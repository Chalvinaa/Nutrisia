@props(['label', 'value', 'unit' => '', 'tone' => 'slate'])
@php
$map = [
    'kalori' => 'text-accent-600','karbo' => 'text-amber-600','protein' => 'text-brand-600',
    'lemak' => 'text-violet-600','natrium' => 'text-sky-600','serat' => 'text-emerald-600','slate' => 'text-slate-600',
];
@endphp
<div class="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2.5 text-center">
    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
    <p class="mt-1 text-lg font-bold tabular {{ $map[$tone] ?? $map['slate'] }}">{{ $value }}<span class="ml-0.5 text-[10px] font-medium text-slate-400">{{ $unit }}</span></p>
</div>
