@extends('layouts.petugasgizi')
@section('title', 'Konsultasi Pasien')

@push('head')
<style>[x-cloak]{display:none!important}@keyframes nutrispin{to{transform:rotate(360deg)}}.nutri-spin{animation:nutrispin 2.4s cubic-bezier(.5,.15,.5,.85) infinite;transform-origin:center}@keyframes nutripulse{0%,100%{opacity:.55}50%{opacity:1}}.nutri-pulse{animation:nutripulse 2s ease-in-out infinite}@keyframes nutriring{0%{stroke-dashoffset:110}50%{stroke-dashoffset:30}100%{stroke-dashoffset:110}}.nutri-ring{animation:nutriring 3s ease-in-out infinite,nutrispin 3s linear infinite;transform-origin:center}</style>
@endpush

@php
$jkLabel = $pasien->jenisKelaminLabel();
$p = ['nama'=>$pasien->nama,'jk'=>$pasien->jenis_kelamin,'umur'=>$pasien->umur,
      'bb'=>(float)$pasien->berat_badan,'tb'=>(float)$pasien->tinggi_badan,
      'aktivitas'=>ucfirst(str_replace('_',' ',$pasien->aktivitas)),
      'penyakit'=>$pasien->penyakit ? [$pasien->penyakit->nama] : []];
