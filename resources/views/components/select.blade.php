@props(['label' => null, 'name', 'options' => [], 'selected' => null, 'placeholder' => 'Pilih...', 'required' => false, 'hint' => null])
<div>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
            {{ $label }} @if($required)<span class="text-rose-500">*</span>@endif
        </label>
    @endif
    <div class="relative">
        <select id="{{ $name }}" name="{{ $name }}" @if($required) required @endif
            {{ $attributes->merge(['class' => 'w-full appearance-none rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 pr-10 text-sm text-slate-800 shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none']) }}>
            @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach($options as $val => $text)
                <option value="{{ $val }}" @selected($selected == $val)>{{ $text }}</option>
            @endforeach
        </select>
        <x-icon name="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>
    @if($hint)<p class="mt-1.5 text-xs text-slate-400">{{ $hint }}</p>@endif
</div>
