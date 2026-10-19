@extends('layouts.petugasgizi')
@section('title', 'Detail Perhitungan MOORA')
@php
    $penyakit = $penyakitPakai->nama ?? 'Tanpa Penyakit Penyerta';
    $kriInfo  = !empty($detailMoora) ? array_values($detailMoora)[0]['kriteria'] : [];
    $totalBobot = array_sum(array_column($kriInfo, 'bobot'));
    $firstWk  = !empty($detailMoora) ? array_key_first($detailMoora) : null;

    $steps = [
        2 => ['judul'=>'Matriks Keputusan','ket'=>'Menyusun nilai gizi setiap menu (alternatif) untuk tiap kriteria menjadi matriks. Ini data mentah yang diolah.','rumus'=>'X = [ x<sub>ij</sub> ]','field'=>'nilai','fmt'=>'nilai'],
        3 => ['judul'=>'Normalisasi (Vektor)','ket'=>'Tiap nilai dibagi akar dari jumlah kuadrat seluruh nilai pada kriteria yang sama, agar satuan berbeda (kkal, gram, mg) sebanding.','rumus'=>'r<sub>ij</sub> = x<sub>ij</sub> &divide; &radic;( &Sigma;<sub>i</sub> x<sub>ij</sub><sup>2</sup> )','field'=>'norm','fmt'=>'d'],
        4 => ['judul'=>'Matriks Terbobot','ket'=>'Nilai ternormalisasi dikalikan bobot kriterianya, sehingga kriteria yang lebih penting berpengaruh lebih besar.','rumus'=>'v<sub>ij</sub> = w<sub>j</sub> &times; r<sub>ij</sub>','field'=>'terbobot','fmt'=>'d'],
    ];
