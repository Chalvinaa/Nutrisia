<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembagianMakan extends Model
{
    protected $table = 'waktu_makan';
    protected $primaryKey = 'waktu_makan';   // pagi, selingan-siang, siang, ... (unik)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['waktu_makan', 'label', 'kode_prefix', 'persentase', 'urutan', 'aktif'];
    protected $casts = ['persentase' => 'float', 'aktif' => 'boolean'];

    /** Menu yang memakai waktu makan ini (relasi lewat kolom string waktu_makan). */
    public function menus()
    {
        return $this->hasMany(Menu::class, 'waktu_makan', 'waktu_makan');
    }

    public function scopeAktif($q) { return $q->where('aktif', true); }
    public function scopeUrut($q)  { return $q->orderBy('urutan'); }

    /** Daftar waktu makan AKTIF: [waktu_makan => label], terurut. */
    public static function waktuList(): array
    {
        try {
            return static::aktif()->urut()->pluck('label', 'waktu_makan')->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function prefixFor(string $waktu): ?string
    {
        try { return static::where('waktu_makan', $waktu)->value('kode_prefix'); }
        catch (\Throwable $e) { return null; }
    }
}
