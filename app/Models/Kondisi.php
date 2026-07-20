<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kondisi extends Model
{
    protected $table = 'tabel_kondisi';

    protected $fillable = ['nama', 'deskripsi_singkat', 'deskripsi', 'aktif'];
    protected $casts    = ['aktif' => 'boolean'];

    /**
     * Kriteria dengan bobot untuk kondisi ini (pivot: tabel_bobot).
     * Setiap $k->pivot->bobot berisi nilai bobot untuk pasangan kondisi-kriteria.
     */
    public function kriteria(): BelongsToMany
    {
        return $this->belongsToMany(Kriteria::class, 'tabel_bobot', 'kondisi_id', 'kriteria_id')
                    ->withPivot(['bobot', 'updated_by'])
                    ->withTimestamps();
    }

    public function detailPasien(): HasMany
    {
        return $this->hasMany(DetailPasien::class);
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class);
    }

    /** Validasi: total bobot harus 1.0 */
    public function totalBobot(): float
    {
        return (float) $this->kriteria->sum(fn ($k) => $k->pivot->bobot);
    }
}
