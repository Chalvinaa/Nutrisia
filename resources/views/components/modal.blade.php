@props(['name', 'title' => '', 'maxWidth' => 'max-w-md'])
<div x-data="{ open:false }"
     x-on:open-modal.window="if($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="if($event.detail === '{{ $name }}') open = false"
     x-on:keydown.escape.window="open = false">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-brand-950/40 backdrop-blur-sm" x-on:click="open=false"></div>
            <div x-show="open" x-transition
                 class="relative w-full {{ $maxWidth }} card-clinical p-6 shadow-2xl">
                <div class="flex items-start justify-between mb-4">
                    <h3 class="text-base font-bold text-brand-950">{{ $title }}</h3>
                    <button x-on:click="open=false" class="text-slate-400 hover:text-slate-600"><x-icon name="x" class="w-5 h-5"/></button>
                </div>
                {{ $slot }}
            </div>
        </div>
    </template>
</div>
