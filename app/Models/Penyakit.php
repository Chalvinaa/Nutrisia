<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Penyakit extends Model
{
    protected $table = 'penyakit_penyerta';
    protected $primaryKey = 'id_penyakit';   // slug dari nama, mis. hipertensi (dibuat otomatis saat penyakit baru disimpan)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id_penyakit', 'nama', 'deskripsi', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            if (empty($p->id_penyakit)) {
                $dasar = substr(\Illuminate\Support\Str::slug(str_replace('/', ' ', (string) $p->nama)), 0, 55) ?: 'penyakit';   // kolom id_penyakit maks. 60 karakter
                $kode = $dasar; $n = 2;
                while (static::where('id_penyakit', $kode)->exists()) { $kode = $dasar.'-'.$n++; }
                $p->id_penyakit = $kode;
            }
        });
    }

    // Bobot kriteria untuk penyakit ini (pivot memuat kolom 'bobot')
    public function pasien(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Pasien::class, 'id_penyakit', 'id_penyakit');
    }

    public function konsultasi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_penyakit', 'id_penyakit');
    }

    /** Sudah dipakai bila ada pasien atau riwayat konsultasi yang merujuk. */
    public function sudahDipakai(): bool
    {
        return $this->pasien()->exists() || $this->konsultasi()->exists();
    }

    public function kriteria(): BelongsToMany
    {
        return $this->belongsToMany(Kriteria::class, 'bobot', 'id_penyakit', 'id_kriteria', 'id_penyakit', 'id_kriteria')
                    ->withPivot('id_bobot', 'bobot', 'tipe', 'kepentingan')->withTimestamps();
    }

    /**
     * Simpan seluruh set bobot penyakit ini (pengganti sync): baris yang sudah ada diperbarui, yang baru dibuat
     * dengan kode BB-0001 dst., dan kriteria yang tidak disebut dihapus.
     *
     * @param  array<string, array{bobot:float|string, tipe:string, kepentingan?:int|null}>  $data  kunci = id_kriteria
     */
    public function setBobot(array $data): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $db = \Illuminate\Support\Facades\DB::table('bobot');
            $ada = \Illuminate\Support\Facades\DB::table('bobot')->where('id_penyakit', $this->getKey())->pluck('id_kriteria')->all();
            \Illuminate\Support\Facades\DB::table('bobot')->where('id_penyakit', $this->getKey())->whereNotIn('id_kriteria', array_keys($data))->delete();
            $baru = array_values(array_diff(array_keys($data), $ada));
            $kode = \App\Support\KodeUrut::berikut('bobot', 'id_bobot', 'BB-', 4, count($baru));
            $now = now();
            foreach ($data as $kriteria => $attr) {
                if (in_array($kriteria, $ada, true)) {
                    \Illuminate\Support\Facades\DB::table('bobot')->where('id_penyakit', $this->getKey())->where('id_kriteria', $kriteria)->update($attr + ['updated_at' => $now]);
                } else {
                    \Illuminate\Support\Facades\DB::table('bobot')->insert($attr + [
                        'id_bobot' => array_shift($kode), 'id_penyakit' => $this->getKey(), 'id_kriteria' => $kriteria, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    // Total bobot harus = 1.00
    public function totalBobot(): float
    {
        return (float) $this->kriteria->sum(fn ($k) => $k->pivot->bobot);
    }
}
