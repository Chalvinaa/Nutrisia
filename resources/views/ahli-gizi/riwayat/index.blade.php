@extends('layouts.ahli-gizi')
@section('title', 'Riwayat Konsultasi')
@section('content')
@php
  $riwayat = [
    ['10 Jul 2026','Siti Aminah','Hipertensi','Chalvina Rahayu'],
    ['08 Jul 2026','Budi Santoso','Nefropati Diabetik','Chalvina Rahayu'],
    ['05 Jul 2026','Rina Wijaya','Jantung/Kardiovaskular','Dewi Lestari'],
    ['02 Jul 2026','Hendra Kusuma','Neuropati Diabetik','Chalvina Rahayu'],
  ];
@endphp
<x-page-header eyebrow="Rekaman" title="Riwayat Konsultasi"/>

<div class="flex flex-wrap gap-3 mb-5">
  <div class="relative flex-1 min-w-[240px] max-w-md">
    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-muted"><x-icon name="search" :w="16"/></span>
    <input type="text" placeholder="Cari nama pasien..." class="field pl-11">
  </div>
  <input type="date" class="field max-w-[180px]">
  <input type="date" class="field max-w-[180px]">
</div>

<x-table :head="['Tanggal','Pasien','Penyakit','Ahli Gizi','']">
  @foreach($riwayat as $r)
    <tr class="border-t border-linesoft">
      <td class="px-5 py-3.5 text-muted">{{ $r[0] }}</td>
      <td class="px-5 py-3.5 font-medium">{{ $r[1] }}</td>
      <td class="px-5 py-3.5"><span class="badge-cost">{{ $r[2] }}</span></td>
      <td class="px-5 py-3.5">{{ $r[3] }}</td>
      <td class="px-5 py-3.5 text-right"><a href="{{ route('ag.riwayat.show', 1) }}" class="text-goldtx hover:text-gold font-medium">Detail</a></td>
    </tr>
  @endforeach
</x-table>
@endsection
