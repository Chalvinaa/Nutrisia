# Catatan Revisi Nutrisia (Oktober 2026)

## Perubahan pada sistem
1. **Fitur Log Aktivitas dihapus total**
   - Dihapus: model `LogAktivitas`, `KepalaGizi/LogController`, view log, route `/kepalagizi/log`, menu sidebar, kartu "Aktivitas Terbaru" di dashboard Operator, dan laporan "Log Aktivitas".
   - Semua pemanggilan `LogAktivitas::catat(...)` di controller dihapus.
   - Migrasi baru `2026_10_04_100000_drop_log_aktivitas_table.php` membuang tabel `log_aktivitas`.
2. **Pembagian kalori mengikuti Tabel 4.5 naskah**: 20 / 12,5 / 30 / 12,5 / 25 (%).
   - Diubah di fallback `NutritionService` dan migrasi awal `create_pembagian_makan_table`.
   - Migrasi baru `2026_10_04_110000_update_pembagian_makan_ke_12_5.php` memperbarui database yang sudah berjalan
     (hanya bila nilainya masih bawaan lama 10 dan 15; perubahan Operator tidak ditimpa).

3. **Batas gizi per menu dihapus** (natrium maks. 2.300 mg/hari x persentase waktu makan dan lemak maks. 30% energi).
   Semua menu dapat dimasukkan (manual maupun import). Dihapus: `BatasGiziService`, `config/batas_gizi.php`,
   pemeriksaan di `KepalaGizi/MenuController`, dan peringatan merah di halaman Data Menu.
   Aturan lain tetap: semua nilai gizi harus > 0, menu terpakai tidak bisa dihapus, dll.
4. **Gula dihapus dari menu**: kolom, form, tabel, import/template, laporan, dan data awal (seeder).
   Migrasi baru `2026_10_05_100000_drop_gula_from_menu.php` membuang kolom `gula`.
5. **Pembersihan kode yang tidak dipakai** (sudah dicek: tidak ada rujukan dari route, controller, view, seeder, maupun tes):
   - Controller: `Admin/DashboardController`, `ProfilController` (induk; yang dipakai `KepalaGizi/ProfilController` dan `PetugasGizi/ProfilController`).
   - Model: `Kondisi`, `DetailPasien`, `HasilRekomendasi`. Seeder: `KondisiSeeder`.
   - Tampilan lama: folder `resources/views/ahli-gizi/` (set lama; yang dipakai `petugasgizi/`), `layouts/ahli-gizi`, `kepalagizi/user/` (yang dipakai `kepalagizi/users/`),
     `kepalagizi/partials/`, `kepalagizi/profil.blade.php`, `kepalagizi/menu/form`, `kepalagizi/penyakit/form`, `petugasgizi/konsultasi/detail-moora`,
     `petugasgizi/pasien/dashboard`, `petugasgizi/riwayat/index`, `partials/bmi-skala`, `partials/kalori-skala`, `partials/brand`, `partials/head`, `partials/profil-form`, `partials/sidebar-footer`, `partials/topbar`, dan komponen `badge`, `empty`, `empty-state`, `modal`, `nutrient`, `textarea`, `stat-card`, `table`, `weight-box`.
6. **Teks form konsultasi**: keterangan "Pembagian kalori per waktu makan" tidak lagi ditulis tetap (10% dan 15%), tetapi mengikuti persentase yang diatur Operator.
7. **Tulisan "dipakai" (ikon gembok) pada kolom Aksi di Edit Pembagian Waktu Makan dihapus.** Tombol hapus untuk waktu makan yang belum dipakai menu
   dan perlindungan di server (waktu makan yang masih dipakai menu tidak dapat dihapus) tetap ada. Aturan total aktif 100% dan prefiks unik tidak berubah.
8. **Grafik garis baru di dashboard Ahli Gizi**: **Sebaran Umur per Penyakit Penyerta** (SVG murni, tanpa pustaka tambahan, data dari pasien terdaftar).
   Sumbu X = kelompok umur (<40, 40-49, 50-59, 60-69, >=70), sumbu Y = jumlah pasien, satu garis untuk setiap penyakit penyerta
   (termasuk "Tanpa Penyakit Penyerta"), tooltip saat titik disentuh.
   Diubah: `PetugasGizi/DashboardController` dan `petugasgizi/dashboard.blade.php`. Tes baru: `tests/Feature/DashboardAhliGiziTest`.
