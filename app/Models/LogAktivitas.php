<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';
    protected $fillable = ['user_id', 'aktivitas'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    // Helper: catat aktivitas user yang sedang login
    public static function catat(string $aktivitas): void
    {
        static::create([
            'user_id'   => Auth::id(),
            'aktivitas' => $aktivitas,
        ]);
    }
}
