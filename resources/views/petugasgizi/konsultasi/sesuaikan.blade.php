@extends('layouts.petugasgizi')
@section('title', 'Sesuaikan Rekomendasi')

@php
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500';
@endphp

@section('content')
<form action="{{ route('petugasgizi.konsultasi.store') }}" method="POST">
    @csrf
    <input type="hidden" name="pasien_id" value="{{ $pasien->getKey() }}">

    {{-- Header --}}
    <div class="mb-6">
        <a href="{{ route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg> Kembali ke hasil rekomendasi
        </a>
        <p class="font-display italic text-[15px] text-accent-600">Penyesuaian Petugas Gizi</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Sesuaikan Rekomendasi</h2>
        <p class="text-sm text-[#64748b] mt-1 max-w-2xl">Berikan catatan penyesuaian untuk paket menu yang perlu diubah. Kosongkan bila paket sudah sesuai.</p>
    </div>

    @if(empty($paket))
        <div class="rounded-lg border border-[#e2e8f0] bg-white p-8 text-center text-[#94a3b8]">Belum ada paket menu untuk disesuaikan.</div>
    @endif

    {{-- Per paket --}}
    <div class="space-y-4">
        @foreach($paket as $no => $pk)
        <div class="rounded-lg border border-[#e2e8f0] shadow-sm bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <h3 class="font-display text-lg font-semibold text-ink">Paket {{ $no }}</h3>
                <span class="text-xs text-[#64748b]">Total sehari: <b class="text-ink">{{ number_format($pk['total']['kalori'],0,',','.') }}</b> kkal</span>
            </div>
            <ul class="mb-3 divide-y divide-[#eef2f7] text-sm">
                @foreach($pk['items'] as $wk => $it)
                    <li class="flex justify-between gap-3 py-1.5">
                        <span class="text-[#64748b] shrink-0">{{ $it['label'] }}</span>
                        <span class="text-ink text-right font-medium">{{ $it['menu']->nama }} <span class="text-[#94a3b8] font-normal">({{ (int) $it['menu']->kalori }} kkal)</span></span>
                    </li>
                @endforeach
            </ul>
            <label class="block text-sm font-medium text-ink/80 mb-1.5">Catatan penyesuaian untuk Paket {{ $no }}</label>
            <textarea name="catatan_paket[{{ $no }}]" rows="2" placeholder="Masukkan penyesuaian di sini" class="{{ $inp }}">{{ old('catatan_paket.'.$no) }}</textarea>
        </div>
        @endforeach
    </div>

    {{-- Catatan umum --}}
    <div class="mt-4 rounded-lg border border-[#e2e8f0] shadow-sm bg-white p-5">
        <label class="block text-sm font-medium text-ink/80 mb-1.5">Catatan Umum <span class="font-normal text-[#94a3b8]">(opsional)</span></label>
        <textarea name="catatan" rows="2" placeholder="Masukkan catatan umum di sini" class="{{ $inp }}">{{ old('catatan') }}</textarea>
    </div>

    <p class="mt-3 text-xs text-[#94a3b8]">Bila ada catatan penyesuaian yang diisi, konsultasi ini akan ditandai <b>"Disesuaikan Petugas Gizi"</b>.</p>

    {{-- Tombol --}}
    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg> Kembali ke hasil
        </a>
        <x-button type="submit" icon="save">Simpan Penyesuaian</x-button>
    </div>
</form>
@endsection