9. **Dashboard Ahli Gizi disederhanakan**: kartu "Konsultasi Terbaru" dan "Distribusi Penyakit Penyerta" dihapus, dan grafik garis
   Sebaran Umur per Penyakit Penyerta dinaikkan ke posisi tersebut (di bawah tiga tombol pintasan). Data yang tidak lagi dipakai ikut dibuang dari
   `PetugasGizi/DashboardController`.
10. **Halaman Edit Bobot: pilihan penyakit dikunci** (dinonaktifkan), karena satu penyakit memiliki satu set bobot. Nilainya tetap dikirim lewat input
    tersembunyi, dan `BobotController` selalu memakai penyakit dari alamat halaman (isian form yang berbeda diabaikan). Penambahan bobot baru
    (halaman Tambah Bobot) tidak berubah: penyakit tetap dipilih. Tes baru: `tests/Feature/KepalaGizi/BobotControllerTest`.
11. **Tombol "Unduh Excel" di halaman Data Menu (Operator)**: pada setiap tab waktu makan (Makan Pagi, Selingan Pagi, Makan Siang, Selingan Sore, Makan Malam)
    mengunduh **satu berkas Excel khusus waktu makan itu** (menu aktif dan nonaktif), jadi lima waktu makan = lima berkas terpisah, mis. `Menu-makan-pagi-2026-10-06.xlsx`.
    Kolom: Kode, Nama Menu, kandungan gizi, Status. Baris nonaktif diberi latar abu-abu; judul kolom dapat difilter; kolomnya juga terbaca oleh fitur Import.
    Memakai ekstensi `zip` bawaan PHP (tanpa pustaka tambahan): `app/Services/XlsxWriter.php`, `KepalaGizi/MenuController::export`, route `operator.menu.export` (`/kepalagizi/menu/{kategori}/export`).
    Tes baru: `tests/Feature/KepalaGizi/EksporMenuTest`. Jika muncul error "Class ZipArchive not found", aktifkan `extension=zip` di php.ini XAMPP.
12. **Perubahan setelah seminar (tampilan)**:
    - Nama peran pada tampilan diganti: **Operator -> Kepala Gizi**, **Ahli Gizi -> Petugas Gizi** (dan "Operator + Ahli Gizi" -> "Kepala Gizi dan Petugas Gizi"):
      judul halaman, topbar, tautan ganti peran, form dan filter user, laporan, halaman cetak, pesan kesalahan, dan email reset kata sandi.
      Pada tahap ini nilai peran di database, alamat URL, dan nama route belum diubah; semuanya disamakan kemudian pada butir 31.
    - Tulisan "Selamat datang, ..." di dashboard kini memakai **nama akun yang sedang login** (bukan nama peran).
    - Tes baru: `tests/Feature/NamaPeranTest`.
13. **Sequence diagram**: partisipan "Database" dihapus; lifeline model sudah mewakili data. (Perubahan dokumen saja, bukan kode sistem.)
14. **Tanpa ID auto increment, dan nama tabel/kolom disamakan dengan ERD (revisi penguji)**: kolom `id` angka dibuang dari semua tabel inti.
    Kunci utama memakai data unik yang sudah ada: `pasien` = **nik**, `user` = **email**, `menu` = **id_menu** (mis. MP17), `kriteria` = **id_kriteria** (mis. kalori),
    `waktu_makan` = **waktu_makan** (mis. pagi). Tabel tanpa data unik alami memakai kode buatan (bukan auto increment):
    `penyakit_penyerta` = **id_penyakit** (singkatan nama, mis. hipertensi) dan `konsultasi` = **id_konsultasi** (`KS-YYYYMMDD-NNN`).
    Tabel penghubung memakai kunci gabungan tanpa ID: `bobot` (id_penyakit + id_kriteria), `konsultasi_menu` (id_konsultasi + id_menu),
    `perhitungan_moora` (id_konsultasi + id_menu + id_kriteria). Kolom kunci tamu bernama sama dengan kunci yang diacu
    (mis. `konsultasi.nik`, `konsultasi.email`, `pasien.id_penyakit`).
    Nama tabel berubah mengikuti ERD: `users` -> `user`, `penyakit` -> `penyakit_penyerta`, `bobot_kriteria` -> `bobot`,
    `pembagian_makan` -> `waktu_makan`, `moora` -> `perhitungan_moora`.
    Seluruh relasi memakai kunci baru dengan `ON UPDATE CASCADE` (mengubah NIK atau email ikut memperbarui riwayatnya).
    `menu.waktu_makan` kini relasi sungguhan ke `waktu_makan`. Kriteria memakai kolom `urutan` untuk urutan tampil (sebelumnya mengikuti ID).
    Migrasi: `2026_10_12_100000_ganti_id_dengan_kunci_alami` memindahkan SEMUA data lama (diuji pada data contoh: jumlah baris sama, relasi utuh),
    dan berhenti sebelum mengubah apa pun bila ada data yang tidak memenuhi syarat (mis. pasien tanpa NIK). Sesi login direset (semua pengguna login ulang).
    Nama isian form dan parameter alamat (mis. `pasien_id`, `penyakit_id`) tidak diganti, tetapi nilainya kini NIK atau kode.
    **WAJIB: cadangkan database lebih dulu** (phpMyAdmin > pilih database > Export). Migrasi ini tidak dapat dibatalkan otomatis (`migrate:rollback` tidak mendukung).