// GDP: data klinis WAJIB per konsultasi (mg/dL), tidak tersimpan di tabel pasien.
// old('gdp') dipakai bila form dikembalikan karena validasi gagal.
$gdpLama = old('gdp', session("konsultasi_pending.{$pasien->getKey()}.gdp"));
$inisial = collect(explode(' ', $p['nama']))->map(fn($x)=>mb_substr($x,0,1))->take(2)->join('');
$bmi = $hitung['bmi'] ?? 0;
$statusGizi = $hitung['status_gizi'] ?? '-';
$kalori = (int) ($hitung['kalori'] ?? 0);
$last = $pasien->konsultasi()->latest()->first();
$terakhir = $last ? ['tgl'=>$last->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),'kalori'=>(int)$last->kebutuhan_kalori,'status'=>$last->status_gizi] : null;
$riwayatPasien = $pasien->konsultasi()->with('petugasGizi')->latest()->get();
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
    $lblCls = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
    $inpCls = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-ink focus:outline-none focus:border-accent-500';
    @endphp

    <div class="mb-3">
        <a href="{{ route('petugasgizi.konsultasi.create', ['pasien_id' => $pasien->getKey()]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8a6a3f] hover:text-accent-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke ringkasan
        </a>
    </div>


    <form action="{{ route('petugasgizi.konsultasi.proses') }}" method="POST" x-data="{ konfirmasi:false, loading:false }" x-ref="formMoora" @submit.prevent="konfirmasi=true">
        @csrf
        <input type="hidden" name="pasien_id" value="{{ $pasien->getKey() }}">
        <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7">
            <h2 class="font-display text-xl font-semibold text-ink">Data Pasien — {{ $p['nama'] }}</h2>
            <p class="text-[12.5px] text-[#64748b] mb-5">Jenis kelamin & umur mengikuti data pasien dan tidak dapat diubah di sini. Perbarui berat, tinggi, atau aktivitas bila ada perubahan, lalu jalankan perhitungan.</p>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div>
                    <label class="{{ $lblCls }}">Jenis Kelamin</label>
                    <div class="{{ $inpCls }} flex items-center bg-[#eef2f7] text-[#64748b]" title="Tidak dapat diubah di sini">{{ $p['jk']==='L' ? 'Laki-laki' : 'Perempuan' }}</div>
                </div>
                <div>
                    <label class="{{ $lblCls }}">Umur (tahun)</label>
                    <div class="{{ $inpCls }} flex items-center bg-[#eef2f7] text-[#64748b]" title="Otomatis dari tanggal lahir">{{ $p['umur'] }} tahun</div>
                </div>
                <div>
                    <label class="{{ $lblCls }}">Berat Badan (kg)</label>
                    <input type="number" step="0.1" name="berat_badan" value="{{ $p['bb'] }}" min="1" class="{{ $inpCls }}" required />
                </div>
                <div>
                    <label class="{{ $lblCls }}">Tinggi Badan (cm)</label>
                    <input type="number" step="0.1" name="tinggi_badan" value="{{ $p['tb'] }}" min="1" class="{{ $inpCls }}" required />
                </div>
                <div x-data="{
                    v: {{ $gdpLama !== null && $gdpLama !== '' ? (float) $gdpLama : 'null' }},
                    get kat() {
                        if (this.v === null || this.v === '' || isNaN(this.v)) return null;
                        const g = parseFloat(this.v);
                        if (g >= 126) return {l:'Diabetes', ket:'≥ 126 mg/dL', cls:'bg-rose-50 text-rose-700 border-rose-200'};
                        if (g >= 100) return {l:'Prediabetes', ket:'100–125 mg/dL', cls:'bg-amber-50 text-amber-700 border-amber-200'};
                        return {l:'Normal', ket:'< 100 mg/dL', cls:'bg-emerald-50 text-emerald-700 border-emerald-200'};
                    }
                }">
                    <label class="{{ $lblCls }}">GDP — Gula Darah Puasa (mg/dL)</label>
                    <input type="number" step="0.1" name="gdp" x-model="v" min="1" class="{{ $inpCls }} @error('gdp') border-rose-400 @enderror" required />
                    @error('gdp')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    <template x-if="kat">
                        <span class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium border" :class="kat.cls">
                            <span x-text="kat.l"></span><span class="opacity-70" x-text="'(' + kat.ket + ')'"></span>
                        </span>
                    </template>
                    <p class="mt-1 text-xs text-[#64748b]">Dicatat sebagai data klinis (kategori: PERKENI 2024, 3.2); tidak memengaruhi perhitungan kalori/MOORA.</p>
                </div>
                <div class="sm:col-span-2" x-data="{ infoAktivitas: false }">
                    <div class="flex items-center gap-1.5">
                        <label class="{{ $lblCls }} !mb-0">Aktivitas Fisik</label>
                        <button type="button" @click="infoAktivitas = !infoAktivitas" @click.outside="infoAktivitas = false"
                            class="text-[#8a6a3f] hover:text-accent-700" title="Keterangan kategori aktivitas">
                            <x-icon name="info" class="w-4 h-4"/>
                        </button>
                    </div>
                    <div x-show="infoAktivitas" x-cloak x-transition
                        class="mb-2 rounded-lg border border-[#e2e8f0] bg-[#fbfaf7] p-3 text-[12px] leading-relaxed text-[#3f3a33] space-y-2">
                        <p><span class="font-medium">Istirahat</span> — Penambahan sejumlah 10% dari kebutuhan basal diberikan pada keadaan istirahat.</p>
                        <p><span class="font-medium">Ringan</span> — Penambahan sejumlah 20% pada aktivitas ringan: pegawai kantor, guru, ibu rumah tangga.</p>
                        <p><span class="font-medium">Sedang</span> — Penambahan sejumlah 30% pada aktivitas sedang: pegawai industri ringan, mahasiswa, militer yang sedang tidak perang.</p>
                        <p><span class="font-medium">Berat</span> — Penambahan sejumlah 40% pada aktivitas berat: petani, buruh, atlet, militer dalam keadaan latihan.</p>
                        <p><span class="font-medium">Sangat Berat</span> — Penambahan sejumlah 50% pada aktivitas sangat berat: tukang becak, tukang gali.</p>
                        <p class="pt-1 text-[10.5px] text-[#8a8478] border-t border-[#e2e8f0]">Sumber: PERKENI 2024, Tabel 17 — Faktor-faktor yang Menentukan Kebutuhan Kalori (hlm. 53).</p>
                    </div>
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
                // bobotnya dikelola Kepala Gizi. Bila pasien belum punya penyakit,
                // pilih record itu sebagai default agar bobot selalu tersambung.
                $penyakitDefault = $pasien->id_penyakit
                    ?? optional($daftarPenyakit->firstWhere('nama', 'Tanpa Penyakit Penyerta'))->getKey();
            @endphp
            <select name="penyakit_id" class="{{ $inpCls }}">
                @foreach($daftarPenyakit as $peny)
                    <option value="{{ $peny->getKey() }}" @selected($penyakitDefault == $peny->getKey())>{{ $peny->nama }}</option>
                @endforeach
            </select>

            <div class="mt-6 flex items-center justify-between gap-3">
                <a href="{{ route('petugasgizi.konsultasi.create', ['pasien_id' => $pasien->getKey()]) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8a6a3f] hover:text-accent-700">
                    <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
                </a>
                <x-button type="button" x-on:click="konfirmasi=true" class="px-6 py-3">Jalankan Perhitungan MOORA →</x-button>
            </div>
        </div>

        {{-- Modal konfirmasi data --}}
        <div x-show="konfirmasi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background:rgba(15,23,42,.4)" @click.self="konfirmasi=false" @keydown.escape.window="konfirmasi=false">
            <div x-show="konfirmasi" x-transition class="w-full max-w-md rounded-2xl bg-[#ffffff] p-6 shadow-xl">
                <div class="flex items-start gap-3">
                    <span class="grid place-items-center w-11 h-11 rounded-full bg-[#fbe7cf] text-[#c2721f] shrink-0"><x-icon name="alert" class="w-6 h-6"/></span>
                    <div>
                        <h3 class="font-display text-lg font-semibold text-ink">Pastikan data sudah benar</h3>
                        <p class="mt-1 text-sm text-[#64748b]">Periksa kembali data pasien (berat badan, tinggi badan, aktivitas, dan penyakit penyerta) sebelum menjalankan perhitungan MOORA.</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="konfirmasi=false" class="rounded-full px-4 py-2.5 text-sm font-medium text-[#64748b] hover:bg-[#f1f5f9] transition">Batal, periksa lagi</button>
                    <button type="button" @click="konfirmasi=false; loading=true; setTimeout(() => $refs.formMoora.submit(), 5000)" class="rounded-full bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90 transition">Ya, jalankan</button>
                </div>
            </div>
        </div>

        {{-- Overlay loading perhitungan (gaya C: ikon daun berputar) --}}
        <div x-show="loading" x-cloak class="fixed inset-0 z-[60] flex flex-col items-center justify-center gap-5 backdrop-blur-sm" style="background:rgba(255,255,255,.72)">
            <div class="relative grid place-items-center w-28 h-28">
                {{-- cincin tipis berputar --}}
                <svg class="absolute inset-0 w-28 h-28 nutri-ring" viewBox="0 0 100 100" fill="none">
                    <circle cx="50" cy="50" r="44" stroke="#e2e8f0" stroke-width="6"/>
                    <circle cx="50" cy="50" r="44" stroke="#2f5bb0" stroke-width="6" stroke-linecap="round"
                            stroke-dasharray="140" stroke-dashoffset="90"/>
                </svg>
                {{-- lingkaran isi + ikon daun berputar --}}
                <span class="grid place-items-center w-20 h-20 rounded-full bg-brand-100">
                    <span class="nutri-spin text-brand-700">
                        <x-icon name="leaf" class="w-9 h-9" />
                    </span>
                </span>
            </div>
            <div class="text-center">
                <p class="font-display text-lg font-semibold text-ink nutri-pulse">Menghitung rekomendasi…</p>
                <p class="mt-0.5 text-sm text-[#64748b]">Metode MOORA sedang memproses data pasien.</p>
            </div>
        </div>
    </form>

