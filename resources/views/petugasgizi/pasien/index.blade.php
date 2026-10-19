@extends('layouts.petugasgizi')
@section('title', 'Daftar Pasien')

@php
$penyakitOptions = $daftarPenyakit->pluck('nama')->all();
$pasien = $pasienDb->map(fn($p)=>[
    'id'=>$p->getKey(),'nama'=>$p->nama,'erm'=>$p->no_erm,'ermSementara'=>\App\Models\Pasien::noRmeSementara($p->no_erm),'nik'=>$p->nik,'jk'=>$p->jenisKelaminLabel(),'umur'=>$p->umur,
    'bb'=>(float)$p->berat_badan,'tb'=>(float)$p->tinggi_badan,
    'penyakit'=>$p->penyakit ? [$p->penyakit->nama] : [],
])->all();
@endphp

@section('content')
<div x-data="{
        showImport: false, fileName: '',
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
            const q = this.search.trim().toLowerCase();
            let r = this.patients.filter(p =>
                (p.nama.toLowerCase().includes(q) || (p.nik || '').includes(q) || (p.erm || '').toLowerCase().includes(q)) &&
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
    }">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Data Pasien</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Daftar Pasien</h2>
        </div>
        <div class="flex gap-2">
            <x-button variant="secondary" type="button" icon="upload" x-on:click="showImport = true">Import Excel</x-button>
            <x-button :href="route('petugasgizi.pasien.create')" icon="plus">Tambah Pasien</x-button>
        </div>
    </div>

    <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center border-b border-[#eef2f7]">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm lg:w-72">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari nama atau NIK..."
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
            <table class="w-full text-sm min-w-[780px]">
                <thead>
                    <tr class="text-left text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">No. RME</th>
                        <th class="px-5 py-3 font-medium">NIK</th>
                        <th class="px-5 py-3 font-medium">JK</th>
                        <th class="px-5 py-3 font-medium">Umur</th>
                        <th class="px-5 py-3 font-medium">BB / TB</th>
                        <th class="px-5 py-3 font-medium">Penyakit Penyerta</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="p in paged" :key="p.id">
                        <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition">
                            <td class="px-5 py-3 font-medium">
                                <a :href="'/petugas-gizi/pasien/' + p.id" class="text-ink hover:text-brand-700 hover:underline decoration-dotted underline-offset-2" x-text="p.nama"></a>
                            </td>
                            <td class="px-5 py-3 text-[#64748b] font-mono text-xs">
                                <span x-text="p.erm"></span>
                                <span x-show="p.ermSementara" x-cloak class="block text-[11px] text-[#9a5b5b]">belum diisi</span>
                            </td>
                            <td class="px-5 py-3 text-[#64748b] font-mono text-xs" x-text="p.nik"></td>
                            <td class="px-5 py-3 text-[#64748b]" x-text="p.jk"></td>
                            <td class="px-5 py-3 text-[#64748b]"><span x-text="p.umur"></span> th</td>
                            <td class="px-5 py-3 text-[#64748b]"><span x-text="p.bb"></span>kg / <span x-text="p.tb"></span>cm</td>
                            <td class="px-5 py-3 text-[#64748b]" x-text="p.penyakit.join(', ')"></td>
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

    {{-- Modal Import Excel --}}
    <div x-show="showImport" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4">
        <div class="absolute inset-0 bg-brand-950/40" x-on:click="showImport = false"></div>
        <form action="{{ route('petugasgizi.pasien.import') }}" method="POST" enctype="multipart/form-data"
              class="relative w-full max-w-md rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 shadow-xl">
            @csrf
            <h3 class="font-display text-xl font-semibold text-ink">Import Pasien dari Excel</h3>
            <p class="text-sm text-[#64748b] mt-1 mb-4">Unggah file <span class="font-medium text-ink">.xlsx</span> / <span class="font-medium text-ink">.csv</span>. Pasien dengan NIK yang sudah terdaftar akan diperbarui datanya, bukan digandakan.</p>

            <label class="block rounded-lg border-2 border-dashed border-[#e2e8f0] bg-[#f8fafc] px-4 py-8 text-center cursor-pointer hover:border-accent-400 transition">
                <x-icon name="upload" class="w-8 h-8 mx-auto text-[#cbd5e1]" />
                <p class="mt-2 text-sm text-ink" x-text="fileName || 'Klik untuk memilih file'"></p>
                <p class="text-xs text-[#64748b]">Kolom wajib: nama, no rme (nomor rekam medis elektronik), nik, jenis kelamin, tanggal lahir, berat badan, tinggi badan. Opsional: aktivitas (default "ringan"), penyakit penyerta, alamat, rt, rw (boleh gabung 1 kolom "RT/RW"), kelurahan, kecamatan</p>
                <input type="file" name="file" required accept=".xlsx,.csv,.txt" class="hidden"
                       x-on:change="fileName = $event.target.files[0]?.name || ''" />
            </label>

            <p class="mt-3 text-xs text-[#64748b] leading-relaxed">
                No. RME unik per pasien (tepat 8 digit angka; tulis sebagai teks agar nol di depan tidak hilang, mis. 00084731), NIK wajib 16 digit (unik) & jenis kelamin (L/P), tanggal lahir format <span class="font-medium text-ink">YYYY-MM-DD</span>. Baris yang datanya tidak valid akan dilewati, sisanya tetap diproses.
            </p>

            <a href="data:text/csv;charset=utf-8,nama,no%20rme,nik,jenis%20kelamin,tanggal%20lahir,berat%20badan,tinggi%20badan,aktivitas,penyakit%20penyerta,alamat,rt,rw,kelurahan,kecamatan%0AContoh%20Pasien,RME-000001,3271010101900001,P,1990-01-01,55,160,ringan,Diabetes%20Melitus%20Tipe%202,Jl.%20Contoh%20No.%201,001,002,Kelurahan%20Contoh,Kecamatan%20Contoh%0A"
               download="template-import-pasien.csv"
               class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-accent-700 hover:text-accent-600">
                <x-icon name="download" class="w-4 h-4"/> Unduh template
            </a>

            <div class="mt-6 flex justify-end gap-2">
                <x-button variant="ghost" type="button" x-on:click="showImport = false; fileName = ''">Batal</x-button>
                <x-button type="submit" ::disabled="!fileName">Unggah &amp; Proses</x-button>
            </div>
        </form>
    </div>
</div>
@endsection
