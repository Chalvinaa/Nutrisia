<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Hasil rekomendasi: 5 menu teratas per waktu makan beserta skor Yi
        Schema::create('konsultasi_menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konsultasi_id')->constrained('konsultasi')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $table->enum('waktu_makan', ['pagi', 'selingan-siang', 'siang', 'selingan-sore', 'malam']);
            $table->decimal('yi_score', 10, 6);
            $table->unsignedTinyInteger('ranking');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('konsultasi_menu'); }
};