15. **ERD digambar dari database**: nama tabel dan kolom pada `ERD-Nutrisia.png` identik dengan database (kolom bawaan Laravel
    `email_verified_at` dan `remember_token` pada tabel `user` tidak digambar). Penjelasan lengkap ada pada `Penjelasan-ERD-dan-Tabel-Nutrisia.docx`.
16. **Deskripsi penyakit digabung**: kolom `deskripsi_singkat` dibuang dan hanya `deskripsi` yang dipakai. `deskripsi_singkat` ternyata hanya salinan terpotong (60 karakter)
    dari `deskripsi` untuk daftar kartu penyakit (isian form selalu satu), jadi redundan. Daftar kini memotong `deskripsi` saat ditampilkan; halaman detail dan hasil
    konsultasi menampilkan teks lengkap. Migrasi `2026_10_12_110000_gabung_deskripsi_penyakit` menyalin teks singkat ke `deskripsi` bila `deskripsi` masih kosong
    (mis. data bawaan) sebelum kolom lama dibuang, sehingga tidak ada teks yang hilang. Tes baru: `tests/Feature/KepalaGizi/DeskripsiPenyakitTest`.
17. **Tabel user memakai NIP sebagai kunci utama**: kolom `nip` (NIP 18 digit, unik) menggantikan `email` sebagai kunci utama `user`, dan kunci tamu `konsultasi.email`
    diganti `konsultasi.nip`. **Email tetap ada (unik)** dan tetap dipakai untuk login dan reset kata sandi, sehingga cara masuk tidak berubah.
    Form Tambah dan Ubah User memiliki isian **NIP** (wajib, 18 digit angka, tidak boleh kembar); daftar user menampilkan NIP dan email dan dapat dicari lewat NIP.
    Migrasi `2026_10_12_120000_user_pakai_nip`: akun yang sudah ada diberi NIP SEMENTARA `TEMP-0001`, `TEMP-0002`, dst. dan ditandai "belum diisi".
    **Kepala Gizi perlu mengganti NIP sementara itu dengan NIP asli** lewat Manajemen User > Ubah; riwayat konsultasi ikut diperbarui otomatis (ON UPDATE CASCADE).
    Mengubah NIP akun yang sedang login membuat akun itu keluar dari sistem dan perlu login ulang. Seluruh sesi login direset saat migrasi.
    Akun contoh bawaan seeder: Kepala Gizi `198001012005012001` dan Petugas Gizi `199001012015012002` (NIP contoh, bukan NIP asli).
    Tes baru: `tests/Feature/KepalaGizi/NipUserTest`.
18. **Kolom umur pada pasien dibuang**: umur adalah atribut turunan yang dihitung dari `tanggal_lahir`, jadi menyimpannya membuat data ganda dan umur lama tidak ikut bertambah.
    Sekarang hanya `tanggal_lahir` (wajib diisi, NOT NULL) yang disimpan, dan `Pasien->umur` dihitung otomatis setiap dibaca (tampilan, perhitungan kalori, dan grafik dashboard tidak berubah).
    Umur pada konsultasi tetap disimpan sebagai salinan riwayat (`konsultasi.snap_umur`). Migrasi `2026_10_12_130000_hapus_umur_pasien` berhenti sebelum mengubah apa pun bila ada pasien
    tanpa tanggal lahir (agar umur lama tidak hilang). Tes baru: `tests/Feature/UmurPasienTest`.
