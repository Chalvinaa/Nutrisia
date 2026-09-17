@extends('layouts.operator')
@section('title', 'Laporan')

@php
$jenis = [
    ['key'=>'pasien','judul'=>'Data Pasien','desc'=>'Rekap seluruh pasien terdaftar beserta penyakit penyerta.','count'=>$jmlPasien.' pasien'],
    ['key'=>'konsultasi','judul'=>'Data Konsultasi','desc'=>'Riwayat konsultasi & rekomendasi menu per pasien.','count'=>$jmlKonsultasi.' konsultasi'],
    ['key'=>'menu','judul'=>'Data Menu','desc'=>'Daftar menu per kategori waktu makan & kandungan gizi.','count'=>$jmlMenu.' menu'],
    ['key'=>'aktivitas','judul'=>'Log Aktivitas','desc'=>'Jejak aktivitas pengguna pada sistem.','count'=>'Sepanjang waktu'],
];
@endphp

@section('content')
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Rekapitulasi</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Laporan</h2>
        <p class="text-sm text-[#64748b]">Pilih jenis laporan untuk melihat rekap dan mengekspor PDF.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach($jenis as $j)
            <a href="{{ route('operator.laporan.show', $j['key']) }}"
               class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 transition duration-150 hover:-translate-y-0.5 hover:border-[#cbd5e1] hover:shadow-[0_8px_20px_rgba(35,56,66,0.08)]">
                <div class="flex items-start justify-between gap-3">
                    <h3 class="font-display text-lg font-semibold text-ink">{{ $j['judul'] }}</h3>
                    <span class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-[11px] font-medium shrink-0">{{ $j['count'] }}</span>
                </div>
                <p class="mt-1.5 text-sm text-[#64748b]">{{ $j['desc'] }}</p>
                <p class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-accent-700">Buka laporan
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                </p>
            </a>
        @endforeach
    </div>
@endsection
