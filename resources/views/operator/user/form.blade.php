@extends('layouts.operator')
@php $editing = ($mode ?? 'create') === 'edit'; @endphp
@section('title', $editing ? 'Edit User' : 'Tambah User')
@section('content')
<x-page-header eyebrow="Akses Sistem" title="{{ $editing ? 'Edit User' : 'Tambah User' }}"/>
<x-card class="max-w-2xl p-8">
  <form method="POST" action="#" class="grid md:grid-cols-2 gap-5">
    @csrf @if($editing) @method('PUT') @endif
    <div class="md:col-span-2"><label class="label">Nama Lengkap</label><input class="field" value="{{ $editing ? 'Chalvina Rahayu' : '' }}"></div>
    <div><label class="label">Username</label><input class="field" value="{{ $editing ? 'chalvina.gizi' : '' }}"></div>
    <div>
      <label class="label">Peran</label>
      <select class="field"><option>Ahli Gizi</option><option>Operator</option></select>
    </div>
    @unless($editing)
      <div class="md:col-span-2"><label class="label">Password Awal</label><input type="password" class="field"></div>
    @endunless
    <div class="md:col-span-2 flex items-center justify-end gap-6 mt-2">
      <a href="{{ route('op.user.index') }}" class="text-[14px] text-ink/70 hover:text-ink">Batal</a>
      <button class="btn-gold"><x-icon name="save" :w="15"/> {{ $editing ? 'Simpan Perubahan' : 'Simpan User' }}</button>
    </div>
  </form>
</x-card>
@endsection
