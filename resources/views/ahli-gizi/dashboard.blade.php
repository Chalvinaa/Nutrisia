@extends('layouts.ahli-gizi')
@section('title', 'Dashboard')
@section('content')
<x-page-header eyebrow="Panel Ahli Gizi" title="Ringkasan Pelayanan"/>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
  <x-stat-card label="Total Pasien"        value="142" icon="users" hint="terdaftar"/>
  <x-stat-card label="Total Konsultasi"    value="318" icon="chat"  hint="sepanjang waktu"/>
  <x-stat-card label="Konsultasi Hari Ini" value="6"   icon="clock" hint="7 Jul 2026"/>
  <x-stat-card label="Bulan Ini"           value="54"  icon="history" hint="Juli 2026"/>
</div>

<div class="grid md:grid-cols-3 gap-5">
  <a href="{{ route('ag.pasien.create') }}" class="bg-card border border-line rounded-xl p-6 hover:shadow-soft transition">
    <span class="text-goldtx"><x-icon name="plus" :w="20"/></span>
    <div class="font-serif text-[19px] font-semibold mt-3">Tambah Pasien</div>
    <p class="text-[13px] text-muted mt-1">Daftarkan pasien baru ke sistem.</p>
  </a>
  <a href="{{ route('ag.konsultasi.create') }}" class="bg-card border border-line rounded-xl p-6 hover:shadow-soft transition">
    <span class="text-goldtx"><x-icon name="chat" :w="20"/></span>
    <div class="font-serif text-[19px] font-semibold mt-3">Konsultasi Baru</div>
    <p class="text-[13px] text-muted mt-1">Mulai perhitungan MOORA & rekomendasi.</p>
  </a>
  <a href="{{ route('ag.riwayat.index') }}" class="bg-card border border-line rounded-xl p-6 hover:shadow-soft transition">
    <span class="text-goldtx"><x-icon name="history" :w="20"/></span>
    <div class="font-serif text-[19px] font-semibold mt-3">Riwayat Konsultasi</div>
    <p class="text-[13px] text-muted mt-1">Lihat rekaman konsultasi terdahulu.</p>
  </a>
</div>
@endsection
