@extends('layouts.operator')
@php $editing = ($mode ?? 'create') === 'edit'; $waktu = request('waktu','pagi'); @endphp
@section('title', $editing ? 'Edit Menu' : 'Tambah Menu')
@section('content')
<x-page-header eyebrow="Alternatif MOORA" title="{{ $editing ? 'Edit Menu' : 'Tambah Menu' }}"/>
<x-card class="max-w-3xl p-8">
  <form method="POST" action="#" class="grid md:grid-cols-2 gap-5">
    @csrf @if($editing) @method('PUT') @endif
    <div class="md:col-span-2"><label class="label">Nama Menu</label><input class="field" value="{{ $editing ? 'Nasi Merah + Ayam Panggang' : '' }}"></div>
    <div>
      <label class="label">Waktu Makan</label>
      <select name="waktu_makan" class="field">
        @foreach(['pagi'=>'Makan Pagi','selingan-siang'=>'Selingan Siang','siang'=>'Makan Siang','selingan-sore'=>'Selingan Sore','malam'=>'Makan Malam'] as $k=>$l)
          <option value="{{ $k }}" @selected($waktu===$k)>{{ $l }}</option>
        @endforeach
      </select>
    </div>
    <div><label class="label">Kalori (kkal)</label><input type="number" class="field" value="{{ $editing ? 420 : '' }}"></div>
    <div><label class="label">Karbohidrat (g)</label><input type="number" class="field" value="{{ $editing ? 52 : '' }}"></div>
    <div><label class="label">Protein (g)</label><input type="number" class="field" value="{{ $editing ? 28 : '' }}"></div>
    <div><label class="label">Lemak (g)</label><input type="number" class="field" value="{{ $editing ? 10 : '' }}"></div>
    <div><label class="label">Natrium (mg)</label><input type="number" class="field" value="{{ $editing ? 320 : '' }}"></div>
    <div><label class="label">Serat (g)</label><input type="number" class="field" value="{{ $editing ? 6 : '' }}"></div>
    <div class="md:col-span-2"><label class="label">Saran Penyajian</label><textarea rows="2" class="field">{{ $editing ? 'Sajikan hangat, batasi garam tambahan.' : '' }}</textarea></div>
    <div class="md:col-span-2 flex items-center justify-end gap-6 mt-2">
      <a href="{{ route('op.menu.index', ['waktu'=>$waktu]) }}" class="text-[14px] text-ink/70 hover:text-ink">Batal</a>
      <button class="btn-gold"><x-icon name="save" :w="15"/> {{ $editing ? 'Simpan Perubahan' : 'Simpan Menu' }}</button>
    </div>
  </form>
</x-card>
@endsection
