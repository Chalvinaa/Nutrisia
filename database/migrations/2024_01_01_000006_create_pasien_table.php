<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pasien', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->unsignedSmallInteger('umur');
            $table->decimal('berat_badan', 5, 1);   // kg
            $table->decimal('tinggi_badan', 5, 1);  // cm
            $table->enum('aktivitas', ['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])->default('ringan');
            $table->foreignId('penyakit_id')->nullable()->constrained('penyakit')->nullOnDelete();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('pasien'); }
};
