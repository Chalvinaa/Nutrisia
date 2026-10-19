@extends('layouts.petugasgizi')
@section('title', 'Detail Konsultasi')

@php
use App\Models\Menu;
use App\Services\GdpHelper;
$p = ['nama'=>$konsultasi->pasien->nama ?? '—','jk'=>$konsultasi->snapJenisKelaminLabel(),'umur'=>$konsultasi->umurSaatKonsultasi(),
      'bb'=>$konsultasi->snapBerat(),'tb'=>$konsultasi->snapTinggi(),'aktivitas'=>$konsultasi->snapAktivitas(),
      'gdp'=>$konsultasi->gdp,
      'penyakit'=>$konsultasi->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$konsultasi->bmi,'status'=>$konsultasi->status_gizi,
      'kalori'=>(int)$konsultasi->kebutuhan_kalori,
      'tgl'=>$konsultasi->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
      'jam'=>$konsultasi->created_at->copy()->timezone('Asia/Jakarta')->format('H:i')];
$gdpKat = GdpHelper::kategori($p['gdp'] !== null ? (float) $p['gdp'] : null);
$pemeriksa = $konsultasi->petugasGizi->name ?? '—';
$aturan = $konsultasi->penyakit->deskripsi ?? 'Pola makan diabetes seimbang.';
$ringkas = ['kpl'=>$konsultasi->keb_karbohidrat.'g / '.$konsultasi->keb_protein.'g / '.$konsultasi->keb_lemak.'g','ns'=>$konsultasi->keb_natrium.'mg / '.$konsultasi->keb_serat.'g'];
$catatanPaket = (array)($konsultasi->catatan_waktu ?? []);
@endphp

@section('content')
<div class="print-area">
    <div class="mb-4 flex items-center justify-between gap-3 no-print">
        <a href="{{ route('petugasgizi.pasien.show', $konsultasi->no_erm) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke data pasien
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('petugasgizi.riwayat.detail', $konsultasi->getKey()) }}" class="rounded-full bg-[#e8f0e9] text-[#2f7d33] px-4 py-2.5 text-sm font-medium hover:bg-[#d9e8db] transition">Detail Perhitungan</a>
            <a href="{{ route('petugasgizi.konsultasi.print', ['konsultasi' => $konsultasi->getKey()]) }}" class="rounded-full bg-[#e3edf1] text-[#4a6572] px-4 py-2.5 text-sm font-medium hover:bg-[#d6e5ec] transition">Cetak</a>
            <a href="{{ route('petugasgizi.konsultasi.print', ['konsultasi' => $konsultasi->getKey()]) }}" class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-4 py-2.5 text-sm font-medium hover:bg-accent-200 transition">Export PDF</a>
        </div>
    </div>

    {{-- Header --}}
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Detail Riwayat Konsultasi</p>
        <h1 class="font-display text-3xl font-semibold text-ink">{{ $p['nama'] }}</h1>
        <p class="text-[12.5px] text-[#64748b] mt-1">Konsultasi {{ $p['tgl'] }}, {{ $p['jam'] }} WIB · Diperiksa oleh: <span class="font-semibold text-ink">{{ $pemeriksa }}</span></p>
    </div>

    {{-- Data pasien saat konsultasi (snapshot) --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach([
            ['Jenis Kelamin', $p['jk']],
            ['Umur', $p['umur'].' tahun'],
            ['Berat Badan', rtrim(rtrim(number_format($p['bb'],2,'.',''),'0'),'.').' kg'],
            ['Tinggi Badan', rtrim(rtrim(number_format($p['tb'],2,'.',''),'0'),'.').' cm'],
            ['GDP (Gula Darah Puasa)', rtrim(rtrim(number_format($p['gdp'],1,'.',''),'0'),'.').' mg/dL'
                . ($gdpKat ? ' — ' . $gdpKat['label'] : '')],
            ['Aktivitas', ucfirst(str_replace('_',' ', $p['aktivitas'] ?? '-'))],
        ] as [$labelData, $nilaiData])
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm px-4 py-3">
                <p class="text-[10.5px] uppercase tracking-wide text-[#64748b]">{{ $labelData }}</p>
                <p class="mt-0.5 text-sm font-semibold text-ink">{{ $nilaiData }}</p>
            </div>
        @endforeach
    </div>

    @if($gdpKat)
    <p class="-mt-1 mb-4 text-[11px] text-[#64748b]">
        Kategori GDP dihitung otomatis, hanya sebagai informasi riwayat (tidak memengaruhi kebutuhan kalori/rekomendasi menu).
        Sumber: {{ \App\Services\GdpHelper::SUMBER }}.
    </p>
    @endif

    {{-- Aturan diet --}}
    <div class="mt-6 rounded-lg bg-[#eef2f7] border border-[#e2e8f0] p-5 mb-5">
        <h3 class="font-display text-lg font-semibold text-ink">{{ $p['penyakit'] }}</h3>
        <p class="mt-1 text-sm text-[#64748b] leading-relaxed">{{ $aturan }}</p>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-lg bg-[#a9c4d4] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#111827]/70">BMI</p>
            <p class="mt-1 font-display text-3xl font-semibold text-[#1c2b32]">{{ $p['bmi'] }}</p>
            <p class="text-xs text-[#111827]">{{ $p['status'] }}</p>
        </div>
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Kebutuhan Kalori</p>
            <p class="mt-1 font-display text-3xl font-semibold text-ink">{{ number_format($p['kalori']) }}</p>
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

    {{-- Paket menu harian --}}
    <div class="space-y-4">
        @foreach($paket as $no => $pk)
            <div>
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-[#eef2f7]">
                    <h3 class="font-display text-lg font-semibold text-ink">Paket {{ $no }}</h3>
                    <span class="text-xs text-[#64748b]">Total sehari: <b class="text-ink">{{ number_format($pk['total']['kalori'],0,',','.') }}</b> kkal</span>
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
            @php $note = trim((string)($catatanPaket[$no] ?? '')); @endphp
            @if($note !== '')
                <div class="mt-2 rounded-lg bg-[#faf7f1] border border-[#e2e8f0] px-4 py-3">
                    <p class="text-xs font-semibold text-ink mb-0.5">Catatan penyesuaian Paket {{ $no }}</p>
                    <p class="text-sm text-[#4b5563] whitespace-pre-line">{{ $note }}</p>
                </div>
            @endif
            </div>
        @endforeach
    </div>


    {{-- Catatan --}}
    <div class="mt-6 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <h3 class="font-display text-lg font-semibold text-ink">Keputusan &amp; Catatan Umum</h3>
            @if($konsultasi->disesuaikan)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700"><span class="w-2 h-2 rounded-full bg-amber-500"></span> {{ $konsultasi->keputusan }}</span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> {{ $konsultasi->keputusan }}</span>
            @endif
        </div>
        @if(trim((string)$konsultasi->catatan) !== '')
            <p class="text-sm text-[#64748b] leading-relaxed whitespace-pre-line">{{ $konsultasi->catatan }}</p>
        @elseif($konsultasi->disesuaikan)
            <p class="text-sm text-[#64748b]">Penyesuaian Petugas Gizi tercatat pada tiap paket di atas.</p>
        @else
            <p class="text-sm text-[#64748b]">Rekomendasi sistem diterima tanpa penyesuaian.</p>
        @endif
    </div>
</div>{{-- print-area --}}
@endsection