19. **konsultasi.snap_umur diganti snap_tanggal_lahir**: sejajar dengan kolom snap_* lain yang meniru kolom pasien (jenis_kelamin, tanggal_lahir, berat_badan, tinggi_badan, aktivitas).
    Umur pada riwayat dan cetak dihitung dari `snap_tanggal_lahir` dan TANGGAL KONSULTASI dibuat (`Konsultasi::umurSaatKonsultasi()`), bukan dari hari ini, jadi umur riwayat tidak ikut bertambah
    dan tidak berubah bila tanggal lahir pasien dikoreksi kemudian. Migrasi `2026_10_12_140000_snap_tanggal_lahir` menyalin tanggal lahir pasien ke konsultasi lama dan berhenti sebelum
    mengubah apa pun bila umur lama tidak sama dengan hitungan dari tanggal lahir pada tanggal konsultasi. Tes baru: `tests/Feature/SnapTanggalLahirTest`.
20. **Bobot dan jenis kriteria disimpan pada riwayat (snap_bobot, snap_tipe)**: tabel `perhitungan_moora` kini menyimpan bobot dan jenis (cost/benefit) yang dipakai saat konsultasi.
    Halaman Detail Perhitungan pada riwayat sekarang dibaca dari data tersimpan (`MooraService::detailTersimpan`), BUKAN dihitung ulang dari pengaturan saat ini, sehingga angkanya tidak berubah
    bila bobot, jenis, atau data menu diperbarui kemudian. (Sebelumnya halaman itu menghitung ulang dengan pengaturan terbaru.) Konsultasi lama tanpa data tersimpan tetap dapat dibuka (dihitung ulang).
    Migrasi `2026_10_12_150000_snap_bobot_moora` mengisi konsultasi lama dari data yang sudah ada: bobot = terbobot / normalisasi, jenis = kombinasi cost/benefit yang menghasilkan kembali Yi tersimpan
    (diuji: hasil sama persis walau pengaturan bobot saat ini sudah diubah). Menu yang muncul pada detail perhitungan konsultasi mana pun kini juga tidak dapat dihapus (hanya dinonaktifkan).
    Pesan penolakan hapus menu dibedakan: "sudah masuk rekomendasi" (tujuh teratas) dan "ikut dihitung sebagai alternatif MOORA" (kandidat di luar tujuh teratas). Menu yang belum pernah
    dipakai pada konsultasi mana pun tetap dapat dihapus.
    Tes baru: `tests/Feature/RiwayatDetailTersimpanTest`.
21. **Tiga tabel penghubung memiliki kunci utama sendiri**: `bobot` (`id_bobot`, BB-0001), `konsultasi_menu` (`id_konsultasi_menu`, KM-000001), dan `perhitungan_moora`
    (`id_perhitungan_moora`, PM-000001) kini memakai satu kolom kode buatan sebagai kunci utama (bukan auto increment). Kolom yang sebelumnya membentuk kunci gabungan menjadi kunci tamu biasa dan
    pasangannya tetap dijaga unik oleh database (bobot: id_penyakit + id_kriteria; konsultasi_menu: id_konsultasi + id_menu; perhitungan_moora: id_konsultasi + id_menu + id_kriteria).
    Kode dibuat oleh `App\Support\KodeUrut`; bobot ditulis lewat `Penyakit::setBobot()` (kode bobot yang ada dipertahankan saat bobot diubah). Tes baru: `tests/Feature/KunciSendiriTest`.
