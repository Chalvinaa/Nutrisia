<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->enum('waktu_makan', ['pagi', 'selingan-siang', 'siang', 'selingan-sore', 'malam']);
            $table->decimal('kalori', 8, 2);
            $table->decimal('karbohidrat', 8, 2);
            $table->decimal('protein', 8, 2);
            $table->decimal('lemak', 8, 2);
            $table->decimal('natrium', 8, 2);
            $table->decimal('gula', 8, 2)->default(0);   // disimpan & ditampilkan; bukan kriteria MOORA
            $table->decimal('serat', 8, 2);
            $table->text('saran')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('menu'); }
};
