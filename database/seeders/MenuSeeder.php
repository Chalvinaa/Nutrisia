<?php
namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, kalori, karbo, protein, lemak, natrium, gula, serat] — 10 menu / waktu makan
        $set = [
            'pagi' => [
                ['Nasi Merah + Ayam Panggang + Sayur',420,52,28,10,320,4,6],
                ['Oatmeal + Pisang + Kacang',310,48,9,6,120,8,8],
                ['Roti Gandum + Telur Rebus',280,34,16,9,290,5,5],
                ['Bubur Ayam Rendah Garam',300,44,15,8,260,4,3],
                ['Nasi + Tahu + Tumis Bayam',350,52,14,11,300,5,6],
                ['Nasi Merah + Ikan Kukus + Buncis',400,50,26,9,280,3,6],
                ['Sandwich Telur + Selada',290,32,15,10,310,4,4],
                ['Nasi Tim Ayam + Wortel',330,46,18,7,270,4,5],
                ['Lontong Sayur Rendah Santan',360,50,12,12,340,6,5],
                ['Nasi Merah + Tempe Bacem + Sup',380,54,17,10,300,7,7],
            ],
            'selingan-siang' => [
                ['Buah Potong (Pepaya + Apel)',95,24,1,0,5,16,4],
                ['Yoghurt Plain + Chia',130,15,8,4,60,10,3],
                ['Puding Jagung Rendah Gula',140,26,3,3,80,6,2],
                ['Kacang Rebus',120,14,7,4,10,2,5],
                ['Pisang Rebus',105,27,1,0,2,14,3],
                ['Agar-agar Buah Tanpa Gula',80,18,1,0,30,8,2],
                ['Jus Tomat Tanpa Gula',70,16,2,0,20,10,2],
                ['Roti Gandum + Selai Kacang',180,22,7,7,140,6,3],
                ['Apel + Almond',150,20,3,6,5,15,4],
                ['Susu Rendah Lemak',110,12,8,3,100,12,0],
            ],
            'siang' => [
                ['Nasi Merah + Ikan Kembung + Sayur',520,64,34,14,380,5,7],
                ['Nasi + Ayam Bakar + Capcay',560,68,32,16,420,6,6],
                ['Nasi Merah + Tempe + Sup',480,60,22,15,300,4,8],
                ['Nasi + Telur Balado + Bayam',500,62,20,18,450,5,5],
                ['Nasi + Tahu + Tumis Buncis',460,58,18,14,320,4,6],
                ['Nasi Merah + Ayam Suwir + Brokoli',510,60,30,13,350,4,7],
                ['Nasi + Ikan Pepes + Sayur Asem',470,58,26,11,330,5,7],
                ['Nasi Merah + Daging Rendah Lemak + Kangkung',540,62,33,15,400,4,6],
                ['Nasi + Tumis Jamur + Tahu',450,60,16,12,310,5,7],
                ['Nasi Merah + Sup Ayam + Wortel',490,60,28,12,340,5,6],
            ],
            'selingan-sore' => [
                ['Jagung Rebus',130,27,4,2,15,5,4],
                ['Ubi Rebus',150,34,2,0,25,7,5],
                ['Salad Buah Tanpa Mayo',110,26,2,1,20,14,6],
                ['Edamame Kukus',160,14,12,7,30,3,8],
                ['Kacang Hijau Rebus',140,24,8,2,15,6,6],
                ['Buah Naga Potong',90,20,1,0,5,12,3],
                ['Singkong Kukus',160,38,1,0,20,3,3],
                ['Tahu Kukus Isi Sayur',120,10,9,6,180,3,4],
                ['Pir + Kacang Mete',150,22,3,6,8,14,4],
                ['Smoothie Alpukat Tanpa Gula',170,14,3,12,20,6,5],
            ],
            'malam' => [
                ['Nasi Merah + Tumis Brokoli + Ayam',440,54,26,12,330,4,8],
                ['Sup Ikan + Nasi',410,50,24,10,360,3,6],
                ['Nasi + Tahu Bacem + Sayur Asem',400,56,16,12,340,7,7],
                ['Pepes Tempe + Nasi Merah',420,55,19,13,280,4,9],
                ['Capcay Seafood + Nasi',450,52,28,14,480,5,7],
                ['Nasi Merah + Ayam Rebus + Labu Siam',430,54,27,11,320,4,7],
                ['Sup Tahu Bakso Ikan + Nasi',420,52,22,12,390,5,6],
                ['Nasi + Telur Dadar Sayur + Sup',440,56,19,15,360,5,6],
                ['Nasi Merah + Ikan Panggang + Buncis',430,52,29,11,300,3,7],
                ['Tumis Kangkung + Tempe + Nasi Merah',410,55,17,12,310,4,8],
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
