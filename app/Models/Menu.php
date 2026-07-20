<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu';
    protected $fillable = [
        'nama', 'waktu_makan', 'kalori', 'karbohidrat', 'protein',
        'lemak', 'natrium', 'gula', 'serat', 'saran', 'aktif',
    ];
    protected $casts = ['aktif' => 'boolean'];

    public const WAKTU = [
        'pagi'           => 'Makan Pagi',
        'selingan-siang' => 'Selingan Siang',
        'siang'          => 'Makan Siang',
        'selingan-sore'  => 'Selingan Sore',
        'malam'          => 'Makan Malam',
    ];

    public function scopeWaktu(Builder $q, ?string $waktu): Builder
    {
        return $waktu ? $q->where('waktu_makan', $waktu) : $q;
    }
    public function scopeAktif(Builder $q): Builder { return $q->where('aktif', true); }

    /** Baris hasil konsultasi yang memakai menu ini. */
    public function hasilKonsultasi(): HasMany
    {
        return $this->hasMany(KonsultasiMenu::class);
    }

    /** Apakah menu sudah pernah dipakai pada perhitungan MOORA tersimpan? */
    public function sudahDipakai(): bool
    {
        return $this->hasilKonsultasi()->exists();
    }

    public function nilai(string $kode): float { return (float) ($this->{$kode} ?? 0); }
}
