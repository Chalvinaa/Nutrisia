@extends('layouts.ahligizi')
@section('title', 'Riwayat Konsultasi')

@php
$penyakitOptions = $daftarPenyakit->pluck('nama')->all();
$riwayat = $riwayatDb->map(fn($k)=>[
    'id'=>$k->id,'tgl'=>$k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
    'tglNum'=>(int)$k->created_at->copy()->timezone('Asia/Jakarta')->format('Ymd'),
    'pasien'=>$k->pasien->nama ?? '—','penyakit'=>$k->penyakit->nama ?? '—',
    'kalori'=>(int)$k->kebutuhan_kalori,
])->all();
@endphp

@section('content')
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Rekaman Konsultasi</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Riwayat Konsultasi</h2>
    </div>

    <div x-data="{
            search: '',
            disease: '',
            sort: 'tanggal-baru',
            rows: @js($riwayat),
            page: 1, perPage: 10,
            get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
            get curPage(){ return Math.min(this.page, this.totalPages); },
            get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
            get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
            get result() {
                let r = this.rows.filter(x =>
                    x.pasien.toLowerCase().includes(this.search.trim().toLowerCase()) &&
                    (this.disease === '' || x.penyakit === this.disease)
                );
                return r.slice().sort((a, b) => {
                    switch (this.sort) {
                        case 'tanggal-baru': return b.tglNum - a.tglNum;
                        case 'tanggal-lama': return a.tglNum - b.tglNum;
                        case 'nama-asc':     return a.pasien.localeCompare(b.pasien);
                        default: return 0;
                    }
                });
            }
        }"
        class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center border-b border-[#eef2f7]">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm lg:w-72">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari nama pasien..."
                       class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
            </div>
            <select x-model="disease"
                    class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 lg:w-60">
                <option value="">Semua penyakit penyerta</option>
                @foreach($penyakitOptions as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                @endforeach
            </select>
            <select x-model="sort"
                    class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 lg:w-52 lg:ml-auto">
                <option value="tanggal-baru">Tanggal (terbaru)</option>
                <option value="tanggal-lama">Tanggal (terlama)</option>
                <option value="nama-asc">Nama (A → Z)</option>
            </select>
        </div>

        {{-- Tabel (rata tengah) --}}
        <div class="overflow-x-auto scroll-slim">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="text-center text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">Penyakit Penyerta</th>
                        <th class="px-5 py-3 font-medium">Kebutuhan Kalori</th>
                        <th class="px-5 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in paged" :key="r.id">
                        <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition text-center">
                            <td class="px-5 py-3.5 text-ink" x-text="r.tgl"></td>
                            <td class="px-5 py-3.5 font-medium text-ink" x-text="r.pasien"></td>
                            <td class="px-5 py-3.5 text-[#64748b]" x-text="r.penyakit"></td>
                            <td class="px-5 py-3.5 text-ink"><span x-text="r.kalori.toLocaleString('id-ID')"></span> <span class="text-[#64748b] text-xs">kkal</span></td>
                            <td class="px-5 py-3.5">
                                <a :href="'/ahli-gizi/riwayat/' + r.id"
                                   class="inline-flex items-center gap-1 text-sm font-medium text-accent-700 hover:text-accent-600 transition">
                                    Lihat detail
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="result.length === 0">
                        <td colspan="5" class="px-5 py-10 text-center text-[#64748b]">
                            Tidak ada riwayat yang cocok dengan pencarian/filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['label' => 'konsultasi'])
    </div>
@endsection
