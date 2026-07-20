@props(['title', 'subtitle' => null, 'icon' => null])
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
    <div class="flex items-start gap-3">
        @if($icon)
            <span class="grid place-items-center w-11 h-11 rounded-xl bg-brand-600/10 text-brand-700 shrink-0">
                <x-icon :name="$icon" class="w-6 h-6" />
            </span>
        @endif
        <div>
            <h1 class="text-xl font-bold tracking-tight text-brand-950">{{ $title }}</h1>
            @if($subtitle)<p class="mt-0.5 text-sm text-slate-500">{{ $subtitle }}</p>@endif
        </div>
    </div>
    @isset($actions)
        <div class="flex items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
