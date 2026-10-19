@php
$p = $p ?? [];
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500';
$card = 'rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6';
$jkNow = $p['jk'] ?? null;
$aktNow = strtolower($p['aktivitas'] ?? '');
$penyNow = isset($p['penyakit']) ? (is_array($p['penyakit']) ? ($p['penyakit'][0] ?? '') : $p['penyakit']) : '';
@endphp

<div class="grid gap-5 lg:grid-cols-2 items-start">
    {{-- KIRI: Data diri & alamat --}}
    <div class="{{ $card }}">
        <h3 class="font-display text-base font-semibold text-ink -mb-1">Data Diri & Alamat</h3>

        <div>
            <label class="{{ $lbl }}">Nama Lengkap</label>
            <input type="text" name="nama" value="{{ $p['nama'] ?? '' }}" placeholder="Nama pasien" class="{{ $inp }}" required />
        </div>

        <div>
            <label class="{{ $lbl }}">No. RME (Nomor Rekam Medis Elektronik)</label>
            <input type="text" inputmode="numeric" minlength="8" maxlength="8" pattern="[0-9]{8}" title="Tepat 8 digit angka" name="no_erm" value="{{ $p['no_erm'] ?? '' }}" placeholder="Nomor RME pasien" class="{{ $inp }}" required />
            @if(!empty($p['erm_sementara']))
                <p class="mt-1.5 text-xs text-[#9a5b5b]">No. RME belum diisi (sementara {{ $p['erm_sementara'] }}). Isi dengan No. RME asli.</p>
            @else
                <p class="mt-1.5 text-xs text-[#64748b]">Unik untuk setiap pasien; tepat 8 digit angka (ditulis apa adanya, mis. 00084731).</p>
            @endif
        </div>

        <div>
            <label class="{{ $lbl }}">NIK</label>
            <input type="text" inputmode="numeric" maxlength="16" pattern="\d{16}" name="nik" value="{{ $p['nik'] ?? '' }}" placeholder="16 digit sesuai KTP/KK" class="{{ $inp }}" required />
        </div>

        <div>
            <label class="{{ $lbl }}">Alamat</label>
            <input type="text" name="alamat" value="{{ $p['alamat'] ?? '' }}" placeholder="Nama jalan, nomor rumah" class="{{ $inp }}" />
        </div>

        <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2">
            <div>
                <label class="{{ $lbl }}">RT</label>
                <input type="text" inputmode="numeric" maxlength="3" name="rt" value="{{ $p['rt'] ?? '' }}" placeholder="001" class="{{ $inp }}" />
            </div>
            <div>
                <label class="{{ $lbl }}">RW</label>
                <input type="text" inputmode="numeric" maxlength="3" name="rw" value="{{ $p['rw'] ?? '' }}" placeholder="002" class="{{ $inp }}" />
            </div>
        </div>

        <div>
            <label class="{{ $lbl }}">Kelurahan</label>
            <input type="text" name="kelurahan" value="{{ $p['kelurahan'] ?? '' }}" placeholder="Kelurahan" class="{{ $inp }}" />
        </div>

        <div>
            <label class="{{ $lbl }}">Kecamatan</label>
            <input type="text" name="kecamatan" value="{{ $p['kecamatan'] ?? '' }}" placeholder="Kecamatan" class="{{ $inp }}" />
        </div>
    </div>

    {{-- KANAN: Data fisik & kesehatan --}}
    <div class="{{ $card }}">
        <h3 class="font-display text-base font-semibold text-ink -mb-1">Data Fisik & Kesehatan</h3>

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
                    <option value="{{ $peny->getKey() }}" @selected((string)($p['penyakit_id'] ?? '') === (string)$peny->getKey())>{{ $peny->nama }}</option>
                @endforeach
            </select>
            <p class="mt-1.5 text-xs text-[#64748b]">Menentukan bobot kriteria MOORA.</p>
        </div>
    </div>
</div>
