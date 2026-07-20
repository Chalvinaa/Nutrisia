<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tabel bawaan Laravel sudah punya: name, email (unique), password.
        // Kita tambahkan kolom sesuai ERD: username, role, is_active.
        // LOGIN memakai EMAIL + PASSWORD; peran dibaca dari kolom role.
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->enum('role', ['operator', 'ahli_gizi'])->default('ahli_gizi')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'role', 'is_active']);
        });
    }
};
