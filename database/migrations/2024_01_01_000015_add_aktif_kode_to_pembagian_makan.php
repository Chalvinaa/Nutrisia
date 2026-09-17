<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pembagian_makan', function (Blueprint $t) {
            if (! Schema::hasColumn('pembagian_makan', 'aktif'))       $t->boolean('aktif')->default(true)->after('urutan');
            if (! Schema::hasColumn('pembagian_makan', 'kode_prefix')) $t->string('kode_prefix', 4)->nullable()->after('label');
        });
        // Isi kode_prefix untuk data lama (cocokkan dengan prefiks menu yang sudah ada)
        $map = ['pagi'=>'MP','selingan-siang'=>'SS','siang'=>'MS','selingan-sore'=>'SR','malam'=>'MM'];
        foreach ($map as $w => $p) {
            DB::table('pembagian_makan')->where('waktu_makan', $w)->update(['kode_prefix' => $p]);
        }
        DB::table('pembagian_makan')->whereNull('kode_prefix')->update(['kode_prefix' => 'MX']);
    }
    public function down(): void
    {
        Schema::table('pembagian_makan', function (Blueprint $t) {
            $t->dropColumn(['aktif', 'kode_prefix']);
        });
    }
};
