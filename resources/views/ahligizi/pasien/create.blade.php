@extends('layouts.ahligizi')
@section('title', 'Tambah Pasien')

@php
$fromKonsultasi = request('from') === 'konsultasi';
$backUrl  = $fromKonsultasi ? route('ahligizi.konsultasi.index') : route('ahligizi.pasien.index');
$backText = $fromKonsultasi ? 'Kembali ke pilih pasien' : 'Kembali ke data pasien';
@endphp

@section('content')
    <div class="mb-4">
        <button type="button" onclick="if(history.length>1){history.back()}else{window.location='{{ $backUrl }}'}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
        </button>
    </div>

    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Data Pasien</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Tambah Pasien Baru</h2>
        <p class="text-sm text-[#64748b]">Isi formulir pendaftaran data pasien.@if($fromKonsultasi) Setelah disimpan, kembali ke halaman pilih pasien.@endif</p>
    </div>

    @if($fromKonsultasi)
        {{-- Dari konsultasi: setelah simpan kembali ke halaman utama konsultasi (Pilih Pasien) --}}
        <form action="{{ route('ahligizi.pasien.store') }}" method="POST" class="w-full">
            @csrf
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6">
                @include('ahligizi.pasien._form-fields')
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" onclick="if(history.length>1){history.back()}else{window.location='{{ $backUrl }}'}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Pasien</x-button>
            </div>
        </form>
    @else
        {{-- Dari manajemen pasien: simpan lalu kembali ke daftar --}}
        <form action="{{ route('ahligizi.pasien.store') }}" method="POST" class="w-full">
            @csrf
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6">
                @include('ahligizi.pasien._form-fields')
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" onclick="if(history.length>1){history.back()}else{window.location='{{ $backUrl }}'}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Pasien</x-button>
            </div>
        </form>
    @endif
@endsection
