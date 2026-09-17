<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{Menu, LogAktivitas};
use Illuminate\Http\Request;
use App\Services\SpreadsheetReader;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    private function rules(): array
    {
        $gizi = ['required', 'numeric', 'gt:0'];
        return [
            'nama'        => ['required', 'string', 'max:255'],
            'kalori'      => $gizi, 'karbohidrat' => $gizi,
            'protein'     => $gizi, 'lemak'       => $gizi,
            'natrium'     => $gizi, 'gula'        => $gizi,
            'serat'       => $gizi,
        ];
    }

    /** Pesan validasi agar nilai gizi 0/kosong ditolak dengan jelas. */
    private function messages(): array
    {
        $m = ['nama.required' => 'Nama menu wajib diisi.'];
        foreach ([
            'kalori'=>'Kalori','karbohidrat'=>'Karbohidrat','protein'=>'Protein',
            'lemak'=>'Lemak','natrium'=>'Natrium','gula'=>'Gula','serat'=>'Serat',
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
        return view('operator.menu.index', [
            'kategori' => $kategori,
            'menusDb'  => Menu::withCount('hasilKonsultasi')
                                ->where('waktu_makan', $kategori)
                                ->orderBy('id')->get(),
        ]);
    }
    public function create(string $kategori)
    {
        $this->valid($kategori);
        return view('operator.menu.create', ['kategori' => $kategori, 'menu' => new Menu]);
    }
    public function store(Request $request, string $kategori)
    {
        $this->valid($kategori);
        $data = $request->validate($this->rules(), $this->messages());
        $data['waktu_makan'] = $kategori; $data['aktif'] = true;
        Menu::create($data);
        LogAktivitas::catat("Menambah menu: {$data['nama']}");
        return redirect()->route('operator.menu.index', $kategori)->with('status', 'Menu ditambahkan.');
    }
    public function edit(string $kategori, Menu $menu)
    {
        $this->valid($kategori);
        return view('operator.menu.edit', ['kategori' => $kategori, 'menu' => $menu]);
    }
    public function update(Request $request, string $kategori, Menu $menu)
    {
        $this->valid($kategori);
        $data = $request->validate($this->rules(), $this->messages());
        $data['waktu_makan'] = $kategori;
        $menu->update($data);
        LogAktivitas::catat("Mengubah menu: {$menu->nama}");
        return redirect()->route('operator.menu.index', $kategori)->with('status', 'Menu diperbarui.');
    }
    public function toggle(string $kategori, Menu $menu)
    {
        $menu->update(['aktif' => ! $menu->aktif]);
        LogAktivitas::catat(($menu->aktif ? 'Mengaktifkan' : 'Menonaktifkan')." menu: {$menu->nama}");
        return back()->with('status', 'Status menu diperbarui.');
    }

    public function destroy(string $kategori, Menu $menu)
    {
        $this->valid($kategori);

        // Menu yang sudah dipakai pada hasil konsultasi tidak boleh dihapus,
        // agar riwayat rekomendasi pasien tetap utuh. Gunakan "Nonaktifkan".
        $dipakai = $menu->hasilKonsultasi()->count();
        if ($dipakai > 0) {
            return back()->withErrors([
                'menu' => "Menu \"{$menu->nama}\" tidak dapat dihapus karena sudah dipakai pada {$dipakai} hasil konsultasi. Gunakan tombol Nonaktifkan agar tidak muncul lagi pada rekomendasi baru.",
            ]);
        }

        $nama = $menu->nama;
        $menu->delete();
        LogAktivitas::catat("Menghapus menu: {$nama}");

        return redirect()->route('operator.menu.index', $kategori)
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
        'gula'        => ['gula', 'gul', 'sugar'],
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

        $tambah = 0; $perbarui = 0; $lewat = 0; $catatan = [];

        foreach ($rows as $n => $row) {
            $barisKe = $n + 2; // +1 header, +1 basis 1
            $nama = trim((string) ($row[$peta['nama']] ?? ''));

            if ($nama === '') {
                $lewat++;
                $catatan[] = "Baris {$barisKe}: nama menu kosong.";
                continue;
            }

            $nilai = [];
            $rusak = null;
            foreach (['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'gula', 'serat'] as $kolom) {
                $asli = isset($peta[$kolom]) ? trim((string) ($row[$peta[$kolom]] ?? '')) : '';

                // Sel memang kosong / kolomnya tidak ada → anggap 0
                if ($asli === '') {
                    $nilai[$kolom] = 0;
                    continue;
                }

                // Buang satuan yang ikut tertulis: "300 g", "61mg", "1.890 kkal"
                $bersih = preg_replace('/[^0-9.,\-]/', '', $asli);

                // Angka gaya Indonesia/Eropa vs Inggris:
                //   "1.500"    → 1500   (titik = pemisah ribuan)
                //   "10,5"     → 10.5   (koma = desimal)
                //   "1.500,25" → 1500.25
                //   "1,500.25" → 1500.25
                $adaTitik = strpos($bersih, '.') !== false;
                $adaKoma  = strpos($bersih, ',') !== false;

                if ($adaTitik && $adaKoma) {
                    // Pemisah desimal = tanda yang muncul PALING AKHIR
                    if (strrpos($bersih, ',') > strrpos($bersih, '.')) {
                        $bersih = str_replace('.', '', $bersih);   // titik = ribuan
                        $bersih = str_replace(',', '.', $bersih);  // koma  = desimal
                    } else {
                        $bersih = str_replace(',', '', $bersih);   // koma = ribuan
                    }
                } elseif ($adaKoma) {
                    $bersih = str_replace(',', '.', $bersih);      // 10,5 → 10.5
                } elseif ($adaTitik) {
                    // Titik sebagai ribuan bila polanya 1.500 / 1.500.000
                    if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $bersih)) {
                        $bersih = str_replace('.', '', $bersih);
                    }
                }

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

            $ada = Menu::where('nama', $nama)->where('waktu_makan', $kategori)->first();
            if ($ada) {
                $ada->update($nilai);
                $perbarui++;
            } else {
                Menu::create($nilai + ['nama' => $nama, 'waktu_makan' => $kategori, 'aktif' => true]);
                $tambah++;
            }
        }

        $label = Menu::waktuList()[$kategori] ?? $kategori;
        LogAktivitas::catat("Import menu {$label}: {$tambah} baru, {$perbarui} diperbarui");

        $pesan = "Import {$label} selesai — {$tambah} menu baru, {$perbarui} diperbarui";
        $pesan .= $lewat ? ", {$lewat} dilewati." : '.';

        return redirect()->route('operator.menu.index', $kategori)
            ->with('status', $pesan)
            ->with('import_catatan', array_slice($catatan, 0, 8));
    }
}
