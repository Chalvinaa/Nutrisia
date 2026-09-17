<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'is_active'];
    protected $hidden   = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isOperator(): bool { return in_array($this->role, ['operator', 'keduanya'], true); }
    public function isAhliGizi(): bool { return in_array($this->role, ['ahli_gizi', 'keduanya'], true); }
    public function punyaDuaPeran(): bool { return $this->role === 'keduanya'; }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'operator'  => 'Operator',
            'ahli_gizi' => 'Ahli Gizi',
            'keduanya'  => 'Operator + Ahli Gizi',
            default     => $this->role,
        };
    }

    public function konsultasi(): HasMany { return $this->hasMany(Konsultasi::class); }

    public function inisial(): string
    {
        $p = preg_split('/\s+/', trim($this->name));
        return strtoupper(substr($p[0] ?? '', 0, 1) . substr($p[1] ?? '', 0, 1));
    }
}
