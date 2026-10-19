@props(['pageTitle' => 'Dashboard'])
<header class="sticky top-0 z-30 flex h-[76px] items-center gap-3 border-b border-accent-200/60 bg-[#ffffff]/85 px-4 backdrop-blur sm:px-8">
    <button x-on:click="sidebarOpen = true" class="lg:hidden text-ink/60 hover:text-ink">
        <x-icon name="grid" class="w-6 h-6" />
    </button>
    <h1 class="font-display text-3xl font-semibold text-ink">@yield('title', 'Dashboard')</h1>

    <div class="ml-auto flex items-center gap-3">
        @if($me->punyaDuaPeran())
            <div class="relative" x-data="{ open:false }" @keydown.escape.window="open=false">
                <button type="button" @click="open=!open"
                        class="flex items-center gap-2.5 rounded-full pl-3 pr-2 py-1.5 hover:bg-brand-100/60 transition">
                    <div class="text-right leading-tight hidden sm:block">
                        <p class="text-sm font-semibold text-ink">{{ $me->name }}</p>
                        <p class="text-xs text-accent-600 font-medium">Kepala Gizi</p>
                    </div>
                    <span class="grid place-items-center w-11 h-11 rounded-full bg-brand-100 text-brand-700 font-display text-base font-semibold">{{ $me->inisial() }}</span>
                    <x-icon name="chevron-down" class="w-4 h-4 text-ink/40 transition" x-bind:class="open ? 'rotate-180' : ''" />
                </button>
                <div x-show="open" x-cloak x-transition @click.outside="open=false"
                     class="absolute right-0 mt-2 w-60 rounded-xl border border-[#e2e8f0] bg-[#ffffff] shadow-lg overflow-hidden">
                    <p class="px-4 pt-3 pb-1.5 text-[11px] uppercase tracking-wide text-[#94a3b8]">Ganti peran</p>
                    <span class="flex items-center justify-between px-4 py-2.5 text-sm font-semibold text-brand-700 bg-brand-100/50">
                        Kepala Gizi
                        <x-icon name="check" class="w-4 h-4" />
                    </span>
                    <a href="{{ url('/petugas-gizi/dashboard') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-ink hover:bg-[#f8fafc] transition">
                        <x-icon name="consult" class="w-4 h-4 text-[#64748b]" />
                        Petugas Gizi
                    </a>
                </div>
            </div>
        @else
            <div class="text-right leading-tight hidden sm:block">
                <p class="text-sm font-semibold text-ink">{{ $me->name }}</p>
                <p class="text-xs text-ink/50">{{ $me->roleLabel() }}</p>
            </div>
            <span class="grid place-items-center w-11 h-11 rounded-full bg-brand-100 text-brand-700 font-display text-base font-semibold">{{ $me->inisial() }}</span>
        @endif
    </div>
</header>
