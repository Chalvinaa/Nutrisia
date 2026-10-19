@extends('layouts.kepalagizi')
@section('title', 'Tambah Penyakit')
@php
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('kepalagizi.penyakit.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke penyakit penyerta
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Basis Kriteria</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Tambah Penyakit Penyerta</h2>
            <p class="text-sm text-[#64748b]">Tambahkan penyakit penyerta beserta aturan diet yang menyertainya.</p>
        </div>

        <form action="{{ route('kepalagizi.penyakit.store') }}" method="POST">
            @csrf
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6">
                <div>
                    <label class="{{ $lbl }}">Nama Penyakit</label>
                    <input type="text" name="nama" placeholder="mis. Hipertensi" class="{{ $inp }}" required />
                </div>
                <div>
                    <label class="{{ $lbl }}">Aturan Diet / Deskripsi</label>
                    <textarea name="deskripsi" rows="6" placeholder="mis. Batasi asupan natrium maksimal 1500 mg/hari — hindari makanan olahan, asin, dan bersantan kental. Perbanyak sumber kalium dari sayur & buah segar..." class="{{ $inp }} leading-relaxed"></textarea>
                    <p class="mt-1.5 text-xs text-[#64748b]">Teks ini akan tampil sebagai anjuran diet pada hasil rekomendasi konsultasi.</p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('kepalagizi.penyakit.index') }}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Penyakit</x-button>
            </div>
        </form>
    </div>
@endsection
