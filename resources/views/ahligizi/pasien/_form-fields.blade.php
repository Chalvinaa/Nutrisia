@php
$p = $p ?? [];
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500';
$jkNow = $p['jk'] ?? null;
$aktNow = strtolower($p['aktivitas'] ?? '');
$penyNow = isset($p['penyakit']) ? (is_array($p['penyakit']) ? ($p['penyakit'][0] ?? '') : $p['penyakit']) : '';
@endphp

<div>
    <label class="{{ $lbl }}">Nama Lengkap</label>
    <input type="text" name="nama" value="{{ $p['nama'] ?? '' }}" placeholder="Nama pasien" class="{{ $inp }}" required />
</div>

<div class="grid gap-x-5 gap-y-6 sm:grid-cols-2">
    <div>
        <label class="{{ $lbl }}">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="{{ $inp }}" required>
            <option value="L" @selected($jkNow==='L' || $jkNow==='Laki-laki')>Laki-laki</option>
            <option value="P" @selected($jkNow==='P' || $jkNow==='Perempuan')>Perempuan</option>
        </select>
    </div>
    <div>
        <label class="{{ $lbl }}">Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir" value="{{ $p['tgl_lahir'] ?? '' }}" max="{{ date('Y-m-d') }}" class="{{ $inp }}" required />
        @if(!empty($p['umur']))<p class="mt-1 text-xs text-[#64748b]">Umur saat ini: {{ $p['umur'] }} tahun (otomatis)</p>@endif
    </div>
</div>

<div class="grid gap-x-5 gap-y-6 sm:grid-cols-2">
    <div>
        <label class="{{ $lbl }}">Berat Badan (kg)</label>
        <input type="number" step="any" min="0" name="berat_badan" value="{{ $p['bb'] ?? '' }}" placeholder="mis. 68" class="{{ $inp }}" required />
    </div>
    <div>
        <label class="{{ $lbl }}">Tinggi Badan (cm)</label>
        <input type="number" step="any" min="0" name="tinggi_badan" value="{{ $p['tb'] ?? '' }}" placeholder="mis. 168" class="{{ $inp }}" required />
    </div>
</div>

<div>
    <label class="{{ $lbl }}">Tingkat Aktivitas Fisik</label>
    <select name="aktivitas" class="{{ $inp }}" required>
        @foreach(['istirahat'=>'Istirahat (+10%)','ringan'=>'Ringan (+20%)','sedang'=>'Sedang (+30%)','berat'=>'Berat (+40%)','sangat_berat'=>'Sangat berat (+50%)'] as $val=>$txt)
            <option value="{{ $val }}" @selected($aktNow===$val)>{{ $txt }}</option>
        @endforeach
    </select>
</div>

<div>
    <label class="{{ $lbl }}">Penyakit Penyerta</label>
    <select name="penyakit_id" class="{{ $inp }}">
        <option value="">Pilih penyakit penyerta</option>
        @foreach(($daftarPenyakit ?? collect()) as $peny)
            <option value="{{ $peny->id }}" @selected((string)($p['penyakit_id'] ?? '') === (string)$peny->id)>{{ $peny->nama }}</option>
        @endforeach
    </select>
    <p class="mt-1.5 text-xs text-[#64748b]">Menentukan bobot kriteria MOORA.</p>
</div>
