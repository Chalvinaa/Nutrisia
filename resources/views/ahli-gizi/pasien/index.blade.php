@extends('layouts.ahli-gizi')
@section('title', 'Manajemen Pasien')
@section('content')
@php
  $pasien = [
    ['nama'=>'Siti Aminah','jk'=>'Perempuan','umur'=>54,'bb'=>68,'tb'=>158,'penyakit'=>'Hipertensi'],
    ['nama'=>'Budi Santoso','jk'=>'Laki-laki','umur'=>61,'bb'=>75,'tb'=>165,'penyakit'=>'Nefropati Diabetik'],
    ['nama'=>'Rina Wijaya','jk'=>'Perempuan','umur'=>47,'bb'=>82,'tb'=>160,'penyakit'=>'Jantung/Kardiovaskular'],
    ['nama'=>'Hendra Kusuma','jk'=>'Laki-laki','umur'=>58,'bb'=>70,'tb'=>170,'penyakit'=>'Neuropati Diabetik'],
    ['nama'=>'Wahyu Saputra','jk'=>'Laki-laki','umur'=>45,'bb'=>72,'tb'=>168,'penyakit'=>'Tanpa Penyakit Penyerta'],
  ];
@endphp

<x-page-header eyebrow="Data Pelayanan" title="Manajemen Pasien">
  <x-slot:action>
    <a href="{{ route('ag.pasien.create') }}" class="btn-gold"><x-icon name="plus" :w="16"/> Tambah Pasien</a>
  </x-slot:action>
</x-page-header>

<div class="flex flex-wrap gap-3 mb-5">
  <div class="relative flex-1 min-w-[240px] max-w-md">
    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-muted"><x-icon name="search" :w="16"/></span>
    <input type="text" placeholder="Cari nama pasien..." class="field pl-11">
  </div>
  <select class="field max-w-[240px]">
    <option value="">Semua penyakit penyerta</option>
    <option>Hipertensi</option><option>Nefropati Diabetik</option>
    <option>Jantung/Kardiovaskular</option><option>Neuropati Diabetik</option>
    <option>Retinopati Diabetik</option><option>Ulkus Diabetikum</option>
    <option>Tanpa Penyakit Penyerta</option>
  </select>
</div>

<x-table :head="['Nama','JK','Umur','BB','TB','Penyakit Penyerta','']">
  @foreach($pasien as $p)
    <tr class="border-t border-linesoft">
      <td class="px-5 py-3.5 font-medium">{{ $p['nama'] }}</td>
      <td class="px-5 py-3.5 text-muted">{{ $p['jk'] }}</td>
      <td class="px-5 py-3.5 text-muted">{{ $p['umur'] }} th</td>
      <td class="px-5 py-3.5 text-muted">{{ $p['bb'] }} kg</td>
      <td class="px-5 py-3.5 text-muted">{{ $p['tb'] }} cm</td>
      <td class="px-5 py-3.5"><span class="badge-cost">{{ $p['penyakit'] }}</span></td>
      <td class="px-5 py-3.5 text-right whitespace-nowrap">
        <a href="{{ route('ag.pasien.show', 1) }}" class="text-goldtx hover:text-gold font-medium mr-4">Detail</a>
        <a href="{{ route('ag.pasien.edit', 1) }}" class="text-goldtx hover:text-gold font-medium">Edit</a>
      </td>
    </tr>
  @endforeach
</x-table>
@endsection
