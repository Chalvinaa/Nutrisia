@extends('layouts.ahli-gizi')
@section('title', 'Detail Pasien')
@section('content')
<x-page-header eyebrow="Data Pelayanan" title="Siti Aminah">
  <x-slot:action>
    <a href="{{ route('ag.pasien.edit', 1) }}" class="btn-ghost"><x-icon name="edit" :w="14"/> Edit</a>
  </x-slot:action>
</x-page-header>

<div class="grid lg:grid-cols-3 gap-5">
  <x-card class="lg:col-span-1 p-6">
    <div class="flex items-center gap-3 mb-5">
      <div class="w-12 h-12 rounded-full bg-okbg text-oktx grid place-items-center font-serif text-lg font-semibold">SA</div>
      <div><div class="font-serif text-[20px] font-semibold">Siti Aminah</div><div class="text-[12.5px] text-muted">Perempuan · 54 th</div></div>
    </div>
    @foreach(['Berat badan'=>'68 kg','Tinggi badan'=>'158 cm','Aktivitas'=>'Ringan','Penyakit penyerta'=>'Hipertensi'] as $k=>$v)
      <div class="flex justify-between py-2.5 border-t border-linesoft text-[13.5px]">
        <span class="text-muted">{{ $k }}</span><span class="font-medium">{{ $v }}</span>
      </div>
    @endforeach
  </x-card>

  <x-card class="lg:col-span-2 p-6">
    <div class="font-serif text-[19px] font-semibold mb-4">Riwayat Konsultasi</div>
    <x-table :head="['Tanggal','Penyakit','Ahli Gizi','']">
      @foreach([['10 Jul 2026','Hipertensi','Chalvina Rahayu'],['28 Jun 2026','Hipertensi','Dewi Lestari']] as $r)
        <tr class="border-t border-linesoft">
          <td class="px-5 py-3.5 text-muted">{{ $r[0] }}</td>
          <td class="px-5 py-3.5"><span class="badge-cost">{{ $r[1] }}</span></td>
          <td class="px-5 py-3.5">{{ $r[2] }}</td>
          <td class="px-5 py-3.5 text-right"><a href="{{ route('ag.riwayat.show', 1) }}" class="text-goldtx hover:text-gold font-medium">Lihat Hasil</a></td>
        </tr>
      @endforeach
    </x-table>
  </x-card>
</div>
@endsection
