@extends('layouts.kepalagizi')
@section('title', 'Detail Laporan')

@php
$jenis = $jenis ?? 'pasien';
$dataDb = $dataDb ?? collect();

if ($jenis === 'pasien') {
    $r = ['judul'=>'Data Pasien','dateCol'=>5,
        'cols'=>['Nama','Jenis Kelamin','Umur','BB / TB','Penyakit Penyerta','Tgl Daftar','Terakhir Konsultasi'],
        'rows'=>$dataDb->map(fn($p)=>[
            $p->nama, $p->jenisKelaminLabel(), $p->umur.' th',
            rtrim(rtrim($p->berat_badan,'0'),'.').' kg / '.rtrim(rtrim($p->tinggi_badan,'0'),'.').' cm',
            $p->penyakit->nama ?? '—', $p->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            $p->konsultasi_max_created_at
                ? \Illuminate\Support\Carbon::parse($p->konsultasi_max_created_at)->translatedFormat('d M Y')
                : 'Belum pernah',
        ])->values()->all()];
} elseif ($jenis === 'konsultasi') {
    $r = ['judul'=>'Data Konsultasi','dateCol'=>0,
        'cols'=>['Tanggal Konsultasi','Pasien','Penyakit Penyerta','Ditangani Petugas Gizi'],
        'rows'=>$dataDb->map(function($k){
            return [
                $k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'), $k->pasien->nama ?? '—',
                $k->penyakit->nama ?? '—', $k->petugasGizi->name ?? '—',
            ];
        })->values()->all()];
} else {
    $labelWaktu = $waktu ? (\App\Models\Menu::waktuList()[$waktu] ?? $waktu) : null;
    $r = ['judul'=>'Data Menu'.($labelWaktu ? ' — '.$labelWaktu : ''),'dateCol'=>-1,
        'cols'=>['Nama Menu','Kategori','Kal','Karbo','Protein','Lemak','Natrium','Serat','Status'],
        'rows'=>$dataDb->map(fn($m)=>[
            $m->nama, \App\Models\Menu::waktuList()[$m->waktu_makan] ?? $m->waktu_makan,
            (string)(int)$m->kalori, (int)$m->karbohidrat.' g', (int)$m->protein.' g', (int)$m->lemak.' g',
            (int)$m->natrium.' mg', (int)$m->serat.' g', $m->aktif ? 'Aktif' : 'Nonaktif',
        ])->values()->all()];
}
@endphp

@push('head')
    @if(count($r['cols']) >= 8)
        {{-- Laporan berkolom banyak dicetak lanskap agar tidak terpotong --}}
        <style>@page { size: A4 landscape; margin: 10mm; }</style>
    @endif
@endpush

@section('content')

