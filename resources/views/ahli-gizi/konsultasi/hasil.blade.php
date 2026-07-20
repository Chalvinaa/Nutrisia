@extends('layouts.ahli-gizi')
@section('title', 'Hasil Rekomendasi')
@section('content')
@include('ahli-gizi.konsultasi.partials.stepper', ['active' => 2])

<div class="flex items-start justify-between mb-5 flex-wrap gap-4">
  <div class="flex items-center gap-3">
    <span class="text-goldtx"><x-icon name="doc" :w="22"/></span>
    <div>
      <div class="font-serif text-[24px] font-semibold">Hasil Rekomendasi Menu</div>
      <p class="text-[13px] text-muted">Lima menu terbaik per waktu makan berdasarkan MOORA.</p>
    </div>
  </div>
  <div class="flex gap-3">
    <button class="btn-ghost"><x-icon name="print" :w="15"/> Cetak</button>
    <button class="btn-ghost"><x-icon name="download" :w="15"/> Export PDF</button>
  </div>
</div>

{{-- identity + metrics --}}
<div class="grid lg:grid-cols-3 gap-5 mb-5">
  <x-card class="p-6">
    <div class="flex items-center gap-3 mb-2">
      <div class="w-11 h-11 rounded-full bg-okbg text-oktx grid place-items-center font-serif font-semibold">SA</div>
      <div><div class="font-serif text-[18px] font-semibold">Siti Aminah</div><div class="text-[12px] text-muted">Perempuan · 54 th · 68 kg / 158 cm</div></div>
    </div>
    <span class="badge-cost">Hipertensi</span>
  </x-card>
  <x-card class="p-6"><div class="text-[11px] tracking-[0.1em] text-muted uppercase">BMI</div>
    <div class="font-serif text-[30px] font-semibold text-inkdeep mt-1">27.2</div>
    <div class="text-[12.5px] text-muted mt-1">Berlebih (Risiko)</div></x-card>
  <x-card class="p-6"><div class="text-[11px] tracking-[0.1em] text-muted uppercase">Kebutuhan Kalori</div>
    <div class="font-serif text-[30px] font-semibold text-goldtx mt-1">1.500</div>
    <div class="text-[12.5px] text-muted mt-1">kkal/hari</div></x-card>
</div>

{{-- diet rule --}}
<div class="bg-[#faf6ee] border border-line rounded-xl p-5 mb-6">
  <div class="flex items-center gap-2 text-goldtx mb-1"><x-icon name="pulse" :w="17"/><span class="font-serif text-[16px] font-semibold">Aturan diet — Hipertensi</span></div>
  <p class="text-[13.5px] text-goldtx/90">Batasi natrium &lt; 1500 mg/hari, tingkatkan asupan kalium, hindari makanan olahan tinggi garam.</p>
</div>

{{-- one mealtime block (repeat for pagi/selingan siang/siang/selingan sore/malam) --}}
@php
  $mealtimes = ['Makan Pagi','Selingan Siang','Makan Siang','Selingan Sore','Makan Malam'];
  $alt = [['Oatmeal Pisang',310,48,9,6,120,8,'0.788'],['Roti Gandum + Telur Rebus',280,34,16,9,290,5,'0.731'],
          ['Sayur Bening Bayam + Tempe',230,22,15,8,210,6,'0.695'],['Nasi Uduk + Tahu',390,58,12,14,410,4,'0.612']];
@endphp
@foreach($mealtimes as $mt)
<x-card class="p-0 mb-5 overflow-hidden">
  <div class="flex items-center justify-between px-6 py-4 border-b border-linesoft bg-cardalt">
    <div class="flex items-center gap-2"><span class="text-oktx"><x-icon name="dot" :w="18"/></span>
      <span class="font-serif text-[19px] font-semibold">{{ $mt }}</span></div>
    <span class="text-[12px] text-muted">5 rekomendasi · ranking Yi</span>
  </div>

  <div class="px-6 py-5 bg-[#f6faf6]">
    <div class="flex items-center gap-3 mb-3">
      <span class="w-9 h-9 rounded-full bg-oktx text-white grid place-items-center text-[12px] font-semibold">#1</span>
      <div><div class="font-serif text-[19px] font-semibold">Nasi Merah + Ayam Panggang</div>
        <div class="text-[12.5px] text-oktx">Rekomendasi terbaik · Yi = 0.842</div></div>
    </div>
    <div class="grid grid-cols-3 md:grid-cols-6 gap-3">
      <x-weight-box label="Kal" value="420"/><x-weight-box label="Kar" value="52"/><x-weight-box label="Pro" value="28"/>
      <x-weight-box label="Lem" value="10"/><x-weight-box label="Nat" value="320"/><x-weight-box label="Ser" value="6"/>
    </div>
    <p class="text-[12.5px] text-muted mt-3"><span class="font-medium text-ink">Saran penyajian:</span> Sajikan hangat, batasi garam tambahan, lengkapi air putih 1 gelas.</p>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-[13px] min-w-[560px]">
      <thead><tr class="text-muted text-[11px] uppercase tracking-[0.06em]">
        <th class="px-6 py-3 text-left">#</th><th class="px-3 py-3 text-left">Menu Alternatif</th>
        <th class="px-3 py-3 text-right">Kal</th><th class="px-3 py-3 text-right">Kar</th><th class="px-3 py-3 text-right">Pro</th>
        <th class="px-3 py-3 text-right">Lem</th><th class="px-3 py-3 text-right">Nat</th><th class="px-3 py-3 text-right">Ser</th>
        <th class="px-6 py-3 text-right">Yi</th></tr></thead>
      <tbody>
        @foreach($alt as $i => $a)
          <tr class="border-t border-linesoft">
            <td class="px-6 py-3 text-muted">{{ $i+2 }}</td><td class="px-3 py-3">{{ $a[0] }}</td>
            <td class="px-3 py-3 text-right text-muted">{{ $a[1] }}</td><td class="px-3 py-3 text-right text-muted">{{ $a[2] }}</td>
            <td class="px-3 py-3 text-right text-muted">{{ $a[3] }}</td><td class="px-3 py-3 text-right text-muted">{{ $a[4] }}</td>
            <td class="px-3 py-3 text-right text-muted">{{ $a[5] }}</td><td class="px-3 py-3 text-right text-muted">{{ $a[6] }}</td>
            <td class="px-6 py-3 text-right font-medium">{{ $a[7] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</x-card>
@endforeach

{{-- nutritionist note + save --}}
<x-card class="p-6">
  <div class="font-serif text-[18px] font-semibold mb-1">Catatan Ahli Gizi</div>
  <p class="text-[13px] text-muted mb-3">Catatan personal & kontekstual untuk pasien (opsional).</p>
  <textarea rows="3" class="field" placeholder="mis. Kurangi konsumsi kopi, timbang berat badan tiap minggu…"></textarea>
  <div class="flex items-center justify-between gap-4 mt-5 flex-wrap">
    <a href="{{ route('ag.konsultasi.create') }}" class="text-[14px] text-ink/70 hover:text-ink">← Kembali ke perhitungan</a>
    <button class="btn-gold"><x-icon name="save" :w="15"/> Simpan Hasil Konsultasi</button>
  </div>
</x-card>
@endsection
