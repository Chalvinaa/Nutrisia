@extends('layouts.operator')
@section('title', 'Edit Menu')
@php
$kategori = $kategori ?? request()->route('kategori','pagi');
$labels = \App\Models\Menu::waktuList();
$label = $labels[$kategori] ?? 'Makan Pagi';
$m = ['nama'=>$menu->nama,'kalori'=>(int)$menu->kalori,'karbohidrat'=>(int)$menu->karbohidrat,'protein'=>(int)$menu->protein,'lemak'=>(int)$menu->lemak,'natrium'=>(int)$menu->natrium,'gula'=>(int)$menu->gula,'serat'=>(int)$menu->serat,'aktif'=>$menu->aktif];
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('operator.menu.index', $kategori) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke menu {{ $label }}
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">{{ $label }}</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Edit Menu</h2>
            <p class="text-sm text-[#64748b]">Perbarui nama menu dan kandungan gizinya.</p>
        </div>

        <form action="{{ route('operator.menu.update', [$kategori, $menu->id]) }}" method="POST">
            @csrf @method('PUT')
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold mb-1">Periksa kembali isian berikut:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6">
                <div>
                    <label class="{{ $lbl }}">Nama Menu</label>
                    <input type="text" name="nama" value="{{ old('nama', $m['nama']) }}" class="{{ $inp }} @error('nama') border-rose-400 @enderror" required />
                    @error('nama')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="font-display text-lg font-semibold text-ink mb-3">Kandungan gizi per porsi</p>
                    <div class="grid gap-x-5 gap-y-4 sm:grid-cols-3">
                        @foreach([['Kalori','kalori','kkal'],['Karbohidrat','karbohidrat','g'],['Protein','protein','g'],['Lemak','lemak','g'],['Natrium','natrium','mg'],['Gula','gula','g'],['Serat','serat','g']] as [$t,$n,$u])
                            <div>
                                <label class="{{ $lbl }}">{{ $t }} ({{ $u }})</label>
                                <input type="number" step="any" min="0.01" name="{{ $n }}" value="{{ old($n, $m[$n]) }}" class="{{ $inp }} @error($n) border-rose-400 @enderror" required />
                                @error($n)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('operator.menu.index', $kategori) }}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            </div>
        </form>
    </div>
@endsection
