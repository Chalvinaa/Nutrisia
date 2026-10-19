<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';       // MP1, SS1, MS1, ... (dibuat otomatis dari prefiks waktu makan)
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'nama', 'id_menu', 'waktu_makan', 'kalori', 'karbohidrat', 'protein',
        'lemak', 'natrium', 'serat', 'aktif',
    ];
    protected $casts = ['aktif' => 'boolean'];

    public const WAKTU = [
        'pagi'           => 'Makan Pagi',
        'selingan-siang' => 'Selingan Siang',
        'siang'          => 'Makan Siang',
        'selingan-sore'  => 'Selingan Sore',
        'malam'          => 'Makan Malam',
    ];

    /** Prefiks kode menu per waktu makan (mis. MP1 = Makan Pagi ke-1). */
    public const KODE_PREFIX = [
        'pagi'           => 'MP',
        'selingan-siang' => 'SS',
        'siang'          => 'MS',
        'selingan-sore'  => 'SR',
        'malam'          => 'MM',
    ];

    /** Daftar waktu makan aktif (dinamis dari tabel pembagian_makan; fallback ke WAKTU). */
    public static function waktuList(): array
    {
        $dari = \App\Models\PembagianMakan::waktuList();
        return ! empty($dari) ? $dari : self::WAKTU;
    }

    public static function waktuLabel(string $waktu): string
    {
        return self::waktuList()[$waktu] ?? (self::WAKTU[$waktu] ?? $waktu);
    }

    /** Kode berikutnya untuk suatu waktu makan (prefiks + nomor urut). */
    public static function nextKode(string $waktu): string
    {
        $prefix = \App\Models\PembagianMakan::prefixFor($waktu) ?: (self::KODE_PREFIX[$waktu] ?? 'MX');
        $max = 0;
        foreach (self::where('waktu_makan', $waktu)->pluck('id_menu') as $k) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $k, $m)) $max = max($max, (int) $m[1]);
        }
        return $prefix . ($max + 1);
    }

    /** Isi kode otomatis saat menu baru dibuat (jika belum diisi). */
    protected static function booted(): void
    {
        static::creating(function (self $menu) {
            if (empty($menu->id_menu) && ! empty($menu->waktu_makan)) {
                try { $menu->id_menu = self::nextKode($menu->waktu_makan); } catch (\Throwable $e) {}
            }
        });
    }

    public function scopeWaktu(Builder $q, ?string $waktu): Builder
    {
        return $waktu ? $q->where('waktu_makan', $waktu) : $q;
    }
    public function scopeAktif(Builder $q): Builder { return $q->where('aktif', true); }

    /** Urutan alami berdasarkan kode: MP1, MP2, ..., MP9, MP10 (bukan urutan huruf). */
    public function scopeUrutKode(Builder $q): Builder { return $q->orderByRaw('LENGTH(id_menu)')->orderBy('id_menu'); }

    /** Baris hasil konsultasi yang memakai menu ini. */
    public function hasilKonsultasi(): HasMany
    {
        return $this->hasMany(KonsultasiMenu::class, 'id_menu', 'id_menu');
    }

    /** Apakah menu sudah pernah dipakai pada perhitungan MOORA tersimpan? */
    public function sudahDipakai(): bool
    {
        return $this->hasilKonsultasi()->exists();
    }

    public function nilai(string $kode): float { return (float) ($this->{$kode} ?? 0); }
}
