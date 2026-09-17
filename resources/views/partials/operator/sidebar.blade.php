@php
$nav = [
    ['label' => 'Dashboard',        'icon' => 'dashboard', 'route' => 'operator.dashboard'],
    ['label' => 'Manajemen User',   'icon' => 'users',     'route' => 'operator.users.index'],
    ['label' => 'Manajemen Menu',   'icon' => 'menu-plate','route' => 'operator.menu.index', 'param' => 'pagi'],
    ['label' => 'Pembagian Makan',  'icon' => 'pie',       'route' => 'operator.pembagian-makan.index'],
    ['label' => 'Penyakit Penyerta','icon' => 'disease',   'route' => 'operator.penyakit.index'],
    ['label' => 'Bobot Kriteria',   'icon' => 'scale',     'route' => 'operator.bobot.index'],
    ['label' => 'Log Aktivitas',    'icon' => 'log',       'route' => 'operator.log.index'],
    ['label' => 'Laporan',          'icon' => 'report',    'route' => 'operator.laporan.index'],
];
@endphp

<div class="flex h-full flex-col bg-brand-900 text-brand-100">
    {{-- Brand + tombol collapse --}}
    <div class="flex items-center gap-3 px-4 h-[76px] shrink-0">
        <div class="min-w-0 flex-1" x-show="!collapsed">
            <p class="font-display text-2xl leading-none text-white">Nutrisia <span class="text-accent-400 italic">SPK</span></p>
            <p class="mt-1 text-[10px] tracking-[0.2em] text-brand-200">OPERATOR</p>
        </div>
        <p class="font-display text-2xl text-accent-400 mx-auto" x-show="collapsed" x-cloak>N</p>
        <button x-on:click="toggleCollapsed()"
                class="hidden lg:grid place-items-center w-8 h-8 rounded-lg bg-white/10 text-brand-100 hover:bg-white/20 hover:text-white transition shrink-0">
            <x-icon name="chevron-right" class="w-4 h-4 transition" x-bind:class="collapsed ? '' : 'rotate-180'" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto scroll-slim px-3 py-3 space-y-1">
        @foreach($nav as $item)
            @include('partials.operator.nav-item', $item)
        @endforeach
    </nav>

    {{-- Footer: profil + Keluar --}}
    <div class="border-t border-white/10 p-3 space-y-1">
        <a href="{{ route('operator.profil.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-white/10 transition"
           x-bind:class="collapsed ? 'lg:justify-center' : ''">
            <span class="grid place-items-center w-9 h-9 rounded-full bg-brand-700 text-white text-xs font-bold shrink-0">{{ $me->inisial() }}</span>
            <div class="leading-tight min-w-0" x-show="!collapsed">
                <p class="text-sm font-semibold text-white truncate">{{ $me->name }}</p>
                <p class="text-[11px] text-brand-200">{{ $me->roleLabel() }}</p>
            </div>
        </a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                    class="w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-100/80 hover:bg-white/10 hover:text-white transition"
                    x-bind:class="collapsed ? 'lg:justify-center' : ''">
                <x-icon name="logout" class="w-5 h-5 shrink-0" />
                <span x-show="!collapsed">Keluar</span>
            </button>
        </form>
    </div>
</div>
