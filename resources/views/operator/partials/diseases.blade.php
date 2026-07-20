@php
  // Frontend-only sample data. In production this comes from the DB (criteria_disease pivot).
  $criteria = [
    ['key'=>'kalori','label'=>'Kalori','short'=>'KALORI','type'=>'cost'],
    ['key'=>'karbohidrat','label'=>'Karbohidrat','short'=>'KARBO','type'=>'cost'],
    ['key'=>'protein','label'=>'Protein','short'=>'PROTEIN','type'=>'benefit'],
    ['key'=>'lemak','label'=>'Lemak','short'=>'LEMAK','type'=>'cost'],
    ['key'=>'natrium','label'=>'Natrium','short'=>'NATRIUM','type'=>'cost'],
    ['key'=>'serat','label'=>'Serat','short'=>'SERAT','type'=>'benefit'],
  ];
  $diseases = [
    ['id'=>'hipertensi','nama'=>'Hipertensi','aktif'=>true,'desc'=>'Batasi natrium, tingkatkan kalium.','by'=>'Rina Astuti','date'=>'12 Jul 2026','w'=>[0.15,0.20,0.15,0.15,0.25,0.10]],
    ['id'=>'nefropati','nama'=>'Nefropati Diabetik','aktif'=>true,'desc'=>'Batasi protein & natrium sesuai tahap.','by'=>'Rina Astuti','date'=>'10 Jul 2026','w'=>[0.15,0.15,0.25,0.15,0.20,0.10]],
    ['id'=>'jantung','nama'=>'Jantung/Kardiovaskular','aktif'=>true,'desc'=>'Rendah lemak jenuh & natrium.','by'=>'Bagas Nugroho','date'=>'08 Jul 2026','w'=>[0.20,0.15,0.15,0.25,0.15,0.10]],
    ['id'=>'neuropati','nama'=>'Neuropati Diabetik','aktif'=>true,'desc'=>'Kontrol gula darah, cukup vitamin B.','by'=>'Rina Astuti','date'=>'06 Jul 2026','w'=>[0.20,0.20,0.15,0.15,0.15,0.15]],
    ['id'=>'retinopati','nama'=>'Retinopati Diabetik','aktif'=>true,'desc'=>'Kendalikan glukosa & tekanan darah.','by'=>'Bagas Nugroho','date'=>'05 Jul 2026','w'=>[0.20,0.20,0.15,0.15,0.20,0.10]],
    ['id'=>'ulkus','nama'=>'Ulkus Diabetikum','aktif'=>true,'desc'=>'Tinggi protein untuk penyembuhan luka.','by'=>'Rina Astuti','date'=>'04 Jul 2026','w'=>[0.15,0.15,0.30,0.15,0.15,0.10]],
    ['id'=>'tanpa','nama'=>'Tanpa Penyakit Penyerta','aktif'=>true,'desc'=>'Diet diabetes standar tanpa penyesuaian khusus.','by'=>'Rina Astuti','date'=>'01 Jul 2026','w'=>[0.20,0.20,0.15,0.15,0.15,0.15]],
  ];
@endphp
