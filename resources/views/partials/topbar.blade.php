{{-- Shared topbar. $userName / $userRole / $userInitials are set by each layout. --}}
<header class="h-[76px] shrink-0 bg-card/60 border-b border-line flex items-center justify-between px-9">
  <div class="flex items-center gap-4 min-w-0">
    {{-- mobile sidebar toggle --}}
    <button @click="sidebar = !sidebar"
            class="lg:hidden w-9 h-9 grid place-items-center rounded-md border border-line text-inkdeep">
      <x-icon name="menu" :w="18"/>
    </button>
    <h1 class="font-serif text-[26px] font-semibold text-ink truncate">@yield('title')</h1>
  </div>

  <div class="flex items-center gap-3" x-data="{ open:false }">
    <div class="text-right leading-tight hidden sm:block">
      <div class="text-[13px] font-medium">{{ $userName }}</div>
      <div class="text-[11px] text-muted">{{ $userRole }}</div>
    </div>
    <div class="relative">
      <button @click="open=!open"
              class="w-9 h-9 rounded-full bg-[#e3edf1] text-[#4a6572] grid place-items-center font-serif text-[15px] font-semibold">
        {{ $userInitials }}
      </button>
      <div x-show="open" @click.outside="open=false" x-transition x-cloak
           class="absolute right-0 top-11 w-44 bg-card border border-line rounded-lg shadow-pop overflow-hidden z-50">
        <a href="{{ $profilRoute }}" class="flex items-center gap-2 px-4 py-3 text-[13.5px] hover:bg-cardalt">
          <x-icon name="user" :w="15"/> Profil
        </a>
        <form method="POST" action="#" class="border-t border-linesoft">
          @csrf
          <button class="w-full flex items-center gap-2 px-4 py-3 text-[13.5px] text-maroon hover:bg-cardalt">
            <x-icon name="logout" :w="15"/> Keluar
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
