@props(['label' => null, 'name', 'value' => '', 'placeholder' => '', 'rows' => 4, 'hint' => null])
<div>
    @if($label)<label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $label }}</label>@endif
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none']) }}>{{ $value }}</textarea>
    @if($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
</div>
