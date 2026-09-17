<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};
use App\Models\Menu;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('menu', 'kode')) {
            Schema::table('menu', function (Blueprint $t) {
                $t->string('kode')->nullable()->after('nama');
            });
        }

        // Backfill kode untuk menu yang sudah ada (per waktu makan, urut id)
        foreach (Menu::WAKTU as $waktu => $label) {
            $prefix = Menu::KODE_PREFIX[$waktu] ?? 'MX';
            $i = 0;
            foreach (DB::table('menu')->where('waktu_makan', $waktu)->orderBy('id')->get() as $m) {
                if (! empty($m->kode)) {
                    if (preg_match('/^'.$prefix.'(\d+)$/', $m->kode, $mm)) $i = max($i, (int) $mm[1]);
                    continue;
                }
                DB::table('menu')->where('id', $m->id)->update(['kode' => $prefix . (++$i)]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('menu', 'kode')) {
            Schema::table('menu', function (Blueprint $t) { $t->dropColumn('kode'); });
        }
    }
};
