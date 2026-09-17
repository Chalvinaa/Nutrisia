@extends('layouts.ahligizi')
@section('title', 'Daftar Menu')

@php
$kategoriList = \App\Models\Menu::waktuList();
$labelAktif = $kategoriList[$kategori] ?? 'Makan Pagi';
$menus = $menusDb->map(fn($m)=>[
    'id'=>$m->id,'kode'=>$m->kode,'nama'=>$m->nama,'kal'=>(float)$m->kalori,'kar'=>(float)$m->karbohidrat,
    'pro'=>(float)$m->protein,'lem'=>(float)$m->lemak,'nat'=>(float)$m->natrium,
    'gul'=>(float)$m->gula,'ser'=>(float)$m->serat,'aktif'=>(bool)$m->aktif,
])->all();
@endphp

@section('content')
<div x-data="{
        search:'', menus: @js($menus),
        page: 1, perPage: 10, sortKey: 'kode', sortDir: 'asc',
        sortBy(k){ if(this.sortKey===k){ this.sortDir = this.sortDir==='asc' ? 'desc' : 'asc'; } else { this.sortKey = k; this.sortDir = 'asc'; } this.page = 1; },
        get sorted(){ const r = [...this.result], dir = this.sortDir==='asc' ? 1 : -1, k = this.sortKey; r.sort((a,b)=> dir * String(a[k]).localeCompare(String(b[k]), undefined, {numeric:true})); return r; },
        get result(){ return this.menus.filter(m => m.nama.toLowerCase().includes(this.search.trim().toLowerCase())); },
        get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
        get curPage(){ return Math.min(this.page, this.totalPages); },
        get paged(){ const s = (this.curPage - 1) * this.perPage; return this.sorted.slice(s, s + this.perPage); },
        get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); }
    }">

    {{-- Header --}}
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Data Menu</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Daftar Menu Makanan</h2>
        <p class="text-sm text-[#64748b] mt-1">Daftar menu beserta kandungan gizinya per waktu makan. Halaman ini hanya untuk dilihat; pengelolaan menu dilakukan oleh Operator.</p>
    </div>

    {{-- Tab kategori --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($kategoriList as $key => $label)
            <a href="{{ route('ahligizi.menu.index', $key) }}"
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
            <table class="w-full text-sm min-w-[720px] table-fixed"><colgroup><col style="width:84px"><col><col style="width:66px"><col style="width:66px"><col style="width:70px"><col style="width:66px"><col style="width:90px"><col style="width:60px"><col style="width:60px"><col style="width:86px"></colgroup>
                <thead>
                    <tr class="text-center text-[11px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-4 py-3 font-medium text-left"><button type="button" x-on:click="sortBy('kode')" class="group inline-flex items-center gap-1.5 rounded-md px-2 py-1 -mx-1 transition hover:bg-[#eef2f7] focus:outline-none focus-visible:outline-none" :class="sortKey==='kode' ? 'text-accent-700' : 'text-[#64748b] hover:text-ink'"><span>Kode</span><span class="inline-flex flex-col leading-[0]"><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" :class="sortKey==='kode'&&sortDir==='asc' ? 'opacity-100' : 'opacity-25'"><path d="M4 0l4 5H0z"/></svg><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" class="mt-[2px]" :class="sortKey==='kode'&&sortDir==='desc' ? 'opacity-100' : 'opacity-25'"><path d="M4 5L0 0h8z"/></svg></span></button></th><th class="px-5 py-3 font-medium text-left"><button type="button" x-on:click="sortBy('nama')" class="group inline-flex items-center gap-1.5 rounded-md px-2 py-1 -mx-1 transition hover:bg-[#eef2f7] focus:outline-none focus-visible:outline-none" :class="sortKey==='nama' ? 'text-accent-700' : 'text-[#64748b] hover:text-ink'"><span>Nama Menu</span><span class="inline-flex flex-col leading-[0]"><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" :class="sortKey==='nama'&&sortDir==='asc' ? 'opacity-100' : 'opacity-25'"><path d="M4 0l4 5H0z"/></svg><svg width="7" height="4" viewBox="0 0 8 5" fill="currentColor" class="mt-[2px]" :class="sortKey==='nama'&&sortDir==='desc' ? 'opacity-100' : 'opacity-25'"><path d="M4 5L0 0h8z"/></svg></span></button></th>
                        <th class="px-3 py-3 font-medium">Kal</th><th class="px-3 py-3 font-medium">Karbo</th>
                        <th class="px-3 py-3 font-medium">Protein</th><th class="px-3 py-3 font-medium">Lemak</th>
                        <th class="px-3 py-3 font-medium">Natrium</th><th class="px-3 py-3 font-medium">Gula</th><th class="px-3 py-3 font-medium">Serat</th>
                        <th class="px-3 py-3 font-medium">Status</th>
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
                        </tr>
                    </template>
                    <tr x-show="result.length === 0">
                        <td colspan="10" class="px-5 py-10 text-center text-sm text-[#64748b]">Tidak ada menu yang cocok.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Paginasi --}}
        <div class="flex items-center justify-between gap-3 p-4 border-t border-[#eef2f7]" x-show="totalPages > 1">
            <p class="text-[12px] text-[#64748b]">Halaman <span x-text="curPage"></span> dari <span x-text="totalPages"></span></p>
            <div class="flex items-center gap-1">
                <button type="button" class="rounded-md border border-[#e2e8f0] px-2.5 py-1.5 text-sm text-[#64748b] hover:border-accent-400 disabled:opacity-40" :disabled="curPage===1" x-on:click="page = curPage - 1">‹</button>
                <template x-for="n in pageNumbers" :key="n">
                    <button type="button" class="rounded-md px-3 py-1.5 text-sm transition" :class="n===curPage ? 'bg-brand-800 text-white' : 'border border-[#e2e8f0] text-[#64748b] hover:border-accent-400'" x-text="n" x-on:click="page = n"></button>
                </template>
                <button type="button" class="rounded-md border border-[#e2e8f0] px-2.5 py-1.5 text-sm text-[#64748b] hover:border-accent-400 disabled:opacity-40" :disabled="curPage===totalPages" x-on:click="page = curPage + 1">›</button>
            </div>
        </div>
    </div>
</div>
@endsection
