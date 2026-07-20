<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{Penyakit, LogAktivitas};
use Illuminate\Http\Request;

class PenyakitController extends Controller
{
    private array $rules = [
        'nama' => ['required', 'string', 'max:255'],
        'deskripsi_singkat' => ['nullable', 'string', 'max:255'],
        'deskripsi' => ['nullable', 'string'],
    ];
    public function index()
    {
        return view('operator.penyakit.index', [
            'penyakitDb' => Penyakit::withCount(['pasien', 'konsultasi'])->orderBy('nama')->get(),
        ]);
    }
    public function create()
    {
        return view('operator.penyakit.create', ['penyakit' => new Penyakit]);
    }
    public function store(Request $request)
    {
        $data = $request->validate($this->rules); $data['aktif'] = true; $data['deskripsi_singkat'] = $data['deskripsi_singkat'] ?? \Illuminate\Support\Str::limit($data['deskripsi'] ?? '', 60);
        $p = Penyakit::create($data);
        LogAktivitas::catat("Menambah penyakit: {$p->nama}");
        return redirect()->route('operator.bobot.edit', $p)->with('status', 'Penyakit dibuat. Tetapkan bobotnya.');
    }
    public function show(Penyakit $penyakit)
    {
        return view('operator.penyakit.show', ['penyakit' => $penyakit->load('kriteria')]);
    }
    public function edit(Penyakit $penyakit)
    {
        return view('operator.penyakit.edit', ['penyakit' => $penyakit]);
    }
    public function update(Request $request, Penyakit $penyakit)
    {
        $d = $request->validate($this->rules); $d['deskripsi_singkat'] = $d['deskripsi_singkat'] ?? \Illuminate\Support\Str::limit($d['deskripsi'] ?? '', 60); $penyakit->update($d);
        LogAktivitas::catat("Mengubah penyakit: {$penyakit->nama}");
        return redirect()->route('operator.penyakit.index')->with('status', 'Penyakit diperbarui.');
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
        LogAktivitas::catat("Menghapus penyakit penyerta: {$nama}");

        return redirect()->route('operator.penyakit.index')
            ->with('status', "Penyakit {$nama} berhasil dihapus.");
    }

    public function toggle(Penyakit $penyakit)
    {
        $penyakit->update(['aktif' => ! $penyakit->aktif]);
        LogAktivitas::catat(($penyakit->aktif ? 'Mengaktifkan' : 'Menonaktifkan')." penyakit: {$penyakit->nama}");
        return back()->with('status', 'Status penyakit diperbarui.');
    }
}
