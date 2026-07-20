@extends('layouts.ahli-gizi')
@section('title', 'Konsultasi')
@section('content')
@include('ahli-gizi.konsultasi.partials.stepper', ['active' => 1])

<x-card class="p-6 mb-5">
  <div class="flex items-center gap-3 mb-1">
    <span class="text-goldtx"><x-icon name="chat" :w="22"/></span>
    <div class="font-serif text-[22px] font-semibold">Proses Konsultasi</div>
  </div>
  <p class="text-[13.5px] text-muted">Pilih pasien, lalu sistem menghitung status gizi & kebutuhan sebelum menjalankan MOORA.</p>

  <div class="flex flex-wrap gap-3 mt-5">
    <select class="field max-w-md">
      <option>Pilih pasien terdaftar…</option>
      <option selected>Siti Aminah — Hipertensi</option>
      <option>Budi Santoso — Nefropati Diabetik</option>
    </select>
    <a href="{{ route('ag.pasien.create') }}" class="btn-ghost"><x-icon name="plus" :w="14"/> Pasien baru</a>
  </div>
</x-card>

<div class="grid lg:grid-cols-3 gap-5 mb-5">
  <x-card class="p-6">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-11 h-11 rounded-full bg-okbg text-oktx grid place-items-center font-serif font-semibold">SA</div>
      <div><div class="font-serif text-[18px] font-semibold">Siti Aminah</div><div class="text-[12px] text-muted">Perempuan · 54 th</div></div>
    </div>
    @foreach(['Berat badan'=>'68 kg','Tinggi badan'=>'158 cm','Aktivitas'=>'Ringan'] as $k=>$v)
      <div class="flex justify-between py-2 text-[13px]"><span class="text-muted">{{ $k }}</span><span class="font-medium">{{ $v }}</span></div>
    @endforeach
    <div class="pt-3 mt-1 border-t border-linesoft"><span class="text-[12px] text-muted">Penyakit penyerta</span><div class="mt-1"><span class="badge-cost">Hipertensi</span></div></div>
  </x-card>

  <x-card class="p-6">
    <div class="text-[11px] tracking-[0.1em] text-muted uppercase mb-1">BMI & Status Gizi</div>
    <div class="font-serif text-[34px] font-semibold text-inkdeep">27.2 <span class="text-[15px] text-muted font-sans">kg/m²</span></div>
    <div class="mt-2"><span class="badge-cost">Berlebih (Risiko)</span></div>
    <div class="text-[12px] text-muted mt-3">Klasifikasi Asia-Pasifik</div>
  </x-card>

  <x-card class="p-6">
    <div class="text-[11px] tracking-[0.1em] text-muted uppercase mb-1">Kebutuhan Kalori</div>
    <div class="font-serif text-[34px] font-semibold text-goldtx">1.500 <span class="text-[15px] text-muted font-sans">kkal/hari</span></div>
    <div class="text-[12px] text-muted mt-3">Metode PERKENI (basal + usia + aktivitas + status BB)</div>
  </x-card>
</div>

<x-card class="p-6 mb-5">
  <div class="font-serif text-[18px] font-semibold mb-4">Kebutuhan zat gizi harian</div>
  <div class="grid grid-cols-3 md:grid-cols-5 gap-3">
    <x-weight-box label="Karbohidrat" value="225 g"/>
    <x-weight-box label="Protein" value="75 g"/>
    <x-weight-box label="Lemak" value="42 g"/>
    <x-weight-box label="Natrium" value="1500 mg"/>
    <x-weight-box label="Serat" value="30 g"/>
  </div>
</x-card>

<x-card class="p-6 mb-6">
  <div class="flex items-center gap-2 mb-4"><span class="text-goldtx"><x-icon name="scale" :w="18"/></span>
    <div class="font-serif text-[18px] font-semibold">Bobot kriteria — Hipertensi</div></div>
  <div class="grid grid-cols-3 md:grid-cols-6 gap-3">
    <x-weight-box label="Kalori" value="0.15"/><x-weight-box label="Karbo" value="0.20"/>
    <x-weight-box label="Protein" value="0.15"/><x-weight-box label="Lemak" value="0.15"/>
    <x-weight-box label="Natrium" value="0.25"/><x-weight-box label="Serat" value="0.10"/>
  </div>
</x-card>

<div class="flex justify-end">
  <a href="{{ route('ag.konsultasi.hasil') }}" class="btn-gold py-3.5 px-6">
    Jalankan MOORA & Lihat Rekomendasi <x-icon name="chevright" :w="16"/>
  </a>
</div>
@endsection
