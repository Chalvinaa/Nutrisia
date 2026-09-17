@extends('layouts.ahligizi')
@section('title', 'Dashboard')

@php
$stats = [
    ['label'=>'Total Pasien',         'value'=>$totalPasien],
    ['label'=>'Total Konsultasi',     'value'=>$totalKonsultasi],
    ['label'=>'Konsultasi Hari Ini',  'value'=>$konsultasiHariIni],
    ['label'=>'Konsultasi Bulan Ini', 'value'=>$konsultasiBulanIni],
];
$riwayat = $riwayatDb->map(fn($k)=>[
    'pasien'=>$k->pasien->nama ?? '—','penyakit'=>$k->penyakit->nama ?? '—',
    'tanggal'=>$k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
])->all();
$distribusi = $distribusiDb->map(fn($d)=>['nama'=>$d['nama'],'count'=>$d['count']])->all();
$maxCount = max(array_column($distribusi,'count') ?: [1]) ?: 1;
@endphp

@section('content')
    {{-- Sapaan --}}
    <div class="mb-6 flex items-center gap-4">
        <span class="grid place-items-center w-12 h-12 rounded-xl bg-brand-100 text-brand-700 shrink-0">
            <x-icon name="dashboard" class="w-6 h-6" />
        </span>
        <div>
            <h2 class="font-display text-2xl font-semibold text-ink">Selamat datang, Ahli Gizi</h2>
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
        <a href="{{ route('ahligizi.pasien.create') }}"
           class="rounded-lg bg-[#a9c4d4] px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:shadow-[0_10px_22px_rgba(35,56,66,0.14)]">
            <p class="font-display text-base font-semibold text-[#1c2b32]">+ Tambah Pasien</p>
            <p class="mt-1 text-xs text-[#111827]">Daftarkan pasien baru</p>
        </a>
        <a href="{{ route('ahligizi.konsultasi.index') }}"
           class="rounded-lg bg-[#f0e6d3] px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:shadow-[0_10px_22px_rgba(90,68,35,0.14)]">
            <p class="font-display text-base font-semibold text-[#5a4423]">+ Konsultasi Baru</p>
            <p class="mt-1 text-xs text-[#7a6640]">Rekomendasi menu MOORA</p>
        </a>
        <a href="{{ route('ahligizi.pasien.index') }}"
           class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-5 py-4 transition duration-150 hover:-translate-y-0.5 hover:border-[#cbd5e1] hover:shadow-[0_10px_22px_rgba(35,56,66,0.08)]">
            <p class="font-display text-base font-semibold text-[#111827]">Daftar Pasien</p>
            <p class="mt-1 text-xs text-[#64748b]">Lihat data pasien &amp; riwayat konsultasinya</p>
        </a>
    </div>

    {{-- Info: Konsultasi Terbaru + Distribusi (hanya info, tanpa aksi) --}}
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 overflow-x-auto scroll-slim">
            <h3 class="font-display text-[19px] font-semibold text-[#111827] mb-4">Konsultasi Terbaru</h3>
            <table class="w-full text-sm min-w-[480px]">
                <thead>
                    <tr class="text-left text-[11.5px] uppercase tracking-wide text-[#64748b]">
                        <th class="px-1.5 py-2 border-b border-[#e2e8f0] font-medium">Pasien</th>
                        <th class="px-1.5 py-2 border-b border-[#e2e8f0] font-medium">Penyakit Penyerta</th>
                        <th class="px-1.5 py-2 border-b border-[#e2e8f0] font-medium">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayat as $r)
                        <tr class="transition hover:bg-[#faf5ea]">
                            <td class="px-1.5 py-2.5 border-b border-[#eef2f7] text-[#111827]">{{ $r['pasien'] }}</td>
                            <td class="px-1.5 py-2.5 border-b border-[#eef2f7] text-[#111827]">{{ $r['penyakit'] }}</td>
                            <td class="px-1.5 py-2.5 border-b border-[#eef2f7] text-[#64748b]">{{ $r['tanggal'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
            <h3 class="font-display text-[19px] font-semibold text-[#111827]">Distribusi Penyakit Penyerta</h3>
            <p class="text-xs text-[#64748b] mb-4">Berdasarkan pasien terdaftar</p>
            <div class="flex flex-col gap-[13px]">
                @foreach($distribusi as $d)
                    <div>
                        <div class="flex justify-between text-[12.5px] mb-1.5 text-[#111827]">
                            <span>{{ $d['nama'] }}</span>
                            <span class="text-[#64748b]">{{ $d['count'] }} pasien</span>
                        </div>
                        <div class="h-[7px] rounded-full bg-[#eef2f7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#c8a165]" style="width: {{ round($d['count'] / $maxCount * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
