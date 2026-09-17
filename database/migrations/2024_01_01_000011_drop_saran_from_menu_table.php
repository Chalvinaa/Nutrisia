<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Hapus kolom 'saran' dari tabel menu. Dijaga dengan hasColumn agar aman
        // dijalankan pada database lama (kolom ada -> dihapus) maupun instalasi
        // baru via migrate:fresh (kolom tidak ada -> dilewati tanpa error).
        if (Schema::hasColumn('menu', 'saran')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('saran');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('menu', 'saran')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->text('saran')->nullable()->after('serat');
            });
        }
    }
};
