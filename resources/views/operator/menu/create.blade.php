@extends('layouts.operator')
@section('title', 'Tambah Menu')
@php
$kategori = $kategori ?? request()->route('kategori','pagi');
$labels = ['pagi'=>'Makan Pagi','selingan-siang'=>'Selingan Siang','siang'=>'Makan Siang','selingan-sore'=>'Selingan Sore','malam'=>'Makan Malam'];
$label = $labels[$kategori] ?? 'Makan Pagi';
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#8b8578] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e4ddd0] bg-[#fbf9f5] px-3 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('operator.menu.index', $kategori) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke menu {{ $label }}
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">{{ $label }}</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Tambah Menu</h2>
            <p class="text-sm text-[#8b8578]">Masukkan nama menu dan kandungan gizi per porsi.</p>
        </div>

        <form action="{{ route('operator.menu.store', $kategori) }}" method="POST">
            @csrf
            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-6 sm:p-7 space-y-6">
                <div>
                    <label class="{{ $lbl }}">Nama Menu</label>
                    <input type="text" name="nama" placeholder="mis. Nasi Merah + Ayam Panggang + Sayur" class="{{ $inp }}" required />
                </div>
                <div>
                    <p class="font-display text-lg font-semibold text-ink mb-3">Kandungan gizi per porsi</p>
                    <div class="grid gap-x-5 gap-y-4 sm:grid-cols-3">
                        @foreach([['Kalori','kalori','kkal'],['Karbohidrat','karbohidrat','g'],['Protein','protein','g'],['Lemak','lemak','g'],['Natrium','natrium','mg'],['Gula','gula','g'],['Serat','serat','g']] as [$t,$n,$u])
                            <div>
                                <label class="{{ $lbl }}">{{ $t }} ({{ $u }})</label>
                                <input type="number" step="any" min="0" name="{{ $n }}" placeholder="0" class="{{ $inp }}" required />
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('operator.menu.index', $kategori) }}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Menu</x-button>
            </div>
        </form>
    </div>
@endsection
