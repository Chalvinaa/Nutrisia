<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{Penyakit};
use Illuminate\Http\Request;

class PenyakitController extends Controller
{
    private array $rules = [
        'nama' => ['required', 'string', 'max:60'],
        'deskripsi' => ['nullable', 'string'],
    ];
    public function index()
    {
        return view('kepalagizi.penyakit.index', [
            'penyakitDb' => Penyakit::withCount(['pasien', 'konsultasi'])->orderBy('nama')->get(),
        ]);
    }
    public function create()
    {
        return view('kepalagizi.penyakit.create', ['penyakit' => new Penyakit]);
    }
    public function store(Request $request)
    {
        $data = $request->validate($this->rules); $data['aktif'] = true;
        $p = Penyakit::create($data);
        return redirect()->route('kepalagizi.bobot.edit', $p)->with('status', 'Penyakit dibuat. Tetapkan bobotnya.');
    }
    public function show(Penyakit $penyakit)
    {
        return view('kepalagizi.penyakit.show', ['penyakit' => $penyakit->load('kriteria')]);
    }
    public function edit(Penyakit $penyakit)
    {
        return view('kepalagizi.penyakit.edit', ['penyakit' => $penyakit]);
    }
    public function update(Request $request, Penyakit $penyakit)
    {
        $d = $request->validate($this->rules); $penyakit->update($d);
        return redirect()->route('kepalagizi.penyakit.index')->with('status', 'Penyakit diperbarui.');
    }
    public function destroy(Penyakit $penyakit)
    {
        // Penyakit yang sudah dipakai pasien / riwayat konsultasi tidak boleh
        // dihapus agar data historis tetap utuh. Gunakan Nonaktifkan.
        $jmlPasien     = $penyakit->pasien()->count();
        $jmlKonsultasi = $penyakit->konsultasi()->count();

        if ($jmlPasien > 0 || $jmlKonsultasi > 0) {
            $rincian = [];
            if ($jmlPasien)     { $rincian[] = "{$jmlPasien} pasien"; }
            if ($jmlKonsultasi) { $rincian[] = "{$jmlKonsultasi} riwayat konsultasi"; }

            return back()->withErrors([
                'penyakit' => "Penyakit {$penyakit->nama} tidak dapat dihapus karena sudah dipakai pada ".
                              implode(' dan ', $rincian).
                              ". Gunakan tombol Nonaktifkan agar tidak dipilih lagi pada data baru.",
            ]);
        }

        $nama = $penyakit->nama;
        $penyakit->delete();   // bobot kriteria ikut terhapus (cascade)

        return redirect()->route('kepalagizi.penyakit.index')
            ->with('status', "Penyakit {$nama} berhasil dihapus.");
    }

    public function toggle(Penyakit $penyakit)
    {
        $penyakit->update(['aktif' => ! $penyakit->aktif]);
        return back()->with('status', 'Status penyakit diperbarui.');
    }
}
