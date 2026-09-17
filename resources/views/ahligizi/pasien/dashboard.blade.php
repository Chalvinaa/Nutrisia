@extends('layouts.ahligizi')
@section('title', 'Dashboard Pasien')

@push('head')
<style>[x-cloak]{display:none!important}</style>
@endpush

@php
    $nama    = $pasienDb->nama;
    $jk      = $pasienDb->jenisKelaminLabel();
    $umur    = $pasienDb->umur;
    $inisial = collect(explode(' ', $nama))->map(fn($x)=>mb_substr($x,0,1))->take(2)->join('');
    $penyakitKini = $pasienDb->penyakit ? $pasienDb->penyakit->nama : 'Tanpa Penyakit Penyerta';

    // --- SVG line chart INTERAKTIF (tooltip via Alpine) ---
    $lineChart = function (array $data, string $key, string $warna, int $dec = 0) {
        $n = count($data);
        if ($n === 0) return null;
        $vals = array_map(fn($d) => (float) $d[$key], $data);
        $min = min($vals); $max = max($vals);
        if ($max == $min) { $max = $min + 1; $min = max(0, $min - 1); }
        $pad = ($max - $min) * 0.15; $min = max(0, $min - $pad); $max = $max + $pad;

        $W = 640; $H = 240; $mL = 46; $mR = 16; $mT = 18; $mB = 34;
        $iw = $W - $mL - $mR; $ih = $H - $mT - $mB;
        $x = fn($i) => $mL + ($n <= 1 ? $iw/2 : $iw * $i / ($n - 1));
        $y = fn($v) => $mT + $ih - ($ih * ($v - $min) / ($max - $min));

        $grid = ''; $labelY = '';
        for ($g = 0; $g <= 4; $g++) {
            $gy = $mT + $ih * $g / 4; $gv = $max - ($max - $min) * $g / 4;
            $grid   .= '<line x1="'.$mL.'" y1="'.round($gy,1).'" x2="'.($W-$mR).'" y2="'.round($gy,1).'" stroke="#eef2f7" stroke-width="1"/>';
            $labelY .= '<text x="'.($mL-8).'" y="'.round($gy+3,1).'" font-size="9" fill="#94a3b8" text-anchor="end">'.round($gv,$dec).'</text>';
        }
        $pts = []; $dots = ''; $hits = ''; $labelX = '';
        foreach ($data as $i => $d) {
            $px = round($x($i),1); $py = round($y($vals[$i]),1);
            $pts[] = "$px,$py";
            $dots .= '<circle cx="'.$px.'" cy="'.$py.'" r="3.6" fill="#ffffff" stroke="'.$warna.'" stroke-width="2"/>';
            $lx = round($px / $W * 100, 2); $ty = round($py / $H * 100, 2);
            $payload = "tip={val:'".$d[$key]."',tgl:'".$d['tgl']."',lx:".$lx.",ty:".$ty."}";
            $hits .= '<circle cx="'.$px.'" cy="'.$py.'" r="16" fill="transparent" style="cursor:pointer" '
                   . '@mouseenter="'.$payload.'" @mouseleave="tip=null" @click.stop="'.$payload.'"/>';
            if ($n <= 8 || $i === 0 || $i === $n-1 || $i % max(1,intval($n/6)) === 0) {
                $labelX .= '<text x="'.$px.'" y="'.($H-12).'" font-size="8.5" fill="#94a3b8" text-anchor="middle">'.$d['tglShort'].'</text>';
            }
        }
        $poly = $n >= 2 ? '<polyline points="'.implode(' ',$pts).'" fill="none" stroke="'.$warna.'" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>' : '';
        return '<svg viewBox="0 0 '.$W.' '.$H.'" class="w-full h-auto" @click="tip=null" xmlns="http://www.w3.org/2000/svg">'
             . $grid . $labelY . $poly . $dots . $hits . $labelX . '</svg>';
    };
    $chartBmi    = $lineChart($trend, 'bmi', '#2563eb', 1);
    $chartKalori = $lineChart($trend, 'kalori', '#c2721f', 0);

    $cardChart = 'rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5';
@endphp

