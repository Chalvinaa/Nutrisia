@extends('layouts.ahli-gizi')
@php $editing = ($mode ?? 'create') === 'edit'; @endphp
@section('title', $editing ? 'Edit Pasien' : 'Tambah Pasien')
@section('content')
<x-page-header eyebrow="Data Pelayanan" title="{{ $editing ? 'Edit Data Pasien' : 'Tambah Pasien Baru' }}"/>

<x-card class="max-w-3xl p-8">
  <form method="POST" action="#" class="grid md:grid-cols-2 gap-5">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="md:col-span-2"><label class="label">Nama Lengkap</label><input name="nama" class="field" value="{{ $editing ? 'Siti Aminah' : '' }}"></div>
    <div>
      <label class="label">Jenis Kelamin</label>
      <select name="jk" class="field"><option>Laki-laki</option><option selected>Perempuan</option></select>
    </div>
    <div><label class="label">Umur (tahun)</label><input name="umur" type="number" class="field" value="{{ $editing ? 54 : '' }}"></div>
    <div><label class="label">Berat Badan (kg)</label><input name="bb" type="number" class="field" value="{{ $editing ? 68 : '' }}"></div>
    <div><label class="label">Tinggi Badan (cm)</label><input name="tb" type="number" class="field" value="{{ $editing ? 158 : '' }}"></div>
    <div>
      <label class="label">Tingkat Aktivitas</label>
      <select name="aktivitas" class="field">
        <option>Istirahat</option><option selected>Ringan</option><option>Sedang</option><option>Berat</option><option>Sangat Berat</option>
      </select>
    </div>
    <div>
      <label class="label">Penyakit Penyerta</label>
      <select name="penyakit" class="field">
        <option>Hipertensi</option><option>Nefropati Diabetik</option><option>Jantung/Kardiovaskular</option>
        <option>Neuropati Diabetik</option><option>Retinopati Diabetik</option><option>Ulkus Diabetikum</option>
        <option>Tanpa Penyakit Penyerta</option>
      </select>
    </div>
    <div class="md:col-span-2 flex items-center justify-end gap-6 mt-2">
      <a href="{{ route('ag.pasien.index') }}" class="text-[14px] text-ink/70 hover:text-ink">Batal</a>
      <button class="btn-gold"><x-icon name="save" :w="15"/> {{ $editing ? 'Simpan Perubahan' : 'Simpan Pasien' }}</button>
    </div>
  </form>
</x-card>
@endsection
