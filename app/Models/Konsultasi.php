<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konsultasi extends Model
{
    protected $table = 'konsultasi';
    protected $primaryKey = 'id_konsultasi'; // KS-YYYYMMDD-NNN (kode buatan sistem, bukan auto increment)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = ['catatan_waktu' => 'array', 'snap_tanggal_lahir' => 'date'];

    protected $fillable = [
        'id_konsultasi', 'no_erm', 'nip', 'id_penyakit', 'bmi', 'status_gizi',
        'kebutuhan_kalori', 'keb_karbohidrat', 'keb_protein',
        'keb_lemak', 'keb_natrium', 'keb_serat', 'catatan', 'catatan_waktu',
        'snap_jenis_kelamin', 'snap_tanggal_lahir', 'snap_berat_badan',
        'snap_tinggi_badan', 'snap_aktivitas', 'gdp',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $k) {
            if (empty($k->id_konsultasi)) {
                $hari = now()->format('Ymd');
                $awal = 'KS-'.$hari.'-';
                $terakhir = (int) static::where('id_konsultasi', 'like', $awal.'%')->max(\DB::raw('CAST(SUBSTRING(id_konsultasi, '.(strlen($awal) + 1).') AS UNSIGNED)'));
                $k->id_konsultasi = $awal.str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function pasien(): BelongsTo   { return $this->belongsTo(Pasien::class, 'no_erm', 'no_erm'); }
    public function petugasGizi(): BelongsTo { return $this->belongsTo(User::class, 'nip', 'nip'); }
    public function penyakit(): BelongsTo { return $this->belongsTo(Penyakit::class, 'id_penyakit', 'id_penyakit'); }
    public function hasilMenu(): HasMany  { return $this->hasMany(KonsultasiMenu::class, 'id_konsultasi', 'id_konsultasi'); }

    // ---- Data fisik pasien pada saat konsultasi (snapshot) ----
    // Fallback ke data master pasien untuk baris lama yang belum punya snapshot.
    /** Umur pasien PADA TANGGAL KONSULTASI (bukan hari ini), dihitung dari snap_tanggal_lahir. */
    public function umurSaatKonsultasi(): ?int
    {
        $lahir = $this->snap_tanggal_lahir;
        if (! $lahir || ! $this->created_at) {
            return $this->pasien?->umur;
        }
        $tgl = $this->created_at;
        return $tgl->year - $lahir->year - (($tgl->format('md') < $lahir->format('md')) ? 1 : 0);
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
     * Penanda keputusan (ditentukan sistem): bila Petugas Gizi mengisi catatan
     * penyesuaian, konsultasi ditandai "Disesuaikan Petugas Gizi"; bila tidak,
     * "Sesuai rekomendasi sistem". (SPK: keputusan akhir tetap di Petugas Gizi.)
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
        return $this->disesuaikan ? 'Disesuaikan Petugas Gizi' : 'Sesuai rekomendasi sistem';
    }

}
