<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kriteria extends Model
{
    protected $table = 'kriteria';
    protected $fillable = ['nama', 'kode', 'tipe'];

    public function isBenefit(): bool { return $this->tipe === 'benefit'; }
    public function isCost(): bool { return $this->tipe === 'cost'; }
}
