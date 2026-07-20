<div class="mt-auto">
  <div class="flex items-center gap-3 px-7 py-4">
    <div class="w-9 h-9 rounded-full bg-white/10 grid place-items-center font-serif text-sbbright text-sm">{{ $initials }}</div>
    <div class="leading-tight">
      <div class="text-[13px] text-sbbright font-medium">{{ $name }}</div>
      <div class="text-[11px] text-sbtext">{{ $role }}</div>
    </div>
  </div>
  <div class="border-t border-white/10 px-7 py-4">
    <form method="POST" action="#">
      @csrf
      <button class="flex items-center gap-3 text-[13.5px] text-sbtext hover:text-sbbright transition">
        <x-icon name="logout" :w="16"/> Keluar
      </button>
    </form>
  </div>
</div>
