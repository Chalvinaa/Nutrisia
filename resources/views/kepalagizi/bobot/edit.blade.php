@extends('layouts.kepalagizi')
@section('title', 'Edit Bobot Kriteria')

@php
$kepNow  = $kepentinganNow ?? collect();
$tipeNow = $tipeNow  ?? collect();
$kriteria = $kriteriaDb->map(fn($k)=>[
    'id'=>$k->getKey(),'key'=>$k->id_kriteria,'label'=>$k->nama,
    'jenis'=>$tipeNow[$k->getKey()] ?? $k->tipe,
    'kep'=>(int) ($kepNow[$k->getKey()] ?? 5),
])->all();
$penyakitOptions = $penyakitOpsi->pluck('nama','id_penyakit')->all();
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('kepalagizi.bobot.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke bobot kriteria
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Parameter MOORA</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Edit Bobot — {{ $penyakit->nama }}</h2>
            <p class="text-sm text-[#64748b]">Isikan tingkat kepentingan (1–10) tiap kriteria. Bobot dihitung otomatis oleh sistem melalui normalisasi.</p>
        </div>

        <form action="{{ route('kepalagizi.bobot.update', $penyakit->getKey()) }}" method="POST"
              x-data="{
                kep: { {{ collect($kriteria)->map(fn($k)=>$k['key'].': '.$k['kep'])->join(', ') }} },
                tipe: { {{ collect($kriteria)->map(fn($k)=>$k['key'].": '".$k['jenis']."'")->join(', ') }} },
                get total() { return Object.values(this.kep).reduce((a,b)=>a+(parseInt(b)||0),0); },
                get bobotAdj() {
                    const keys = Object.keys(this.kep), t = this.total, out = {};
                    if (t <= 0) { keys.forEach(k => out[k] = 0); return out; }
                    const sen = {}, sisaPcn = []; let totalSen = 0;
                    keys.forEach(k => {
                        const mentah = (parseInt(this.kep[k]||0)/t)*100;
                        const bulat = Math.floor(mentah);
                        sen[k] = bulat; totalSen += bulat; sisaPcn.push({k, r: mentah - bulat});
                    });
                    let sisa = Math.round(100 - totalSen);
                    sisaPcn.sort((a,b) => b.r - a.r);
                    for (let i = 0; i < sisa; i++) sen[sisaPcn[i].k] += 1;
                    keys.forEach(k => out[k] = sen[k]/100);
                    return out;
                },
                get adaBenefit() { return Object.values(this.tipe).includes('benefit'); },
                get valid() { return this.total>0 && this.adaBenefit; }
              }">
            @csrf @method('PUT')
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7">
                <div class="max-w-md">
                    <label class="{{ $lbl }}">Penyakit Penyerta</label>
                    {{-- Satu penyakit = satu set bobot: penyakit tidak diganti saat edit, jadi kolom dikunci. --}}
                    <select class="{{ $inp }} bg-[#eef2f7] text-[#64748b] cursor-not-allowed" disabled aria-readonly="true">
                        @foreach($penyakitOptions as $val => $label)<option value="{{ $val }}" @selected($val==$penyakit->getKey())>{{ $label }}</option>@endforeach
                    </select>
                    <input type="hidden" name="penyakit_id" value="{{ $penyakit->getKey() }}">
                    <p class="mt-1.5 text-[11.5px] text-[#94a3b8]">Penyakit tidak dapat diganti saat mengubah bobot. Satu penyakit memiliki satu set bobot.</p>
                </div>

                <p class="{{ $lbl }} mt-6">Tingkat Kepentingan Kriteria</p>
                @include('kepalagizi.bobot._skala')

                <div class="space-y-2.5">
                    <div class="hidden sm:grid grid-cols-12 gap-3 px-3 text-[11px] font-medium uppercase tracking-wide text-[#64748b]">
                        <div class="col-span-4">Kriteria</div><div class="col-span-3">Jenis</div><div class="col-span-3">Kepentingan (1–10)</div><div class="col-span-2 text-right">Bobot</div>
                    </div>
                    @foreach($kriteria as $k)
                        <div class="grid grid-cols-2 sm:grid-cols-12 items-center gap-3 rounded-lg border border-[#e2e8f0] bg-[#f8fafc] px-4 py-3">
                            <div class="sm:col-span-4 font-medium text-ink">{{ $k['label'] }}</div>
                            <div class="sm:col-span-3">
                                <select name="tipe[{{ $k['id'] }}]" x-model="tipe.{{ $k['key'] }}"
                                        class="rounded-full border px-3 py-1 text-[12px] font-medium focus:outline-none cursor-pointer"
                                        :class="tipe.{{ $k['key'] }} === 'benefit'
                                            ? 'bg-[#dcebe0] text-[#3f7a52] border-[#bcdcc6]'
                                            : 'bg-[#f0e6d3] text-[#8a6a3f] border-[#cbd5e1]'">
                                    <option value="cost">Cost</option>
                                    <option value="benefit">Benefit</option>
                                </select>
                            </div>
                            <div class="col-span-1 sm:col-span-3">
                                <input type="number" step="1" min="1" max="10" name="kepentingan[{{ $k['id'] }}]" x-model.number="kep.{{ $k['key'] }}"
                                       class="w-full rounded-[5px] border border-[#e2e8f0] bg-[#ffffff] px-3 py-2 text-center text-sm tabular font-semibold text-ink focus:outline-none focus:border-accent-500" required />
                            </div>
                            <div class="col-span-1 sm:col-span-2 text-right">
                                <span class="font-display text-base font-semibold text-brand-700 tabular" x-text="bobotAdj['{{ $k['key'] }}'].toFixed(2)"></span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex items-center justify-between rounded-lg px-4 py-3 border transition"
                     :class="valid ? 'bg-[#dcebe0]/50 border-[#bcdcc6]' : 'bg-[#f7e2e2]/60 border-[#e6c4c4]'">
                    <div class="flex items-center gap-2">
                        <svg x-show="valid" class="w-5 h-5 text-[#3f7a52]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <svg x-show="!valid" x-cloak class="w-5 h-5 text-[#9a5b5b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        <span class="text-sm font-medium" :class="valid ? 'text-[#3f7a52]' : 'text-[#9a5b5b]'" x-text="!adaBenefit ? 'Minimal satu kriteria harus Benefit' : 'Bobot dihitung otomatis dari tingkat kepentingan (total 1)'"></span>
                    </div>
                    <span class="font-display text-lg font-semibold tabular text-[#3f7a52]">Σ 1</span>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('kepalagizi.bobot.index') }}">Batal</x-button>
                <x-button type="submit" icon="save" x-bind:disabled="!valid">Simpan Bobot</x-button>
            </div>
        </form>
    </div>
@endsection
