<?php
namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, kalori, karbo, protein, lemak, natrium, gula, serat]
        $set = [
            'pagi' => [
                ['Nasi Merah + Ayam Panggang + Sayur',420,52,28,10,320,4,6],
                ['Oatmeal + Pisang + Kacang',310,48,9,6,120,8,8],
                ['Roti Gandum + Telur Rebus',280,34,16,9,290,5,5],
                ['Bubur Ayam Rendah Garam',300,44,15,8,260,4,3],
                ['Nasi + Tahu + Tumis Bayam',350,52,14,11,300,5,6],
            ],
            'selingan-siang' => [
                ['Buah Potong (Pepaya + Apel)',95,24,1,0,5,16,4],
                ['Yoghurt Plain + Chia',130,15,8,4,60,10,3],
                ['Puding Jagung Rendah Gula',140,26,3,3,80,6,2],
                ['Kacang Rebus',120,14,7,4,10,2,5],
            ],
            'siang' => [
                ['Nasi Merah + Ikan Kembung + Sayur',520,64,34,14,380,5,7],
                ['Nasi + Ayam Bakar + Capcay',560,68,32,16,420,6,6],
                ['Nasi Merah + Tempe + Sup',480,60,22,15,300,4,8],
                ['Nasi + Telur Balado + Bayam',500,62,20,18,450,5,5],
                ['Nasi + Tahu + Tumis Buncis',460,58,18,14,320,4,6],
            ],
            'selingan-sore' => [
                ['Jagung Rebus',130,27,4,2,15,5,4],
                ['Ubi Rebus',150,34,2,0,25,7,5],
                ['Salad Buah Tanpa Mayo',110,26,2,1,20,14,6],
                ['Edamame Kukus',160,14,12,7,30,3,8],
            ],
            'malam' => [
                ['Nasi Merah + Tumis Brokoli + Ayam',440,54,26,12,330,4,8],
                ['Sup Ikan + Nasi',410,50,24,10,360,3,6],
                ['Nasi + Tahu Bacem + Sayur Asem',400,56,16,12,340,7,7],
                ['Pepes Tempe + Nasi Merah',420,55,19,13,280,4,9],
                ['Capcay Seafood + Nasi',450,52,28,14,480,5,7],
            ],
        ];
        foreach ($set as $waktu => $items) {
            foreach ($items as [$nama,$kal,$kar,$pro,$lem,$nat,$gul,$ser]) {
                Menu::updateOrCreate(
                    ['nama' => $nama, 'waktu_makan' => $waktu],
                    ['kalori'=>$kal,'karbohidrat'=>$kar,'protein'=>$pro,'lemak'=>$lem,
                     'natrium'=>$nat,'gula'=>$gul,'serat'=>$ser,
                     'saran'=>'Sajikan hangat, batasi garam tambahan.','aktif'=>true]
                );
            }
        }
    }
}
