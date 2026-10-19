<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'nip';           // NIP pegawai (unik), tanpa ID auto increment. Email tetap unik untuk login
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['nip', 'name', 'username', 'email', 'password', 'sandi_terakhir', 'role', 'is_active'];
    protected $hidden   = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isKepalaGizi(): bool { return in_array($this->role, ['kepala_gizi', 'keduanya'], true); }
    public function isPetugasGizi(): bool { return in_array($this->role, ['petugas_gizi', 'keduanya'], true); }
    public function punyaDuaPeran(): bool { return $this->role === 'keduanya'; }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'kepala_gizi'  => 'Kepala Gizi',
            'petugas_gizi' => 'Petugas Gizi',
            'keduanya'  => 'Kepala Gizi dan Petugas Gizi',
            default     => $this->role,
        };
    }

    public function konsultasi(): HasMany { return $this->hasMany(Konsultasi::class, 'nip', 'nip'); }

    public function inisial(): string
    {
        $p = preg_split('/\s+/', trim($this->name));
        return strtoupper(substr($p[0] ?? '', 0, 1) . substr($p[1] ?? '', 0, 1));
    }
}
