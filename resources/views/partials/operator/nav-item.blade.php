@php
    $param  = $param ?? null;
    $active = request()->routeIs($route) || request()->routeIs(str_replace('.index','.*',$route));
@endphp
<a href="{{ $param ? route($route, $param) : route($route) }}" title="{{ $label }}"
   x-bind:class="collapsed ? 'lg:justify-center' : ''"
   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-white/20 text-white font-semibold' : 'text-brand-100/80 hover:bg-white/10 hover:text-white' }}">
    <x-icon name="{{ $icon }}" class="w-5 h-5 shrink-0" />
    <span x-show="!collapsed">{{ $label }}</span>
</a>
