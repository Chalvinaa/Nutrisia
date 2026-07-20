@extends('layouts.operator')
@section('title', 'Log Aktivitas')
@section('content')
@php
  $logs = [
    ['11 Jul 2026, 14:20','Chalvina Rahayu','Menyimpan hasil konsultasi pasien Siti Aminah'],
    ['11 Jul 2026, 10:05','Rina Astuti','Mengubah bobot kriteria Hipertensi'],
    ['10 Jul 2026, 16:40','Dewi Lestari','Menambah pasien baru: Rina Wijaya'],
    ['10 Jul 2026, 09:12','Rina Astuti','Menambah menu makan siang baru'],
    ['09 Jul 2026, 11:30','Bagas Nugroho','Login ke sistem'],
  ];
@endphp
<x-page-header eyebrow="Jejak Sistem" title="Log Aktivitas">
  <x-slot:action><button class="btn-ghost"><x-icon name="download" :w="15"/> Export PDF</button></x-slot:action>
</x-page-header>

<div class="flex flex-wrap gap-3 mb-5">
  <div class="relative flex-1 min-w-[240px] max-w-md">
    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-muted"><x-icon name="search" :w="16"/></span>
    <input type="text" placeholder="Cari user / jenis aktivitas..." class="field pl-11">
  </div>
  <select class="field max-w-[220px]"><option value="">Filter berdasarkan user</option><option>Rina Astuti</option><option>Chalvina Rahayu</option></select>
</div>

<x-table :head="['Waktu','User','Aktivitas']">
  @foreach($logs as $l)
    <tr class="border-t border-linesoft">
      <td class="px-5 py-3.5 text-muted whitespace-nowrap">{{ $l[0] }}</td>
      <td class="px-5 py-3.5 font-medium whitespace-nowrap">{{ $l[1] }}</td>
      <td class="px-5 py-3.5">{{ $l[2] }}</td>
    </tr>
  @endforeach
</x-table>
@endsection
