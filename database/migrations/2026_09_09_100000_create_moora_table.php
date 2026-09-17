<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konsultasi_id')->constrained('konsultasi')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained('kriteria')->cascadeOnDelete();
            $table->string('waktu_makan');
            $table->decimal('nilai', 12, 3)->default(0);
            $table->decimal('normalisasi', 12, 6)->default(0);
            $table->decimal('terbobot', 12, 6)->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('moora'); }
};
