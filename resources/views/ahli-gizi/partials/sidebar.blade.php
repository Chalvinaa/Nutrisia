<aside class="w-[264px] shrink-0 bg-sidebar text-sbtext flex flex-col fixed inset-y-0 left-0 z-30
              transition-transform lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">

  @include('partials.brand', ['role' => 'Ahli Gizi'])

  <nav class="px-4 flex-1 flex flex-col gap-0.5">
    <a href="{{ route('ag.dashboard') }}"  class="nav-item {{ request()->routeIs('ag.dashboard') ? 'is-active' : '' }}"><x-icon name="grid"/><span>Dashboard</span></a>
    <a href="{{ route('ag.pasien.index') }}" class="nav-item {{ request()->routeIs('ag.pasien.*') ? 'is-active' : '' }}"><x-icon name="users"/><span>Manajemen Pasien</span></a>
    <a href="{{ route('ag.konsultasi.create') }}" class="nav-item {{ request()->routeIs('ag.konsultasi.*') ? 'is-active' : '' }}"><x-icon name="chat"/><span>Konsultasi</span></a>
    <a href="{{ route('ag.riwayat.index') }}" class="nav-item {{ request()->routeIs('ag.riwayat.*') ? 'is-active' : '' }}"><x-icon name="history"/><span>Riwayat Konsultasi</span></a>
  </nav>

  @include('partials.sidebar-footer', ['name' => 'Chalvina Rahayu', 'role' => 'Ahli Gizi', 'initials' => 'CR'])
</aside>
