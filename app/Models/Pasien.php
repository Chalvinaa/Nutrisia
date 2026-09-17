<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pasien extends Model
{
    protected $table = 'pasien';
    protected $fillable = [
        'nama', 'jenis_kelamin', 'tanggal_lahir', 'umur', 'berat_badan',
        'tinggi_badan', 'aktivitas', 'penyakit_id',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function penyakit(): BelongsTo { return $this->belongsTo(Penyakit::class); }
    public function konsultasi(): HasMany { return $this->hasMany(Konsultasi::class); }

    public function getUmurAttribute()
    {
        if (! empty($this->attributes['tanggal_lahir'])) {
            return \Carbon\Carbon::parse($this->attributes['tanggal_lahir'])->age;
        }
        return $this->attributes['umur'] ?? null;
    }

    public function jenisKelaminLabel(): string
    {
        return $this->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
    }

    public function inisial(): string
    {
        $p = preg_split('/\s+/', trim($this->nama));
        return strtoupper(substr($p[0] ?? '', 0, 1) . substr($p[1] ?? '', 0, 1));
    }
}
