@extends('layouts.ahligizi')
@section('title', 'Hasil Rekomendasi')

@php
use App\Models\Menu;
$p = ['nama'=>$pasien->nama,'jk'=>$pasien->jenisKelaminLabel(),'umur'=>$pasien->umur,
      'bb'=>(float)$pasien->berat_badan,'tb'=>(float)$pasien->tinggi_badan,'aktivitas'=>$pasien->aktivitas,
      'penyakit'=>$pasien->penyakit->nama ?? 'Tanpa Penyerta'];
$pemeriksa = auth()->user()->name;
$tanggal = now()->translatedFormat('d M Y');
$aturan = $pasien->penyakit->deskripsi ?? $pasien->penyakit->deskripsi_singkat ?? 'Terapkan pola makan diabetes seimbang sesuai kebutuhan kalori.';
$ringkas = [
    'bmi'=>$hitung['bmi'],'status'=>$hitung['status_gizi'],'kalori'=>number_format($hitung['kalori'],0,',','.'),
    'kpl'=>$hitung['karbohidrat'].'g / '.$hitung['protein'].'g / '.$hitung['lemak'].'g',
    'ns'=>$hitung['natrium'].'mg / '.$hitung['serat'].'g',
];
$waktuMakan = [];
foreach ($rekomendasi as $slug => $hasil) {
    $label = Menu::WAKTU[$slug] ?? $slug;
    $waktuMakan[$label] = collect($hasil)->map(function($row){
        $m = $row['menu'];
        return [$m->nama, $row['yi'], (int)$m->kalori,(int)$m->karbohidrat,(int)$m->protein,(int)$m->lemak,(int)$m->natrium,(int)$m->gula,(int)$m->serat];
    })->all();
}
@endphp

