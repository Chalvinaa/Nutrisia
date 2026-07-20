<aside class="w-[264px] shrink-0 bg-sidebar text-sbtext flex flex-col fixed inset-y-0 left-0 z-30
              transition-transform lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
       x-data="{ menuOpen: {{ request()->routeIs('op.menu.*') ? 'true' : 'false' }} }">

  @include('partials.brand', ['role' => 'Operator'])

  <nav class="px-4 flex-1 flex flex-col gap-0.5 overflow-y-auto">
    <a href="{{ route('op.dashboard') }}" class="nav-item {{ request()->routeIs('op.dashboard') ? 'is-active' : '' }}"><x-icon name="grid"/><span>Dashboard</span></a>
    <a href="{{ route('op.user.index') }}" class="nav-item {{ request()->routeIs('op.user.*') ? 'is-active' : '' }}"><x-icon name="users"/><span>Manajemen User</span></a>

    {{-- Manajemen Menu (one resource, filtered by waktu makan) --}}
    <a @click.prevent="menuOpen=!menuOpen" href="#"
       class="nav-item justify-between {{ request()->routeIs('op.menu.*') ? 'is-active' : '' }}">
      <span class="flex items-center gap-3"><x-icon name="menu"/><span>Manajemen Menu</span></span>
      <x-icon name="chevdown" :w="13" ::class="menuOpen ? 'rotate-180' : ''" class="transition-transform"/>
    </a>
    <div x-show="menuOpen" x-transition x-cloak class="flex flex-col gap-0.5 pl-11 pr-2 py-1">
      @foreach(['pagi'=>'Makan Pagi','selingan-siang'=>'Selingan Siang','siang'=>'Makan Siang','selingan-sore'=>'Selingan Sore','malam'=>'Makan Malam'] as $key => $lbl)
        <a href="{{ route('op.menu.index', ['waktu' => $key]) }}"
           class="sub-item {{ request()->routeIs('op.menu.*') && request('waktu', 'pagi') === $key ? 'is-active' : '' }}">{{ $lbl }}</a>
      @endforeach
    </div>

    <a href="{{ route('op.penyakit.index') }}" class="nav-item {{ request()->routeIs('op.penyakit.*') ? 'is-active' : '' }}"><x-icon name="pulse"/><span>Penyakit Penyerta</span></a>
    <a href="{{ route('op.bobot.index') }}" class="nav-item {{ request()->routeIs('op.bobot.*') ? 'is-active' : '' }}"><x-icon name="scale"/><span>Bobot Kriteria</span></a>
    <a href="{{ route('op.log') }}" class="nav-item {{ request()->routeIs('op.log') ? 'is-active' : '' }}"><x-icon name="clock"/><span>Log Aktivitas</span></a>
    <a href="{{ route('op.laporan.index') }}" class="nav-item {{ request()->routeIs('op.laporan.*') ? 'is-active' : '' }}"><x-icon name="doc"/><span>Laporan</span></a>
  </nav>

  @include('partials.sidebar-footer', ['name' => 'Rina Astuti', 'role' => 'Operator', 'initials' => 'RA'])
</aside>
