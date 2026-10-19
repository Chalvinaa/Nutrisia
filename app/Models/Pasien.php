<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pasien extends Model
{
    protected $table = 'pasien';
    protected $primaryKey = 'no_erm';        // Nomor RME / Rekam Medis Elektronik (unik). NIK tetap unik tetapi bukan kunci utama
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'no_erm', 'nama', 'nik', 'jenis_kelamin', 'tanggal_lahir', 'berat_badan',
        'tinggi_badan', 'aktivitas', 'id_penyakit',
        'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function penyakit(): BelongsTo { return $this->belongsTo(Penyakit::class, 'id_penyakit', 'id_penyakit'); }
    /** Nomor RME sementara (diberikan migrasi pada pasien lama, belum diganti nomor asli). Formatnya T + 7 digit (mis. T0000003); awalan lama TEMP-RME- / TEMP-ERM- juga dikenali. */
    public static function noRmeSementara(?string $nilai): bool
    {
        return $nilai !== null && (preg_match('/^T\\d{7}$/', $nilai) === 1 || str_starts_with($nilai, 'TEMP-RME-') || str_starts_with($nilai, 'TEMP-ERM-'));
    }

    public function konsultasi(): HasMany { return $this->hasMany(Konsultasi::class, 'no_erm', 'no_erm'); }

    /** Umur (tahun) dihitung dari tanggal lahir setiap kali dibaca; tidak disimpan di database. */
    public function getUmurAttribute()
    {
        return empty($this->attributes['tanggal_lahir'])
            ? null
            : \Carbon\Carbon::parse($this->attributes['tanggal_lahir'])->age;
    }

    /** Gabungan alamat, RT/RW, kelurahan & kecamatan untuk ditampilkan. */
    public function alamatLengkap(): string
    {
        $bagian = array_filter([
            $this->alamat,
            ($this->rt || $this->rw) ? 'RT ' . ($this->rt ?: '-') . '/RW ' . ($this->rw ?: '-') : null,
            $this->kelurahan ? 'Kel. ' . $this->kelurahan : null,
            $this->kecamatan ? 'Kec. ' . $this->kecamatan : null,
        ]);
        return $bagian ? implode(', ', $bagian) : '-';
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
