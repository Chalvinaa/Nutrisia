@extends('layouts.ahligizi')
@section('title', 'Detail Konsultasi')

@php
use App\Models\Menu;
$p = ['nama'=>$konsultasi->pasien->nama,'jk'=>$konsultasi->pasien->jenisKelaminLabel(),'umur'=>$konsultasi->pasien->umur,
      'penyakit'=>$konsultasi->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$konsultasi->bmi,'status'=>$konsultasi->status_gizi,
      'kalori'=>(int)$konsultasi->kebutuhan_kalori,'tgl'=>$konsultasi->created_at->translatedFormat('d M Y'),'jam'=>$konsultasi->created_at->format('H:i')];
$pemeriksa = $konsultasi->ahliGizi->name ?? '—';
$aturan = $konsultasi->penyakit->deskripsi ?? $konsultasi->penyakit->deskripsi_singkat ?? 'Pola makan diabetes seimbang.';
$ringkas = ['kpl'=>$konsultasi->keb_karbohidrat.'g / '.$konsultasi->keb_protein.'g / '.$konsultasi->keb_lemak.'g','ns'=>$konsultasi->keb_natrium.'mg / '.$konsultasi->keb_serat.'g'];
$waktuMakan = [];
foreach ($rekomendasi as $slug => $items) {
    $label = Menu::WAKTU[$slug] ?? $slug;
    $waktuMakan[$label] = $items->map(function($row){
        $m = $row->menu;
        return ['nama'=>$m->nama ?? '—','yi'=>$row->yi_score,'kal'=>(int)optional($m)->kalori,'kar'=>(int)optional($m)->karbohidrat,
                'pro'=>(int)optional($m)->protein,'lem'=>(int)optional($m)->lemak,'nat'=>(int)optional($m)->natrium,'ser'=>(int)optional($m)->serat];
    })->all();
}
@endphp

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3 no-print">
        <a href="{{ route('ahligizi.riwayat.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke riwayat
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('ahligizi.konsultasi.print') }}" class="rounded-full bg-[#e3edf1] text-[#4a6572] px-4 py-2.5 text-sm font-medium hover:bg-[#d6e5ec] transition">Cetak</a>
            <a href="{{ route('ahligizi.konsultasi.print') }}" class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-4 py-2.5 text-sm font-medium hover:bg-accent-200 transition">Export PDF</a>
        </div>
    </div>

    {{-- Header --}}
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Detail Riwayat Konsultasi</p>
        <h1 class="font-display text-3xl font-semibold text-ink">{{ $p['nama'] }}</h1>
        <p class="text-[12.5px] text-[#8b8578] mt-1">{{ $p['jk'] }} · {{ $p['umur'] }} tahun · Penyakit Penyerta: {{ $p['penyakit'] }}</p>
        <p class="text-[12.5px] text-[#8b8578]">Konsultasi {{ $p['tgl'] }}, {{ $p['jam'] }} · Diperiksa oleh: <span class="font-semibold text-ink">{{ $pemeriksa }}</span></p>
    </div>

    {{-- Aturan diet --}}
    <div class="rounded-lg bg-[#f3ece0] border border-[#e4ddd0] p-5 mb-5">
        <h3 class="font-display text-lg font-semibold text-ink">{{ $p['penyakit'] }}</h3>
        <p class="mt-1 text-sm text-[#6b6152] leading-relaxed">{{ $aturan }}</p>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-lg bg-[#a9c4d4] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#2b3f47]/70">BMI</p>
            <p class="mt-1 font-display text-3xl font-semibold text-[#1c2b32]">{{ $p['bmi'] }}</p>
            <p class="text-xs text-[#2b3f47]">{{ $p['status'] }}</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Kebutuhan Kalori</p>
            <p class="mt-1 font-display text-3xl font-semibold text-ink">{{ number_format($p['kalori']) }}</p>
            <p class="text-xs text-[#8b8578]">kkal / hari</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Karbohidrat / Protein / Lemak</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['kpl'] }}</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Natrium / Serat</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['ns'] }}</p>
        </div>
    </div>

    {{-- Top 5 interaktif per waktu makan --}}
    <div class="space-y-4">
        @foreach($waktuMakan as $waktu => $menus)
            <div x-data="{ sel: 0, menus: @js($menus) }" class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] overflow-hidden">
                {{-- Header --}}
                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-[#f3ede0]">
                    <h3 class="font-display text-lg font-semibold text-ink">{{ $waktu }}</h3>
                    <span class="text-xs text-[#8b8578]">Top 5 · klik menu untuk lihat detail</span>
                </div>

                {{-- Panel detail menu terpilih --}}
                <div class="px-6 py-5 bg-[#faf6ee] border-b border-[#f3ede0]">
                    <p class="font-display text-lg font-semibold text-ink" x-text="menus[sel].nama"></p>
                    <p class="text-xs font-medium text-accent-600" x-text="'Peringkat #' + (sel+1) + ' · Yi = ' + menus[sel].yi.toFixed(3)"></p>
                    <div class="mt-4 grid grid-cols-3 sm:grid-cols-6 gap-2">
                        <template x-for="c in [
                            {l:'KAL', k:'kal'},{l:'KAR', k:'kar'},{l:'PRO', k:'pro'},
                            {l:'LEM', k:'lem'},{l:'NAT', k:'nat'},{l:'SER', k:'ser'}
                        ]" :key="c.k">
                            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] px-2 py-1.5 text-center">
                                <p class="text-[10px] uppercase tracking-wide text-[#8b8578]" x-text="c.l"></p>
                                <p class="font-display text-base font-semibold text-ink" x-text="menus[sel][c.k]"></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Daftar 5 menu (klik untuk pilih) --}}
                <div class="divide-y divide-[#f3ede0]">
                    <template x-for="(m, i) in menus" :key="i">
                        <button type="button" @click="sel = i"
                            class="w-full flex items-center gap-3 px-6 py-3 text-left transition"
                            :class="sel === i ? 'bg-[#faf5ea]' : 'hover:bg-[#faf5ea]/60'">
                            <span class="w-8 shrink-0 font-semibold text-sm"
                                  :class="sel === i ? 'text-accent-700' : 'text-[#6a9fc4]'"
                                  x-text="'#' + (i+1)"></span>
                            <span class="flex-1 text-sm"
                                  :class="sel === i ? 'font-semibold text-ink' : 'text-ink'"
                                  x-text="m.nama"></span>
                            <span class="text-sm tabular text-[#8b8578]" x-text="'Yi ' + m.yi.toFixed(3)"></span>
                        </button>
                    </template>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Catatan --}}
    <div class="mt-6 rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-6">
        <h3 class="font-display text-lg font-semibold text-ink mb-1">Catatan Ahli Gizi</h3>
        <p class="text-sm text-[#6b6152] leading-relaxed">Kurangi konsumsi garam meja, perbanyak minum air putih minimal 8 gelas/hari, dan kontrol tekanan darah secara rutin.</p>
    </div>
@endsection
