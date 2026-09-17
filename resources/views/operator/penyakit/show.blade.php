@extends('layouts.operator')
@section('title', 'Detail Penyakit')
@php
$p = ['nama'=>$penyakit->nama,'desc'=>$penyakit->deskripsi ?? $penyakit->deskripsi_singkat ?? 'Belum ada deskripsi.','aktif'=>$penyakit->aktif];
$bobot = $penyakit->kriteria->map(fn($k)=>['nama'=>$k->nama,'nilai'=>(float)$k->pivot->bobot,'jenis'=>$k->pivot->tipe ?? $k->tipe])->all();
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4 flex items-center justify-between gap-3">
            <a href="{{ route('operator.penyakit.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke penyakit penyerta
            </a>
            <x-button href="{{ route('operator.penyakit.edit', $penyakit->id) }}" variant="secondary" icon="edit">Edit</x-button>
        </div>

        {{-- Judul --}}
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Penyakit Penyerta</p>
            <div class="flex items-center gap-3">
                <h2 class="font-display text-3xl font-semibold text-ink">{{ $p['nama'] }}</h2>
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $p['aktif'] ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]' }}">{{ $p['aktif'] ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            {{-- Aturan diet --}}
            <div class="lg:col-span-2 rounded-lg bg-[#eef2f7] border border-[#e2e8f0] p-6">
                <h3 class="font-display text-lg font-semibold text-ink">Aturan Diet</h3>
                <p class="mt-2 text-sm text-[#64748b] leading-relaxed">{{ $p['desc'] }}</p>
                <p class="mt-4 text-xs text-[#64748b]">Teks ini ditampilkan sebagai anjuran diet pada hasil rekomendasi konsultasi pasien dengan penyakit ini.</p>
            </div>

            {{-- Bobot kriteria --}}
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
                <h3 class="font-display text-lg font-semibold text-ink">Bobot Kriteria MOORA</h3>
                <p class="text-xs text-[#64748b] mb-4">Bobot dan jenis (cost/benefit) khusus penyakit ini, dipakai saat memeringkat menu.</p>
                <div class="space-y-3">
                    @foreach($bobot as $b)
                        <div>
                            <div class="flex justify-between items-center text-[13px] mb-1">
                                <span class="flex items-center gap-2">
                                    <span class="text-ink">{{ $b['nama'] }}</span>
                                    <span class="rounded-full px-1.5 py-px text-[9.5px] font-medium {{ $b['jenis']==='benefit' ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0e6d3] text-[#8a6a3f]' }}">{{ $b['jenis']==='benefit' ? 'Benefit' : 'Cost' }}</span>
                                </span>
                                <span class="tabular font-semibold text-brand-700">{{ number_format($b['nilai'],2) }}</span>
                            </div>
                            <div class="h-[7px] rounded-full bg-[#eef2f7] overflow-hidden"><div class="h-full rounded-full {{ $b['jenis']==='benefit' ? 'bg-[#6fa87f]' : 'bg-[#c8a165]' }}" style="width: {{ round($b['nilai']*100) }}%"></div></div>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('operator.bobot.index') }}" class="mt-5 inline-flex items-center gap-1 text-sm font-medium text-accent-700 hover:text-accent-600">
                    Kelola bobot
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                </a>
            </div>
        </div>
    </div>
@endsection
