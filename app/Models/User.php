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

    public function isOperator(): bool { return $this->role === 'operator'; }
    public function isAhliGizi(): bool { return $this->role === 'ahli_gizi'; }

    public function konsultasi(): HasMany { return $this->hasMany(Konsultasi::class); }

    public function inisial(): string
    {
        $p = preg_split('/\s+/', trim($this->name));
        return strtoupper(substr($p[0] ?? '', 0, 1) . substr($p[1] ?? '', 0, 1));
    }
}
