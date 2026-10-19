<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan salinan teks (bukan hash) dari password terakhir yang diset
     * lewat sistem, agar Operator dapat memberitahukannya kembali bila user lupa.
     * Diisi otomatis saat: tambah user, ganti password sendiri, dan reset password.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sandi_terakhir')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sandi_terakhir');
        });
    }
};