22. **No. RME menjadi kunci utama pasien**: kolom `no_erm` (Nomor Rekam Medis, unik, huruf/angka/titik/tanda hubung, maks. 20 karakter) menggantikan `nik` sebagai kunci utama `pasien`; NIK tetap unik
    sebagai kolom biasa. `konsultasi.nik` diganti `konsultasi.no_erm`. Form pasien memiliki isian No. RME; daftar pasien menampilkan dan mencari lewat No. RME dan NIK; import Excel mewajibkan kolom
    "no rme" dan menolak baris yang NIK-nya sudah dimiliki pasien lain. Migrasi `2026_10_12_160000_pk_sendiri_dan_no_erm` memberi pasien lama No. RME SEMENTARA (`TEMP-RME-0001`, dst.) yang ditandai
    "belum diisi"; petugas perlu menggantinya dengan No. RME asli lewat Data Pasien > Ubah (riwayat ikut diperbarui otomatis, ON UPDATE CASCADE). File uji import (`Uji-Import-Excel.zip`) sudah diperbarui.
    Tes baru: `tests/Feature/NoErmPasienTest`.
23. **Label nomor rekam medis: No. RME**: seluruh tampilan (form pasien, daftar, detail, pesan kesalahan, panduan dan templat import) memakai label "No. RME (Nomor Rekam Medis Elektronik)".
    Nama kolom di database tetap `no_erm` (ERD tidak berubah). Import menerima judul kolom "no rme" dan juga judul lama "no erm". Nomor sementara pasien lama berawalan `TEMP-RME-`
    (awalan lama `TEMP-ERM-` tetap dikenali). Berkas `Uji-Import-Excel.zip` sudah memakai judul "no rme".
24. **Ukuran dan tipe kolom disesuaikan**: nik CHAR(16); nip VARCHAR(18); pasien.nama VARCHAR(100), alamat VARCHAR(150), kelurahan/kecamatan VARCHAR(50); user.name VARCHAR(100), username VARCHAR(50),
    email VARCHAR(100); menu.nama VARCHAR(150), id_menu VARCHAR(10); kriteria.id_kriteria VARCHAR(20), nama VARCHAR(30); penyakit_penyerta.id_penyakit dan nama VARCHAR(60); waktu_makan.waktu_makan dan label
    VARCHAR(30); konsultasi.id_konsultasi VARCHAR(20), status_gizi VARCHAR(30), snap_aktivitas ENUM (sama dengan pasien.aktivitas). Kolom kunci dan kunci tamu diubah bersamaan (tipe selalu sama; diuji otomatis).
    Batas validasi form dan import disesuaikan; baris import yang tidak muat ditolak dengan pesan (tidak dipotong diam-diam). password dan sandi_terakhir sengaja tetap VARCHAR(255).
    Migrasi `2026_10_12_170000_ukuran_kolom_disesuaikan` memeriksa data lebih dulu dan berhenti sebelum mengubah apa pun bila ada data yang tidak muat. Tes baru: `tests/Feature/UkuranKolomTest`.
25. **Label peran ganda dirapikan**: pilihan "Keduanya (Kepala Gizi + Petugas Gizi)" pada form dan filter user menjadi **"Kepala Gizi dan Petugas Gizi"**. Nilai peran di database
    tetap `keduanya`; hanya tulisan yang berubah (`User::roleLabel()`, form Tambah dan Ubah User, filter daftar user). Label lama masih diterima oleh validasi. Tes `NamaPeranTest` disesuaikan.
26. **"Sarapan" diganti "Makan Pagi"** pada seluruh tampilan: tab menu, hasil rekomendasi, riwayat, cetak, laporan, dan nama berkas unduhan Excel (`Menu-makan-pagi-...xlsx`).
    Tulisan itu berasal dari label waktu makan pada tabel `waktu_makan`, jadi yang diubah adalah datanya: migrasi `2026_10_12_180000_label_makan_pagi` mengganti label "Sarapan" pada waktu makan `pagi`
    (hanya bila masih bernilai tepat "Sarapan"), dan data awal pada migrasi pembuat tabel ikut diubah untuk pemasangan baru. Kode menu (MP1, MP2, ...) dan kunci `pagi` tidak berubah.
    Tes baru: `tests/Feature/LabelMakanPagiTest`.
27. **Filter periode pada Detail Laporan**: laporan kini langsung menampilkan **seluruh riwayat** (kotak tanggal kosong). Sebelumnya rentang bawaan dikunci 01/06/2026 sampai 31/07/2026, sehingga tabel kosong bila data
    berada di luar rentang itu. Isi tanggal "dari" dan/atau "sampai" untuk memfilter (boleh salah satu); tombol **Reset** hanya muncul saat ada tanggal terisi dan mengosongkannya kembali. Judul cetak/PDF menampilkan
    "Periode: Semua riwayat" atau rentang yang dipilih. Perubahan hanya pada tampilan (`resources/views/kepalagizi/laporan/show.blade.php`), tanpa migrasi.
