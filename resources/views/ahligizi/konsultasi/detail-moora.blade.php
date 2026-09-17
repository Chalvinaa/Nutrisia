@extends('layouts.ahligizi')
@section('title', 'Detail Perhitungan MOORA')

@section('content')

{{-- Header --}}
<div class="mb-6 flex flex-col-reverse gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div>
        <a href="{{ route('ahligizi.konsultasi.hasil', ['pasien_id' => $pasien->id]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700 mb-2">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke Hasil Rekomendasi
        </a>
        <p class="font-display italic text-[15px] text-accent-600">Detail Perhitungan MOORA</p>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-ink">{{ $pasien->nama }}</h1>
        <p class="text-sm text-[#64748b] mt-1 max-w-2xl leading-relaxed text-justify">
            Rincian tahap demi tahap metode <b>MOORA</b> (Multi-Objective Optimization on the basis of Ratio Analysis)
            yang digunakan untuk merangking menu dan menghasilkan rekomendasi paket makan pasien ini.
            Perhitungan Langkah 2–4 dilakukan terpisah untuk tiap waktu makan.
        </p>
    </div>
</div>

@if(empty($detailMoora))
    <div class="rounded-lg border border-[#cbd5e1] bg-[#faf5ea] p-6 text-center">
        <p class="font-display text-lg font-semibold text-ink">Belum ada data perhitungan</p>
        <p class="mt-1 text-sm text-[#64748b]">
            Pasien ini belum memiliki penyakit penyerta dengan bobot kriteria, atau belum ada menu aktif untuk dihitung.
        </p>
    </div>
