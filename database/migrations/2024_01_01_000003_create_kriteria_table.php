<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kriteria', function (Blueprint $table) {
            $table->id();
            $table->string('nama');                 // Kalori, Karbohidrat, ...
            $table->string('kode')->unique();       // kalori, karbohidrat, ...
            $table->enum('tipe', ['cost', 'benefit']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('kriteria'); }
};