28. **Tampilan tabel Detail Laporan dirapikan**: kolom pertama (mis. Nama Menu yang panjang) kini turun baris di dalam kotak selebar maksimal 380 px sehingga kolom lain tidak terpotong dan tidak perlu menggeser ke samping;
    judul dan isi kolom rata tengah. Tulisan "Laporan ini tidak difilter berdasarkan tanggal." dihapus. Berlaku untuk ketiga laporan (pasien, konsultasi, menu). Hanya tampilan; tanpa migrasi dan tanpa `npm run build`.
29. **Cetak/PDF laporan: tabel tidak lagi dipindah seluruhnya ke halaman 2.** Penyebabnya aturan cetak `page-break-inside: avoid` pada elemen tabel, sehingga tabel panjang (mis. 136 menu) tidak muat di halaman 1
    dan seluruhnya pindah, meninggalkan halaman 1 hanya berisi kop surat. Kini tabel mengalir mulai halaman 1 dan baris judul kolom diulang pada tiap halaman (`resources/views/kepalagizi/laporan/show.blade.php`; tanpa `npm run build`).
    **Tombol "Unduh Excel" pada halaman Data Menu dihapus** (unduh/cetak dilakukan dari halaman Laporan); halaman Data Menu kini hanya memiliki Import Excel dan Tambah Menu. Rute dan fungsi ekspor di server
    (`kepalagizi.menu.export`) tidak dihapus tetapi tidak lagi dipanggil dari tampilan.
30. **No. RME: tepat 8 digit angka, ditulis apa adanya** (mis. 00084731; nol di depan tidak ditambah maupun dibuang). Nomor kurang dari atau lebih dari 8 digit, atau yang memuat huruf, spasi, atau tanda hubung,
    **tidak dapat disimpan** (form maupun import; validasi `digits:8`). Kolom `pasien.no_erm` dan `konsultasi.no_erm` menjadi VARCHAR(8); isian form bertipe angka (tepat 8). Nomor sementara lama `TEMP-RME-0003` diganti
    `T0000003` oleh migrasi `2026_10_12_190000_no_rme_maks_delapan_digit` (tetap ditandai "belum diisi"; riwayat ikut berpindah otomatis). Migrasi berhenti sebelum mengubah apa pun bila ada No. RME yang bukan angka
    1-8 digit; data lama dengan 1-7 digit tidak diubah dan perlu dilengkapi menjadi 8 digit saat diubah. Import Excel: tulis kolom No. RME sebagai TEKS agar nol di depan tidak hilang (84731 tidak akan otomatis menjadi 00084731).
    Tes `NoErmPasienTest` dan `UkuranKolomTest` disesuaikan.
31. **Nama peran disamakan di seluruh kode** (bukan hanya tampilan). Semua yang tadinya memakai Operator / Ahli Gizi kini memakai Kepala Gizi / Petugas Gizi:
    | Bagian | Sebelumnya | Sekarang |
    |---|---|---|
    | Folder dan namespace controller | `Controllers/Operator`, `Controllers/AhliGizi` | `Controllers/KepalaGizi`, `Controllers/PetugasGizi` |
    | Folder tampilan, layout, dan partial | `views/operator`, `views/ahligizi`, `layouts/operator`, `layouts/ahligizi` | `views/kepalagizi`, `views/petugasgizi`, `layouts/kepalagizi`, `layouts/petugasgizi` |
    | Nama rute | `operator.*`, `ahligizi.*` | `kepalagizi.*`, `petugasgizi.*` |
    | Alamat halaman | `/operator/...`, `/ahli-gizi/...` | `/kepala-gizi/...`, `/petugas-gizi/...` |
    | Nilai peran di database (`user.role`) | `operator`, `ahli_gizi`, `keduanya` | `kepala_gizi`, `petugas_gizi`, `keduanya` |
    | Middleware | `role:operator`, `role:ahli_gizi` | `role:kepala_gizi`, `role:petugas_gizi` |
    | Method dan relasi | `isOperator()`, `isAhliGizi()`, relasi `ahliGizi` | `isKepalaGizi()`, `isPetugasGizi()`, relasi `petugasGizi` |
    | Folder dan nama tes | `tests/Feature/Operator`, `DashboardAhliGiziTest`, `akunOperator()`, `akunAhliGizi()` | `tests/Feature/KepalaGizi`, `DashboardPetugasGiziTest`, `akunKepalaGizi()`, `akunPetugasGizi()` |
    Tulisan "OPERATOR" dan "AHLI GIZI" pada kepala sidebar (yang sebelumnya terlewat) juga menjadi "KEPALA GIZI" dan "PETUGAS GIZI".
    Migrasi `2026_10_12_200000_samakan_nama_peran` mengubah kolom `user.role` (ENUM) dan menyalin nilainya (operator -> kepala_gizi, ahli_gizi -> petugas_gizi) tanpa kehilangan akun; aman diulang.
    Akibat: alamat bookmark lama (`/operator/...`, `/ahli-gizi/...`) tidak berlaku lagi. Perhitungan tidak berubah. Hasil uji: seluruh tes lulus.
