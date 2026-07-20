<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Pivot: bobot & jenis (cost/benefit) tiap kriteria UNTUK TIAP PENYAKIT.
        // Jenis disimpan di sini (bukan di tabel kriteria) karena sifat sebuah
        // kriteria bisa berbeda antar penyakit. Contoh: Protein = benefit pada
        // Ulkus Diabetikum (penyembuhan luka), tetapi cost pada Nefropati
        // Diabetik (asupan protein harus dibatasi).
        Schema::create('bobot_kriteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyakit_id')->constrained('penyakit')->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained('kriteria')->cascadeOnDelete();
            $table->decimal('bobot', 4, 2);                          // 0.00 - 1.00
            $table->enum('tipe', ['cost', 'benefit'])->default('cost');
            $table->timestamps();
            $table->unique(['penyakit_id', 'kriteria_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('bobot_kriteria'); }
};
