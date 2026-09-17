@extends('layouts.operator')
@section('title', 'Log Aktivitas')

@php
$logs = $logsDb->map(fn($l)=>[
    'user'=>$l->user->name ?? 'Sistem','role'=>optional($l->user)->isOperator() ? 'Operator' : (optional($l->user)->role ? 'Ahli Gizi' : '—'),
    'aksi'=>$l->aktivitas,'tgl'=>$l->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),'jam'=>$l->created_at->copy()->timezone('Asia/Jakarta')->format('H:i'),
])->all();
@endphp

@section('content')
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Jejak Sistem</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Log Aktivitas</h2>
    </div>

    <div x-data="{
            search:'', role:'',
            logs: @js($logs),
            page: 1, perPage: 10,
            get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
            get curPage(){ return Math.min(this.page, this.totalPages); },
            get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
            get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
            get result(){ return this.logs.filter(l =>
                (l.user.toLowerCase().includes(this.search.trim().toLowerCase()) || l.aksi.toLowerCase().includes(this.search.trim().toLowerCase())) &&
                (this.role==='' || l.role===this.role)); }
        }" class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center border-b border-[#eef2f7]">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm sm:w-80">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari user / aktivitas..." class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
            </div>
            <select x-model="role" class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 sm:w-44 sm:ml-auto">
                <option value="">Semua peran</option>
                <option value="Operator">Operator</option>
                <option value="Ahli Gizi">Ahli Gizi</option>
            </select>
        </div>
        <ul class="divide-y divide-[#eef2f7]">
            <template x-for="(l, i) in paged" :key="i">
                <li class="flex items-center gap-4 px-6 py-3.5">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-ink" x-text="l.aksi"></p>
                        <p class="text-xs text-[#64748b]"><span x-text="l.user"></span> · <span x-text="l.role"></span></p>
                    </div>
                    <span class="text-xs text-[#64748b] tabular shrink-0"><span x-text="l.tgl"></span>, <span x-text="l.jam"></span></span>
                </li>
            </template>
            <li x-show="result.length === 0" class="px-6 py-10 text-center text-[#64748b]">Tidak ada aktivitas yang cocok.</li>
        </ul>
        @include('partials.pagination', ['label' => 'aktivitas'])
    </div>
@endsection