@endphp
@section('content')
    <div class="mb-4">
        <a href="{{ ($backUrl ?? route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()])) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg> {{ $backLabel ?? 'Kembali ke Hasil Rekomendasi' }}
        </a>
    </div>
    <div class="mb-6">
        <p class="font-display italic text-[15px] text-accent-600">Detail Perhitungan MOORA</p>
        <h1 class="font-display text-2xl font-semibold text-ink leading-tight">{{ $pasien->nama }}</h1>
        <p class="mt-1 text-sm text-[#64748b]">Penyakit penyerta: <b class="text-ink">{{ $penyakit }}</b> · perhitungan dilakukan terpisah untuk tiap waktu makan.</p>
    </div>

    @if(empty($detailMoora))
        <div class="rounded-lg border border-[#cbd5e1] bg-[#faf5ea] p-6 text-center text-[#64748b]">Belum ada data perhitungan (pasien belum punya penyakit penyerta dengan bobot, atau belum ada menu).</div>
    @else

    {{-- ================= LANGKAH 1 (global) ================= --}}
    <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5 mb-4">
        <div class="flex items-center justify-between gap-3 mb-1">
            <h3 class="font-display text-base font-semibold text-ink">Langkah 1 — Menentukan Bobot &amp; Sifat Kriteria</h3>
            <span class="rounded-full px-3 py-0.5 text-[11px] font-medium {{ abs($totalBobot-1)<0.001 ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]' }}">&Sigma; {{ number_format($totalBobot,2) }}</span>
        </div>
        <p class="text-sm text-[#64748b]">Bobot = tingkat kepentingan tiap kriteria (total = 1), ditetapkan per penyakit penyerta. <b>Benefit</b> = makin tinggi makin baik; <b>Cost</b> = makin rendah makin baik.</p>
        <div class="my-3 rounded-md bg-[#f8fafc] border border-[#e2e8f0] px-4 py-2.5">
            <span class="text-[11px] uppercase tracking-wide text-[#94a3b8]">Rumus bobot</span>
            <p class="text-[15px] text-ink mt-0.5">w<sub>j</sub> = kepentingan<sub>j</sub> &divide; &Sigma; kepentingan &nbsp;&nbsp;·&nbsp;&nbsp; &Sigma; w<sub>j</sub> = 1</p>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            @foreach($kriInfo as $kk)
                <div class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-1.5 py-2 text-center">
                    <p class="text-[9px] uppercase text-[#64748b] leading-none">{{ \Illuminate\Support\Str::limit($kk['nama'],6,'') }}</p>
                    <p class="mt-1 font-display text-sm font-semibold text-brand-700 leading-none">{{ number_format($kk['bobot'],2) }}</p>
                    <span class="mt-1 inline-block rounded-full px-1.5 text-[8.5px] font-medium {{ $kk['jenis']==='benefit' ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0e6d3] text-[#8a6a3f]' }}">{{ $kk['jenis']==='benefit' ? 'Benefit' : 'Cost' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ================= LANGKAH 2–5 per waktu makan ================= --}}
    <div x-data="{ tab: '{{ $firstWk }}' }">
        {{-- Tombol waktu makan (gaya Daftar Menu) --}}
        <p class="text-sm font-medium text-ink mb-2">Perhitungan per waktu makan:</p>
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach($detailMoora as $wk => $d)
                <button type="button" @click="tab='{{ $wk }}'"
                        class="rounded-full px-4 py-2 text-sm font-medium transition shadow-sm"
                        x-bind:class="tab==='{{ $wk }}' ? 'bg-brand-800 text-white' : 'bg-[#ffffff] border border-[#e2e8f0] text-[#64748b] hover:border-accent-400 hover:text-accent-700'">
                    {{ $d['label'] }}
                </button>
            @endforeach
        </div>

        @foreach($detailMoora as $wk => $d)
            <div x-show="tab==='{{ $wk }}'" style="{{ $wk===$firstWk ? '' : 'display:none' }}" class="space-y-4">
                {{-- Langkah 2,3,4 : tiap step kotak sendiri --}}
                @foreach($steps as $no => $st)
                    <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                        <h4 class="font-display text-base font-semibold text-ink">Langkah {{ $no }} — {{ $st['judul'] }}</h4>
                        <p class="text-[13px] text-[#64748b] mt-0.5">{{ $st['ket'] }}</p>
                        <div class="my-3 rounded-md bg-[#f8fafc] border border-[#e2e8f0] px-4 py-2.5">
                            <span class="text-[11px] uppercase tracking-wide text-[#94a3b8]">Rumus</span>
                            <p class="text-[15px] text-ink mt-0.5">{!! $st['rumus'] !!}</p>
                        </div>
                        <div class="overflow-x-auto scroll-slim">
                            <table class="w-full text-[12px] min-w-[640px] border-collapse">
                                <thead>
                                    <tr class="text-[10px] uppercase text-[#64748b]">
                                        <th class="border border-[#e2e8f0] px-2 py-1.5 text-left">Menu (Alternatif)</th>
                                        @foreach($d['kriteria'] as $kk)<th class="border border-[#e2e8f0] px-2 py-1.5 text-center">{{ \Illuminate\Support\Str::limit($kk['nama'],5,'') }}</th>@endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($d['baris'] as $b)
                                        <tr>
                                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-ink">{{ $b['menu']->nama }}</td>
                                            @foreach($d['kriteria'] as $kk)<td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ $st['fmt']==='nilai' ? round($b['sel'][$kk['kode']][$st['field']],1) : number_format($b['sel'][$kk['kode']][$st['field']],4,',','.') }}</td>@endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                {{-- Langkah 5 : kotak sendiri --}}
                <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                    <h4 class="font-display text-base font-semibold text-ink">Langkah 5 — Nilai Optimasi (Yi) &amp; Perankingan</h4>
                    <p class="text-[13px] text-[#64748b] mt-0.5">Jumlahkan nilai terbobot kriteria <b>benefit</b>, kurangi jumlah nilai terbobot kriteria <b>cost</b>. Menu diurutkan dari Yi tertinggi; peringkat 1 = rekomendasi terbaik.</p>
                    <div class="my-3 rounded-md bg-[#f8fafc] border border-[#e2e8f0] px-4 py-2.5">
                        <span class="text-[11px] uppercase tracking-wide text-[#94a3b8]">Rumus</span>
                        <p class="text-[15px] text-ink mt-0.5">Y<sub>i</sub> = &Sigma; v<sub>ij</sub> <span class="text-[#3f7a52]">(benefit)</span> &minus; &Sigma; v<sub>ij</sub> <span class="text-[#8a6a3f]">(cost)</span></p>
                    </div>
                    <div class="overflow-x-auto scroll-slim">
                        <table class="w-full text-[12px] min-w-[360px] border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase text-[#64748b]">
                                    <th class="border border-[#e2e8f0] px-2 py-1.5 text-left">Menu</th>
                                    <th class="border border-[#e2e8f0] px-2 py-1.5 text-center">Yi</th>
                                    <th class="border border-[#e2e8f0] px-2 py-1.5 text-center">Peringkat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['baris'] as $b)
                                    <tr @class(['bg-[#eef2f7]' => $b['ranking']===1])>
                                        <td class="border border-[#e2e8f0] px-2 py-1.5 text-ink">{{ $b['menu']->nama }}</td>
                                        <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ number_format($b['yi'],4,',','.') }}</td>
                                        <td class="border border-[#e2e8f0] px-2 py-1.5 text-center">{{ $b['ranking'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-5">
        <a href="{{ ($backUrl ?? route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()])) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg> {{ $backLabel ?? 'Kembali ke Hasil Rekomendasi' }}
        </a>
    </div>
    @endif
@endsection
