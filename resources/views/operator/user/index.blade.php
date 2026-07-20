@extends('layouts.operator')
@section('title', 'Manajemen User')
@section('content')
@php
  $users = [
    ['Chalvina Rahayu','chalvina.gizi','Ahli Gizi','Aktif'],
    ['Dewi Lestari','dewi.gizi','Ahli Gizi','Aktif'],
    ['Rina Astuti','rina.op','Operator','Aktif'],
    ['Fitri Handayani','fitri.op','Operator','Nonaktif'],
  ];
@endphp
<x-page-header eyebrow="Akses Sistem" title="Manajemen User">
  <x-slot:action><a href="{{ route('op.user.create') }}" class="btn-gold"><x-icon name="plus" :w="16"/> Tambah User</a></x-slot:action>
</x-page-header>

<div class="relative mb-5 max-w-md">
  <span class="absolute left-4 top-1/2 -translate-y-1/2 text-muted"><x-icon name="search" :w="16"/></span>
  <input type="text" placeholder="Cari nama / username..." class="field pl-11">
</div>

<x-table :head="['Nama','Username','Peran','Status','']">
  @foreach($users as $u)
    <tr class="border-t border-linesoft">
      <td class="px-5 py-3.5 font-medium">{{ $u[0] }}</td>
      <td class="px-5 py-3.5 text-muted">{{ $u[1] }}</td>
      <td class="px-5 py-3.5">{{ $u[2] }}</td>
      <td class="px-5 py-3.5"><span class="{{ $u[3]==='Aktif' ? 'badge-ok' : 'badge-cost' }}">{{ $u[3] }}</span></td>
      <td class="px-5 py-3.5 text-right whitespace-nowrap">
        <a href="{{ route('op.user.edit', 1) }}" class="text-goldtx hover:text-gold font-medium mr-4">Edit</a>
        <a href="#" class="text-goldtx hover:text-gold font-medium mr-4">Reset Password</a>
        <a href="#" class="text-maroon hover:opacity-80 font-medium">{{ $u[3]==='Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</a>
      </td>
    </tr>
  @endforeach
</x-table>
@endsection
