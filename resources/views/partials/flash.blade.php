{{-- Pesan sukses: mendukung session('status') maupun session('success') --}}
@if(session('status') || session('success'))
<div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)" x-transition
     class="mb-5 flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
    <x-icon name="check" class="w-5 h-5 text-brand-600 shrink-0 mt-0.5" />
    <div class="flex-1">
        <p>{{ session('status') ?? session('success') }}</p>

        {{-- Rincian baris yang dilewati saat import menu --}}
        @if(session('import_catatan') && count(session('import_catatan')))
            <ul class="mt-2 list-disc list-inside space-y-0.5 text-[13px] text-brand-700/90">
                @foreach(session('import_catatan') as $catatan)
                    <li>{{ $catatan }}</li>
                @endforeach
            </ul>
        @endif
    </div>
    <button type="button" x-on:click="show=false" class="text-brand-400 hover:text-brand-600">
        <x-icon name="x" class="w-4 h-4"/>
    </button>
</div>
@endif

{{-- Pesan gagal --}}
@if(session('error'))
<div class="mb-5 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
    <x-icon name="x" class="w-5 h-5 text-rose-500 shrink-0" />
    <span>{{ session('error') }}</span>
</div>
@endif

{{-- Error validasi (form / import) --}}
@if($errors->any())
<div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
    <x-icon name="alert" class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" />
    <div>
        @if($errors->count() === 1)
            <p>{{ $errors->first() }}</p>
        @else
            <p class="font-medium mb-1">Periksa kembali isian berikut:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endif
