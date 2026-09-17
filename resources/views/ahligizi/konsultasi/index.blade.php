@extends('layouts.ahligizi')
@section('title', 'Konsultasi')

@php
$penyakitOptions = $daftarPenyakit->pluck('nama')->all();
$pasien = $pasienDb->map(fn($p)=>[
    'id'=>$p->id,'nama'=>$p->nama,'jk'=>$p->jenisKelaminLabel(),'umur'=>$p->umur,
    'bb'=>(float)$p->berat_badan,'tb'=>(float)$p->tinggi_badan,
    'penyakit'=>$p->penyakit ? [$p->penyakit->nama] : [],
])->all();
@endphp

@section('content')
    {{-- Header langkah + tambah pasien --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-2xl font-semibold text-ink">Pilih Pasien untuk Konsultasi</h2>
        </div>
        <x-button :href="route('ahligizi.pasien.create', ['from' => 'konsultasi'])" icon="plus">Tambah Pasien Baru</x-button>
    </div>

    <div x-data="{
            search: '',
            disease: '',
            patients: @js($pasien),
            page: 1, perPage: 10,
            get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
            get curPage(){ return Math.min(this.page, this.totalPages); },
            get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
            get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
            get result() {
                return this.patients.filter(p =>
                    p.nama.toLowerCase().includes(this.search.trim().toLowerCase()) &&
                    (this.disease === '' || p.penyakit.includes(this.disease))
                );
            }
        }">

        {{-- Toolbar --}}
        <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#ffffff] px-3 py-2.5 text-sm sm:w-80">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari nama pasien..."
                       class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
            </div>
            <select x-model="disease"
                    class="rounded-md border border-[#e2e8f0] bg-[#ffffff] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 sm:w-60">
                <option value="">Filter penyakit penyerta</option>
                @foreach($penyakitOptions as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                @endforeach
            </select>
        </div>

        {{-- Tabel pasien --}}
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
            <div class="max-h-[420px] overflow-auto scroll-slim">
                <table class="w-full text-sm min-w-[600px]">
                    <thead>
                        <tr class="text-left text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7] sticky top-0">
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">JK / Umur</th>
                            <th class="px-5 py-3 font-medium">BB / TB</th>
                            <th class="px-5 py-3 font-medium">Penyakit Penyerta</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="p in paged" :key="p.id">
                            <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition">
                                <td class="px-5 py-3 font-medium"><a :href="'/ahli-gizi/pasien/' + p.id + '/dashboard'" class="text-ink hover:text-brand-700 hover:underline decoration-dotted underline-offset-2" x-text="p.nama"></a></td>
                                <td class="px-5 py-3 text-[#64748b]"><span x-text="p.jk"></span>, <span x-text="p.umur"></span> th</td>
                                <td class="px-5 py-3 text-[#64748b]"><span x-text="p.bb"></span>kg / <span x-text="p.tb"></span>cm</td>
                                <td class="px-5 py-3 text-[#64748b]" x-text="p.penyakit.join(', ')"></td>
                                <td class="px-5 py-3 text-right">
                                    <a :href="'/ahli-gizi/konsultasi/create?pasien_id=' + p.id"
                                       class="inline-flex items-center gap-1.5 rounded-full bg-accent-500 text-brand-950 px-4 py-2 text-xs font-semibold hover:bg-accent-600 transition">
                                        <x-icon name="consult" class="w-3.5 h-3.5" /> Konsultasi
                                    </a>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="result.length === 0">
                            <td colspan="5" class="px-5 py-10 text-center text-[#64748b]">
                                Tidak ada pasien yang cocok. Coba kata kunci/filter lain atau tambahkan pasien baru.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-2 rounded-xl border border-[#e2e8f0] shadow-sm bg-[#ffffff]">
            @include('partials.pagination', ['label' => 'pasien terdaftar'])
        </div>
    </div>
@endsection