32. **Perbaikan: daftar Bobot Kriteria menampilkan 0,00 untuk semua penyakit.** Penyebabnya sisa kode lama setelah kunci utama diganti `id` -> `id_kriteria`/`id_penyakit` (revisi 1): halaman daftar mencocokkan
    kriteria dengan kunci `id` yang sudah tidak ada, sehingga bobot selalu terbaca 0,00 dan jenis memakai bawaan; halaman Edit juga membuat pilihan penyakit dengan kunci `id` sehingga nama penyakit yang tampil
    pada pilihan bisa keliru. Data bobot di database tidak pernah rusak (bobot tersimpan benar). Perbaikan: `resources/views/kepalagizi/bobot/index.blade.php` (`keyBy` memakai kunci model) dan
    `resources/views/kepalagizi/bobot/edit.blade.php` (`pluck('nama', 'id_penyakit')`). Tes baru `tests/Feature/KepalaGizi/DaftarBobotTampilTest` (3 kasus; terbukti gagal tanpa perbaikan). Tanpa migrasi.

## Sudah sesuai naskah (tidak diubah)
- Klasifikasi IMT dan faktor koreksi (Tabel 4.1): <18,5 +20%, 18,5-22,9 0%, 23,0-24,9 -10%, 25,0-29,9 -20%, >=30 -30%.
- Koreksi umur (Tabel 4.2): >=70 -20%, 60-69 -10%, 40-59 -5%, <40 0%.
- Aktivitas fisik (PERKENI 2024, Tabel 17): Istirahat 10%, Ringan 20%, Sedang 30%, Berat 40%, Sangat Berat 50%.

## Perbaikan yang perlu dilakukan di NASKAH
- Tabel 4.1, baris Dengan Risiko: tulis 23,0 - 24,9 (bukan >= 23,0).
- Tabel 2.2: Obesitas I = 25,0 - 29,9; samakan penulisan "Obesitas".
- Tabel 4.2: tulis batas umur <40, 40-59, 60-69, >=70.
- Tabel 4.3: tambahkan baris Ringan +20% dan ubah Sedang menjadi +30%.

## Cara memasang (cepat)
0. Setelah zip diekstrak ke folder proyek, klik dua kali **`HAPUS-FILE-LAMA.bat`** untuk menghapus otomatis 50 file lama yang sudah tidak dipakai, lalu ikuti pertanyaan untuk menjalankan migrasi. Langkah manual di bawah tetap berlaku jika tidak memakai berkas itu.

## Cara memasang
1. Salin isi zip ke folder proyek (`vendor`, `node_modules`, `.git`, dan `.env` tidak ikut, jadi tidak tertimpa).
2. Hapus manual file lama (termasuk daftar pada butir 5 di atas): `app/Services/BatasGiziService.php`, `config/batas_gizi.php`, `tests/Unit/BatasGiziServiceTest.php`, `app/Models/LogAktivitas.php`,
   `app/Http/Controllers/KepalaGizi/LogController.php`, `resources/views/kepalagizi/log.blade.php`,
   folder `resources/views/kepalagizi/log-activity`.
3. Nyalakan MySQL (XAMPP), lalu jalankan:
   `php artisan migrate` dan `php artisan optimize:clear`
   (jangan memakai `migrate:fresh` agar data tidak hilang).