@section('content')
    <div class="mb-4">
        <button type="button" onclick="if(history.length>1){history.back()}else{window.location='{{ route('ahligizi.konsultasi.index') }}'}"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
        </button>
    </div>

    {{-- Header --}}
    <div class="mb-5 flex items-center gap-4">
        <span class="grid place-items-center w-14 h-14 rounded-2xl bg-brand-100 text-brand-700 font-display text-xl font-semibold shrink-0">{{ $inisial }}</span>
        <div>
            <p class="font-display italic text-[15px] text-accent-600 leading-none">Dashboard Pasien</p>
            <h1 class="font-display text-2xl font-semibold text-ink leading-tight">{{ $nama }}</h1>
            <p class="mt-0.5 text-sm text-[#64748b]">{{ $jk }} · {{ $umur }} tahun · {{ count($trend) }} konsultasi</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3 items-start">
        {{-- KIRI: Data Tetap + Riwayat Penyakit (menyatu, mengisi tinggi) --}}
        <div class="lg:col-span-1 space-y-4">
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <h3 class="font-display text-base font-semibold text-ink">Data Tetap</h3>
                    <x-icon name="key" class="w-3.5 h-3.5 text-[#94a3b8]"/>
                </div>
                <dl class="text-sm divide-y divide-[#eef2f7]">
                    @foreach([['Nama',$nama],['Jenis kelamin',$jk],['Umur',$umur.' tahun'],['Penyakit kini',$penyakitKini]] as [$k,$v])
                        <div class="flex justify-between gap-3 py-2 first:pt-0 last:pb-0">
                            <dt class="text-[#64748b] shrink-0">{{ $k }}</dt>
                            <dd class="font-semibold text-ink text-right">{{ $v }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                <h3 class="font-display text-base font-semibold text-ink mb-3">Riwayat Penyakit Penyerta</h3>
                @if(count($riwayatPenyakit))
                    <div class="space-y-2">
                        @foreach($riwayatPenyakit as $rp)
                            <div class="rounded-lg border border-[#e2e8f0] bg-[#faf7f1] px-3.5 py-2.5">
                                <p class="font-semibold text-ink text-sm leading-tight">{{ $rp['nama'] }}</p>
                                <p class="text-xs text-[#64748b] mt-0.5">{{ $rp['jumlah'] }}x · terakhir {{ $rp['terakhir'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="py-4 text-center text-sm text-[#94a3b8]">Belum ada riwayat penyakit penyerta.</p>
                @endif
            </div>
        </div>

        {{-- KANAN: dua grafik --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="{{ $cardChart }}">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-display text-base font-semibold text-ink">Pergerakan BMI</h3>
                    <span class="inline-flex items-center gap-1.5 text-xs text-[#64748b]"><span class="w-3 h-[3px] rounded-full" style="background:#2563eb"></span> Indeks Massa Tubuh</span>
                </div>
                @if($chartBmi)
                    <div class="relative" x-data="{ tip:null }">
                        {!! $chartBmi !!}
                        <div x-show="tip" x-cloak :style="tip ? ('left:'+tip.lx+'%;top:'+tip.ty+'%') : ''"
                             class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-[130%] whitespace-nowrap rounded-md bg-ink text-white text-[11px] px-2 py-1 shadow-lg">
                            <span class="font-semibold" x-text="tip?.val"></span>
                            <span class="opacity-70" x-text="tip?.tgl"></span>
                        </div>
                    </div>
                @else
                    <p class="py-12 text-center text-sm text-[#94a3b8]">Belum ada data konsultasi untuk pasien ini.</p>
                @endif
            </div>

            <div class="{{ $cardChart }}">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-display text-base font-semibold text-ink">Pergerakan Kebutuhan Kalori</h3>
                    <span class="inline-flex items-center gap-1.5 text-xs text-[#64748b]"><span class="w-3 h-[3px] rounded-full" style="background:#c2721f"></span> kkal / hari</span>
                </div>
                @if($chartKalori)
                    <div class="relative" x-data="{ tip:null }">
                        {!! $chartKalori !!}
                        <div x-show="tip" x-cloak :style="tip ? ('left:'+tip.lx+'%;top:'+tip.ty+'%') : ''"
                             class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-[130%] whitespace-nowrap rounded-md bg-ink text-white text-[11px] px-2 py-1 shadow-lg">
                            <span class="font-semibold" x-text="tip?.val"></span> <span class="opacity-70">kkal ·</span>
                            <span class="opacity-70" x-text="tip?.tgl"></span>
                        </div>
                    </div>
                @else
                    <p class="py-12 text-center text-sm text-[#94a3b8]">Belum ada data konsultasi untuk pasien ini.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
