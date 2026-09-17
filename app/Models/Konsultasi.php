<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konsultasi extends Model
{
    protected $table = 'konsultasi';
    protected $casts = ['catatan_waktu' => 'array'];

    protected $fillable = [
        'pasien_id', 'user_id', 'penyakit_id', 'bmi', 'status_gizi',
        'kebutuhan_kalori', 'keb_karbohidrat', 'keb_protein',
        'keb_lemak', 'keb_natrium', 'keb_serat', 'catatan', 'catatan_waktu',
        'snap_jenis_kelamin', 'snap_umur', 'snap_berat_badan',
        'snap_tinggi_badan', 'snap_aktivitas',
    ];

    public function pasien(): BelongsTo   { return $this->belongsTo(Pasien::class); }
    public function ahliGizi(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function penyakit(): BelongsTo { return $this->belongsTo(Penyakit::class); }
    public function hasilMenu(): HasMany  { return $this->hasMany(KonsultasiMenu::class); }

    // ---- Data fisik pasien pada saat konsultasi (snapshot) ----
    // Fallback ke data master pasien untuk baris lama yang belum punya snapshot.
    public function snapUmur(): ?int
    {
        return $this->snap_umur ?? $this->pasien?->umur;
    }
    public function snapBerat()
    {
        return $this->snap_berat_badan ?? $this->pasien?->berat_badan;
    }
    public function snapTinggi()
    {
        return $this->snap_tinggi_badan ?? $this->pasien?->tinggi_badan;
    }
    public function snapAktivitas(): ?string
    {
        return $this->snap_aktivitas ?? $this->pasien?->aktivitas;
    }
    public function snapJenisKelaminLabel(): string
    {
        $jk = $this->snap_jenis_kelamin ?? $this->pasien?->jenis_kelamin;
        return $jk === 'P' ? 'Perempuan' : 'Laki-laki';
    }


    /**
     * Penanda keputusan (ditentukan sistem): bila Ahli Gizi mengisi catatan
     * penyesuaian, konsultasi ditandai "Disesuaikan Ahli Gizi"; bila tidak,
     * "Sesuai rekomendasi sistem". (SPK: keputusan akhir tetap di Ahli Gizi.)
     */
    public function getDisesuaikanAttribute(): bool
    {
        $cw = $this->catatan_waktu ?? [];
        foreach ((array) $cw as $v) {
            if (trim((string) $v) !== '') return true;
        }
        return false;
    }

    public function getKeputusanAttribute(): string
    {
        return $this->disesuaikan ? 'Disesuaikan Ahli Gizi' : 'Sesuai rekomendasi sistem';
    }

}