@push('head')
<style>
  @media print {
    .print-area, .print-area * { color:#000 !important; }
    .print-area [class*="bg-"]:not(img) { background:#ffffff !important; }
    .print-area table { border-collapse:collapse !important; width:100%; }
    .print-area th, .print-area td { border:1px solid #000 !important; padding:5px 8px !important; }
    .print-area thead tr, .print-area thead th { background:#ffffff !important; font-weight:700 !important; text-align:center !important; }
    .print-area tbody tr { background:#ffffff !important; }
    .print-area [class*="border"] { border-color:#000 !important; }
    /* Tabel panjang boleh berlanjut ke halaman berikutnya (sebelumnya seluruh tabel dipindah ke halaman 2 sehingga halaman 1 kosong) */
    .print-area table { page-break-inside:auto !important; break-inside:auto !important; }
    .print-area thead { display:table-header-group; }
    .print-area tr { page-break-inside:avoid; break-inside:avoid; }
  }
</style>
@endpush
<div x-data="{
        from: '', to: '',   // kosong = tampilkan semua riwayat; tanggal diisi hanya saat memfilter
        dateCol: {{ $r['dateCol'] }},
        rows: @js($r['rows']),
        months: {Jan:'01',Feb:'02',Mar:'03',Apr:'04',Mei:'05',May:'05',Jun:'06',Jul:'07',Agu:'08',Aug:'08',Sep:'09',Okt:'10',Oct:'10',Nov:'11',Des:'12',Dec:'12'},
        toNum(d){ const p = String(d).split(' '); if(p.length<3) return null; const m=this.months[p[1]]||'01'; return parseInt(p[2]+m+p[0].padStart(2,'0')); },
        page: 1, perPage: 10,
        get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
        get curPage(){ return Math.min(this.page, this.totalPages); },
        get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
        get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
        get result(){
            if(this.dateCol < 0 || (!this.from && !this.to)) return this.rows;
            const f = this.from ? parseInt(this.from.replaceAll('-','')) : 0, t = this.to ? parseInt(this.to.replaceAll('-','')) : 99999999;
            return this.rows.filter(row => { const n=this.toNum(row[this.dateCol]); return n===null || (n>=f && n<=t); });
        }
    }">

    <div class="mb-4 flex items-center justify-between gap-3 no-print">
        <a href="{{ route('kepalagizi.laporan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700"><x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke laporan</a>
        <button type="button"
                x-on:click="const simpan = perPage; perPage = 1000000; $nextTick(() => { window.print(); perPage = simpan; })"
                class="rounded-full bg-accent-500 text-brand-950 px-4 py-2.5 text-sm font-medium hover:bg-accent-600 transition inline-flex items-center gap-2"><x-icon name="download" class="w-4 h-4"/> Export PDF</button>
    </div>

    <div class="mb-5 no-print">
        <p class="font-display italic text-[15px] text-accent-600">Rekapitulasi</p>
        <h2 class="font-display text-2xl font-semibold text-ink">{{ $r['judul'] }}</h2>
    </div>

    @if($jenis === 'menu')
        {{-- Filter waktu makan: laporan & unduhan mengikuti pilihan ini --}}
        <div class="mb-5 flex flex-wrap items-center gap-2 no-print">
            <span class="text-sm text-[#64748b] mr-1">Waktu makan:</span>
            <a href="{{ route('kepalagizi.laporan.show', 'menu') }}"
               class="rounded-full px-4 py-2 text-sm border transition {{ ! $waktu ? 'bg-brand-900 text-white border-brand-900' : 'bg-[#ffffff] text-[#64748b] border-[#e2e8f0] hover:border-accent-400' }}">
                Semua
            </a>
            @foreach(\App\Models\Menu::waktuList() as $key => $label)
                <a href="{{ route('kepalagizi.laporan.show', ['jenis' => 'menu', 'waktu' => $key]) }}"
                   class="rounded-full px-4 py-2 text-sm border transition {{ $waktu === $key ? 'bg-brand-900 text-white border-brand-900' : 'bg-[#ffffff] text-[#64748b] border-[#e2e8f0] hover:border-accent-400' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="print-area">
        <div class="hidden print:block mb-3">
            @include('partials.kop-surat', ['kopDoc' => 'Laporan ' . $r['judul']])
            <p class="text-xs" style="text-align:center;color:#64748b;margin-top:-6px;">@if($r['dateCol'] >= 0)Periode: <span x-text="(from || to) ? ((from || 'awal') + ' s.d. ' + (to || 'sekarang')) : 'Semua riwayat'"></span> · @endif Dicetak oleh Kepala Gizi</p>
        </div>

        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
            @if($r['dateCol'] >= 0)
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center border-b border-[#eef2f7] no-print">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-[#64748b]">Periode:</span>
                        <input type="date" x-model="from" class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2 text-sm text-ink focus:outline-none focus:border-accent-500" />
                        <span class="text-[#64748b]">—</span>
                        <input type="date" x-model="to" class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2 text-sm text-ink focus:outline-none focus:border-accent-500" />
                        <button type="button" x-show="from || to" x-cloak x-on:click="from=''; to=''; page=1" class="text-sm font-medium text-accent-700 hover:text-accent-600 ml-1">Reset</button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto scroll-slim">
                <table class="w-full text-sm min-w-[640px]">
                    <thead>
                        <tr class="text-center text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                            @foreach($r['cols'] as $c)<th class="px-4 py-3 font-medium whitespace-nowrap">{{ $c }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, ri) in paged" :key="ri">
                            <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition">
                                <template x-for="(cell, ci) in row" :key="ci">
                                    <td class="px-4 py-3 text-center" :class="ci===0 ? 'font-medium text-ink' : 'text-[#64748b] whitespace-nowrap'" :style="ci===0 ? 'white-space:normal;min-width:220px;max-width:380px' : ''">
                                        <template x-if="cell==='Aktif'"><span class="rounded-full bg-[#dcebe0] text-[#3f7a52] px-2.5 py-0.5 text-[11px] font-medium">Aktif</span></template>
                                        <template x-if="cell==='Nonaktif'"><span class="rounded-full bg-[#f0dede] text-[#9a5b5b] px-2.5 py-0.5 text-[11px] font-medium">Nonaktif</span></template>
                                        <template x-if="cell!=='Aktif' && cell!=='Nonaktif'"><span x-text="cell"></span></template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                        <tr x-show="result.length === 0"><td colspan="{{ count($r['cols']) }}" class="px-4 py-10 text-center text-[#64748b]" x-text="(from || to) ? 'Tidak ada data pada rentang tanggal ini.' : 'Belum ada data.'"></td></tr>
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['label' => 'baris'])
        </div>
    </div>
</div>
@endsection
