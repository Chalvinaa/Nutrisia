<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonsultasiMenu extends Model
{
    protected $table = 'konsultasi_menu';
    protected $primaryKey = 'id_konsultasi_menu';   // KM-000001 (kode buatan; pasangan id_konsultasi + id_menu tetap unik)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id_konsultasi_menu', 'id_konsultasi', 'id_menu', 'waktu_makan', 'yi_score', 'ranking'];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (empty($m->id_konsultasi_menu)) {
                $m->id_konsultasi_menu = \App\Support\KodeUrut::berikut('konsultasi_menu', 'id_konsultasi_menu', 'KM-', 6)[0];
            }
        });
    }

    public function konsultasi(): BelongsTo { return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi'); }
    public function menu(): BelongsTo       { return $this->belongsTo(Menu::class, 'id_menu', 'id_menu'); }
}
