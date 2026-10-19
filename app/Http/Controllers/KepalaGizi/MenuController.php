<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{Menu, PembagianMakan};
use Illuminate\Http\Request;
use App\Services\{SpreadsheetReader, XlsxWriter};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    private function rules(): array
    {
        $gizi = ['required', 'numeric', 'gt:0'];
        return [
            'nama'        => ['required', 'string', 'max:150'],
            'kalori'      => $gizi, 'karbohidrat' => $gizi,
            'protein'     => $gizi, 'lemak'       => $gizi,
            'natrium'     => $gizi,
            'serat'       => $gizi,
        ];
    }

    /** Pesan validasi agar nilai gizi 0/kosong ditolak dengan jelas. */
    private function messages(): array
    {
        $m = ['nama.required' => 'Nama menu wajib diisi.'];
        foreach ([
            'kalori'=>'Kalori','karbohidrat'=>'Karbohidrat','protein'=>'Protein',
            'lemak'=>'Lemak','natrium'=>'Natrium','serat'=>'Serat',
        ] as $k=>$label) {
            $m["{$k}.required"] = "{$label} wajib diisi.";
            $m["{$k}.numeric"]  = "{$label} harus berupa angka.";
            $m["{$k}.gt"]       = "{$label} harus lebih dari 0 (tidak boleh kosong atau nol).";
        }
        return $m;
    }
    private function valid(string $kategori): string
    {
        abort_unless(array_key_exists($kategori, Menu::waktuList()), 404);
        return $kategori;
    }
    public function index(string $kategori)
    {
        $this->valid($kategori);
        return view('kepalagizi.menu.index', [
            'kategori' => $kategori,
            'menusDb'  => Menu::withCount('hasilKonsultasi')
                                ->where('waktu_makan', $kategori)
                                ->urutKode()->get(),
        ]);
    }
    /**
     * Unduh menu satu waktu makan (aktif dan nonaktif) sebagai berkas Excel tersendiri.
     * Setiap waktu makan menghasilkan satu berkas; kolomnya juga dapat dibaca kembali oleh fitur Import.
     */
    public function export(string $kategori, XlsxWriter $xlsx)
    {
        $this->valid($kategori);
        $label = PembagianMakan::where('waktu_makan', $kategori)->value('label') ?? (Menu::WAKTU[$kategori] ?? $kategori);

        $angka = fn ($v) => (float) $v == (int) $v ? (int) $v : (float) $v;
        $baris = []; $redup = [];
        foreach (Menu::where('waktu_makan', $kategori)->urutKode()->get() as $i => $m) {
            $baris[] = [
                $m->id_menu, $m->nama,
                $angka($m->kalori), $angka($m->karbohidrat), $angka($m->protein),
                $angka($m->lemak), $angka($m->natrium), $angka($m->serat),
                $m->aktif ? 'Aktif' : 'Nonaktif',
            ];
            $redup[$i] = ! $m->aktif;
        }

        $isi = $xlsx->buat($label,
            ['Kode', 'Nama Menu', 'Kalori (kkal)', 'Karbohidrat (g)', 'Protein (g)', 'Lemak (g)', 'Natrium (mg)', 'Serat (g)', 'Status'],
            $baris, [9, 62, 13, 16, 12, 11, 13, 10, 11], $redup);

        return response($isi, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Menu-'.Str::slug($label).'-'.now()->format('Y-m-d').'.xlsx"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    public function create(string $kategori)
    {
        $this->valid($kategori);
        return view('kepalagizi.menu.create', ['kategori' => $kategori, 'menu' => new Menu]);
    }
    public function store(Request $request, string $kategori)
    {
        $this->valid($kategori);
        $data = $request->validate($this->rules(), $this->messages());

        $data['waktu_makan'] = $kategori; $data['aktif'] = true;
        Menu::create($data);
        return redirect()->route('kepalagizi.menu.index', $kategori)
            ->with('status', 'Menu ditambahkan.');
    }
    public function edit(string $kategori, Menu $menu)
    {
        $this->valid($kategori);
        return view('kepalagizi.menu.edit', ['kategori' => $kategori, 'menu' => $menu]);
    }
    public function update(Request $request, string $kategori, Menu $menu)
    {
        $this->valid($kategori);
        $data = $request->validate($this->rules(), $this->messages());

        $data['waktu_makan'] = $kategori;
        $menu->update($data);
        return redirect()->route('kepalagizi.menu.index', $kategori)
            ->with('status', 'Menu diperbarui.');
    }
    public function toggle(string $kategori, Menu $menu)
    {
        $menu->update(['aktif' => ! $menu->aktif]);
        return back()->with('status', 'Status menu diperbarui.');
    }

    public function destroy(string $kategori, Menu $menu)
    {
        $this->valid($kategori);

        // Menu yang pernah terlibat pada konsultasi tidak boleh dihapus agar riwayat tetap utuh:
        //  - muncul pada hasil rekomendasi (tujuh teratas), atau
        //  - hanya ikut dihitung sebagai alternatif MOORA (tercatat pada detail perhitungan).
        // Menu yang belum pernah dipakai sama sekali boleh dihapus. Selain itu gunakan "Nonaktifkan".
        $pada_hasil  = $menu->hasilKonsultasi()->count();
        $pada_hitung = \App\Models\Moora::where('id_menu', $menu->getKey())->distinct()->count('id_konsultasi');
        if ($pada_hasil > 0) {
            return back()->withErrors([
                'menu' => "Menu \"{$menu->nama}\" tidak dapat dihapus karena sudah masuk rekomendasi pada {$pada_hasil} konsultasi. Gunakan tombol Nonaktifkan agar tidak muncul lagi pada rekomendasi baru.",
            ]);
        }
        if ($pada_hitung > 0) {
            return back()->withErrors([
                'menu' => "Menu \"{$menu->nama}\" tidak dapat dihapus karena ikut dihitung sebagai alternatif MOORA pada {$pada_hitung} konsultasi, dan datanya dibutuhkan agar Detail Perhitungan riwayat tetap utuh. Gunakan tombol Nonaktifkan agar tidak muncul lagi pada rekomendasi baru.",
            ]);
        }

        $nama = $menu->nama;
        $menu->delete();

        return redirect()->route('kepalagizi.menu.index', $kategori)
            ->with('status', "Menu \"{$nama}\" berhasil dihapus.");
    }

    /** Padanan nama kolom pada file agar toleran terhadap variasi penulisan. */
    private const ALIAS = [
        'nama'        => ['nama', 'namamenu', 'menu', 'namamakanan'],
        'kalori'      => ['kalori', 'kal', 'energi', 'kkal'],
        'karbohidrat' => ['karbohidrat', 'karbo', 'kar', 'kh'],
        'protein'     => ['protein', 'prot', 'pro'],
        'lemak'       => ['lemak', 'lem'],
        'natrium'     => ['natrium', 'nat', 'sodium', 'garam'],
        'serat'       => ['serat', 'ser', 'fiber'],
    ];

    public function import(Request $request, string $kategori, SpreadsheetReader $reader)
    {
        $this->valid($kategori);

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

        // Buang baris kosong
        $rows = array_values(array_filter($rows, fn ($r) => trim(implode('', $r)) !== ''));
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File kosong atau hanya berisi baris judul.']);
        }

        // Petakan judul kolom → indeks
        $header = array_shift($rows);
        $peta = [];
        foreach ($header as $i => $judul) {
            $bersih = preg_replace('/[^a-z]/', '', strtolower((string) $judul));
            foreach (self::ALIAS as $kolom => $alias) {
                if (in_array($bersih, $alias, true)) {
                    $peta[$kolom] = $i;
                    break;
                }
            }
        }
        if (! isset($peta['nama'])) {
            return back()->withErrors([
                'file' => 'Kolom "nama" tidak ditemukan. Pastikan baris pertama berisi judul kolom sesuai template.',
            ]);
        }

        $tambah = 0; $perbarui = 0; $lewat = 0; $catatan = []; $belumLengkap = 0;

        foreach ($rows as $n => $row) {
            $barisKe = $n + 2; // +1 header, +1 basis 1
            $nama = trim((string) ($row[$peta['nama']] ?? ''));

            if ($nama === '') {
                $lewat++;
                $catatan[] = "Baris {$barisKe}: nama menu kosong.";
                continue;
            }
            if (mb_strlen($nama) > 150) {
                $lewat++;
                $catatan[] = "Baris {$barisKe}: nama menu terlalu panjang (maksimal 150 karakter).";
                continue;
            }

            $nilai = [];
            $rusak = null;
            foreach (['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat'] as $kolom) {
                $asli = isset($peta[$kolom]) ? trim((string) ($row[$peta[$kolom]] ?? '')) : '';

                // Sel memang kosong / kolomnya tidak ada → anggap 0
                if ($asli === '') {
                    $nilai[$kolom] = 0;
                    continue;
                }

                // Buang satuan yang ikut tertulis: "300 g", "61mg", "1.890 kkal"
                $bersih = preg_replace('/[^0-9.,\-]/', '', $asli);

                // Pemisah desimal: HANYA salah satu, titik atau koma, tidak boleh dua-duanya
                // dalam satu nilai (mis. "1.500,25" ditolak, bukan ditebak).
                //   "10.5" / "10,5" → 10.5   (satu-satunya tanda = desimal)
                //   "1500"          → 1500   (tanpa tanda)
                $adaTitik = strpos($bersih, '.') !== false;
                $adaKoma  = strpos($bersih, ',') !== false;

                if ($adaTitik && $adaKoma) {
                    $rusak = "Baris {$barisKe}: nilai {$kolom} tidak valid (\"{$asli}\")."
                        . ' Gunakan satu jenis pemisah desimal saja (titik ATAU koma, tidak keduanya).';
                    break;
                } elseif ($adaKoma) {
                    $bersih = str_replace(',', '.', $bersih);      // 10,5 → 10.5
                }
                // titik dibiarkan apa adanya: dianggap pemisah desimal (10.5 → 10.5)

                // Ada isinya tapi bukan angka (mis. "abc") → tandai rusak
                if ($bersih === '' || ! is_numeric($bersih) || (float) $bersih < 0) {
                    $rusak = "Baris {$barisKe}: nilai {$kolom} tidak valid (\"{$asli}\").";
                    break;
                }

                $nilai[$kolom] = (float) $bersih;
            }

            if ($rusak) {
                $lewat++;
                $catatan[] = $rusak;
                continue;
            }

            // Sama seperti form manual: keenam nilai gizi wajib > 0, tidak boleh 0/kosong.
            $kosong = [];
            foreach (['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat'] as $kolom) {
                if (($nilai[$kolom] ?? 0) <= 0) {
                    $kosong[] = $kolom;
                }
            }
            if ($kosong) {
                $lewat++;
                $belumLengkap++;
                $catatan[] = "Baris {$barisKe} ({$nama}): tidak disimpan. "
                    . ucfirst(implode(', ', $kosong)) . ' bernilai 0/kosong.';
                continue;
            }

            $ada = Menu::where('nama', $nama)->where('waktu_makan', $kategori)->first();
            if ($ada) {
                $ada->update($nilai);
                $perbarui++;
            } else {
                Menu::create($nilai + ['nama' => $nama, 'waktu_makan' => $kategori, 'aktif' => true]);
                $tambah++;
            }
        }

        // Ringkasan peringatan ditaruh paling depan agar tidak terpotong oleh catatan baris
        $ringkas = [];
        if ($belumLengkap) {
            $ringkas[] = "{$belumLengkap} baris tidak disimpan karena ada nilai gizi 0/kosong.";
        }
        $catatan = array_merge($ringkas, $catatan);

        $label = Menu::waktuList()[$kategori] ?? $kategori;

        $pesan = "Import {$label} selesai — {$tambah} menu baru, {$perbarui} diperbarui";
        $pesan .= $lewat ? ", {$lewat} dilewati." : '.';

        return redirect()->route('kepalagizi.menu.index', $kategori)
            ->with('status', $pesan)
            ->with('import_catatan', array_slice($catatan, 0, 10));
    }
}
