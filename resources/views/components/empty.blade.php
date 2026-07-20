@props(['icon' => 'search', 'title' => 'Belum ada data', 'message' => null])
<div class="flex flex-col items-center justify-center py-16 text-center">
    <span class="grid place-items-center w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 mb-4">
        <x-icon :name="$icon" class="w-7 h-7" />
    </span>
    <p class="text-sm font-semibold text-slate-600">{{ $title }}</p>
    @if($message)<p class="mt-1 text-sm text-slate-400 max-w-sm">{{ $message }}</p>@endif
    @isset($action)<div class="mt-4">{{ $action }}</div>@endisset
</div>
