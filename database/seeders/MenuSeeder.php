<?php
namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, kalori, karbo, protein, lemak, natrium, gula, serat] — 20 menu / waktu makan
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
                ['Nasi Merah + Telur Ceplok + Tumis Kangkung',360,50,15,12,300,4,6],
                ['Bubur Kacang Hijau Tanpa Santan',290,52,10,4,60,10,7],
                ['Roti Gandum + Alpukat + Telur',340,36,14,16,280,4,7],
                ['Nasi Merah + Ikan Tongkol + Tumis Sawi',400,50,28,10,340,3,6],
                ['Nasi Tim + Tahu + Brokoli',320,48,14,8,250,4,6],
                ['Ketupat Sayur Rendah Santan',350,52,10,11,360,6,5],
                ['Nasi Merah + Ayam Suwir + Tumis Labu',380,50,24,9,300,4,6],
                ['Oatmeal + Susu Rendah Lemak + Chia',300,42,12,7,110,9,7],
                ['Nasi + Pepes Tahu + Sup Wortel',330,50,13,9,280,5,6],
                ['Nasi Merah + Telur Rebus + Tumis Buncis',350,50,17,9,290,3,6],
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
                ['Melon Potong',80,20,1,0,15,15,2],
                ['Edamame Rebus',130,11,11,5,25,3,6],
                ['Puding Chia Susu Rendah Lemak',140,16,7,5,70,8,4],
                ['Jambu Biji Merah',90,21,1,1,5,13,5],
                ['Roti Gandum + Pisang',170,34,4,2,120,12,4],
                ['Yoghurt + Granola Rendah Gula',160,22,7,4,55,9,3],
                ['Tahu Isi Kukus',130,12,8,6,170,3,4],
                ['Jus Wortel Tanpa Gula',75,17,1,0,50,11,3],
                ['Kentang Rebus + Telur',160,24,8,4,90,3,3],
                ['Apel Hijau + Selai Kacang',165,22,5,7,60,14,4],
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
                ['Nasi Merah + Ayam Panggang + Gado-gado',540,60,30,16,400,5,8],
                ['Nasi + Pepes Ikan + Tumis Kangkung',480,60,26,10,330,4,7],
                ['Nasi Merah + Tahu Tempe + Sayur Lodeh',500,62,20,16,340,5,8],
                ['Nasi + Sup Ayam Jamur + Wortel',470,58,26,11,350,4,6],
                ['Nasi Merah + Ikan Bakar + Karedok',520,58,30,14,360,4,8],
                ['Nasi + Cumi Tumis + Buncis',500,60,28,13,420,5,6],
                ['Nasi Merah + Telur Pindang + Bayam',480,58,22,14,380,4,6],
                ['Nasi + Ayam Rica Rendah Minyak + Sawi',510,60,30,13,360,5,6],
                ['Nasi Merah + Tahu Kukus + Sup Oyong',450,58,18,11,300,4,7],
                ['Nasi + Daging Semur Rendah Lemak + Capcay',530,62,30,15,410,6,6],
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
                ['Pisang Rebus + Kacang',150,30,4,3,10,13,4],
                ['Puding Labu Kuning',120,26,2,2,60,8,3],
                ['Kolak Ubi Tanpa Gula',150,34,2,1,40,9,4],
                ['Tempe Panggang',140,12,10,7,150,2,4],
                ['Semangka Potong',70,17,1,0,5,13,1],
                ['Talas Kukus',150,35,2,0,15,3,4],
                ['Kacang Almond + Kismis',170,18,5,9,5,14,4],
                ['Jus Buah Naga Tanpa Gula',90,21,1,0,10,13,3],
                ['Bubur Sumsum Rendah Gula',140,28,3,3,80,7,2],
                ['Salad Sayur + Telur Rebus',130,10,9,7,120,3,5],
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
                ['Nasi Merah + Ikan Kukus + Tumis Sawi',410,52,26,9,300,3,7],
                ['Sup Ayam Bening + Nasi',400,50,24,9,340,3,6],
                ['Nasi + Tahu Panggang + Sayur Bening',390,54,15,10,300,4,7],
                ['Pepes Ikan + Nasi Merah + Buncis',420,52,27,10,290,3,7],
                ['Nasi + Telur Balado Rendah Minyak + Kangkung',430,54,18,13,360,5,6],
                ['Nasi Merah + Ayam Suwir + Sup Oyong',420,52,25,10,320,4,7],
                ['Tumis Tempe + Nasi Merah + Sayur Asem',410,55,18,11,300,4,8],
                ['Nasi + Sup Bakso Ikan + Wortel',420,52,22,11,390,5,6],
                ['Nasi Merah + Ikan Panggang + Tumis Labu',420,52,28,10,300,3,7],
                ['Nasi + Cah Brokoli Udang + Tahu',430,52,26,12,410,4,7],
            ],
        ];
        foreach ($set as $waktu => $items) {
            foreach ($items as [$nama,$kal,$kar,$pro,$lem,$nat,$gul,$ser]) {
                Menu::updateOrCreate(
                    ['nama' => $nama, 'waktu_makan' => $waktu],
                    ['kalori'=>$kal,'karbohidrat'=>$kar,'protein'=>$pro,'lemak'=>$lem,
                     'natrium'=>$nat,'gula'=>$gul,'serat'=>$ser,
                     'aktif'=>true]
                );
            }
        }
    }
}
