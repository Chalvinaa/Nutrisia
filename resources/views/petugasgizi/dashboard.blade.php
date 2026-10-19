@extends('layouts.petugasgizi')
@section('title', 'Dashboard')

@php
$stats = [
    ['label'=>'Total Pasien',         'value'=>$totalPasien],
    ['label'=>'Total Konsultasi',     'value'=>$totalKonsultasi],
    ['label'=>'Konsultasi Hari Ini',  'value'=>$konsultasiHariIni],
    ['label'=>'Konsultasi Bulan Ini', 'value'=>$konsultasiBulanIni],
];
// --- Grafik garis: sebaran umur x penyakit penyerta (SVG + tooltip Alpine) ---
$palet = ['#c8a165', '#4f8a6b', '#4b86b4', '#b8584f', '#7a6bb0', '#d29a2e', '#2f9aa3', '#7b8794'];
$kel   = $sebaranUmur['kelompok'];
$seriU = $sebaranUmur['seri'];
$totalPerKel = [];
foreach ($kel as $gi => $_) { $totalPerKel[$gi] = array_sum(array_map(fn($sr) => $sr['nilai'][$gi], $seriU)); }
$totalUmur = array_sum($totalPerKel);
$chartUmur = null;
if ($totalUmur > 0) {
    $maxV = 0;
    foreach ($seriU as $sr) { $maxV = max($maxV, max($sr['nilai'])); }
    $step = $maxV <= 5 ? 1 : ($maxV <= 10 ? 2 : ($maxV <= 25 ? 5 : ($maxV <= 50 ? 10 : 20)));
    $yMax = max($step, (int) ceil($maxV / $step) * $step);
    $W = 640; $H = 270; $mL = 38; $mR = 24; $mT = 16; $mB = 46;
    $iw = $W - $mL - $mR; $ih = $H - $mT - $mB;
    $xx = fn($i) => $mL + $iw * ($i + 0.5) / count($kel);
    $yy = fn($v) => $mT + $ih - ($ih * $v / $yMax);
    $grid = ''; $garis = ''; $titik = ''; $hit = ''; $labelX = '';
    for ($v = 0; $v <= $yMax; $v += $step) {
        $gy = round($yy($v), 1);
        $grid .= '<line x1="'.$mL.'" y1="'.$gy.'" x2="'.($W-$mR).'" y2="'.$gy.'" stroke="#eef2f7" stroke-width="1"/>'
               . '<text x="'.($mL-7).'" y="'.($gy+3).'" font-size="9" fill="#94a3b8" text-anchor="end">'.$v.'</text>';
    }
    foreach ($kel as $gi => $label) {
        $px = round($xx($gi), 1);
        $labelX .= '<text x="'.$px.'" y="'.($H-27).'" font-size="10.5" fill="#475569" text-anchor="middle" font-weight="600">'.e($label).'</text>'
                 . '<text x="'.$px.'" y="'.($H-13).'" font-size="9" fill="#94a3b8" text-anchor="middle">'.$totalPerKel[$gi].' pasien</text>';
    }
    foreach ($seriU as $si => $sr) {
        $warna = $palet[$si % count($palet)]; $pts = [];
        foreach ($kel as $gi => $label) {
            $v = $sr['nilai'][$gi]; $px = round($xx($gi), 1); $py = round($yy($v), 1);
            $pts[] = $px.','.$py;
            $titik .= '<circle cx="'.$px.'" cy="'.$py.'" r="3.8" fill="#ffffff" stroke="'.$warna.'" stroke-width="2"/>';
            $lx = round($px / $W * 100, 2); $ty = round($py / $H * 100, 2);
            $payload = 'tip={s:'.json_encode($sr['nama'], JSON_UNESCAPED_UNICODE).',v:'.$v.',g:'.json_encode($label, JSON_UNESCAPED_UNICODE).',t:'.$totalPerKel[$gi].',lx:'.$lx.',ty:'.$ty.'}';
            $hit .= '<circle cx="'.$px.'" cy="'.$py.'" r="13" fill="#ffffff" fill-opacity="0" style="cursor:pointer" '
                  . '@mouseenter="'.e($payload).'" @mouseleave="tip=null" @click.stop="'.e($payload).'"/>';
        }
        $garis .= '<polyline points="'.implode(' ', $pts).'" fill="none" stroke="'.$warna.'" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>';
    }
    $chartUmur = '<svg viewBox="0 0 '.$W.' '.$H.'" class="w-full h-auto" @click="tip=null" xmlns="http://www.w3.org/2000/svg">'
               . $grid . $garis . $titik . $hit . $labelX . '</svg>';
}
@endphp

