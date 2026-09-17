<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Moora extends Model
{
    protected $table = 'moora';
    protected $fillable = ['konsultasi_id','menu_id','kriteria_id','waktu_makan','nilai','normalisasi','terbobot'];
    public function konsultasi(): BelongsTo { return $this->belongsTo(Konsultasi::class); }
    public function menu(): BelongsTo { return $this->belongsTo(Menu::class); }
    public function kriteria(): BelongsTo { return $this->belongsTo(Kriteria::class); }
}
