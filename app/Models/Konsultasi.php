<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konsultasi extends Model
{
    protected $table = 'konsultasi';
    protected $fillable = [
        'pasien_id', 'user_id', 'penyakit_id', 'bmi', 'status_gizi',
        'kebutuhan_kalori', 'keb_karbohidrat', 'keb_protein',
        'keb_lemak', 'keb_natrium', 'keb_serat', 'catatan',
    ];

    public function pasien(): BelongsTo   { return $this->belongsTo(Pasien::class); }
    public function ahliGizi(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function penyakit(): BelongsTo { return $this->belongsTo(Penyakit::class); }
    public function hasilMenu(): HasMany  { return $this->hasMany(KonsultasiMenu::class); }
}