@section('content')
<form action="{{ route('ahligizi.konsultasi.store') }}" method="POST">
    @csrf
    <input type="hidden" name="pasien_id" value="{{ $pasien->id }}">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-4">
        <div class="print-area">
            <p class="font-display italic text-[15px] text-accent-600">Hasil Rekomendasi Konsultasi</p>
            <h1 class="font-display text-3xl font-semibold text-ink">{{ $p['nama'] }}</h1>
            <p class="text-[12.5px] text-[#8b8578] mt-1">{{ $tanggal }} · Diperiksa oleh: <span class="font-semibold text-ink">{{ $pemeriksa }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2 no-print">
            <a href="{{ route('ahligizi.konsultasi.print', ['pasien_id' => $pasien->id]) }}" class="rounded-full bg-[#e3edf1] text-[#4a6572] px-4 py-2.5 text-sm font-medium hover:bg-[#d6e5ec] transition">Cetak</a>
            <a href="{{ route('ahligizi.konsultasi.print', ['pasien_id' => $pasien->id]) }}" class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-4 py-2.5 text-sm font-medium hover:bg-accent-200 transition">Export PDF</a>
            <x-button type="submit">Simpan Hasil</x-button>
        </div>
    </div>

    {{-- Data pasien --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach([
            ['Jenis Kelamin', $p['jk']],
            ['Umur', $p['umur'].' tahun'],
            ['Berat Badan', rtrim(rtrim(number_format($p['bb'],2,'.',''),'0'),'.').' kg'],
            ['Tinggi Badan', rtrim(rtrim(number_format($p['tb'],2,'.',''),'0'),'.').' cm'],
            ['Aktivitas', ucfirst(str_replace('_',' ', $p['aktivitas'] ?? '-'))],
        ] as [$labelData, $nilaiData])
            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] px-4 py-3">
                <p class="text-[10.5px] uppercase tracking-wide text-[#8b8578]">{{ $labelData }}</p>
                <p class="mt-0.5 text-sm font-semibold text-ink">{{ $nilaiData }}</p>
            </div>
        @endforeach
    </div>

    {{-- Aturan diet --}}
    <div class="mt-6 rounded-lg bg-[#f3ece0] border border-[#e4ddd0] p-5 mb-5">
        <h3 class="font-display text-lg font-semibold text-ink">{{ $p['penyakit'] }}</h3>
        <p class="mt-1 text-sm text-[#6b6152] leading-relaxed">{{ $aturan }}</p>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-lg bg-[#a9c4d4] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#2b3f47]/70">BMI</p>
            <p class="mt-1 font-display text-3xl font-semibold text-[#1c2b32]">{{ $ringkas['bmi'] }}</p>
            <p class="text-xs text-[#2b3f47]">{{ $ringkas['status'] }}</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Kebutuhan Kalori</p>
            <p class="mt-1 font-display text-3xl font-semibold text-ink">{{ $ringkas['kalori'] }}</p>
            <p class="text-xs text-[#8b8578]">kkal / hari</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Karbohidrat / Protein / Lemak</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['kpl'] }}</p>
        </div>
        <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-5">
            <p class="text-[11px] uppercase tracking-wide text-[#8b8578]">Natrium / Serat</p>
            <p class="mt-1 font-display text-lg font-semibold text-ink">{{ $ringkas['ns'] }}</p>
        </div>
    </div>

    {{-- Rekomendasi per waktu makan --}}
    @php $adaHasil = collect($waktuMakan)->filter(fn($m) => count($m) > 0)->isNotEmpty(); @endphp

    @unless($adaHasil)
        <div class="rounded-lg border border-[#e4d3b4] bg-[#faf5ea] p-6 text-center">
            <p class="font-display text-lg font-semibold text-ink">Belum ada rekomendasi menu</p>
            <p class="mt-1 text-sm text-[#6b6152]">
                Pasien ini belum memiliki penyakit penyerta dengan bobot kriteria, atau belum ada menu aktif
                untuk dihitung. Tetapkan penyakit penyerta pasien dan pastikan menu tersedia di Manajemen Menu.
            </p>
        </div>
    @endunless

    <div class="space-y-4">
        @foreach($waktuMakan as $waktu => $menus)
            @continue(count($menus) === 0)
            @php $top = $menus[0]; @endphp
            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] overflow-hidden">
                {{-- Header waktu makan --}}
                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-[#f3ede0]">
                    <h3 class="font-display text-lg font-semibold text-ink">{{ $waktu }}</h3>
                    <span class="text-xs text-[#8b8578]">{{ count($menus) }} rekomendasi · ranking Yi</span>
                </div>

                {{-- Rekomendasi utama (#1) --}}
                <div class="px-6 py-5 bg-[#faf6ee] border-b border-[#f3ede0]">
                    <div>
                        <p class="font-display text-lg font-semibold text-ink">{{ $top[0] }}</p>
                        <p class="text-xs font-medium text-accent-600">Rekomendasi terbaik · Yi = {{ number_format($top[1],3) }}</p>
                    </div>
                    <div class="mt-4 grid grid-cols-3 sm:grid-cols-6 gap-2">
                        @foreach([['KAL',$top[2]],['KAR',$top[3]],['PRO',$top[4]],['LEM',$top[5]],['NAT',$top[6]],['SER',$top[8]]] as [$lab,$val])
                            <div class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] px-2 py-1.5 text-center">
                                <p class="text-[10px] uppercase tracking-wide text-[#8b8578]">{{ $lab }}</p>
                                <p class="font-display text-base font-semibold text-ink">{{ $val }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Menu alternatif (#2–#5) --}}
                <div class="overflow-x-auto scroll-slim">
                    <table class="w-full text-[13px] min-w-[640px]">
                        <thead>
                            <tr class="text-left text-[11px] uppercase tracking-wide text-[#8b8578]">
                                <th class="px-4 py-2.5 font-medium">#</th>
                                <th class="px-3 py-2.5 font-medium">Menu Alternatif</th>
                                <th class="px-3 py-2.5 font-medium text-right">Kal</th>
                                <th class="px-3 py-2.5 font-medium text-right">Kar</th>
                                <th class="px-3 py-2.5 font-medium text-right">Pro</th>
                                <th class="px-3 py-2.5 font-medium text-right">Lem</th>
                                <th class="px-3 py-2.5 font-medium text-right">Nat</th>
                                <th class="px-3 py-2.5 font-medium text-right">Ser</th>
                                <th class="px-4 py-2.5 font-medium text-right">Yi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(array_slice($menus, 1) as $i => $m)
                                <tr class="border-t border-[#f3ede0]">
                                    <td class="px-4 py-2.5 font-semibold text-[#6a9fc4]">{{ $i+2 }}</td>
                                    <td class="px-3 py-2.5 font-medium text-ink">{{ $m[0] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[2] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[3] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[4] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[5] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[6] }}</td>
                                    <td class="px-3 py-2.5 text-right text-[#8b8578]">{{ $m[8] }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-ink">{{ number_format($m[1],3) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Catatan ahli gizi --}}
    <div class="mt-6 rounded-lg bg-[#fffdfa] border border-[#ece5d6] p-6 no-print">
        <h3 class="font-display text-lg font-semibold text-ink mb-1">Catatan Ahli Gizi</h3>
        <p class="text-sm text-[#8b8578] mb-3">Tambahkan saran khusus atau penyesuaian pola makan (opsional).</p>
        <textarea name="catatan" rows="3" placeholder="mis. Kurangi garam meja, perbanyak air putih, kontrol tekanan darah rutin..."
                  class="w-full rounded-[5px] border border-[#e4ddd0] bg-[#fbf9f5] px-3.5 py-3 text-sm text-ink placeholder:text-[#8b8578]/70 focus:outline-none focus:border-accent-500"></textarea>
    </div>

    {{-- Navigasi --}}
    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between no-print">
        <a href="{{ route('ahligizi.konsultasi.create', ['form' => 1, 'pasien_id' => $pasien->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke data pasien
        </a>
        <x-button type="submit" icon="save">Simpan Hasil Konsultasi</x-button>
    </div>
</form>
@endsection
