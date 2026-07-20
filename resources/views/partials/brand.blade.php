<div class="flex items-center justify-between px-7 pt-7 pb-6">
  <div>
    <div class="font-serif text-[21px] tracking-[0.08em] text-sbbright">Nutrisia <em class="italic text-gold">SPK</em></div>
    <div class="text-[11px] mt-1 tracking-[0.06em] uppercase text-sbtext">{{ $role }}</div>
  </div>
  <button @click="sidebar=false" class="lg:hidden w-7 h-7 grid place-items-center rounded-md bg-white/5 text-sbtext">
    <x-icon name="chevright" :w="14"/>
  </button>
</div>
