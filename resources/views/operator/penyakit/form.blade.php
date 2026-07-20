@extends('layouts.operator')
@php $editing = ($mode ?? 'create') === 'edit'; @endphp
@section('title', $editing ? 'Edit Penyakit' : 'Tambah Penyakit')
@section('content')
<x-page-header eyebrow="Basis Kriteria" title="{{ $editing ? 'Edit Penyakit Penyerta' : 'Tambah Penyakit Penyerta' }}"/>
<x-card class="max-w-2xl p-8">
  <form method="POST" action="#" class="flex flex-col gap-5">
    @csrf @if($editing) @method('PUT') @endif
    <div><label class="label">Nama Penyakit</label><input class="field" value="{{ $editing ? 'Hipertensi' : '' }}"></div>
    <div><label class="label">Deskripsi Singkat</label><input class="field" value="{{ $editing ? 'Batasi natrium, tingkatkan kalium.' : '' }}"></div>
    <div><label class="label">Deskripsi Lengkap & Implikasi Diet</label>
      <textarea rows="4" class="field">{{ $editing ? 'Batasi asupan natrium maksimal 1500 mg/hari, hindari makanan olahan dan asin, perbanyak sumber kalium dari sayur & buah segar.' : '' }}</textarea></div>
    <div class="flex items-center justify-end gap-6 mt-1">
      <a href="{{ route('op.penyakit.index') }}" class="text-[14px] text-ink/70 hover:text-ink">Batal</a>
      <button class="btn-gold"><x-icon name="save" :w="15"/> {{ $editing ? 'Simpan Perubahan' : 'Simpan Penyakit' }}</button>
    </div>
  </form>
  <p class="text-[12px] text-muted mt-5">Setelah penyakit dibuat, tetapkan bobot kriterianya di halaman
    <a href="{{ route('op.bobot.index') }}" class="text-goldtx">Bobot Kriteria</a>.</p>
</x-card>
@endsection
