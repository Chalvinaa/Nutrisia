<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{Kriteria, Penyakit, LogAktivitas};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BobotController extends Controller
{
    public function index()
    {
        return view('operator.bobot.index', [
            'kriteriaDb' => Kriteria::orderBy('id')->get(),
            'setsDb'     => Penyakit::with('kriteria')->has('kriteria')->orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('operator.bobot.create', [
            'kriteriaDb'   => Kriteria::orderBy('id')->get(),
            'penyakitOpsi' => Penyakit::withCount('kriteria')->orderBy('nama')->get(),
            'penyakit'     => null,
        ]);
    }

    public function edit(Penyakit $penyakit)
    {
        $penyakit->load('kriteria');

        return view('operator.bobot.edit', [
            'kriteriaDb'   => Kriteria::orderBy('id')->get(),
            'penyakitOpsi' => Penyakit::orderBy('nama')->get(),
            'penyakit'     => $penyakit,
            'bobotNow'     => $penyakit->kriteria->mapWithKeys(fn ($k) => [$k->id => (float) $k->pivot->bobot]),
            'tipeNow'      => $penyakit->kriteria->mapWithKeys(fn ($k) => [$k->id => $k->pivot->tipe ?? $k->tipe]),
        ]);
    }

    public function store(Request $request)
    {
        // Satu penyakit hanya boleh punya satu set bobot
        $sudahAda = Penyakit::where('id', $request->penyakit_id)->has('kriteria')->exists();
        if ($sudahAda) {
            return back()->withErrors([
                'penyakit_id' => 'Penyakit tersebut sudah memiliki set bobot. Gunakan menu Edit untuk mengubahnya.',
            ])->withInput();
        }
        return $this->simpan($request);
    }

    public function update(Request $request, Penyakit $penyakit) { return $this->simpan($request, $penyakit); }

    private function simpan(Request $request, ?Penyakit $penyakit = null)
    {
        $data = $request->validate([
            'penyakit_id' => ['required', 'exists:penyakit,id'],
            'bobot'       => ['required', 'array'],
            'bobot.*'     => ['required', 'numeric', 'min:0', 'max:1'],
            'tipe'        => ['required', 'array'],
            'tipe.*'      => ['required', Rule::in(['cost', 'benefit'])],
        ], [
            'tipe.*.in' => 'Jenis kriteria harus Cost atau Benefit.',
        ]);

        // Total bobot wajib 1.00 (toleransi kecil untuk pembulatan)
        if (abs(array_sum($data['bobot']) - 1) > 0.001) {
            return back()
                ->withErrors(['bobot' => 'Total bobot harus 1.00 (100%). Saat ini '.number_format(array_sum($data['bobot']), 2).'.'])
                ->withInput();
        }

        // Minimal satu kriteria benefit, agar Yi tidak selalu negatif murni
        if (! in_array('benefit', $data['tipe'], true)) {
            return back()
                ->withErrors(['tipe' => 'Minimal satu kriteria harus berjenis Benefit.'])
                ->withInput();
        }

        $penyakit ??= Penyakit::findOrFail($data['penyakit_id']);

        $sync = [];
        foreach ($data['bobot'] as $kriteriaId => $nilai) {
            $sync[$kriteriaId] = [
                'bobot' => $nilai,
                'tipe'  => $data['tipe'][$kriteriaId] ?? 'cost',
            ];
        }
        $penyakit->kriteria()->sync($sync);

        LogAktivitas::catat("Mengubah bobot & jenis kriteria: {$penyakit->nama}");

        return redirect()->route('operator.bobot.index')
            ->with('status', "Bobot kriteria {$penyakit->nama} berhasil disimpan.");
    }
}
