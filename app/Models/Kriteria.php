<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kriteria extends Model
{
    protected $table = 'kriteria';
    protected $primaryKey = 'id_kriteria';   // kalori, karbohidrat, protein, lemak, natrium, serat
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['nama', 'id_kriteria', 'tipe', 'urutan'];

    protected static function booted(): void
    {
        static::creating(function (self $k) {
            if (empty($k->urutan)) {
                $k->urutan = ((int) static::max('urutan')) + 1;
            }
        });
    }

    public function isBenefit(): bool { return $this->tipe === 'benefit'; }
    public function isCost(): bool { return $this->tipe === 'cost'; }
}