@section('content')
    {{-- Sapaan --}}
    <div class="mb-6 flex items-center gap-4">
        <span class="grid place-items-center w-12 h-12 rounded-xl bg-brand-100 text-brand-700 shrink-0">
            <x-icon name="dashboard" class="w-6 h-6" />
        </span>
        <div>
            <h2 class="font-display text-2xl font-semibold text-ink">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-ink/55">Ringkasan aktivitas pelayanan gizi Anda.</p>
        </div>
    </div>

    {{-- Kartu statistik (satu baris) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($stats as $s)
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:border-[#cbd5e1] hover:shadow-[0_8px_20px_rgba(35,56,66,0.08)]">
                <p class="text-[11px] uppercase tracking-wide text-[#64748b]">{{ $s['label'] }}</p>
                <p class="mt-1 font-display text-[26px] font-semibold text-[#111827]">{{ $s['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Shortcut --}}
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('petugasgizi.pasien.create') }}"
           class="rounded-lg bg-[#a9c4d4] px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:shadow-[0_10px_22px_rgba(35,56,66,0.14)]">
            <p class="font-display text-base font-semibold text-[#1c2b32]">+ Tambah Pasien</p>
            <p class="mt-1 text-xs text-[#111827]">Daftarkan pasien baru</p>
        </a>
        <a href="{{ route('petugasgizi.konsultasi.index') }}"
           class="rounded-lg bg-[#f0e6d3] px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:shadow-[0_10px_22px_rgba(90,68,35,0.14)]">
            <p class="font-display text-base font-semibold text-[#5a4423]">+ Konsultasi Baru</p>
            <p class="mt-1 text-xs text-[#7a6640]">Rekomendasi menu MOORA</p>
        </a>
        <a href="{{ route('petugasgizi.pasien.index') }}"
           class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:border-[#cbd5e1] hover:shadow-[0_10px_22px_rgba(35,56,66,0.08)]">
            <p class="font-display text-base font-semibold text-[#111827]">Daftar Pasien</p>
            <p class="mt-1 text-xs text-[#64748b]">Lihat data pasien &amp; riwayat konsultasinya</p>
        </a>
    </div>

    {{-- Grafik garis: sebaran umur per penyakit penyerta --}}
    <div class="mt-6 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
        <h3 class="font-display text-[19px] font-semibold text-[#111827]">Sebaran Umur per Penyakit Penyerta</h3>
        <p class="text-xs text-[#64748b] mb-3">Jumlah pasien terdaftar pada tiap kelompok umur, satu garis untuk setiap penyakit penyerta</p>
        @if($chartUmur)
            <div class="mb-3 flex flex-wrap gap-x-4 gap-y-1.5">
                @foreach($seriU as $si => $sr)
                    <span class="inline-flex items-center gap-1.5 text-[11.5px] text-[#475569]">
                        <span class="inline-block w-3.5 h-[3px] rounded-full" style="background: {{ $palet[$si % count($palet)] }}"></span>
                        {{ $sr['nama'] }} <span class="text-[#94a3b8]">({{ array_sum($sr['nilai']) }})</span>
                    </span>
                @endforeach
            </div>
            <div class="relative" x-data="{ tip: null }">
                {!! $chartUmur !!}
                <div x-show="tip" x-cloak :style="tip ? ('left:'+tip.lx+'%;top:'+tip.ty+'%') : ''"
                     class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-[130%] whitespace-nowrap rounded-md bg-ink text-white text-[11px] px-2 py-1 shadow-lg">
                    <span class="font-semibold" x-text="tip?.s"></span>:
                    <span x-text="tip?.v"></span> pasien
                    <span class="opacity-70">· umur <span x-text="tip?.g"></span> (total <span x-text="tip?.t"></span>)</span>
                </div>
            </div>
            @if($sebaranUmur['tanpaUmur'] > 0)
                <p class="mt-2 text-[11px] text-[#94a3b8]">{{ $sebaranUmur['tanpaUmur'] }} pasien belum memiliki data umur dan tidak ditampilkan.</p>
            @endif
        @else
            <p class="py-10 text-center text-sm text-[#94a3b8]">Belum ada data pasien untuk ditampilkan.</p>
        @endif
    </div>
@endsection