@else
    {{-- ================= HALAMAN DATA PASIEN + PERHITUNGAN ================= --}}
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('petugasgizi.konsultasi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke pilih pasien
        </a>
        <x-button :href="route('petugasgizi.konsultasi.create', ['form' => 1, 'pasien_id' => $pasien->getKey()])" icon="consult">Tambah Konsultasi Baru</x-button>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Data pasien --}}
        <div class="lg:col-span-1 rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 h-fit">
            <div class="flex items-center gap-3">
                <span class="grid place-items-center w-12 h-12 rounded-2xl bg-brand-100 text-brand-700 font-display text-lg font-semibold">{{ $inisial }}</span>
                <div>
                    <h3 class="font-display text-lg font-semibold text-ink">{{ $p['nama'] }}</h3>
                    <p class="text-xs text-[#64748b]">{{ $jkLabel }}, {{ $p['umur'] }} th</p>
                </div>
            </div>
            <dl class="mt-5 space-y-2.5 text-sm">
                @foreach([['Berat badan',$p['bb'].' kg'],['Tinggi badan',$p['tb'].' cm'],['Aktivitas',ucfirst($p['aktivitas'])]] as [$k,$v])
                    <div class="flex justify-between border-b border-[#eef2f7] pb-2"><dt class="text-[#64748b]">{{ $k }}</dt><dd class="font-semibold text-ink">{{ $v }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-4">
                <p class="text-xs text-[#64748b] mb-1.5">Penyakit penyerta</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($p['penyakit'] as $peny)<span class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $peny }}</span>@endforeach
                </div>
            </div>
        </div>

        {{-- Kanan --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                    <p class="text-[11px] uppercase tracking-wide text-[#64748b]">BMI &amp; Status Gizi</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-brand-700">{{ $bmi }} <span class="text-sm font-normal text-[#64748b]">kg/m²</span></p>
                    <span class="mt-2 inline-block rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $statusGizi }}</span>
                </div>
                <div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                    <p class="text-[11px] uppercase tracking-wide text-[#64748b]">Kebutuhan Kalori</p>
                    <p class="mt-1 font-display text-3xl font-semibold text-accent-600">{{ number_format($kalori) }} <span class="text-sm font-normal text-[#64748b]">kkal/hari</span></p>
                    <p class="mt-2 text-xs text-[#64748b]">Metode PERKENI (basal + usia + aktivitas + status BB)</p>
                </div>
            </div>

            <div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                <h4 class="font-display text-lg font-semibold text-ink mb-3">Kebutuhan zat gizi harian</h4>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach($zatGizi as [$label,$val,$unit,$color])
                        <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-[#f8fafc] px-3 py-3 text-center">
                            <p class="text-[10px] uppercase tracking-wide text-[#64748b]">{{ $label }}</p>
                            <p class="mt-1 font-display text-xl font-semibold {{ $color }}">{{ $val }} <span class="text-[11px] font-normal text-[#64748b]">{{ $unit }}</span></p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                <h4 class="font-display text-lg font-semibold text-ink mb-1">Pembagian kalori per waktu makan</h4>
                <p class="text-[12px] text-[#64748b] mb-3">Berdasarkan pembagian waktu makan yang diatur Kepala Gizi: {{ collect($hitung['per_waktu'] ?? [])->map(fn ($w) => $w['label'].' '.rtrim(rtrim(number_format((float) $w['persen'], 2, ',', ''), '0'), ',').'%')->implode(', ') }}.</p>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach(($hitung['per_waktu'] ?? []) as $w)
                        <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-[#f8fafc] px-3 py-3 text-center">
                            <p class="text-[10px] uppercase tracking-wide text-[#64748b]">{{ $w['label'] }}</p>
                            <p class="mt-1 font-display text-xl font-semibold text-accent-600">{{ number_format($w['kalori']) }} <span class="text-[11px] font-normal text-[#64748b]">kkal</span></p>
                            <p class="text-[10px] text-[#64748b]">{{ $w['persen'] }}%</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <x-icon name="scale" class="w-5 h-5 text-violet-500" />
                    <h4 class="font-display text-lg font-semibold text-ink">Bobot kriteria — {{ $p['penyakit'][0] ?? 'Tanpa Penyakit Penyerta' }}</h4>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                    @foreach($bobot as $k => $v)
                        <div class="rounded-lg border border-[#e2e8f0] bg-[#f8fafc] px-2 py-2.5 text-center">
                            <p class="text-[10px] uppercase text-[#64748b]">{{ Str::limit($k,6,'') }}</p>
                            <p class="mt-0.5 font-display text-base font-semibold text-brand-700">{{ number_format($v,2) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat konsultasi pasien ini --}}
    <div class="mt-6 rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-[#eef2f7]">
            <h3 class="font-display text-base font-semibold text-ink">Riwayat Konsultasi Pasien</h3>
            <span class="rounded-full bg-[#eef2f7] text-[#8a6a3f] px-2.5 py-0.5 text-xs font-medium">{{ $riwayatPasien->count() }} konsultasi</span>
        </div>

        @forelse($riwayatPasien as $i => $r)
            <a href="{{ route('petugasgizi.riwayat.show', $r->getKey()) }}"
               class="flex items-center gap-4 px-5 py-3.5 border-b border-[#eef2f7] last:border-0 hover:bg-[#faf5ea] transition group">
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-[#eef2f7] text-[#8a6a3f] text-xs font-semibold shrink-0">
                    {{ $riwayatPasien->count() - $i }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">
                        {{ $r->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}
                        <span class="text-[#64748b] font-normal">· {{ $r->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                    </p>
                    <p class="text-[12px] text-[#64748b] mt-0.5">
                        BMI {{ number_format($r->bmi,1) }} · {{ $r->status_gizi }} · {{ number_format($r->kebutuhan_kalori) }} kkal/hari · oleh {{ $r->petugasGizi->name ?? '—' }}
                    </p>
                </div>
                <span class="text-[11px] text-accent-700 font-medium shrink-0 group-hover:translate-x-0.5 transition">Lihat detail →</span>
            </a>
        @empty
            <div class="px-5 py-8 text-center">
                <p class="text-sm text-[#64748b]">Pasien ini belum pernah dikonsultasikan.</p>
                <p class="text-[12px] text-[#64748b] mt-0.5">Riwayat akan muncul di sini setelah konsultasi pertama disimpan.</p>
            </div>
        @endforelse
    </div>
@endif
@endsection
