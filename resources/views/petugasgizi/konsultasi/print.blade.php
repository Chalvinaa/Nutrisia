@php
use App\Models\Menu;
use App\Services\GdpHelper;
if (isset($konsultasi) && $konsultasi) {
    $ps = $konsultasi->pasien;
    $p = ['nama'=>$ps->nama ?? '—','jk'=>$konsultasi->snapJenisKelaminLabel(),'umur'=>$konsultasi->umurSaatKonsultasi(),'bb'=>(float)$konsultasi->snapBerat(),'tb'=>(float)$konsultasi->snapTinggi(),
          'gdp'=>$konsultasi->gdp,
          'penyakit'=>$konsultasi->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$konsultasi->bmi,'status'=>$konsultasi->status_gizi,
          'kalori'=>(int)$konsultasi->kebutuhan_kalori,'tgl'=>$konsultasi->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y'),'gizi'=>$konsultasi->petugasGizi->name ?? '—'];
    $zat = ['Karbohidrat'=>$konsultasi->keb_karbohidrat.' g','Protein'=>$konsultasi->keb_protein.' g','Lemak'=>$konsultasi->keb_lemak.' g','Natrium'=>$konsultasi->keb_natrium.' mg','Serat'=>$konsultasi->keb_serat.' g'];
    $p['penyakitDesc'] = $konsultasi->penyakit->deskripsi ?? null;
    $catatan = $konsultasi->catatan ?: '—';
    $keputusan = $konsultasi->keputusan; $disesuaikan = $konsultasi->disesuaikan;
    $catatanPaket = array_filter((array)($konsultasi->catatan_waktu ?? []), fn($v)=>trim((string)$v)!=='');
    $aturan = optional($konsultasi->penyakit)->deskripsi ?: null;
} else {
    $ps = $pasien;
    $p = ['nama'=>$ps->nama,'jk'=>$ps->jenisKelaminLabel(),'umur'=>$ps->umur,'bb'=>(float)$ps->berat_badan,'tb'=>(float)$ps->tinggi_badan,
          'gdp'=>null, // halaman pratinjau (sebelum langkah 1 selesai) — GDP belum ada
          'penyakit'=>$ps->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$hitung['bmi'],'status'=>$hitung['status_gizi'],
          'kalori'=>(int)$hitung['kalori'],'tgl'=>now()->translatedFormat('d F Y'),'gizi'=>auth()->user()->name];
    $zat = ['Karbohidrat'=>$hitung['karbohidrat'].' g','Protein'=>$hitung['protein'].' g','Lemak'=>$hitung['lemak'].' g','Natrium'=>$hitung['natrium'].' mg','Serat'=>$hitung['serat'].' g'];
    $p['penyakitDesc'] = optional($ps->penyakit)->deskripsi ?? null;
    $catatan = '—';
    $keputusan = 'Sesuai rekomendasi sistem'; $disesuaikan = false;
    $catatanPaket = [];
    $aturan = optional($ps->penyakit)->deskripsi ?: null;
}
$kolMenu = ['Kalori','Karbo','Protein','Lemak','Natrium','Serat'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hasil Konsultasi — {{ $p['nama'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
  /* Dokumen resmi: teks hitam semua + tabel formal */
  #dokumen, #dokumen * { color:#000 !important; }
  #dokumen [class*="bg-"]:not(img) { background:#ffffff !important; }
  #dokumen table { border-collapse:collapse !important; width:100%; }
  #dokumen th, #dokumen td { border:1px solid #000 !important; padding:5px 8px !important; }
  #dokumen thead tr, #dokumen thead th { background:#ffffff !important; font-weight:700 !important; text-align:center !important; }
  #dokumen tbody tr { background:#ffffff !important; }
</style>
</head>
<body class="font-sans p-6" style="background:#ffffff;">
    {{-- Toolbar layar --}}
    <div class="no-print mx-auto max-w-3xl mb-4 flex items-center justify-between">
        <button type="button" onclick="if (history.length > 1) { history.back() } else { window.location = '{{ route('petugasgizi.konsultasi.hasil') }}' }" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700"><x-icon name="arrow-left" class="w-4 h-4"/> Kembali</button>
        <button onclick="window.print()" class="inline-flex items-center gap-2 rounded-full bg-accent-500 px-5 py-2.5 text-sm font-medium text-brand-950 hover:bg-accent-600"><x-icon name="print" class="w-4 h-4"/> Cetak / Simpan PDF</button>
    </div>

    {{-- Dokumen --}}
    <div id="dokumen" class="print-area mx-auto max-w-3xl bg-white p-10 shadow-sm text-ink" style="min-height:29.7cm;">
        {{-- Kop --}}
        @include('partials.kop-surat', ['kopDoc' => 'Rekomendasi Menu Diet'])
        <div class="flex items-center justify-end pb-3">
            <div class="text-right text-xs text-[#64748b]">
                <p>Tanggal: <span class="font-semibold text-ink">{{ $p['tgl'] }}</span></p>
                <p>Petugas Gizi: <span class="font-semibold text-ink">{{ $p['gizi'] }}</span></p>
            </div>
        </div>

        {{-- Identitas --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Identitas Pasien</h2>
        <div class="mt-2 grid grid-cols-2 gap-x-8 gap-y-1.5 text-sm">
            @foreach([['Nama',$p['nama']],['Jenis kelamin',$p['jk']],['Umur',$p['umur'].' tahun'],['Penyakit penyerta',$p['penyakit']],['Berat badan',$p['bb'].' kg'],['Tinggi badan',$p['tb'].' cm'],['GDP',($p['gdp'] ?? null) ? rtrim(rtrim(number_format($p['gdp'],1,'.',''),'0'),'.').' mg/dL' . (($katCetak = GdpHelper::kategori((float)$p['gdp'])) ? ' ('.$katCetak['label'].')' : '') : '-']] as [$k,$v])
                <div class="flex justify-between"><span class="text-[#64748b]">{{ $k }}</span><span class="font-semibold text-ink">{{ $v }}</span></div>
            @endforeach
        </div>

        {{-- Status gizi --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Status Gizi &amp; Kebutuhan</h2>
        <div class="mt-2 grid grid-cols-3 gap-3">
            <div class="rounded-lg border border-[#e2e8f0] p-3 text-center"><p class="text-xs text-[#64748b]">BMI</p><p class="font-display text-xl font-semibold text-brand-700">{{ $p['bmi'] }}</p><p class="text-[11px] text-[#64748b]">{{ $p['status'] }}</p></div>
            <div class="rounded-lg border border-[#e2e8f0] p-3 text-center"><p class="text-xs text-[#64748b]">Kebutuhan Kalori</p><p class="font-display text-xl font-semibold text-accent-600">{{ number_format($p['kalori']) }}</p><p class="text-[11px] text-[#64748b]">kkal/hari</p></div>
            <div class="rounded-lg border border-[#e2e8f0] p-3 text-center"><p class="text-xs text-[#64748b]">Karbo / Protein / Lemak</p><p class="font-display text-base font-semibold text-ink mt-1">{{ $zat['Karbohidrat'] }} / {{ $zat['Protein'] }} / {{ $zat['Lemak'] }}</p></div>
        </div>
        <p class="mt-2 text-xs text-[#64748b]">Natrium: <span class="font-semibold text-ink">{{ $zat['Natrium'] }}</span> · Serat: <span class="font-semibold text-ink">{{ $zat['Serat'] }}</span></p>

        {{-- Catatan diet penyakit penyerta --}}
        @if(!empty($aturan) && $p['penyakit'] !== 'Tanpa Penyerta' && $p['penyakit'] !== 'Tanpa Penyakit Penyerta')
            <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Catatan Diet Penyakit Penyerta</h2>
            <div class="mt-2 rounded-lg border border-[#e2e8f0] p-4 text-sm text-[#4b5563]">
                <p class="font-semibold text-ink mb-1">{{ $p['penyakit'] }}</p>
                <p class="leading-relaxed">{{ $aturan }}</p>
            </div>
        @endif

        {{-- Deskripsi / catatan diet penyakit penyerta --}}
        @if(!empty($p['penyakitDesc']))
        <div class="mt-5">
            <h2 class="font-display text-base font-semibold text-brand-800">Catatan Diet — {{ $p['penyakit'] }}</h2>
            <p class="mt-1 text-sm leading-relaxed" style="text-align:justify;">{{ $p['penyakitDesc'] }}</p>
        </div>
        @endif

        {{-- Rekomendasi paket menu harian --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Rekomendasi Paket Menu Harian</h2>
        @foreach($paket as $no => $pk)
            <div class="mt-3">
                <p class="font-display text-base font-semibold text-ink mb-1">Paket {{ $no }} <span class="font-normal text-[12px]">— total {{ round($pk['total']['kalori']) }} kkal/hari</span></p>
                <table class="w-full text-[12px] border-collapse">
                    <thead>
                        <tr class="text-center text-[10.5px] uppercase">
                            <th class="border border-[#e2e8f0] px-2 py-1.5">Waktu Makan</th>
                            <th class="border border-[#e2e8f0] px-2 py-1.5">Menu</th>
                            @foreach($kolMenu as $k)<th class="border border-[#e2e8f0] px-2 py-1.5 text-center">{{ $k }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pk['items'] as $wk => $it)
                            @php $m = $it['menu']; @endphp
                            <tr>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 font-medium text-ink">{{ $it['label'] }}</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-ink">{{ $m->nama }}</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->kalori }}</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->karbohidrat }}g</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->protein }}g</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->lemak }}g</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->natrium }}mg</td>
                                <td class="border border-[#e2e8f0] px-2 py-1.5 text-center text-[#64748b]">{{ (int)$m->serat }}g</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 font-semibold text-ink text-center" colspan="2">Total sehari</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['kalori']) }}</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['karbohidrat']) }}g</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['protein']) }}g</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['lemak']) }}g</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['natrium']) }}mg</td>
                            <td class="border border-[#e2e8f0] px-2 py-1.5 text-center font-semibold text-ink">{{ round($pk['total']['serat']) }}g</td>
                        </tr>
                    </tbody>
                </table>
                @php $note = trim((string)($catatanPaket[$no] ?? '')); @endphp
                @if($note !== '')
                    <div class="mt-1 rounded border border-[#e2e8f0] px-3 py-2 text-[12px]"><span class="font-semibold text-ink">Catatan penyesuaian Paket {{ $no }}:</span> <span class="text-[#4b5563]">{{ $note }}</span></div>
                @endif
            </div>
        @endforeach

        {{-- Keputusan & Catatan --}}
        <div class="mt-6">
            <h2 class="font-display text-lg font-semibold text-brand-800">Catatan Petugas Gizi</h2>
        </div>
        <div class="mt-2 rounded-lg border border-[#e2e8f0] bg-[#f8fafc] p-4 text-sm text-[#64748b] min-h-16">
            @if($catatan !== '—'){{ $catatan }}@elseif($disesuaikan)Penyesuaian Petugas Gizi tercatat pada tiap paket di atas.@else—@endif
        </div>

        {{-- TTD --}}
        <div class="mt-10 flex justify-end">
            <div class="text-center text-sm" style="min-width:240px;">
                <p>Padang, {{ $p['tgl'] }}</p>
                <p>Petugas Gizi,</p>
                <div style="height:76px;"></div>
                <p class="font-semibold"><span style="border-top:1px solid #111827; padding-top:3px; padding-left:26px; padding-right:26px;">{{ $p['gizi'] }}</span></p>
            </div>
        </div>
    </div>
    <script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 400); });</script>
</body>
</html>
