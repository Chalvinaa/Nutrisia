@extends('layouts.operator')
@section('title', 'Manajemen Menu')

@php
$kategoriList = \App\Models\Menu::waktuList();
$labelAktif = $kategoriList[$kategori] ?? 'Makan Pagi';
$menus = $menusDb->map(fn($m)=>[
    'id'=>$m->id,'kode'=>$m->kode,'nama'=>$m->nama,'kal'=>(float)$m->kalori,'kar'=>(float)$m->karbohidrat,
    'pro'=>(float)$m->protein,'lem'=>(float)$m->lemak,'nat'=>(float)$m->natrium,
    'gul'=>(float)$m->gula,'ser'=>(float)$m->serat,'aktif'=>(bool)$m->aktif,
    'dipakai'=>(int)($m->hasil_konsultasi_count ?? 0),
])->all();
@endphp

@section('content')
<div x-data="{
        showImport: false, fileName: '',
        search:'', menus: @js($menus),
        page: 1, perPage: 10, sortKey: 'kode', sortDir: 'asc',
        sortBy(k){ if(this.sortKey===k){ this.sortDir = this.sortDir==='asc' ? 'desc' : 'asc'; } else { this.sortKey = k; this.sortDir = 'asc'; } this.page = 1; },
        get sorted(){ const r = [...this.result], dir = this.sortDir==='asc' ? 1 : -1, k = this.sortKey; r.sort((a,b)=> dir * String(a[k]).localeCompare(String(b[k]), undefined, {numeric:true})); return r; },
        get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
        get curPage(){ return Math.min(this.page, this.totalPages); },
        get paged(){ const s = (this.curPage - 1) * this.perPage; return this.sorted.slice(s, s + this.perPage); },
        get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
        get result(){ return this.menus.filter(m => m.nama.toLowerCase().includes(this.search.trim().toLowerCase())); },
        bolehHapus(m) {
            if (m.dipakai > 0) {
                alert('Menu ' + m.nama + ' sudah dipakai pada ' + m.dipakai + ' hasil konsultasi, sehingga tidak dapat dihapus.\n\nGunakan tombol Nonaktifkan agar menu tidak muncul lagi pada rekomendasi baru.');
                return false;
            }
            return confirm('Hapus permanen menu ' + m.nama + ' ?\nTindakan ini tidak dapat dibatalkan.');
        }
    }">

    {{-- Header --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Data Menu</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Manajemen Menu</h2>
            <p class="text-sm text-[#64748b]">Kelola menu makanan per kategori waktu makan beserta kandungan gizinya.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" x-on:click="showImport = true"
                class="inline-flex items-center gap-2 rounded-full border border-accent-500 px-4 py-2.5 text-sm font-medium text-accent-700 hover:bg-accent-50 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Import Excel
            </button>
            <x-button href="{{ route('operator.menu.create', $kategori) }}" icon="plus">Tambah Menu</x-button>
        </div>
    </div>

    {{-- Tab kategori --}}
    <div class="mb-4 flex flex-wrap gap-1.5">
        @foreach($kategoriList as $key => $label)
            <a href="{{ route('operator.menu.index', $key) }}"
               class="rounded-full px-4 py-2 text-sm font-medium transition {{ $key === $kategori ? 'bg-brand-800 text-white shadow-sm' : 'bg-[#ffffff] border border-[#e2e8f0] shadow-sm text-[#64748b] hover:border-accent-400 hover:text-accent-700' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="flex items-center gap-2 p-4 border-b border-[#eef2f7]">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm sm:w-80">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari menu {{ strtolower($labelAktif) }}..." class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
            </div>
        </div>
        <div class="overflow-x-auto scroll-slim">
            <table class="w-full text-sm min-w-[780px] table-fixed"><colgroup><col style="width:84px"><col><col style="width:62px"><col style="width:62px"><col style="width:66px"><col style="width:62px"><col style="width:84px"><col style="width:56px"><col style="width:56px"><col style="width:76px"><col style="width:92px"></colgroup>
                <thead>
                    <tr class="text-center text-[11px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-4 py-3 font-medium text-left"><button type="button" x-on:click="sortBy('kode')" class="group inline-flex items-center gap-1.5 rounded-md px-2 py-1 -mx-1 transition hover:bg-[#eef2f7] focus:outline-none focus-visible:outline-none" :class="sortKey==='kode' ? 'text-accent-700' : 'text-[#64748b] hover:text-ink'"><span>Kode</span><span class="inline-flex flex-col leading-[0]"><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" :class="sortKey==='kode'&&sortDir==='asc' ? 'opacity-100' : 'opacity-25'"><path d="M4 0l4 5H0z"/></svg><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" class="mt-[2px]" :class="sortKey==='kode'&&sortDir==='desc' ? 'opacity-100' : 'opacity-25'"><path d="M4 5L0 0h8z"/></svg></span></button></th><th class="px-5 py-3 font-medium text-left"><button type="button" x-on:click="sortBy('nama')" class="group inline-flex items-center gap-1.5 rounded-md px-2 py-1 -mx-1 transition hover:bg-[#eef2f7] focus:outline-none focus-visible:outline-none" :class="sortKey==='nama' ? 'text-accent-700' : 'text-[#64748b] hover:text-ink'"><span>Nama Menu</span><span class="inline-flex flex-col leading-[0]"><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" :class="sortKey==='nama'&&sortDir==='asc' ? 'opacity-100' : 'opacity-25'"><path d="M4 0l4 5H0z"/></svg><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" class="mt-[2px]" :class="sortKey==='nama'&&sortDir==='desc' ? 'opacity-100' : 'opacity-25'"><path d="M4 5L0 0h8z"/></svg></span></button></th>
                        <th class="px-3 py-3 font-medium">Kal</th><th class="px-3 py-3 font-medium">Karbo</th>
                        <th class="px-3 py-3 font-medium">Protein</th><th class="px-3 py-3 font-medium">Lemak</th>
                        <th class="px-3 py-3 font-medium">Natrium</th><th class="px-3 py-3 font-medium">Gula</th><th class="px-3 py-3 font-medium">Serat</th>
                        <th class="px-3 py-3 font-medium">Status</th><th class="px-5 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="m in paged" :key="m.id">
                        <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition text-center">
                            <td class="px-4 py-3.5 text-left"><span class="rounded bg-[#eef2f7] px-2 py-0.5 text-[11px] font-semibold tracking-wide text-accent-700" x-text="m.kode"></span></td><td class="px-5 py-3.5 font-medium text-ink text-left" x-text="m.nama"></td>
                            <td class="px-3 py-3.5 text-[#64748b]" x-text="m.kal"></td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.kar"></span>g</td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.pro"></span>g</td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.lem"></span>g</td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.nat"></span>mg</td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.gul"></span>g</td>
                            <td class="px-3 py-3.5 text-[#64748b]"><span x-text="m.ser"></span>g</td>
                            <td class="px-3 py-3.5"><span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-medium" :class="m.aktif ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]'" x-text="m.aktif ? 'Aktif' : 'Nonaktif'"></span></td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-center gap-1.5">
                                    {{-- Edit --}}
                                    <a :href="'/operator/menu/{{ $kategori }}/' + m.id + '/edit'" title="Edit menu"
                                       class="grid place-items-center w-8 h-8 rounded-lg text-accent-700 hover:bg-accent-100 transition">
                                        <x-icon name="edit" class="w-4 h-4" />
                                    </a>

                                    {{-- Aktifkan / Nonaktifkan --}}
                                    <form :action="'/operator/menu/{{ $kategori }}/' + m.id + '/toggle'" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                :title="m.aktif ? 'Nonaktifkan menu' : 'Aktifkan menu'"
                                                class="grid place-items-center w-8 h-8 rounded-lg transition"
                                                :class="m.aktif ? 'text-[#8a6a3f] hover:bg-[#f0e6d3]' : 'text-[#3f7a52] hover:bg-[#dcebe0]'">
                                            <span x-show="m.aktif"><x-icon name="x" class="w-4 h-4" /></span>
                                            <span x-show="!m.aktif" x-cloak><x-icon name="check" class="w-4 h-4" /></span>
                                        </button>
                                    </form>

                                    {{-- Hapus permanen (ditolak server bila menu sudah dipakai konsultasi) --}}
                                    <form :action="'/operator/menu/{{ $kategori }}/' + m.id" method="POST" class="inline"
                                          x-on:submit="if (! bolehHapus(m)) $event.preventDefault()">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                :title="m.dipakai ? 'Sudah dipakai konsultasi — tidak dapat dihapus' : 'Hapus menu'"
                                                class="grid place-items-center w-8 h-8 rounded-lg transition"
                                                :class="m.dipakai ? 'text-[#cbd5e1] cursor-not-allowed' : 'text-[#9a5b5b] hover:bg-[#f0dede]'">
                                            <x-icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="result.length === 0"><td colspan="11" class="px-5 py-10 text-center text-[#64748b]">Tidak ada menu yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['label' => 'menu'])
    </div>

    {{-- Modal Import Excel --}}
    <div x-show="showImport" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4">
        <div class="absolute inset-0 bg-brand-950/40" x-on:click="showImport = false"></div>
        <form action="{{ route('operator.menu.import', $kategori) }}" method="POST" enctype="multipart/form-data"
              class="relative w-full max-w-md rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 shadow-xl">
            @csrf
            <h3 class="font-display text-xl font-semibold text-ink">Import Menu dari Excel</h3>
            <p class="text-sm text-[#64748b] mt-1 mb-4">Unggah file <span class="font-medium text-ink">.xlsx</span> / <span class="font-medium text-ink">.csv</span> untuk kategori <span class="font-medium text-ink">{{ $labelAktif }}</span>. Pastikan kolom sesuai template.</p>

            <label class="block rounded-lg border-2 border-dashed border-[#e2e8f0] bg-[#f8fafc] px-4 py-8 text-center cursor-pointer hover:border-accent-400 transition">
                <svg class="w-8 h-8 mx-auto text-[#cbd5e1]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p class="mt-2 text-sm text-ink" x-text="fileName || 'Klik untuk memilih file'"></p>
                <p class="text-xs text-[#64748b]">Format: nama, kalori, karbohidrat, protein, lemak, natrium, gula, serat</p>
                <input type="file" name="file" required accept=".xlsx,.csv,.txt" class="hidden"
                       x-on:change="fileName = $event.target.files[0]?.name || ''" />
            </label>

            <p class="mt-3 text-xs text-[#64748b] leading-relaxed">
                Menu dengan nama sama pada kategori ini akan <span class="font-medium text-ink">diperbarui</span>, bukan digandakan.
            </p>

            <a href="data:text/csv;charset=utf-8,nama,kalori,karbohidrat,protein,lemak,natrium,gula,serat%0AContoh%20Nasi%20Merah%20%2B%20Ayam,420,52,28,10,320,4,6%0A" download="template-menu.csv"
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
