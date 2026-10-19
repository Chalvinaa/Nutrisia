<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom gula dihapus dari menu (bukan kriteria MOORA dan tidak lagi ditampilkan).
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('menu', 'gula')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('gula');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('menu', 'gula')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->decimal('gula', 8, 2)->default(0)->after('natrium');
            });
        }
    }
};
