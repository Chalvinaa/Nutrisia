@extends('layouts.ahligizi')
@section('title', 'Konsultasi Pasien')

@php
$jkLabel = $pasien->jenisKelaminLabel();
$p = ['nama'=>$pasien->nama,'jk'=>$pasien->jenis_kelamin,'umur'=>$pasien->umur,
      'bb'=>(float)$pasien->berat_badan,'tb'=>(float)$pasien->tinggi_badan,
      'aktivitas'=>ucfirst(str_replace('_',' ',$pasien->aktivitas)),
      'penyakit'=>$pasien->penyakit ? [$pasien->penyakit->nama] : []];
$inisial = collect(explode(' ', $p['nama']))->map(fn($x)=>mb_substr($x,0,1))->take(2)->join('');
$bmi = $hitung['bmi'] ?? 0;
$statusGizi = $hitung['status_gizi'] ?? '-';
$kalori = (int) ($hitung['kalori'] ?? 0);
$last = $pasien->konsultasi()->latest()->first();
$terakhir = $last ? ['tgl'=>$last->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),'kalori'=>(int)$last->kebutuhan_kalori,'status'=>$last->status_gizi] : null;
$riwayatPasien = $pasien->konsultasi()->with('ahliGizi')->latest()->get();
$zatGizi = [
    ['Karbohidrat', (int)$hitung['karbohidrat'], 'g',  'text-accent-600'],
    ['Protein',     (int)$hitung['protein'],     'g',  'text-accent-600'],
    ['Lemak',       (int)$hitung['lemak'],       'g',  'text-violet-500'],
    ['Natrium',     (int)$hitung['natrium'],     'mg', 'text-sky-600'],
    ['Serat',       (int)$hitung['serat'],       'g',  'text-emerald-600'],
];
$bobot = $bobot->all();
@endphp

