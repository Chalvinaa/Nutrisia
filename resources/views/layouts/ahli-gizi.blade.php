@php
  $userName = 'Chalvina Rahayu'; $userRole = 'Ahli Gizi'; $userInitials = 'CR';
  $profilRoute = route('ag.profil');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')<style>[x-cloak]{display:none!important}</style></head>
<body>
  <div class="flex min-h-screen" x-data="{ sidebar:false }">
    {{-- backdrop (mobile) --}}
    <div x-show="sidebar" @click="sidebar=false" x-cloak
         class="fixed inset-0 bg-black/30 z-20 lg:hidden"></div>

    @include('ahli-gizi.partials.sidebar')

    <div class="flex-1 lg:ml-[264px] flex flex-col min-h-screen">
      @include('partials.topbar')
      <main class="flex-1 px-6 md:px-9 py-8">
        @yield('content')
      </main>
    </div>
  </div>
  @stack('scripts')
</body>
</html>
