@extends('layouts.kepalagizi')
@section('title', 'Bobot Kriteria')

@php
$kriteria = $kriteriaDb->pluck('nama')->all();
$kriteriaObj = $kriteriaDb;
$sets = $setsDb->map(function($p) use ($kriteriaDb){
    $peta = $p->kriteria->keyBy(fn ($k) => $k->getKey());   // kunci kriteria = id_kriteria
    return [
        'id'=>$p->getKey(),'penyakit'=>$p->nama,
        'bobot'=>$kriteriaDb->map(fn($k)=> (float) (optional($peta->get($k->getKey()))->pivot->bobot ?? 0))->all(),
        'tipe'=>$kriteriaDb->map(fn($k)=> optional($peta->get($k->getKey()))->pivot->tipe ?? $k->tipe)->all(),
        'oleh'=>'—','tgl'=>optional($p->updated_at)->translatedFormat('d M Y'),
    ];
})->all();
@endphp

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Parameter MOORA</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Bobot Kriteria</h2>
        </div>
        <x-button href="{{ route('kepalagizi.bobot.create') }}" icon="plus">Tambah Set Bobot</x-button>
    </div>

    <div class="space-y-4">
        @foreach($sets as $s)
            @php $total = array_sum($s['bobot']); @endphp
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-ink">{{ $s['penyakit'] }}</h3>
                        <p class="text-xs text-[#64748b]">Terakhir diubah oleh {{ $s['oleh'] }} · {{ $s['tgl'] }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full px-3 py-1 text-xs font-medium {{ abs($total-1) < 0.001 ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]' }}">Σ {{ number_format($total,2) }}</span>
                        <x-button :href="route('kepalagizi.bobot.edit', $s['id'])" variant="secondary" icon="edit">Edit</x-button>
                    </div>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                    @foreach($kriteria as $i => $k)
                        @php $jenis = $s['tipe'][$i] ?? 'cost'; @endphp
                        <div class="rounded-lg border border-[#e2e8f0] bg-[#f8fafc] px-2 py-2.5 text-center">
                            <p class="text-[10px] uppercase text-[#64748b]">{{ Str::limit($k,6,'') }}</p>
                            <p class="mt-0.5 font-display text-base font-semibold text-brand-700">{{ number_format($s['bobot'][$i],2) }}</p>
                            <span class="mt-1 inline-block rounded-full px-1.5 py-px text-[9px] font-medium {{ $jenis==='benefit' ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0e6d3] text-[#8a6a3f]' }}">
                                {{ $jenis==='benefit' ? 'Benefit' : 'Cost' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endsection
