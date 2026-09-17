@extends('layouts.ahligizi')
@section('title', 'Hasil Rekomendasi')

@php
use App\Models\Menu;
$p = ['nama'=>$pasien->nama,'jk'=>$pasien->jenisKelaminLabel(),'umur'=>$pasien->umur,
      'bb'=>(float)$pasien->berat_badan,'tb'=>(float)$pasien->tinggi_badan,'aktivitas'=>$pasien->aktivitas,
      'penyakit'=>$pasien->penyakit->nama ?? 'Tanpa Penyerta'];
$pemeriksa = auth()->user()->name;
$tanggal = now()->translatedFormat('d M Y');
$aturan = $pasien->penyakit->deskripsi ?? $pasien->penyakit->deskripsi_singkat ?? 'Terapkan pola makan diabetes seimbang sesuai kebutuhan kalori.';
$ringkas = [
    'bmi'=>$hitung['bmi'],'status'=>$hitung['status_gizi'],'kalori'=>number_format($hitung['kalori'],0,',','.'),
    'kpl'=>$hitung['karbohidrat'].'g / '.$hitung['protein'].'g / '.$hitung['lemak'].'g',
    'ns'=>$hitung['natrium'].'mg / '.$hitung['serat'].'g',
];
$waktuMakan = [];
foreach ($rekomendasi as $slug => $hasil) {
    $label = Menu::waktuList()[$slug] ?? $slug;
    $waktuMakan[$label] = collect($hasil)->map(function($row){
        $m = $row['menu'];
        return [$m->nama, $row['yi'], (int)$m->kalori,(int)$m->karbohidrat,(int)$m->protein,(int)$m->lemak,(int)$m->natrium,(int)$m->gula,(int)$m->serat];
    })->all();
}
@endphp

