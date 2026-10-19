<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fitur Log Aktivitas dihapus dari sistem; tabelnya ikut dibuang.
return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }

    public function down(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aktivitas');
            $table->timestamps();
        });
    }
};
