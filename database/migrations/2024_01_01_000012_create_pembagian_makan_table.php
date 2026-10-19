<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('pembagian_makan')) {
            Schema::create('pembagian_makan', function (Blueprint $table) {
                $table->id();
                $table->string('waktu_makan')->unique();   // pagi, selingan-siang, siang, selingan-sore, malam
                $table->string('label');                    // Makan Pagi, Selingan Pagi, dst
                $table->decimal('persentase', 5, 2);        // mis. 20.00
                $table->unsignedTinyInteger('urutan');
                $table->timestamps();
            });

            // Nilai default (Tabel 4.5 naskah): 20/12,5/30/12,5/25
            DB::table('pembagian_makan')->insert([
                ['waktu_makan'=>'pagi',          'label'=>'Makan Pagi',   'persentase'=>20, 'urutan'=>1, 'created_at'=>now(),'updated_at'=>now()],
                ['waktu_makan'=>'selingan-siang','label'=>'Selingan Pagi','persentase'=>12.5, 'urutan'=>2, 'created_at'=>now(),'updated_at'=>now()],
                ['waktu_makan'=>'siang',         'label'=>'Makan Siang',  'persentase'=>30, 'urutan'=>3, 'created_at'=>now(),'updated_at'=>now()],
                ['waktu_makan'=>'selingan-sore', 'label'=>'Selingan Sore','persentase'=>12.5, 'urutan'=>4, 'created_at'=>now(),'updated_at'=>now()],
                ['waktu_makan'=>'malam',         'label'=>'Makan Malam',  'persentase'=>25, 'urutan'=>5, 'created_at'=>now(),'updated_at'=>now()],
            ]);
        }
    }
    public function down(): void { Schema::dropIfExists('pembagian_makan'); }
};
