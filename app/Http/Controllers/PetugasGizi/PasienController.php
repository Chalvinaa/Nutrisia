<?php
namespace App\Http\Controllers\PetugasGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Penyakit};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PasienController extends Controller
{
    private function rules(?string $ignoreId = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_erm' => ['required', 'digits:8', Rule::unique('pasien', 'no_erm')->ignore($ignoreId, 'no_erm')],   // tepat 8 digit angka, ditulis apa adanya (tanpa menambah nol)
            'nik' => ['required', 'digits:16', Rule::unique('pasien', 'nik')->ignore($ignoreId, 'no_erm')],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'berat_badan' => ['required', 'numeric', 'min:2', 'max:300'],
            'tinggi_badan' => ['required', 'numeric', 'min:30', 'max:250'],
            'aktivitas' => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id' => ['nullable', 'exists:penyakit_penyerta,id_penyakit'],   // isian form tetap bernama penyakit_id; nilainya kode penyakit
            'alamat' => ['nullable', 'string', 'max:150'],
            'rt' => ['nullable', 'string', 'max:3'],
            'rw' => ['nullable', 'string', 'max:3'],
            'kelurahan' => ['nullable', 'string', 'max:50'],
            'kecamatan' => ['nullable', 'string', 'max:50'],
        ];
    }

    /** Pesan validasi agar data pasien yang tidak wajar ditolak dengan jelas. */
    private function messages(): array
    {
        return [
            'nama.required'          => 'Nama pasien wajib diisi.',
            'no_erm.required'        => 'No. RME wajib diisi.',
            'no_erm.digits'          => 'No. RME harus tepat 8 digit angka (kurang atau lebih dari 8 ditolak; nol di depan dipertahankan).',
            'no_erm.unique'          => 'No. RME ini sudah terdaftar pada pasien lain.',
            'nik.required'           => 'NIK wajib diisi.',
            'nik.digits'             => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique'             => 'NIK ini sudah terdaftar pada pasien lain.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in'       => 'Jenis kelamin tidak valid.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date'     => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'berat_badan.required'   => 'Berat badan wajib diisi.',
            'berat_badan.numeric'    => 'Berat badan harus berupa angka.',
            'berat_badan.min'        => 'Berat badan tidak wajar (minimal 2 kg).',
            'berat_badan.max'        => 'Berat badan tidak wajar (maksimal 300 kg).',
            'tinggi_badan.required'  => 'Tinggi badan wajib diisi.',
            'tinggi_badan.numeric'   => 'Tinggi badan harus berupa angka.',
            'tinggi_badan.min'       => 'Tinggi badan tidak wajar (minimal 30 cm).',
            'tinggi_badan.max'       => 'Tinggi badan tidak wajar (maksimal 250 cm).',
            'aktivitas.required'     => 'Tingkat aktivitas wajib dipilih.',
            'aktivitas.in'           => 'Tingkat aktivitas tidak valid.',
        ];
    }
    /** Padanan nama kolom pada file agar toleran terhadap variasi penulisan. */
    private const ALIAS_IMPORT = [
        'nama'         => ['nama', 'namapasien', 'namalengkap'],
        'noerm'        => ['norme', 'nomorrme', 'noerm', 'nomorerm', 'norm', 'nomorrm', 'norekammedis', 'nomorrekammedis', 'nrm'],
        'nik'          => ['nik'],
        'jeniskelamin' => ['jeniskelamin', 'jk', 'gender'],
        'tanggallahir' => ['tanggallahir', 'tgllahir', 'lahir'],
        'beratbadan'   => ['beratbadan', 'bb', 'berat'],
        'tinggibadan'  => ['tinggibadan', 'tb', 'tinggi'],
        'aktivitas'    => ['aktivitas', 'aktivitasfisik'],
        'penyakit'     => ['penyakit', 'penyakitpenyerta', 'komorbid'],
        'alamat'       => ['alamat'],
        'rtrw'         => ['rtrw'],
        'rt'           => ['rt'],
        'rw'           => ['rw'],
        'kelurahan'    => ['kelurahan', 'desa'],
        'kecamatan'    => ['kecamatan'],
    ];

    private const AKTIVITAS_VALID = ['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'];

    public function import(Request $request, \App\Services\SpreadsheetReader $reader)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file yang akan diunggah.',
            'file.mimes'    => 'Format harus .xlsx atau .csv.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $berkas = $request->file('file');

        try {
            $rows = $reader->baca($berkas->getRealPath(), $berkas->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $rows = array_values(array_filter($rows, fn ($r) => trim(implode('', $r)) !== ''));
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File kosong atau hanya berisi baris judul.']);
        }

        // Petakan judul kolom → indeks
        $header = array_shift($rows);
        $peta = [];
        foreach ($header as $i => $judul) {
            $bersih = preg_replace('/[^a-z]/', '', strtolower((string) $judul));
            foreach (self::ALIAS_IMPORT as $kolom => $alias) {
                foreach ($alias as $al) {
                    if ($bersih !== '' && str_contains($bersih, $al)) {
                        $peta[$kolom] = $i;
                        break 2;
                    }
                }
            }
        }
        foreach (['nama', 'noerm', 'nik', 'jeniskelamin', 'tanggallahir', 'beratbadan', 'tinggibadan'] as $wajib) {
            if (! isset($peta[$wajib])) {
                return back()->withErrors([
                    'file' => "Kolom \"".($wajib === 'noerm' ? 'no rme' : $wajib)."\" tidak ditemukan. Pastikan baris pertama berisi judul kolom sesuai template.",
                ]);
            }
        }

        // Cache nama penyakit aktif untuk pencocokan (case-insensitive)
        $penyakitByNama = Penyakit::pluck('id_penyakit', 'nama')
            ->mapWithKeys(fn ($kode, $nama) => [mb_strtolower(trim($nama)) => $kode]);

        $tambah = 0; $perbarui = 0; $lewat = 0; $catatan = [];

        foreach ($rows as $n => $row) {
            $barisKe = $n + 2;
            $ambil = fn ($kolom) => trim((string) ($row[$peta[$kolom] ?? -1] ?? ''));

            $nama = $ambil('nama');
            $noErm = preg_replace('/\.0+$/', '', $ambil('noerm'));   // sel angka Excel (84731.0) -> 84731; nol di depan tidak ditambah maupun dibuang
            $nik  = preg_replace('/\D/', '', $ambil('nik'));
            $jk   = $this->normalisasiJenisKelamin($ambil('jeniskelamin'));
            $tgl  = $this->normalisasiTanggal($ambil('tanggallahir'));
            $bb   = $ambil('beratbadan');
            $tb   = $ambil('tinggibadan');
            // Kolom "Aktivitas" biasanya tidak ada di rekam medis Puskesmas —
            // default ke 'ringan' (paling netral), nanti dikoreksi petugas gizi
            // saat pasien benar-benar menjalani konsultasi.
            $akt  = $this->normalisasiAktivitas($ambil('aktivitas')) ?? 'ringan';

            $validator = \Illuminate\Support\Facades\Validator::make([
                'nama' => $nama, 'no_erm' => $noErm, 'nik' => $nik, 'jenis_kelamin' => $jk, 'tanggal_lahir' => $tgl,
                'berat_badan' => $bb, 'tinggi_badan' => $tb, 'aktivitas' => $akt,
            ], [
                'nama' => ['required', 'string', 'max:100'],
                'no_erm' => ['required', 'digits:8'],
                'nik' => ['required', 'digits:16'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'tanggal_lahir' => ['required', 'date', 'before:today'],
                'berat_badan' => ['required', 'numeric', 'min:2', 'max:300'],
                'tinggi_badan' => ['required', 'numeric', 'min:30', 'max:250'],
                'aktivitas' => ['required', 'in:' . implode(',', self::AKTIVITAS_VALID)],
            ]);

            if ($validator->fails()) {
                $lewat++;
                $catatan[] = "Baris {$barisKe}: " . $validator->errors()->first();
                continue;
            }

            // Panjang kolom alamat: tolak baris yang tidak muat pada ukuran kolom (bukan dipotong diam-diam)
            foreach ([['alamat', $ambil('alamat'), 150], ['kelurahan', $ambil('kelurahan'), 50], ['kecamatan', $ambil('kecamatan'), 50]] as [$nmKolom, $nilaiKolom, $maksKolom]) {
                if (mb_strlen($nilaiKolom) > $maksKolom) {
                    $lewat++;
                    $catatan[] = "Baris {$barisKe}: {$nmKolom} terlalu panjang (maksimal {$maksKolom} karakter).";
                    continue 2;
                }
            }

            // NIK harus unik: tolak bila sudah dimiliki pasien lain (No. RME berbeda)
            $bentrok = Pasien::where('nik', $nik)->where('no_erm', '!=', $noErm)->first();
            if ($bentrok) {
                $lewat++;
                $catatan[] = "Baris {$barisKe}: NIK sudah terdaftar pada pasien dengan No. RME {$bentrok->no_erm}.";
                continue;
            }

            $penyNm = $ambil('penyakit');
            $penyakitId = $penyNm !== '' ? ($penyakitByNama[mb_strtolower($penyNm)] ?? null) : null;

            // Kolom RT & RW bisa datang terpisah, atau gabung satu kolom
            // seperti "005/001" (format data Puskesmas) — tangani keduanya.
            if (isset($peta['rtrw'])) {
                $bagian = preg_split('/[^0-9]+/', $ambil('rtrw'), 2, PREG_SPLIT_NO_EMPTY) ?: [];
                $rt = $bagian[0] ?? null;
                $rw = $bagian[1] ?? null;
            } else {
                $rt = $ambil('rt') ?: null;
                $rw = $ambil('rw') ?: null;
            }

            $pasien = Pasien::updateOrCreate(
                ['no_erm' => $noErm],
                [
                    'nama' => $nama,
                    'nik' => $nik,
                    'jenis_kelamin' => $jk,
                    'tanggal_lahir' => $tgl,
                    'berat_badan' => $bb,
                    'tinggi_badan' => $tb,
                    'aktivitas' => $akt,
                    'id_penyakit' => $penyakitId,
                    'alamat' => $ambil('alamat') ?: null,
                    'rt' => $rt,
                    'rw' => $rw,
                    'kelurahan' => $ambil('kelurahan') ?: null,
                    'kecamatan' => $ambil('kecamatan') ?: null,
                ]
            );

            $pasien->wasRecentlyCreated ? $tambah++ : $perbarui++;
        }


        $pesan = "Import pasien selesai — {$tambah} pasien baru, {$perbarui} diperbarui";
        $pesan .= $lewat ? ", {$lewat} dilewati." : '.';

        return redirect()->route('petugasgizi.pasien.index')
            ->with('status', $pesan)
            ->with('import_catatan', array_slice($catatan, 0, 8));
    }

    private function normalisasiJenisKelamin(string $v): ?string
    {
        $v = mb_strtolower(trim($v));
        return match (true) {
            in_array($v, ['l', 'laki-laki', 'laki laki', 'pria', 'male']) => 'L',
            in_array($v, ['p', 'perempuan', 'wanita', 'female']) => 'P',
            default => null,
        };
    }

    private function normalisasiAktivitas(string $v): ?string
    {
        $v = str_replace(' ', '_', mb_strtolower(trim($v)));
        return in_array($v, self::AKTIVITAS_VALID, true) ? $v : null;
    }

    private function normalisasiTanggal(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') return null;
        // Serial tanggal Excel (angka hari sejak 1899-12-30) bila sel numerik ikut terbaca
        if (is_numeric($v)) {
            try {
                return \Carbon\Carbon::createFromDate(1899, 12, 30)->addDays((int) $v)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        // Toleran terhadap kolom gabungan seperti "PADANG, 1959-08-02" (format
        // "Tempat & Tgl. Lahir" dari data Puskesmas) — ambil pola YYYY-MM-DD
        // di mana pun posisinya, abaikan teks lain di sekitarnya.
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $v, $m)) {
            $v = $m[1];
        }
        try {
            return \Carbon\Carbon::parse($v)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function index(Request $request)
    {
        return view('petugasgizi.pasien.index', [
            'pasienDb' => Pasien::with('penyakit')
                ->when($request->q, fn ($q, $s) => $q->where('nama', 'like', "%$s%"))
                ->when($request->penyakit_id, fn ($q, $kode) => $q->where('id_penyakit', $kode))
                ->orderBy('nama')->get(),
            'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function create()
    {
        return view('petugasgizi.pasien.create', [
            'pasien' => new Pasien, 'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());
        $data['nik'] = preg_replace('/\D/', '', $data['nik']);
        $data['id_penyakit'] = $data['penyakit_id'] ?? null;
        unset($data['penyakit_id']);
        $p = Pasien::create($data);
        return redirect()->route('petugasgizi.pasien.index')->with('status', 'Pasien ditambahkan.');
    }
    public function show(Pasien $pasien)
    {
        $pasien->load(['penyakit', 'konsultasi.penyakit']);

        // Riwayat konsultasi, terbaru dulu — dipakai untuk daftar riwayat & kartu status gizi.
        $riwayat = $pasien->konsultasi->sortByDesc('created_at')->map(fn ($k) => [
            'id'       => $k->getKey(),
            'tgl'      => $k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            'tglShort' => $k->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/y'),
            'peny'     => $k->penyakit->nama ?? '—',
            'kalori'   => (int) $k->kebutuhan_kalori,
            'bmi'      => round((float) $k->bmi, 1),
            'status'   => $k->status_gizi,
        ])->values();

        // Urutan terlama -> terbaru, dipakai untuk grafik pergerakan BMI & kalori.
        $trend = $riwayat->reverse()->values()->all();

        // Riwayat penyakit penyerta yang pernah dialami (unik) + jumlah & terakhir.
        $riwayatPenyakit = $pasien->konsultasi
            ->filter(fn ($k) => $k->penyakit)
            ->groupBy(fn ($k) => $k->penyakit->nama)
            ->map(fn ($grup, $nama) => [
                'nama'     => $nama,
                'jumlah'   => $grup->count(),
                'terakhir' => $grup->max('created_at')->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ])->sortByDesc('terakhir')->values()->all();

        return view('petugasgizi.pasien.show', [
            'pasienDb'        => $pasien,
            'riwayat'         => $riwayat->all(),
            'trend'           => $trend,
            'riwayatPenyakit' => $riwayatPenyakit,
        ]);
    }

    public function edit(Pasien $pasien)
    {
        return view('petugasgizi.pasien.edit', [
            'pasien' => $pasien, 'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function update(Request $request, Pasien $pasien)
    {
        $data = $request->validate($this->rules($pasien->getKey()), $this->messages());
        $data['nik'] = preg_replace('/\D/', '', $data['nik']);
        $data['id_penyakit'] = $data['penyakit_id'] ?? null;
        unset($data['penyakit_id']);
        $pasien->update($data);
        return redirect()->route('petugasgizi.pasien.index')->with('status', 'Data pasien diperbarui.');
    }
}
