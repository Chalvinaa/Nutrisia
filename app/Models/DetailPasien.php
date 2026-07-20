<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPasien extends Model
{
    protected $table = 'tabel_detail_pasien';

    protected $fillable = [
        'pasien_id', 'berat_badan', 'tinggi_badan', 'imt',
        'gula_darah_puasa', 'aktivitas', 'kondisi_id',
    ];

    protected $casts = ['imt' => 'float'];

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class);
    }

    public function kondisi(): BelongsTo
    {
        return $this->belongsTo(Kondisi::class);
    }

    /** Hitung IMT otomatis sebelum menyimpan */
    public static function boot(): void
    {
        parent::boot();
        static::saving(function (self $d) {
            $tbM = ($d->tinggi_badan ?? 0) / 100;
            $d->imt = $tbM > 0 ? round($d->berat_badan / ($tbM * $tbM), 2) : null;
        });
    }

    /** Usia dari pasien terkait (delegasi) */
    public function umur(): int
    {
        return $this->pasien?->umur() ?? 0;
    }
}
