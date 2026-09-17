<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{PembagianMakan, Menu, LogAktivitas};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PembagianMakanController extends Controller
{
    /** Halaman informasi (read-only) pembagian waktu makan. */
    public function index()
    {
        return view('operator.pembagian-makan.index', [
            'rows' => PembagianMakan::withCount('menus')->orderBy('urutan')->get(),
        ]);
    }

    /** Halaman edit (CRUD). */
    public function edit()
    {
        return view('operator.pembagian-makan.edit', [
            'rows' => PembagianMakan::withCount('menus')->orderBy('urutan')->get(),
        ]);
    }

    /**
     * Simpan seluruh perubahan sekaligus: tambah baris baru, ubah, aktif/nonaktif,
     * dan hapus (baris yang dihapus dikirim lewat "deleted[]").
     */
    public function update(Request $request)
    {
        $request->validate([
            'rows'                => ['required', 'array', 'min:1'],
            'rows.*.label'        => ['required', 'string', 'max:60'],
            'rows.*.kode_prefix'  => ['required', 'string', 'max:4'],
            'rows.*.persentase'   => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'rows.*.label.required'       => 'Nama waktu makan wajib diisi.',
            'rows.*.kode_prefix.required' => 'Prefiks kode wajib diisi (mis. MP).',
            'rows.*.persentase.required'  => 'Persentase wajib diisi.',
            'rows.*.persentase.numeric'   => 'Persentase harus berupa angka.',
        ]);

        $rows    = array_values($request->input('rows', []));
        $deleted = array_filter((array) $request->input('deleted', []));

        // Pelindung hapus: waktu makan yang masih dipakai menu tidak boleh dihapus.
        foreach ($deleted as $did) {
            $pm = PembagianMakan::find($did);
            if ($pm && Menu::where('waktu_makan', $pm->waktu_makan)->exists()) {
                return back()->withInput()->withErrors([
                    'rows' => 'Waktu makan "'.$pm->label.'" tidak dapat dihapus karena masih ada menu yang memakainya. Nonaktifkan saja bila tidak dipakai lagi.',
                ]);
            }
        }

        // Total persentase waktu makan AKTIF wajib 100%.
        $totalAktif = 0.0;
        foreach ($rows as $r) {
            if (! empty($r['aktif'])) $totalAktif += (float) $r['persentase'];
        }
        if (abs($totalAktif - 100) > 0.01) {
            $t = rtrim(rtrim(number_format($totalAktif, 2), '0'), '.');
            return back()->withInput()->withErrors([
                'rows' => 'Total persentase waktu makan AKTIF harus tepat 100%. Saat ini '.$t.'%.',
            ]);
        }

        // Prefiks unik antar-baris (agar kode menu tidak bentrok).
        $prefixes = array_map(fn ($r) => strtoupper(trim($r['kode_prefix'])), $rows);
        if (count($prefixes) !== count(array_unique($prefixes))) {
            return back()->withInput()->withErrors(['rows' => 'Prefiks kode tiap waktu makan harus berbeda.']);
        }

        // Terapkan penghapusan.
        if ($deleted) PembagianMakan::whereIn('id', $deleted)->delete();

        // Tambah / ubah baris.
        foreach ($rows as $i => $r) {
            $payload = [
                'label'       => trim($r['label']),
                'kode_prefix' => strtoupper(trim($r['kode_prefix'])),
                'persentase'  => (float) $r['persentase'],
                'urutan'      => $i + 1,
                'aktif'       => ! empty($r['aktif']),
            ];

            if (! empty($r['id'])) {
                PembagianMakan::where('id', $r['id'])->update($payload);
            } else {
                // Baris baru: buat kunci waktu_makan unik dari label.
                $slug = Str::slug($payload['label']) ?: 'waktu-'.Str::random(4);
                $base = $slug; $i = 1;
                while (PembagianMakan::where('waktu_makan', $slug)->exists()) { $slug = $base.'-'.(++$i); }
                $payload['waktu_makan'] = $slug;
                PembagianMakan::create($payload);
            }
        }

        LogAktivitas::catat('Memperbarui data pembagian waktu makan');

        return redirect()->route('operator.pembagian-makan.index')
            ->with('status', 'Pembagian waktu makan berhasil disimpan.');
    }
}
