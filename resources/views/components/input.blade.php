@props(['label' => null, 'name', 'type' => 'text', 'value' => '', 'placeholder' => '', 'hint' => null, 'required' => false, 'unit' => null])
<div>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
            {{ $label }} @if($required)<span class="text-rose-500">*</span>@endif
        </label>
    @endif
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
            placeholder="{{ $placeholder }}" @if($required) required @endif
            {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none '.($unit ? 'pr-14' : '')]) }} />
        @if($unit)<span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">{{ $unit }}</span>@endif
    </div>
    @if($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
</div>
