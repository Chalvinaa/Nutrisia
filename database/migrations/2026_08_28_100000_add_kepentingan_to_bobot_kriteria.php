<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bobot_kriteria', function (Blueprint $table) {
            $table->unsignedTinyInteger('kepentingan')->nullable()->after('bobot');
        });
    }

    public function down(): void
    {
        Schema::table('bobot_kriteria', function (Blueprint $table) {
            $table->dropColumn('kepentingan');
        });
    }
};