@section('content')
<form action="{{ route('ahligizi.konsultasi.store') }}" method="POST">
    @csrf
    <input type="hidden" name="pasien_id" value="{{ $pasien->id }}">

    {{-- Header --}}
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="print-area">
            <p class="font-display italic text-[15px] text-accent-600">Hasil Rekomendasi Konsultasi</p>
            <h1 class="font-display text-3xl font-semibold text-ink">{{ $p['nama'] }}</h1>
            <p class="text-[12.5px] text-[#64748b] mt-1">{{ $tanggal }} · Diperiksa oleh: <span class="font-semibold text-ink">{{ $pemeriksa }}</span></p>
        </div>
        @if(!empty($detailMoora))
            <a href="{{ route('ahligizi.konsultasi.detail', ['pasien_id' => $pasien->id]) }}"
               class="no-print shrink-0 inline-flex items-center gap-2 rounded-full border border-brand-700 bg-white px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 transition">
                <x-icon name="pie" class="w-4 h-4"/> Detail Perhitungan
            </a>
        @endif
    </div>

    {{-- Data pasien --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach([
            ['Jenis Kelamin', $p['jk']],
            ['Umur', $p['umur'].' tahun'],
            ['Berat Badan', rtrim(rtrim(number_format($p['bb'],2,'.',''),'0'),'.').' kg'],
            ['Tinggi Badan', rtrim(rtrim(number_format($p['tb'],2,'.',''),'0'),'.').' cm'],
            ['Aktivitas', ucfirst(str_replace('_',' ', $p['aktivitas'] ?? '-'))],
        ] as [$labelData, $nilaiData])
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-4 py-3">
                <p class="text-[10.5px] uppercase tracking-wide text-[#64748b]">{{ $labelData }}</p>
                <p class="mt-0.5 text-sm font-semibold text-ink">{{ $nilaiData }}</p>
            </div>
        @endforeach
    </div>

    {{-- Aturan diet --}}
    <div class="mt-6 rounded-lg bg-[#eef2f7] border border-[#e2e8f0] p-5 mb-5">
        <h3 class="font-display text-lg font-semibold text-ink">{{ $p['penyakit'] }}</h3>
        <p class="mt-1 text-sm text-[#64748b] leading-relaxed">{{ $aturan }}</p>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-lg bg-[#a9c4d4] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#111827]/70">BMI</p>
            <p class="mt-1 font-display text-3xl font-semibold text-[#1c2b32]">{{ $ringkas['bmi'] }}</p>
            <p class="text-xs text-[#111827]">{{ $ringkas['status'] }}</p>
        </div>
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Kebutuhan Kalori</p>
            <p class="mt-1 font-display text-3xl font-semibold text-ink">{{ $ringkas['kalori'] }}</p>
            <p class="text-xs text-[#64748b]">kkal / hari</p>
        </div>
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Karbohidrat / Protein / Lemak</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['kpl'] }}</p>
        </div>
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Natrium / Serat</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['ns'] }}</p>
        </div>
    </div>

    {{-- Rekomendasi: 7 paket menu lengkap sehari --}}
    @php $adaPaket = !empty($paket); @endphp

    @unless($adaPaket)
        <div class="rounded-lg border border-[#cbd5e1] bg-[#faf5ea] p-6 text-center">
            <p class="font-display text-lg font-semibold text-ink">Belum ada rekomendasi paket menu</p>
            <p class="mt-1 text-sm text-[#64748b]">
                Pasien ini belum memiliki penyakit penyerta dengan bobot kriteria, atau belum ada menu aktif
                untuk dihitung. Tetapkan penyakit penyerta pasien dan pastikan menu tersedia di Manajemen Menu.
            </p>
        </div>
    @endunless

    <div class="space-y-4">
        @foreach($paket as $no => $pk)
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-[#eef2f7]">
                    <h3 class="font-display text-lg font-semibold text-ink">Paket {{ $no }}</h3>
                    <span class="text-xs text-[#64748b]">Total sehari: <b class="text-ink">{{ number_format($pk['total']['kalori'],0,',','.') }}</b> kkal &middot; {{ number_format($pk['total']['karbohidrat'],0,',','.') }}g KH &middot; {{ number_format($pk['total']['protein'],0,',','.') }}g P &middot; {{ number_format($pk['total']['lemak'],0,',','.') }}g L</span>
                </div>
                <div class="overflow-x-auto scroll-slim">
                    <table class="w-full text-[13px] min-w-[680px]">
                        <thead>
                            <tr class="text-left text-[11px] uppercase tracking-wide text-[#64748b]">
                                <th class="px-4 py-2.5 font-medium">Waktu Makan</th>
                                <th class="px-3 py-2.5 font-medium">Menu</th>
                                <th class="px-3 py-2.5 font-medium text-right">Kal</th>
                                <th class="px-3 py-2.5 font-medium text-right">Kar</th>
                                <th class="px-3 py-2.5 font-medium text-right">Pro</th>
                                <th class="px-3 py-2.5 font-medium text-right">Lem</th>
                                <th class="px-3 py-2.5 font-medium text-right">Nat</th>
                                <th class="px-4 py-2.5 font-medium text-right">Ser</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pk['items'] as $wk => $it)
                                @php $m = $it['menu']; @endphp
                                <tr class="border-t border-[#eef2f7]">
                                    <td class="px-4 py-2.5 font-medium text-ink whitespace-nowrap">{{ $it['label'] }}</td>
                                    <td class="px-3 py-2.5 text-ink">{{ $m->nama }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#64748b]">{{ (int) $m->kalori }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#64748b]">{{ (int) $m->karbohidrat }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#64748b]">{{ (int) $m->protein }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#64748b]">{{ (int) $m->lemak }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#64748b]">{{ (int) $m->natrium }}</td>
                                    <td class="px-4 py-2.5 text-right text-[#64748b]">{{ (int) $m->serat }}</td>
                                </tr>
                            @endforeach
                            <tr class="border-t-2 border-[#cbd5e1] bg-[#f8fafc] font-semibold text-ink">
                                <td class="px-4 py-2.5" colspan="2">Total sehari</td>
                                <td class="px-3 py-2.5 text-right">{{ round($pk['total']['kalori']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ round($pk['total']['karbohidrat']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ round($pk['total']['protein']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ round($pk['total']['lemak']) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ round($pk['total']['natrium']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ round($pk['total']['serat']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Catatan umum (opsional) --}}
    <div class="mt-6 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 no-print">
        <h3 class="font-display text-lg font-semibold text-ink mb-1">Catatan Umum <span class="text-sm font-normal text-[#94a3b8]">(opsional)</span></h3>
        <p class="text-sm text-[#64748b] mb-3">Catatan umum untuk seluruh konsultasi. Untuk memberi catatan penyesuaian <b>per paket</b>, tekan tombol <b>Sesuaikan</b> di bawah.</p>
        <textarea name="catatan" rows="3" placeholder="mis. Perbanyak air putih, kontrol tekanan darah rutin..."
                  class="w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-3 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500"></textarea>
    </div>

    {{-- Navigasi --}}
    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between no-print">
        <a href="{{ route('ahligizi.konsultasi.create', ['form' => 1, 'pasien_id' => $pasien->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke data pasien
        </a>
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center">
            <a href="{{ route('ahligizi.konsultasi.sesuaikan', ['pasien_id' => $pasien->id]) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-brand-300 bg-white px-5 py-2.5 text-sm font-semibold text-brand-700 shadow-sm hover:bg-brand-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg> Sesuaikan
            </a>
            <x-button type="submit" icon="save">Rekomendasikan</x-button>
        </div>
    </div>
</form>
@endsection
