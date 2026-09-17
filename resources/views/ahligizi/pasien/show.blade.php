@extends('layouts.ahligizi')
@section('title', 'Detail Pasien')

@php
$p = ['nama'=>$pasienDb->nama,'jk'=>$pasienDb->jenisKelaminLabel(),'umur'=>$pasienDb->umur,
      'bb'=>(float)$pasienDb->berat_badan,'tb'=>(float)$pasienDb->tinggi_badan,
      'aktivitas'=>ucfirst(str_replace('_',' ',$pasienDb->aktivitas)),
      'penyakit'=>$pasienDb->penyakit ? [$pasienDb->penyakit->nama] : []];
$bmi = round($p['bb'] / (($p['tb']/100)**2), 1);
$inisial = collect(explode(' ', $p['nama']))->map(fn($x)=>mb_substr($x,0,1))->take(2)->join('');
$riwayat = $pasienDb->konsultasi->sortByDesc('created_at')->map(fn($k)=>[
    'id'=>$k->id,'tgl'=>$k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
    'peny'=>$k->penyakit->nama ?? '—','kalori'=>(int)$k->kebutuhan_kalori,'status'=>$k->status_gizi,
])->values()->all();
$terakhir = $riwayat[0] ?? null;
@endphp

@section('content')
    <div class="mb-4">
        <button type="button" onclick="if(history.length>1){history.back()}else{window.location='{{ route('ahligizi.pasien.index') }}'}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
        </button>
    </div>

    {{-- Header pasien --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <span class="grid place-items-center w-16 h-16 rounded-2xl bg-brand-100 text-brand-700 font-display text-2xl font-semibold shrink-0">{{ $inisial }}</span>
            <div>
                <p class="font-display italic text-[15px] text-accent-600 leading-none">Rekam Pasien</p>
                <h1 class="font-display text-3xl font-semibold text-ink leading-tight">{{ $p['nama'] }}</h1>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach($p['penyakit'] as $peny)
                        <span class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $peny }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <x-button href="{{ route('ahligizi.pasien.edit', $pasienDb->id) }}" variant="secondary" icon="edit">Edit Data</x-button>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Data pasien --}}
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
            <h3 class="font-display text-lg font-semibold text-ink mb-4">Data Pasien</h3>
            <dl class="space-y-3 text-sm">
                @foreach([['Jenis kelamin',$p['jk']],['Umur',$p['umur'].' tahun'],['Berat badan',$p['bb'].' kg'],['Tinggi badan',$p['tb'].' cm'],['Aktivitas fisik',$p['aktivitas']]] as [$k,$v])
                    <div class="flex justify-between border-b border-[#eef2f7] pb-2.5 last:border-0">
                        <dt class="text-[#64748b]">{{ $k }}</dt>
                        <dd class="font-semibold text-ink">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Status gizi --}}
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6">
            <h3 class="font-display text-lg font-semibold text-ink">Status Gizi</h3>
            <p class="text-xs text-[#64748b] mb-4">Mengikuti hasil konsultasi terakhir @if($terakhir)· {{ $terakhir['tgl'] }}@endif</p>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-[#f8fafc] p-4">
                    <p class="text-[11px] uppercase tracking-wide text-[#64748b]">BMI</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-brand-700">{{ $bmi }}</p>
                    <p class="text-[11px] text-[#64748b]">kg/m²</p>
                </div>
                <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-[#f8fafc] p-4">
                    <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Kebutuhan Kalori</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-accent-600">{{ $terakhir ? number_format($terakhir['kalori']) : '—' }}</p>
                    <p class="text-[11px] text-[#64748b]">kkal/hari</p>
                </div>
            </div>
            <div class="mt-3 rounded-xl bg-[#f0e6d3]/60 border border-[#e2e8f0] px-4 py-3">
                <p class="text-xs text-[#64748b]">Status gizi (Asia-Pasifik)</p>
                <p class="mt-0.5 font-semibold text-[#8a6a3f]">{{ $terakhir['status'] ?? 'Belum ada konsultasi' }}</p>
            </div>
        </div>
    </div>

    {{-- Riwayat konsultasi --}}
    <div class="mt-4 rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-[#eef2f7]">
            <h3 class="font-display text-lg font-semibold text-ink">Riwayat Konsultasi</h3>
        </div>
        @if(count($riwayat))
            <ul class="divide-y divide-[#eef2f7]">
                @foreach($riwayat as $r)
                    <li class="flex items-center gap-4 px-6 py-4 hover:bg-[#faf5ea] transition">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-ink">Konsultasi {{ $r['tgl'] }}</p>
                            <p class="text-xs text-[#64748b]">Penyerta: {{ $r['peny'] }} · Kebutuhan {{ number_format($r['kalori']) }} kkal/hari</p>
                        </div>
                        <a href="{{ route('ahligizi.riwayat.show', $r['id']) }}" class="inline-flex items-center gap-1 text-sm font-medium text-accent-700 hover:text-accent-600 shrink-0">
                            Lihat detail <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="px-6 py-12 text-center text-[#64748b]">
                <p class="font-display text-lg text-ink">Belum ada konsultasi</p>
                <p class="text-sm mt-1">Konsultasi untuk pasien ini dimulai dari halaman Konsultasi.</p>
            </div>
        @endif
    </div>
@endsection
