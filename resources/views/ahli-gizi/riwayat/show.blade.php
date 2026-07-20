@extends('layouts.ahli-gizi')
@section('title', 'Detail Konsultasi')
@section('content')
<x-page-header eyebrow="Rekaman · 10 Jul 2026" title="Hasil Konsultasi — Siti Aminah">
  <x-slot:action>
    <div class="flex gap-3">
      <button class="btn-ghost"><x-icon name="print" :w="15"/> Cetak</button>
      <button class="btn-ghost"><x-icon name="download" :w="15"/> Export PDF</button>
    </div>
  </x-slot:action>
</x-page-header>

<div class="bg-[#faf6ee] border border-line rounded-xl p-5 mb-5">
  <div class="text-[13px] text-muted">Tampilan detail identik dengan hasil rekomendasi saat konsultasi disimpan
  (identitas, aturan diet, BMI, status gizi, kalori, 5 menu per waktu makan, dan catatan ahli gizi).</div>
</div>

<x-card class="p-6">
  <div class="font-serif text-[18px] font-semibold mb-2">Catatan Ahli Gizi</div>
  <p class="text-[13.5px] text-ink/80">Kurangi konsumsi kopi menjadi 1 cangkir/hari. Timbang berat badan tiap minggu dan catat tekanan darah pagi hari.</p>
</x-card>

<div class="mt-5">
  <a href="{{ route('ag.riwayat.index') }}" class="text-[14px] text-goldtx hover:text-gold">← Kembali ke riwayat</a>
</div>
@endsection
