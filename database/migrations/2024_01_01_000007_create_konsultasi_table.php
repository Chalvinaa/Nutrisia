<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('konsultasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pasien_id')->constrained('pasien')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // ahli gizi
            $table->foreignId('penyakit_id')->nullable()->constrained('penyakit')->nullOnDelete();
            $table->decimal('bmi', 5, 2);
            $table->string('status_gizi');
            $table->decimal('kebutuhan_kalori', 8, 2);
            $table->decimal('keb_karbohidrat', 8, 2);
            $table->decimal('keb_protein', 8, 2);
            $table->decimal('keb_lemak', 8, 2);
            $table->decimal('keb_natrium', 8, 2);
            $table->decimal('keb_serat', 8, 2);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('konsultasi'); }
};
