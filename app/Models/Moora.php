<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Moora extends Model
{
    protected $table = 'perhitungan_moora';
    protected $primaryKey = 'id_perhitungan_moora';   // PM-000001 (kode buatan; kombinasi konsultasi + menu + kriteria tetap unik)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id_perhitungan_moora', 'id_konsultasi', 'id_menu', 'id_kriteria', 'waktu_makan', 'nilai', 'normalisasi', 'terbobot', 'snap_bobot', 'snap_tipe'];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (empty($m->id_perhitungan_moora)) {
                $m->id_perhitungan_moora = \App\Support\KodeUrut::berikut('perhitungan_moora', 'id_perhitungan_moora', 'PM-', 6)[0];
            }
        });
    }

    public function konsultasi(): BelongsTo { return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi'); }
    public function menu(): BelongsTo { return $this->belongsTo(Menu::class, 'id_menu', 'id_menu'); }
    public function kriteria(): BelongsTo { return $this->belongsTo(Kriteria::class, 'id_kriteria', 'id_kriteria'); }
}
