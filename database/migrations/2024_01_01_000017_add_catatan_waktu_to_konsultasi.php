<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('konsultasi', function (Blueprint $t) {
            if (! Schema::hasColumn('konsultasi', 'catatan_waktu')) {
                $t->json('catatan_waktu')->nullable()->after('catatan');
            }
        });
    }
    public function down(): void
    {
        Schema::table('konsultasi', function (Blueprint $t) {
            $t->dropColumn('catatan_waktu');
        });
    }
};
