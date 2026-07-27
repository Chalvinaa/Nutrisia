<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hasil Konsultasi — {{ $p['nama'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
use App\Models\Menu;
if (isset($konsultasi) && $konsultasi) {
    $ps = $konsultasi->pasien;
    $p = ['nama'=>$ps->nama ?? '—','jk'=>$konsultasi->snapJenisKelaminLabel(),'umur'=>$konsultasi->snapUmur(),'bb'=>(float)$konsultasi->snapBerat(),'tb'=>(float)$konsultasi->snapTinggi(),
          'penyakit'=>$konsultasi->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$konsultasi->bmi,'status'=>$konsultasi->status_gizi,
          'kalori'=>(int)$konsultasi->kebutuhan_kalori,'tgl'=>$konsultasi->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y'),'gizi'=>$konsultasi->ahliGizi->name ?? '—'];
    $zat = ['Karbohidrat'=>$konsultasi->keb_karbohidrat.' g','Protein'=>$konsultasi->keb_protein.' g','Lemak'=>$konsultasi->keb_lemak.' g','Natrium'=>$konsultasi->keb_natrium.' mg','Serat'=>$konsultasi->keb_serat.' g'];
    $catatan = $konsultasi->catatan ?: '—';
    $rek = $rekomendasi;
    $getMenu = fn($row)=>[$row->menu->nama ?? '—',$row->yi_score,(int)optional($row->menu)->kalori,(int)optional($row->menu)->karbohidrat,(int)optional($row->menu)->protein,(int)optional($row->menu)->lemak,(int)optional($row->menu)->natrium,(int)optional($row->menu)->serat];
} else {
    $ps = $pasien;
    $p = ['nama'=>$ps->nama,'jk'=>$ps->jenisKelaminLabel(),'umur'=>$ps->umur,'bb'=>(float)$ps->berat_badan,'tb'=>(float)$ps->tinggi_badan,
          'penyakit'=>$ps->penyakit->nama ?? 'Tanpa Penyerta','bmi'=>$hitung['bmi'],'status'=>$hitung['status_gizi'],
          'kalori'=>(int)$hitung['kalori'],'tgl'=>now()->translatedFormat('d F Y'),'gizi'=>auth()->user()->name];
    $zat = ['Karbohidrat'=>$hitung['karbohidrat'].' g','Protein'=>$hitung['protein'].' g','Lemak'=>$hitung['lemak'].' g','Natrium'=>$hitung['natrium'].' mg','Serat'=>$hitung['serat'].' g'];
    $catatan = '—';
    $rek = collect($rekomendasi);
    $getMenu = fn($row)=>[$row['menu']->nama,$row['yi'],(int)$row['menu']->kalori,(int)$row['menu']->karbohidrat,(int)$row['menu']->protein,(int)$row['menu']->lemak,(int)$row['menu']->natrium,(int)$row['menu']->serat];
}
$menuAll = [];
foreach ($rek as $slug => $items) {
    $label = Menu::WAKTU[$slug] ?? $slug;
    $menuAll[$label] = collect($items)->map($getMenu)->all();
}
@endphp
<body class="font-sans p-6" style="background:#efe9de;">
    {{-- Toolbar layar --}}
    <div class="no-print mx-auto max-w-3xl mb-4 flex items-center justify-between">
        <button type="button" onclick="if (history.length > 1) { history.back() } else { window.location = '{{ route('ahligizi.konsultasi.hasil') }}' }" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#8b8578] hover:text-brand-700"><x-icon name="arrow-left" class="w-4 h-4"/> Kembali</button>
        <button onclick="window.print()" class="inline-flex items-center gap-2 rounded-full bg-accent-500 px-5 py-2.5 text-sm font-medium text-brand-950 hover:bg-accent-600"><x-icon name="print" class="w-4 h-4"/> Cetak / Simpan PDF</button>
    </div>

    {{-- Dokumen --}}
    <div class="print-area mx-auto max-w-3xl bg-white p-10 shadow-sm text-ink" style="min-height:29.7cm;">
        {{-- Kop --}}
        <div class="flex items-center justify-between border-b-2 pb-4" style="border-color:#233842;">
            <div>
                <p class="font-display text-xl font-semibold text-brand-900 leading-tight">SPK Rekomendasi Menu Diet Diabetes</p>
                <p class="text-xs text-[#8b8578]">Hasil Konsultasi Gizi — Metode MOORA</p>
            </div>
            <div class="text-right text-xs text-[#8b8578]">
                <p>Tanggal: <span class="font-semibold text-ink">{{ $p['tgl'] }}</span></p>
                <p>Ahli Gizi: <span class="font-semibold text-ink">{{ $p['gizi'] }}</span></p>
            </div>
        </div>

        {{-- Identitas --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Identitas Pasien</h2>
        <div class="mt-2 grid grid-cols-2 gap-x-8 gap-y-1.5 text-sm">
            @foreach([['Nama',$p['nama']],['Jenis kelamin',$p['jk']],['Umur',$p['umur'].' tahun'],['Penyakit penyerta',$p['penyakit']],['Berat badan',$p['bb'].' kg'],['Tinggi badan',$p['tb'].' cm']] as [$k,$v])
                <div class="flex justify-between border-b border-[#f0ece0] pb-1"><span class="text-[#8b8578]">{{ $k }}</span><span class="font-semibold text-ink">{{ $v }}</span></div>
            @endforeach
        </div>

        {{-- Status gizi --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Status Gizi &amp; Kebutuhan</h2>
        <div class="mt-2 grid grid-cols-3 gap-3">
            <div class="rounded-lg border border-[#e4ddd0] p-3 text-center"><p class="text-xs text-[#8b8578]">BMI</p><p class="font-display text-xl font-semibold text-brand-700">{{ $p['bmi'] }}</p><p class="text-[11px] text-[#8b8578]">{{ $p['status'] }}</p></div>
            <div class="rounded-lg border border-[#e4ddd0] p-3 text-center"><p class="text-xs text-[#8b8578]">Kebutuhan Kalori</p><p class="font-display text-xl font-semibold text-accent-600">{{ number_format($p['kalori']) }}</p><p class="text-[11px] text-[#8b8578]">kkal/hari</p></div>
            <div class="rounded-lg border border-[#e4ddd0] p-3 text-center"><p class="text-xs text-[#8b8578]">Karbo / Protein / Lemak</p><p class="font-display text-base font-semibold text-ink mt-1">{{ $zat['Karbohidrat'] }} / {{ $zat['Protein'] }} / {{ $zat['Lemak'] }}</p></div>
        </div>
        <p class="mt-2 text-xs text-[#8b8578]">Natrium: <span class="font-semibold text-ink">{{ $zat['Natrium'] }}</span> · Serat: <span class="font-semibold text-ink">{{ $zat['Serat'] }}</span></p>

        {{-- Top 5 rekomendasi menu per waktu makan --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Rekomendasi Menu — Top 5 per Waktu Makan</h2>
        @foreach($menuAll as $waktu => $menus)
            @php $top5 = array_slice($menus, 0, 5); @endphp
            <div class="mt-3">
                <p class="font-display text-base font-semibold text-ink mb-1">{{ $waktu }} <span class="text-xs font-normal text-[#8b8578]">— 5 menu teratas</span></p>
                <table class="w-full text-[12px] border-collapse">
                    <thead>
                        <tr class="text-left text-[10.5px] uppercase" style="background:#f3ece0; color:#6b6152;">
                            <th class="border border-[#e4ddd0] px-2 py-1.5">Rank</th>
                            <th class="border border-[#e4ddd0] px-2 py-1.5">Menu</th>
                            @foreach($kolMenu as $k)<th class="border border-[#e4ddd0] px-2 py-1.5 text-right">{{ $k }}</th>@endforeach
                            <th class="border border-[#e4ddd0] px-2 py-1.5 text-right">Yi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($top5 as $i => $m)
                            <tr @if($i===0) style="background:#faf6ee;" @endif>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 font-semibold {{ $i===0 ? 'text-accent-700' : 'text-[#6a9fc4]' }}">{{ $i+1 }}@if($i===0) ★ @endif</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 {{ $i===0 ? 'font-semibold text-ink' : 'text-ink' }}">{{ $m[0] }}</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[2] }}</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[3] }}g</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[4] }}g</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[5] }}g</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[6] }}mg</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right text-[#6b6152]">{{ $m[7] }}g</td>
                                <td class="border border-[#e4ddd0] px-2 py-1.5 text-right font-semibold text-ink">{{ number_format($m[1],3) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        <p class="mt-1 text-[10px] text-[#8b8578]">★ = menu terpilih (peringkat teratas). Menampilkan 5 menu teratas hasil pemeringkatan MOORA per waktu makan. Satuan: Kalori (kkal), Natrium (mg), lainnya (g).</p>

        {{-- Catatan --}}
        <h2 class="mt-6 font-display text-lg font-semibold text-brand-800">Catatan Ahli Gizi</h2>
        <div class="mt-2 rounded-lg border border-[#e4ddd0] bg-[#fbf9f5] p-4 text-sm text-[#6b6152] min-h-20">{{ $catatan }}</div>

        {{-- TTD --}}
        <div class="mt-10 flex justify-end">
            <div class="text-center text-sm">
                <p class="text-[#8b8578]">Padang, {{ $p['tgl'] }}</p>
                <div class="h-16"></div>
                <p class="font-semibold text-ink border-t border-[#c9beac] pt-1">{{ $p['gizi'] }}</p>
                <p class="text-xs text-[#8b8578]">Ahli Gizi</p>
            </div>
        </div>
    </div>
    <script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 400); });</script>
</body>
</html>