@section('content')
@if(request('form'))
    {{-- ================= HALAMAN FORM (Konsultasi Baru) ================= --}}
    @php
    $jkLabel = $p['jk'] === 'L' ? 'Laki-laki' : 'Perempuan';
    $aktivitasList = ['Istirahat','Ringan','Sedang','Berat','Sangat Berat'];
    $penyakitList = ['Tanpa Penyakit Penyerta','Jantung/Kardiovaskular','Hipertensi','Neuropati Diabetik','Nefropati Diabetik','Retinopati Diabetik','Ulkus Diabetikum'];
    $lblCls = 'block text-[11.5px] uppercase tracking-wide text-[#8b8578] mb-1.5';
    $inpCls = 'w-full rounded-[5px] border border-[#e4ddd0] bg-[#fbf9f5] px-3 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
    @endphp

    <div class="mb-3">
        <a href="{{ route('ahligizi.konsultasi.create', ['pasien_id' => $pasien->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8a6a3f] hover:text-accent-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke ringkasan
        </a>
    </div>

    <p class="font-display italic text-[15px] text-accent-600 mb-1">Langkah 2 dari 2</p>

    <form action="{{ route('ahligizi.konsultasi.proses') }}" method="POST">
        @csrf
        <input type="hidden" name="pasien_id" value="{{ $pasien->id }}">
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-6 sm:p-7">
            <h2 class="font-display text-xl font-semibold text-ink">Data Pasien — {{ $p['nama'] }}</h2>
            <p class="text-[12.5px] text-[#8b8578] mb-5">Tinjau dan perbarui data pasien jika ada perubahan sejak kunjungan terakhir, lalu jalankan perhitungan.</p>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div>
                    <label class="{{ $lblCls }}">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="{{ $inpCls }}">
                        <option value="L" @selected($p['jk']==='L')>Laki-laki</option>
                        <option value="P" @selected($p['jk']==='P')>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $lblCls }}">Umur (tahun)</label>
                    <input type="number" name="umur" value="{{ $p['umur'] }}" min="1" max="120" class="{{ $inpCls }}" required />
                </div>
                <div>
                    <label class="{{ $lblCls }}">Berat Badan (kg)</label>
                    <input type="number" step="0.1" name="berat_badan" value="{{ $p['bb'] }}" min="1" class="{{ $inpCls }}" required />
                </div>
                <div>
                    <label class="{{ $lblCls }}">Tinggi Badan (cm)</label>
                    <input type="number" step="0.1" name="tinggi_badan" value="{{ $p['tb'] }}" min="1" class="{{ $inpCls }}" required />
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lblCls }}">Aktivitas Fisik</label>
                    <select name="aktivitas" class="{{ $inpCls }}">
                        @foreach(['istirahat'=>'Istirahat','ringan'=>'Ringan','sedang'=>'Sedang','berat'=>'Berat','sangat_berat'=>'Sangat Berat'] as $val => $lbl)
                            <option value="{{ $val }}" @selected($pasien->aktivitas === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="{{ $lblCls }} mt-5">Penyakit Penyerta</label>
            @php
                // "Tanpa Penyakit Penyerta" adalah record penyakit tersendiri yang
                // bobotnya dikelola Operator. Bila pasien belum punya penyakit,
                // pilih record itu sebagai default agar bobot selalu tersambung.
                $penyakitDefault = $pasien->penyakit_id
                    ?? optional($daftarPenyakit->firstWhere('nama', 'Tanpa Penyakit Penyerta'))->id;
            @endphp
            <select name="penyakit_id" class="{{ $inpCls }}">
                @foreach($daftarPenyakit as $peny)
                    <option value="{{ $peny->id }}" @selected($penyakitDefault == $peny->id)>{{ $peny->nama }}</option>
                @endforeach
            </select>

            <div class="mt-6 flex items-center justify-between gap-3">
                <a href="{{ route('ahligizi.konsultasi.create', ['pasien_id' => $pasien->id]) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8a6a3f] hover:text-accent-700">
                    <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
                </a>
                <x-button type="submit" class="px-6 py-3">Jalankan Perhitungan MOORA →</x-button>
            </div>
        </div>
    </form>

@else
    {{-- ================= HALAMAN DATA PASIEN + PERHITUNGAN ================= --}}
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('ahligizi.konsultasi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke pilih pasien
        </a>
        <x-button :href="route('ahligizi.konsultasi.create', ['form' => 1, 'pasien_id' => $pasien->id])" icon="consult">Tambah Konsultasi Baru</x-button>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Data pasien --}}
        <div class="lg:col-span-1 rounded-xl bg-[#fffdfa] border border-[#ece5d6] p-6 h-fit">
            <div class="flex items-center gap-3">
                <span class="grid place-items-center w-12 h-12 rounded-2xl bg-brand-100 text-brand-700 font-display text-lg font-semibold">{{ $inisial }}</span>
                <div>
                    <h3 class="font-display text-lg font-semibold text-ink">{{ $p['nama'] }}</h3>
                    <p class="text-xs text-[#8b8578]">{{ $jkLabel }}, {{ $p['umur'] }} th</p>
                </div>
            </div>
            <dl class="mt-5 space-y-2.5 text-sm">
                @foreach([['Berat badan',$p['bb'].' kg'],['Tinggi badan',$p['tb'].' cm'],['Aktivitas',ucfirst($p['aktivitas'])]] as [$k,$v])
                    <div class="flex justify-between border-b border-[#f3ede0] pb-2"><dt class="text-[#8b8578]">{{ $k }}</dt><dd class="font-semibold text-ink">{{ $v }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-4">
                <p class="text-xs text-[#8b8578] mb-1.5">Penyakit penyerta</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($p['penyakit'] as $peny)<span class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $peny }}</span>@endforeach
                </div>
            </div>
        </div>

        {{-- Kanan --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-[#fffdfa] border border-[#ece5d6] p-5">
                    <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">BMI &amp; Status Gizi</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-brand-700">{{ $bmi }} <span class="text-sm font-normal text-[#8b8578]">kg/m²</span></p>
                    <span class="mt-2 inline-block rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $statusGizi }}</span>
                </div>
                <div class="rounded-xl bg-[#fffdfa] border border-[#ece5d6] p-5">
                    <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Kebutuhan Kalori</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-accent-600">{{ number_format($kalori) }} <span class="text-sm font-normal text-[#8b8578]">kkal/hari</span></p>
                    <p class="mt-2 text-xs text-[#8b8578]">Metode PERKENI (basal + usia + aktivitas + status BB)</p>
                </div>
            </div>

            <div class="rounded-xl bg-[#fffdfa] border border-[#ece5d6] p-5">
                <h4 class="font-display text-lg font-semibold text-ink mb-3">Kebutuhan zat gizi harian</h4>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach($zatGizi as [$label,$val,$unit,$color])
                        <div class="rounded-xl border border-[#ece5d6] bg-[#fbf9f5] px-3 py-3 text-center">
                            <p class="text-[10px] uppercase tracking-wide text-[#8b8578]">{{ $label }}</p>
                            <p class="mt-1 font-display text-xl font-semibold {{ $color }}">{{ $val }} <span class="text-[11px] font-normal text-[#8b8578]">{{ $unit }}</span></p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-[#fffdfa] border border-[#ece5d6] p-5">
                <div class="flex items-center gap-2 mb-3">
                    <x-icon name="scale" class="w-5 h-5 text-violet-500" />
                    <h4 class="font-display text-lg font-semibold text-ink">Bobot kriteria — {{ $p['penyakit'][0] ?? 'Tanpa Penyakit Penyerta' }}</h4>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                    @foreach($bobot as $k => $v)
                        <div class="rounded-lg border border-[#ece5d6] bg-[#fbf9f5] px-2 py-2.5 text-center">
                            <p class="text-[10px] uppercase text-[#8b8578]">{{ Str::limit($k,6,'') }}</p>
                            <p class="mt-0.5 font-display text-base font-semibold text-brand-700">{{ number_format($v,2) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat konsultasi pasien ini --}}
    <div class="mt-6 rounded-xl bg-[#fffdfa] border border-[#ece5d6] overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-[#f3ede0]">
            <h3 class="font-display text-base font-semibold text-ink">Riwayat Konsultasi Pasien</h3>
            <span class="rounded-full bg-[#f3ede0] text-[#8a6a3f] px-2.5 py-0.5 text-xs font-medium">{{ $riwayatPasien->count() }} konsultasi</span>
        </div>

        @forelse($riwayatPasien as $i => $r)
            <a href="{{ route('ahligizi.riwayat.show', $r->id) }}"
               class="flex items-center gap-4 px-5 py-3.5 border-b border-[#f3ede0] last:border-0 hover:bg-[#faf5ea] transition group">
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-[#f3ede0] text-[#8a6a3f] text-xs font-semibold shrink-0">
                    {{ $riwayatPasien->count() - $i }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">
                        {{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}
                        <span class="text-[#8b8578] font-normal">· {{ $r->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                    </p>
                    <p class="text-[12px] text-[#8b8578] mt-0.5">
                        BMI {{ number_format($r->bmi,1) }} · {{ $r->status_gizi }} · {{ number_format($r->kebutuhan_kalori) }} kkal/hari · oleh {{ $r->ahliGizi->name ?? '—' }}
                    </p>
                </div>
                <span class="text-[11px] text-accent-700 font-medium shrink-0 group-hover:translate-x-0.5 transition">Lihat detail →</span>
            </a>
        @empty
            <div class="px-5 py-8 text-center">
                <p class="text-sm text-[#8b8578]">Pasien ini belum pernah dikonsultasikan.</p>
                <p class="text-[12px] text-[#a49e90] mt-0.5">Riwayat akan muncul di sini setelah konsultasi pertama disimpan.</p>
            </div>
        @endforelse
    </div>
@endif
@endsection
