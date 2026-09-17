<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Penyakit extends Model
{
    protected $table = 'penyakit';
    protected $fillable = ['nama', 'deskripsi_singkat', 'deskripsi', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];

    // Bobot kriteria untuk penyakit ini (pivot memuat kolom 'bobot')
    public function pasien(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Pasien::class);
    }

    public function konsultasi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Konsultasi::class);
    }

    /** Sudah dipakai bila ada pasien atau riwayat konsultasi yang merujuk. */
    public function sudahDipakai(): bool
    {
        return $this->pasien()->exists() || $this->konsultasi()->exists();
    }

    public function kriteria(): BelongsToMany
    {
        return $this->belongsToMany(Kriteria::class, 'bobot_kriteria')
                    ->withPivot('bobot', 'tipe', 'kepentingan')->withTimestamps();
    }

    // Total bobot harus = 1.00
    public function totalBobot(): float
    {
        return (float) $this->kriteria->sum(fn ($k) => $k->pivot->bobot);
    }
}
