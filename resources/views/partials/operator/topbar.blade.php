@props(['pageTitle' => 'Dashboard'])
<header class="sticky top-0 z-30 flex h-[76px] items-center gap-3 border-b border-accent-200/60 bg-[#fffdfa]/85 px-4 backdrop-blur sm:px-8">
    <button x-on:click="sidebarOpen = true" class="lg:hidden text-ink/60 hover:text-ink">
        <x-icon name="grid" class="w-6 h-6" />
    </button>
    <h1 class="font-display text-3xl font-semibold text-ink">@yield('title', 'Dashboard')</h1>

    <div class="ml-auto flex items-center gap-3">
        <div class="text-right leading-tight hidden sm:block">
            <p class="text-sm font-semibold text-ink">{{ $me->name }}</p>
            <p class="text-xs text-ink/50">{{ $me->isOperator() ? "Operator" : "Ahli Gizi" }}</p>
        </div>
        <span class="grid place-items-center w-11 h-11 rounded-full bg-brand-100 text-brand-700 font-display text-base font-semibold">{{ $me->inisial() }}</span>
    </div>
</header>
