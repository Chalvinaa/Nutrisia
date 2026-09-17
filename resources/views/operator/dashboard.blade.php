@extends('layouts.operator')
@section('title', 'Dashboard')

@php
$stats = [
    ['label'=>'Total User',         'value'=>$totalUser,       'sub'=>'Aktif & non-aktif',      'href'=>route('operator.users.index')],
    ['label'=>'Total Pasien',       'value'=>$totalPasien,     'sub'=>'Terdaftar di sistem',    'href'=>null],
    ['label'=>'Total Menu',         'value'=>$totalMenu,       'sub'=>'5 kategori waktu makan', 'href'=>route('operator.menu.index','pagi')],
    ['label'=>'Penyakit Penyerta',  'value'=>$totalPenyakit,   'sub'=>'Basis bobot kriteria',   'href'=>route('operator.penyakit.index')],
    ['label'=>'Set Bobot Kriteria', 'value'=>$totalBobot,      'sub'=>'Tervalidasi 100%',       'href'=>route('operator.bobot.index')],
    ['label'=>'Total Konsultasi',   'value'=>$totalKonsultasi, 'sub'=>'Sepanjang waktu',        'href'=>null],
];
$distMenu = $distMenuDb->map(fn($d)=>[$d['label'], $d['count'], $d['key']])->all();
$maxMenu = max(1, $distMenuDb->max('count') ?? 1);
$logs = $recentLogs->map(fn($l)=>[$l->user->name ?? 'Sistem', $l->aktivitas, $l->created_at->diffForHumans()])->all();
@endphp

@section('content')
    {{-- Sapaan --}}
    <div class="mb-6 flex items-center gap-4">
        <span class="grid place-items-center w-12 h-12 rounded-xl bg-brand-100 text-brand-700 shrink-0">
            <x-icon name="dashboard" class="w-6 h-6" />
        </span>
        <div>
            <h2 class="font-display text-2xl font-semibold text-ink">Selamat datang, Operator</h2>
            <p class="text-sm text-ink/55">Ringkasan kondisi sistem hari ini.</p>
        </div>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($stats as $s)
            @php $cls = 'rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:border-[#cbd5e1] hover:shadow-[0_8px_20px_rgba(35,56,66,0.08)]'; @endphp
            @if($s['href'])
                <a href="{{ $s['href'] }}" class="{{ $cls }} block">
            @else
                <div class="{{ $cls }}">
            @endif
                <p class="text-[11px] uppercase tracking-wide text-[#64748b]">{{ $s['label'] }}</p>
                <p class="mt-1 font-display text-[26px] font-semibold text-[#111827]">{{ number_format($s['value']) }}</p>
                <p class="text-xs text-[#64748b]">{{ $s['sub'] }}</p>
            @if($s['href'])</a>@else</div>@endif
        @endforeach
    </div>

    {{-- Info --}}
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Jumlah menu per kategori --}}
        <div class="lg:col-span-2 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
            <h3 class="font-display text-[19px] font-semibold text-ink">Jumlah menu per kategori waktu makan</h3>
            <p class="text-xs text-[#64748b] mb-4">Alternatif yang dinilai metode MOORA.</p>
            <div class="flex flex-col gap-[13px]">
                @foreach($distMenu as [$name, $count, $key])
                    <a href="{{ route('operator.menu.index', $key) }}" class="block group">
                        <div class="flex justify-between text-[12.5px] mb-1.5">
                            <span class="text-ink group-hover:text-accent-700 transition">{{ $name }}</span>
                            <span class="text-[#64748b]">{{ $count }} menu</span>
                        </div>
                        <div class="h-[7px] rounded-full bg-[#eef2f7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#c8a165]" style="width: {{ round($count / $maxMenu * 100) }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Aktivitas terbaru --}}
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-[19px] font-semibold text-ink">Aktivitas Terbaru</h3>
                <a href="{{ route('operator.log.index') }}" class="text-xs font-semibold text-accent-700 hover:text-accent-600">Lihat semua</a>
            </div>
            <ul class="space-y-3.5">
                @foreach($logs as [$who, $what, $when])
                    <li>
                        <p class="text-sm text-ink leading-snug">{{ $what }}</p>
                        <p class="text-xs text-[#64748b]">{{ $who }} · {{ $when }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
