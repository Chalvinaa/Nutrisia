<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('operator','ahli_gizi','keduanya') NOT NULL");
    }

    public function down(): void
    {
        // Kembalikan akun 'keduanya' ke 'ahli_gizi' sebelum mempersempit enum
        DB::statement("UPDATE users SET role='ahli_gizi' WHERE role='keduanya'");
        DB::statement("ALTER TABLE users MODIFY role ENUM('operator','ahli_gizi') NOT NULL");
    }
};
