@extends('layouts.operator')
@section('title', 'Tambah Set Bobot')

@php
$kriteria = $kriteriaDb->map(fn($k)=>[
    'id'=>$k->id,'key'=>$k->kode,'label'=>$k->nama,'jenis'=>$k->tipe,
    'val'=>number_format(1/max($kriteriaDb->count(),1), 2, '.', ''),
])->all();
$penyakitOptions = $penyakitOpsi; // objek, agar bisa cek kriteria_count
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#8b8578] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e4ddd0] bg-[#fbf9f5] px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('operator.bobot.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke bobot kriteria
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Parameter MOORA</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Tambah Set Bobot</h2>
            <p class="text-sm text-[#8b8578]">Tetapkan bobot tiap kriteria. Total seluruh bobot harus tepat 1.00 (100%).</p>
        </div>

        @php $tersedia = $penyakitOptions->filter(fn($p) => ($p->kriteria_count ?? 0) === 0); @endphp

        @if($tersedia->isEmpty())
            {{-- Semua penyakit sudah memiliki bobot: arahkan ke Edit atau tambah penyakit baru --}}
            <div class="rounded-lg border border-[#e4d3b4] bg-[#faf5ea] p-6 sm:p-7">
                <div class="flex items-start gap-3">
                    <x-icon name="alert" class="w-5 h-5 text-[#8a6a3f] shrink-0 mt-0.5" />
                    <div>
                        <p class="font-display text-lg font-semibold text-ink">Semua penyakit sudah memiliki bobot</p>
                        <p class="mt-1 text-sm text-[#6b6152]">
                            Tidak ada penyakit penyerta yang belum diatur bobotnya, sehingga set bobot baru
                            tidak dapat dibuat. Untuk mengubah bobot yang ada, gunakan tombol Edit pada
                            daftar Bobot Kriteria. Bila ingin menambah set baru, tambahkan dulu penyakit penyerta.
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('operator.bobot.index') }}"
                               class="rounded-full bg-accent-500 text-brand-950 px-4 py-2 text-sm font-medium hover:bg-accent-600 transition">
                                Lihat daftar bobot
                            </a>
                            <a href="{{ route('operator.penyakit.create') }}"
                               class="rounded-full border border-[#e4ddd0] text-[#8a6a3f] px-4 py-2 text-sm font-medium hover:border-accent-400 transition">
                                Tambah penyakit penyerta
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else

        <form action="{{ route('operator.bobot.store') }}" method="POST"
              x-data="{
                bobot: { {{ collect($kriteria)->map(fn($k)=>$k['key'].': '.$k['val'])->join(', ') }} },
                tipe: { {{ collect($kriteria)->map(fn($k)=>$k['key'].": '".$k['jenis']."'")->join(', ') }} },
                get adaBenefit() { return Object.values(this.tipe).includes('benefit'); },
                get total() { return Object.values(this.bobot).reduce((a,b)=>a+parseFloat(b||0),0); },
                get valid() { return Math.abs(this.total - 1) < 0.001 && this.adaBenefit; }
              }">
            @csrf
            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-6 sm:p-7">
                <div class="max-w-md">
                    <label class="{{ $lbl }}">Penyakit Penyerta</label>
                    <select name="penyakit_id" class="{{ $inp }}" required>
                        <option value="">Pilih penyakit penyerta</option>
                        @foreach($penyakitOptions as $p)
                            <option value="{{ $p->id }}" @disabled(($p->kriteria_count ?? 0) > 0)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    @if($penyakitOptions->where('kriteria_count', '>', 0)->count())
                        <p class="mt-1.5 text-xs text-[#8b8578]">
                            Penyakit yang sudah memiliki bobot tampil abu-abu dan tidak dapat dipilih.
                            Untuk mengubahnya, gunakan tombol Edit pada daftar Bobot Kriteria.
                        </p>
                    @endif
                </div>

                <p class="{{ $lbl }} mt-6">Bobot Kriteria</p>
                <div class="space-y-2.5">
                    <div class="hidden sm:grid grid-cols-12 gap-3 px-3 text-[11px] font-medium uppercase tracking-wide text-[#8b8578]">
                        <div class="col-span-5">Kriteria</div><div class="col-span-4">Jenis</div><div class="col-span-3 text-right">Bobot (0–1)</div>
                    </div>
                    @foreach($kriteria as $k)
                        <div class="grid grid-cols-2 sm:grid-cols-12 items-center gap-3 rounded-lg border border-[#ece5d6] bg-[#fbf9f5] px-4 py-3">
                            <div class="sm:col-span-5 font-medium text-ink">{{ $k['label'] }}</div>
                            <div class="sm:col-span-4">
                                <select name="tipe[{{ $k['id'] }}]" x-model="tipe.{{ $k['key'] }}"
                                        class="rounded-full border px-3 py-1 text-[12px] font-medium focus:outline-none cursor-pointer"
                                        :class="tipe.{{ $k['key'] }} === 'benefit'
                                            ? 'bg-[#dcebe0] text-[#3f7a52] border-[#bcdcc6]'
                                            : 'bg-[#f0e6d3] text-[#8a6a3f] border-[#e4d3b4]'">
                                    <option value="cost">Cost</option>
                                    <option value="benefit">Benefit</option>
                                </select>
                            </div>
                            <div class="col-span-2 sm:col-span-3">
                                <input type="number" step="0.01" min="0" max="1" name="bobot[{{ $k['id'] }}]" x-model="bobot.{{ $k['key'] }}"
                                       class="w-full rounded-[5px] border border-[#e4ddd0] bg-[#fffdfa] px-3 py-2 text-right text-sm tabular font-semibold text-ink focus:outline-none focus:border-accent-500" />
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Validasi total live --}}
                <div class="mt-5 flex items-center justify-between rounded-lg px-4 py-3 border transition"
                     :class="valid ? 'bg-[#dcebe0]/50 border-[#bcdcc6]' : 'bg-[#f7e2e2]/60 border-[#e6c4c4]'">
                    <div class="flex items-center gap-2">
                        <svg x-show="valid" class="w-5 h-5 text-[#3f7a52]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <svg x-show="!valid" x-cloak class="w-5 h-5 text-[#9a5b5b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        <span class="text-sm font-medium" :class="valid ? 'text-[#3f7a52]' : 'text-[#9a5b5b]'" x-text="!adaBenefit ? 'Minimal satu kriteria harus Benefit' : (Math.abs(total-1)<0.001 ? 'Total bobot valid (100%)' : 'Total belum tepat 100%')"></span>
                    </div>
                    <span class="font-display text-lg font-semibold tabular" :class="valid ? 'text-[#3f7a52]' : 'text-[#9a5b5b]'" x-text="'Σ ' + total.toFixed(2)"></span>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('operator.bobot.index') }}">Batal</x-button>
                <x-button type="submit" icon="save" x-bind:disabled="!valid">Simpan Set Bobot</x-button>
            </div>
        </form>
        @endif
    </div>
@endsection
