@extends('layouts.ahligizi')
@section('title', 'Daftar Pasien')

@php
$penyakitOptions = $daftarPenyakit->pluck('nama')->all();
$pasien = $pasienDb->map(fn($p)=>[
    'id'=>$p->id,'nama'=>$p->nama,'jk'=>$p->jenisKelaminLabel(),'umur'=>$p->umur,
    'bb'=>(float)$p->berat_badan,'tb'=>(float)$p->tinggi_badan,
    'penyakit'=>$p->penyakit ? [$p->penyakit->nama] : [],
])->all();
@endphp

@section('content')
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Data Pasien</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Daftar Pasien</h2>
    </div>

    <div x-data="{
            search: '',
            disease: '',
            sort: 'nama-asc',
            patients: @js($pasien),
            page: 1, perPage: 10,
            get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
            get curPage(){ return Math.min(this.page, this.totalPages); },
            get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
            get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
            get result() {
                let r = this.patients.filter(p =>
                    p.nama.toLowerCase().includes(this.search.trim().toLowerCase()) &&
                    (this.disease === '' || p.penyakit.includes(this.disease))
                );
                return r.slice().sort((a, b) => {
                    switch (this.sort) {
                        case 'nama-asc':  return a.nama.localeCompare(b.nama);
                        case 'nama-desc': return b.nama.localeCompare(a.nama);
                        case 'umur-asc':  return a.umur - b.umur;
                        case 'umur-desc': return b.umur - a.umur;
                        default: return 0;
                    }
                });
            }
        }"
        class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">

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
                    class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 lg:w-48 lg:ml-auto">
                <option value="nama-asc">Nama (A → Z)</option>
                <option value="nama-desc">Nama (Z → A)</option>
                <option value="umur-asc">Umur (termuda)</option>
                <option value="umur-desc">Umur (tertua)</option>
            </select>
        </div>

        <div class="overflow-x-auto scroll-slim">
            <table class="w-full text-sm min-w-[680px]">
                <thead>
                    <tr class="text-left text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">JK</th>
                        <th class="px-5 py-3 font-medium">Umur</th>
                        <th class="px-5 py-3 font-medium">BB / TB</th>
                        <th class="px-5 py-3 font-medium">Penyakit Penyerta</th>
                        <th class="px-5 py-3 font-medium text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="p in paged" :key="p.id">
                        <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition">
                            <td class="px-5 py-3 font-medium text-ink" x-text="p.nama"></td>
                            <td class="px-5 py-3 text-[#64748b]" x-text="p.jk"></td>
                            <td class="px-5 py-3 text-[#64748b]"><span x-text="p.umur"></span> th</td>
                            <td class="px-5 py-3 text-[#64748b]"><span x-text="p.bb"></span>kg / <span x-text="p.tb"></span>cm</td>
                            <td class="px-5 py-3 text-[#64748b]" x-text="p.penyakit.join(', ')"></td>
                            <td class="px-5 py-3">
                                <div class="flex justify-center gap-2 flex-wrap">
                                    <a :href="'/ahli-gizi/pasien/' + p.id"
                                       class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3.5 py-1.5 text-xs font-medium hover:bg-accent-200 transition">Detail</a>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="result.length === 0">
                        <td colspan="6" class="px-5 py-10 text-center text-[#64748b]">
                            Tidak ada pasien yang cocok dengan pencarian/filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['label' => 'pasien'])
    </div>
@endsection