@else
    @php $kriInfo = array_values($detailMoora)[0]['kriteria']; $totalBobot = array_sum(array_column($kriInfo,'bobot')); @endphp

    {{-- Langkah 1 --}}
    <div class="rounded-lg bg-white border border-[#e2e8f0] shadow-sm p-5 mb-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
            <h2 class="font-display text-lg font-semibold text-ink">Langkah 1 &middot; Menentukan Bobot dan Sifat Kriteria</h2>
            <span class="rounded-full px-3 py-0.5 text-[11px] font-medium {{ abs($totalBobot-1)<0.001 ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]' }}">Total bobot &Sigma; {{ number_format($totalBobot,2) }}</span>
        </div>
        <p class="text-sm text-[#64748b] leading-relaxed mb-3 text-justify max-w-3xl">
            Setiap kriteria gizi (kalori, karbohidrat, protein, dsb.) diberi <b>bobot</b> sesuai tingkat kepentingannya
            terhadap kondisi pasien, dan digolongkan sebagai kriteria <b>benefit</b> (semakin tinggi nilainya semakin baik)
            atau <b>cost</b> (semakin rendah nilainya semakin baik). Bobot dan sifat ini menjadi dasar seluruh perhitungan
            pada langkah-langkah berikutnya, dan totalnya harus berjumlah 1.
        </p>
        <div class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2 mb-4">
            <p class="text-[10px] uppercase tracking-wide text-[#94a3b8] mb-0.5">Rumus</p>
            <p class="font-mono text-[13px] text-ink">&Sigma; w<sub>j</sub> = 1</p>
            <p class="text-[11px] text-[#94a3b8] mt-0.5">w<sub>j</sub> = bobot kriteria ke-j; total seluruh bobot kriteria harus sama dengan 1.</p>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            @foreach($kriInfo as $kk)
                <div class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-2 py-2 text-center">
                    <p class="text-[10px] uppercase text-[#64748b] leading-none">{{ $kk['nama'] }}</p>
                    <p class="mt-1 font-display text-base font-semibold text-brand-700 leading-none">{{ number_format($kk['bobot'],2) }}</p>
                    <span class="mt-1 inline-block rounded-full px-1.5 py-0.5 text-[9px] font-medium {{ $kk['jenis']==='benefit' ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0e6d3] text-[#8a6a3f]' }}">{{ $kk['jenis']==='benefit' ? 'Benefit' : 'Cost' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Pilih waktu makan --}}
    <p class="text-sm font-semibold text-ink mb-2">Pilih waktu makan untuk melihat Langkah 2–5</p>
    <div class="flex flex-wrap gap-2 mb-5" x-data="{ tab: '{{ array_key_first($detailMoora) }}' }" x-cloak>
        @foreach($detailMoora as $wk => $d)
            <button type="button" @click="tab = '{{ $wk }}'"
                    class="rounded-full px-4 py-2 text-sm font-semibold transition"
                    :class="tab === '{{ $wk }}' ? 'bg-brand-700 text-white shadow-sm' : 'bg-white text-[#64748b] border border-[#e2e8f0] hover:bg-[#f8fafc]'">
                {{ $d['label'] }}
            </button>
        @endforeach

        {{-- Langkah 2–5, per waktu makan (hanya waktu makan aktif yang ditampilkan) --}}
        @foreach($detailMoora as $wk => $d)
        <div x-show="tab === '{{ $wk }}'" class="w-full rounded-lg bg-white border border-[#e2e8f0] shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#eef2f7] bg-[#f8fafc]">
                <h3 class="font-display text-base font-semibold text-ink">
                    {{ $d['label'] }}
                    <span class="font-normal text-[#94a3b8] text-sm">&middot; {{ count($d['baris']) }} menu dihitung</span>
                </h3>
            </div>
            <div class="p-5 space-y-4">

                {{-- Langkah 2 --}}
                <div class="rounded-lg border border-[#e2e8f0] bg-[#fcfcfd] p-4">
                    <h4 class="text-sm font-semibold text-ink mb-1">Langkah 2 &middot; Menyusun Matriks Keputusan</h4>
                    <p class="text-xs text-[#64748b] leading-relaxed mb-2 text-justify max-w-3xl">
                        Nilai gizi setiap menu pada waktu makan ini disusun menjadi sebuah matriks: setiap baris
                        mewakili satu menu, dan setiap kolom mewakili satu kriteria gizi. Matriks inilah yang akan
                        diproses pada langkah normalisasi berikutnya.
                    </p>
                    <div class="rounded-md border border-[#e2e8f0] bg-white px-3 py-2 mb-2">
                        <p class="text-[10px] uppercase tracking-wide text-[#94a3b8] mb-0.5">Rumus</p>
                        <p class="font-mono text-[13px] text-ink">X = [ x<sub>ij</sub> ]</p>
                        <p class="text-[11px] text-[#94a3b8] mt-0.5">i = 1,2,...,m (menu); j = 1,2,...,n (kriteria); x<sub>ij</sub> = nilai gizi menu ke-i pada kriteria ke-j.</p>
                    </div>
                    <div class="overflow-x-auto scroll-slim">
                        <table class="w-full text-[11.5px] min-w-[620px] border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase text-[#64748b]">
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-left">Menu</th>
                                    @foreach($d['kriteria'] as $kk)<th class="border border-[#e2e8f0] px-2 py-1 text-center">{{ $kk['nama'] }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['baris'] as $b)
                                    <tr>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-ink">{{ $b['menu']->nama }}</td>
                                        @foreach($d['kriteria'] as $kk)<td class="border border-[#e2e8f0] px-2 py-1 text-center text-[#64748b]">{{ round($b['sel'][$kk['kode']]['nilai'],1) }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Langkah 3 --}}
                <div class="rounded-lg border border-[#e2e8f0] bg-[#fcfcfd] p-4">
                    <h4 class="text-sm font-semibold text-ink mb-1">Langkah 3 &middot; Normalisasi Matriks</h4>
                    <p class="text-xs text-[#64748b] leading-relaxed mb-2 text-justify max-w-3xl">
                        Setiap nilai pada suatu kolom kriteria dibagi dengan akar dari jumlah kuadrat seluruh nilai
                        pada kolom tersebut (nilai &divide; &radic;&Sigma;nilai&sup2;). Proses ini menyetarakan skala
                        antar kriteria yang satuannya berbeda-beda (misalnya kalori vs. natrium) sehingga bisa
                        dibandingkan secara adil.
                    </p>
                    <div class="rounded-md border border-[#e2e8f0] bg-white px-3 py-2 mb-2">
                        <p class="text-[10px] uppercase tracking-wide text-[#94a3b8] mb-0.5">Rumus</p>
                        <p class="font-mono text-[13px] text-ink">x<sub>ij</sub>* = x<sub>ij</sub> &divide; &radic;( &Sigma;<sub>i=1</sub><sup>m</sup> x<sub>ij</sub>&sup2; )</p>
                        <p class="text-[11px] text-[#94a3b8] mt-0.5">x<sub>ij</sub>* = nilai hasil normalisasi; m = jumlah menu pada waktu makan ini.</p>
                    </div>
                    <div class="overflow-x-auto scroll-slim">
                        <table class="w-full text-[11.5px] min-w-[620px] border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase text-[#64748b]">
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-left">Menu</th>
                                    @foreach($d['kriteria'] as $kk)<th class="border border-[#e2e8f0] px-2 py-1 text-center">{{ $kk['nama'] }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['baris'] as $b)
                                    <tr>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-ink">{{ $b['menu']->nama }}</td>
                                        @foreach($d['kriteria'] as $kk)<td class="border border-[#e2e8f0] px-2 py-1 text-center text-[#64748b]">{{ number_format($b['sel'][$kk['kode']]['norm'],4,',','.') }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Langkah 4 --}}
                <div class="rounded-lg border border-[#e2e8f0] bg-[#fcfcfd] p-4">
                    <h4 class="text-sm font-semibold text-ink mb-1">Langkah 4 &middot; Pembobotan</h4>
                    <p class="text-xs text-[#64748b] leading-relaxed mb-2 text-justify max-w-3xl">
                        Hasil normalisasi pada setiap kriteria dikalikan dengan bobot kriteria yang sudah ditetapkan
                        pada Langkah 1, sehingga didapatkan nilai terbobot yang mencerminkan seberapa besar kontribusi
                        tiap kriteria terhadap penilaian akhir menu.
                    </p>
                    <div class="rounded-md border border-[#e2e8f0] bg-white px-3 py-2 mb-2">
                        <p class="text-[10px] uppercase tracking-wide text-[#94a3b8] mb-0.5">Rumus</p>
                        <p class="font-mono text-[13px] text-ink">y<sub>ij</sub> = w<sub>j</sub> &times; x<sub>ij</sub>*</p>
                        <p class="text-[11px] text-[#94a3b8] mt-0.5">y<sub>ij</sub> = nilai terbobot; w<sub>j</sub> = bobot kriteria ke-j dari Langkah 1; x<sub>ij</sub>* = hasil normalisasi dari Langkah 3.</p>
                    </div>
                    <div class="overflow-x-auto scroll-slim">
                        <table class="w-full text-[11.5px] min-w-[620px] border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase text-[#64748b]">
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-left">Menu</th>
                                    @foreach($d['kriteria'] as $kk)<th class="border border-[#e2e8f0] px-2 py-1 text-center">{{ $kk['nama'] }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['baris'] as $b)
                                    <tr>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-ink">{{ $b['menu']->nama }}</td>
                                        @foreach($d['kriteria'] as $kk)<td class="border border-[#e2e8f0] px-2 py-1 text-center text-[#64748b]">{{ number_format($b['sel'][$kk['kode']]['terbobot'],4,',','.') }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Langkah 5 --}}
                <div class="rounded-lg border border-[#e2e8f0] bg-[#fcfcfd] p-4">
                    <h4 class="text-sm font-semibold text-ink mb-1">Langkah 5 &middot; Menghitung Nilai Optimasi (Yi) dan Perankingan</h4>
                    <p class="text-xs text-[#64748b] leading-relaxed mb-2 text-justify max-w-3xl">
                        Seluruh nilai terbobot pada kriteria <b>benefit</b> dijumlahkan, lalu dikurangi dengan jumlah
                        nilai terbobot pada kriteria <b>cost</b> (Yi = &Sigma;benefit &minus; &Sigma;cost). Menu dengan
                        nilai Yi tertinggi menempati <b>peringkat 1</b> dan menjadi rekomendasi utama untuk waktu makan ini.
                    </p>
                    <div class="rounded-md border border-[#e2e8f0] bg-white px-3 py-2 mb-2">
                        <p class="text-[10px] uppercase tracking-wide text-[#94a3b8] mb-0.5">Rumus</p>
                        <p class="font-mono text-[13px] text-ink">Y<sub>i</sub> = &Sigma;<sub>j&isin;benefit</sub> y<sub>ij</sub> &minus; &Sigma;<sub>j&isin;cost</sub> y<sub>ij</sub></p>
                        <p class="text-[11px] text-[#94a3b8] mt-0.5">Y<sub>i</sub> = nilai optimasi menu ke-i; menu dengan Y<sub>i</sub> terbesar mendapat peringkat 1.</p>
                    </div>
                    <div class="overflow-x-auto scroll-slim">
                        <table class="w-full text-[11.5px] min-w-[360px] border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase text-[#64748b]">
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-left">Menu</th>
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-center">Yi</th>
                                    <th class="border border-[#e2e8f0] px-2 py-1 text-center">Peringkat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['baris'] as $b)
                                    <tr @class(['bg-[#eef2f7]' => $b['ranking']===1])>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-ink">{{ $b['menu']->nama }}</td>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-center font-semibold text-ink">{{ number_format($b['yi'],4,',','.') }}</td>
                                        <td class="border border-[#e2e8f0] px-2 py-1 text-center">{{ $b['ranking'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
        @endforeach
    </div>
@endif

{{-- Navigasi bawah --}}
<div class="mt-2">
    <a href="{{ route('ahligizi.konsultasi.hasil', ['pasien_id' => $pasien->id]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
        <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke Hasil Rekomendasi
    </a>
</div>
@endsection
