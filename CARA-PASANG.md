# Nutrisia SPK — Frontend (v46) + Backend Tersambung


## PEMBARUAN TERAKHIR: nama peran disamakan di seluruh kode (butir 31)
1. Cadangkan database (phpMyAdmin > Export).
2. Timpa semua berkas dari zip, lalu klik dua kali `HAPUS-FOLDER-LAMA-NAMA-PERAN.bat` (dari folder utama proyek) untuk membuang folder lama. Atau hapus manual (folder `Controllers/Operator` dan `Controllers/AhliGizi` diganti `KepalaGizi` dan `PetugasGizi`; HAPUS folder lama
   `app/Http/Controllers/Operator`, `app/Http/Controllers/AhliGizi`, `resources/views/operator`, `resources/views/ahligizi`,
   `resources/views/partials/operator`, `resources/views/partials/ahligizi`, `resources/views/layouts/operator.blade.php`,
   `resources/views/layouts/ahligizi.blade.php`, `tests/Feature/Operator`, dan `tests/Feature/DashboardAhliGiziTest.php`).
3. `php artisan migrate`  (satu migrasi baru: `samakan_nama_peran`), lalu `php artisan optimize:clear` dan `php artisan view:clear`.
4. Login ulang. Alamat baru: `/kepala-gizi/dashboard` dan `/petugas-gizi/dashboard` (bookmark lama tidak berlaku).

Frontend v46 yang kamu unggah, kini SUDAH tersambung ke backend:
model, controller, route (nama `petugasgizi.*` / `kepalagizi.*`), service MOORA,
seeder, dan middleware peran. Semua tampilan membaca data asli dari database.

Target: Laravel 12 / PHP 8.4+ · MySQL · Tailwind v4 (Vite).

## 1. Salin ke project
Salin folder berikut menimpa/menambah ke `D:\nutrisia`:
    app\*            → app\            (Models, Services, Http\Controllers, Http\Middleware)
    database\*       → database\       (migrations, seeders)
    routes\web.php   → routes\web.php  (timpa)
    resources\*      → resources\      (views, css, js — timpa; INI frontend v46)

## 2. Middleware 'role' (bootstrap/app.php)
    ->withMiddleware(function (Illuminate\Foundation\Configuration\Middleware $middleware) {
        $middleware->alias(['role' => App\Http\Middleware\EnsureUserRole::class]);
    })

## 3. Database (.env) + migrasi
    DB_CONNECTION=mysql
    DB_DATABASE=nutrisia
    DB_USERNAME=root
    DB_PASSWORD=
Lalu:  php artisan migrate:fresh --seed

(Opsional, agar nama bulan Indonesia: set APP_LOCALE=id di .env)

## 4. Tailwind v4 (WAJIB — frontend ini pakai @vite, bukan CDN)
    npm install
    npm run dev        # biarkan berjalan
Di terminal lain:
    php artisan serve --port=9000

## 5. Login
    Kepala Gizi  → operator / password
    Petugas Gizi → ahligizi / password

## Catatan penting
- Menu menyimpan 6 nilai gizi (kalori, karbohidrat, protein, lemak, natrium, serat)
  sesuai 6 KRITERIA MOORA. Kolom gula sudah dihapus.
- Alur Petugas Gizi: Konsultasi → pilih pasien → (Konsultasi Baru) tinjau data →
  Lihat Hasil (MOORA, skor Yi asli) → Simpan → tampil di Riwayat. Cetak via tombol.
- Bobot Kriteria: 1 "set" = 1 penyakit. Tambah/Edit dgn validasi total 100% live.
- Import Excel di Manajemen Menu masih berupa UI (belum ada handler) — bisa
  ditambah nanti bila diperlukan.

## Login (diperbarui)
Halaman login kini HANYA meminta **email + password**. Tidak ada lagi tombol
"Masuk sebagai Petugas Gizi / Kepala Gizi" — sistem membaca kolom `users.role` dan
mengarahkan sendiri:
    role = kepala_gizi   → /kepala-gizi/dashboard
    role = petugas_gizi  → /petugas-gizi/dashboard

Perilaku tambahan:
- Password salah / email tidak terdaftar → "Email atau password salah."
- Akun dinonaktifkan Kepala Gizi        → "Akun Anda dinonaktifkan. Hubungi Kepala Gizi."
- Maksimal 5 percobaan gagal per menit (anti brute force).
- Centang "Ingat saya" untuk sesi yang lebih lama.
- Bila user membuka area yang bukan haknya, otomatis dialihkan ke dashboard-nya
  sendiri (bukan halaman 403).
- Logout mengembalikan ke halaman login beserta pesan konfirmasi.

## Import Menu dari Excel/CSV (SUDAH BERFUNGSI)
Kepala Gizi → Manajemen Menu → pilih kategori → tombol **Import Excel**.

- Format didukung: **.xlsx** dan **.csv** (maks 5 MB). Format .xls lama tidak
  didukung — simpan ulang sebagai .xlsx/.csv.
- Tanpa paket tambahan (tidak perlu composer require). .xlsx dibaca memakai
  ekstensi PHP `zip` + `simplexml`. Bila `zip` belum aktif di php.ini, aplikasi
  memberi pesan jelas dan kamu tetap bisa memakai .csv.
- Baris pertama = judul kolom. Nama kolom toleran terhadap variasi, mis.
  "Nama Menu"/"nama", "Kal"/"kalori", "Karbo"/"karbohidrat", "Nat"/"natrium".
- Nilai boleh berisi satuan dan desimal koma: "320 mg", "10,5 g" → dibaca benar.
- CSV boleh dipisah koma, titik-koma, atau tab; BOM UTF-8 ditangani.
- Menu dengan NAMA SAMA pada kategori itu akan DIPERBARUI (bukan digandakan).
- Baris tanpa nama atau bernilai bukan angka akan DILEWATI, dan alasannya
  ditampilkan setelah proses (maks 8 baris pertama).

## Bobot & Jenis (Cost/Benefit) PER PENYAKIT — diperbarui
Keduanya kini tersimpan di pivot `bobot_kriteria (penyakit_id, kriteria_id, bobot, tipe)`,
sehingga SATU kriteria bisa berbeda sifat antar penyakit.

Kepala Gizi → Bobot Kriteria → Edit:
- Kolom "Jenis" kini berupa PILIHAN (Cost / Benefit), bukan lagi label mati.
- Tombol Simpan nonaktif bila total bobot ≠ 1.00 ATAU tidak ada satu pun Benefit.
- Validasi yang sama juga diperiksa ulang di server (tidak bisa ditembus).

Contoh yang sudah diisi seeder (justifikasi klinis):
- Protein = BENEFIT pada Ulkus Diabetikum  → menu protein tinggi naik peringkat
- Protein = COST    pada Nefropati Diabetik → menu protein tinggi turun peringkat

Perhitungan MOORA membaca `tipe` dari pivot penyakit tersebut. Bila suatu
kriteria belum diatur, sistem memakai jenis bawaan di tabel `kriteria`.

PENTING: jalankan ulang `php artisan migrate:fresh --seed` agar kolom `tipe`
pada tabel bobot_kriteria terbentuk.

## Struktur tabel users (disesuaikan dengan ERD)
    id, name, username, email (UNIQUE, untuk login), password,
    role (kepala_gizi | petugas_gizi | keduanya), is_active, timestamps

- LOGIN memakai **email + password**; peran dibaca dari kolom `role`.
- Kolom `aktif` diganti menjadi **`is_active`** agar sama dengan ERD.
- Username tetap ada (sesuai ERD) sebagai identitas tampilan, bukan untuk login.
- Form Manajemen User kini punya kolom **Email** (wajib & unik).
- Pencarian user di daftar memakai nama / email.

Akun bawaan seeder:
    operator@nutrisia.id  / password   (Rina Astuti)
    ahligizi@nutrisia.id  / password   (Chalvina Rahayu)

WAJIB jalankan ulang: php artisan migrate:fresh --seed

## Revisi bagian Kepala Gizi
1. **Minimal satu Kepala Gizi aktif.** Kepala Gizi terakhir yang aktif tidak dapat
   dinonaktifkan, dan perannya tidak dapat diubah menjadi Petugas Gizi. Kepala Gizi
   juga tidak dapat menonaktifkan akunnya sendiri.
2. **Profil kini sinkron.** Sebelumnya halaman Profil memakai data contoh
   (hardcoded), dan nama field form tidak cocok dengan controller ('nama' vs
   'name', 'password_baru' vs 'password') sehingga perubahan tidak tersimpan.
   Kini Profil membaca akun yang login, serta menampilkan email.
3. **Sidebar tanpa dropdown.** "Manajemen Menu" langsung menuju halamannya
   (kategori dipilih lewat tab di dalam halaman).
4. **Hapus menu.** Tombol Hapus ditambahkan di samping Nonaktifkan.
   - Menu yang BELUM pernah dipakai konsultasi → dapat dihapus permanen.
   - Menu yang SUDAH dipakai → muncul peringatan dan penghapusan ditolak
     (dicegah di sisi tampilan maupun server), agar riwayat konsultasi utuh.
     Gunakan Nonaktifkan agar menu tidak muncul pada rekomendasi baru.
5. **Aksi berupa ikon** pada Manajemen Menu: Edit (pensil),
   Aktifkan/Nonaktifkan (centang/silang), Hapus (tong sampah).

## Revisi lanjutan Kepala Gizi (v50)
1. **Tambah Set Bobot** — penyakit yang sudah punya bobot tetap tampil di
   dropdown tetapi tidak dapat dipilih (diberi keterangan "sudah punya bobot").
   Dicegah juga di server; untuk mengubah gunakan menu Edit.
2. **Laporan Data Pasien** — ditambah kolom "Terakhir Konsultasi"
   (berisi "Belum pernah" bila pasien belum pernah dikonsultasikan).
3. **Laporan Data Menu** — dapat difilter per waktu makan lewat tab.
   Judul laporan dan hasil unduhan mengikuti filter yang sedang aktif.
4. **Pagination** — semua tabel besar (pasien, menu, user, riwayat, konsultasi,
   laporan) kini menampilkan 10 baris per halaman, dengan tombol
   nomor halaman dan pilihan 10/25/50 per halaman. Pencarian & filter tetap
   berjalan; halaman otomatis menyesuaikan bila hasil menyusut.
5. **Cetak lanskap** — laporan berkolom banyak (mis. Data Menu) otomatis dicetak
   A4 lanskap agar tidak terpotong, dengan ukuran huruf & jarak sel yang
   disesuaikan. Saat Export PDF, seluruh baris ikut tercetak (tidak terbatas
   halaman yang sedang dilihat).

## Hapus Penyakit Penyerta (v52)
Kartu penyakit kini punya dua ikon aksi di kanan bawah:
- Silang / centang → Nonaktifkan atau Aktifkan
- Tong sampah     → Hapus permanen

Aturan hapus (sama seperti menu):
- Penyakit yang BELUM dipakai (tidak ada pasien maupun riwayat konsultasi yang
  merujuk) → dapat dihapus. Bobot kriterianya ikut terhapus.
- Penyakit yang SUDAH dipakai → muncul peringatan berisi jumlah pasien dan
  riwayat konsultasi yang memakainya, lalu penghapusan ditolak (dicegah di
  tampilan maupun di server). Gunakan Nonaktifkan agar tidak dipilih lagi
  pada data baru, tanpa merusak riwayat.

## Revisi Petugas Gizi (v53)
1. **Laporan Data Konsultasi** — kolom "Menu Terpilih (Pagi)" dihapus.
   Kolom kini: Tanggal, Pasien, Penyakit Penyerta, Kebutuhan Kalori, Petugas Gizi.
2. **Tombol Konsultasi** — sebelumnya baris tabel memakai klik-baris (@click) yang
   tidak selalu memicu navigasi. Diganti tombol "Konsultasi" nyata (link) per
   baris, sehingga pasti membuka halaman konsultasi pasien tersebut.
3. **Profil Petugas Gizi** — informasi akun (nama, username, email, peran) kini
   read-only; hanya Kepala Gizi yang dapat mengubahnya lewat Manajemen User.
   Petugas Gizi hanya dapat mengubah password. Pembatasan ini diberlakukan di
   tampilan (form nama dihapus) dan di server (update nama ditolak).
   Profil Kepala Gizi tetap dapat mengubah namanya sendiri.

## Alur Konsultasi diperbarui (v56)
Alur kini bertahap sesuai permintaan:
1. Konsultasi → pilih pasien (tombol "Konsultasi" per baris).
2. Halaman ringkasan pasien (BMI, kalori, bobot) → tombol "Tambah Konsultasi Baru".
3. Halaman DATA PASIEN yang bisa diedit (JK, umur, BB, TB, aktivitas, penyakit
   penyerta). Perubahan di sini TERSIMPAN ke data pasien. → tombol
   "Jalankan Perhitungan MOORA".
4. Halaman HASIL: rekomendasi TOP 7 menu per waktu makan beserta skor Yi.

Perubahan pendukung:
- Menu ditambah menjadi 10 per waktu makan (total 50), agar top 7 bermakna.
  Jalankan: php artisan db:seed --class=MenuSeeder  (aman diulang).
- Rekomendasi MOORA kini mengambil 7 teratas (sebelumnya 5).
- Tombol "Kembali" tersedia di setiap halaman alur (ringkasan → pilih pasien,
  data pasien → ringkasan, hasil → data pasien).

WAJIB agar menu bertambah: php artisan db:seed --class=MenuSeeder

## Revisi v53
1. **Laporan Data Konsultasi** — kolom "Menu Terpilih" dan "Kebutuhan Kalori"
   dihilangkan. Kini menampilkan: Tanggal Konsultasi, Pasien, Penyakit Penyerta,
   dan Ditangani Petugas Gizi.
2. **Tombol Konsultasi (Petugas Gizi)** — sebelumnya tidak berfungsi karena URL
   pada tombol rusak (tanda kutip Blade tercampur dengan ekspresi Alpine).
   Diperbaiki menjadi tautan langsung ke halaman konsултasi pasien terkait.
3. **Profil Petugas Gizi** — informasi akun (nama/username/email) hanya bisa diubah
   Kepala Gizi lewat Manajemen User. Ahli gizi hanya dapat mengubah password.
   Ditegakkan di tampilan (field terkunci), route (endpoint ubah nama dihapus),
   dan controller (permintaan ubah nama ditolak).

## Snapshot data pasien per konsultasi (v59)
MASALAH: mengubah berat badan pada konsultasi baru ikut mengubah tampilan
riwayat konsultasi lama, karena riwayat membaca data fisik dari record pasien
yang hidup (yang diperbarui tiap konsultasi).

PERBAIKAN: tiap konsultasi kini menyimpan SNAPSHOT data fisik pasien saat itu
(jenis kelamin, umur, berat, tinggi, aktivitas) pada kolom snap_* di tabel
konsultasi. Halaman Riwayat dan Cetak membaca dari snapshot ini, bukan dari
data pasien terkini. Akibatnya:
- Data pasien tetap boleh berubah tiap konsultasi (data terkini di master).
- Riwayat & hasil konsultasi LAMA tidak ikut berubah — tetap seperti saat dibuat.
- BMI, status gizi, kebutuhan kalori, dan menu memang sudah tersimpan sejak awal.

Baris konsultasi lama (dibuat sebelum kolom snap_* ada) otomatis fallback ke
data master pasien, jadi tidak error.

WAJIB jalankan migrasi kolom baru:
    php artisan migrate
(kolom snap_* nullable, jadi migrate biasa cukup — data lama tidak terhapus.
 Bila ingin bersih total: php artisan migrate:fresh --seed lalu
 php artisan db:seed --class=MenuSeeder)

## Detail Riwayat: data pasien lengkap + waktu WIB (v61)
- Halaman Detail Konsultasi kini menampilkan blok data pasien lengkap
  (jenis kelamin, umur, berat badan, tinggi badan, aktivitas, penyakit penyerta),
  diambil dari snapshot konsultasi tersebut.
- Tanggal & jam konsultasi ditampilkan dalam zona WIB (Asia/Jakarta) dan diberi
  label "WIB", konsisten di halaman detail, panel riwayat, dan cetak.

Catatan zona waktu server:
Agar jam TERSIMPAN tepat sejak awal, set zona waktu aplikasi di file .env:
    APP_TIMEZONE=Asia/Jakarta
lalu jalankan: php artisan config:clear
(Tampilan sudah dikonversi ke WIB apa pun setting server, tetapi menyetel
 APP_TIMEZONE membuat data baru tersimpan konsisten.)

## Detail konsultasi + waktu WIB (v61)
1. Halaman Detail Konsultasi kini menampilkan data fisik lengkap pada header:
   Berat, Tinggi, dan Aktivitas (diambil dari snapshot konsultasi tersebut).
2. Semua tampilan tanggal/jam dikonversi ke WIB (Asia/Jakarta).

PENTING agar waktu tersimpan juga tepat WIB (bukan mundur ~7 jam), tambahkan
satu baris pada file .env, lalu simpan:

    APP_TIMEZONE=Asia/Jakarta

Kemudian jalankan:
    php artisan config:clear
    php artisan view:clear
    php artisan optimize:clear

Konsultasi yang dibuat SEBELUM perubahan ini waktunya sudah terlanjur tersimpan
apa adanya; konsultasi baru akan memakai jam WIB yang benar.

## Transisi halaman lebih mulus (v64)
Ditambahkan View Transitions API pada CSS: saat pindah halaman atau refresh,
Chrome/Edge modern menyilangkan (crossfade) antar halaman secara halus, bukan
lagi kedipan putih yang kasar. Sidebar tetap diam (crossfade murni).
- Browser lama otomatis mengabaikan & tetap berjalan normal (ada fallback fade
  lembut pada konten utama).
- Menghormati "prefers-reduced-motion" untuk aksesibilitas.

Karena ini hanya perubahan CSS (resources/css/app.css), pastikan `npm run dev`
sedang berjalan agar Vite memuat ulang gaya. Bila memakai build produksi,
jalankan `npm run build`. Lalu Ctrl+Shift+R.

## Perbaikan Import Excel/CSV menu (v64)
MASALAH: file CSV dari Excel dengan regional Indonesia memakai ';' sebagai
pemisah kolom dan ',' sebagai desimal. Deteksi pemisah sebelumnya hanya
melihat baris pertama sehingga salah tebak — akibatnya seluruh isi baris
masuk ke kolom nama dan angka menjadi kacau, serta baris kosong ";;;;;;;"
ikut terimpor sebagai menu bernilai 0.

PERBAIKAN:
- Deteksi pemisah menguji ';' ',' TAB dan '|' pada 10 baris pertama, lalu
  memilih yang menghasilkan jumlah kolom paling konsisten.
- Penanda "sep=;" yang kadang ditulis Excel kini dihormati.
- Baris yang seluruh selnya kosong otomatis dilewati.
- Angka menerima format Indonesia maupun Inggris:
  "300,9"→300.9  "1.500"→1500  "1.500,25"→1500.25  "1,500.25"→1500.25
  Satuan yang ikut tertulis ("300 g", "61mg", "1.890 kkal") diabaikan.
- Template unduhan kini menyertakan satu baris contoh.

CATATAN: menu kacau yang terlanjur terimpor sebelumnya (mis. baris ";;;;;;;")
perlu dihapus manual lewat tombol hapus di Manajemen Menu.

## Bobot "Tanpa Penyakit Penyerta" tersambung Kepala Gizi ↔ Petugas Gizi (v66)
MASALAH: form data pasien punya opsi kosong "Tidak ada / Tanpa penyerta" yang
menyimpan penyakit_id = NULL. Padahal "Tanpa Penyakit Penyerta" adalah penyakit
tersendiri yang bobotnya dikelola Kepala Gizi. Akibatnya pasien tanpa penyerta
tidak memakai bobot dari Kepala Gizi (bahkan MOORA tidak menghasilkan rekomendasi).

PERBAIKAN:
- Opsi kosong dihapus. Dropdown kini selalu memilih record penyakit yang nyata;
  bila pasien belum punya penyakit, otomatis terpilih "Tanpa Penyakit Penyerta".
- Sisi Petugas Gizi (ringkasan, MOORA, simpan) kini membaca bobot dari record
  penyakit yang sama dengan yang diedit Kepala Gizi. Untuk data pasien lama yang
  terlanjur NULL, sistem otomatis memakai record "Tanpa Penyakit Penyerta"
  sebagai cadangan, lalu ter-set permanen setelah konsultasi disimpan.

Hasil: mengubah bobot "Tanpa Penyakit Penyerta" di Kepala Gizi langsung berpengaruh
pada perhitungan MOORA di Petugas Gizi (identik).

## Pembaruan ke versi tanpa auto increment (kunci alami)
Versi ini mengubah struktur database (ID angka dibuang; kunci utama memakai NIK, kode, dan email; nama beberapa tabel diubah: users -> user, penyakit -> penyakit_penyerta, bobot_kriteria -> bobot, pembagian_makan -> waktu_makan, moora -> perhitungan_moora).
1. **Cadangkan database**: buka phpMyAdmin, pilih database `nutrisia`, klik **Export**, lalu simpan berkasnya.
2. (Disarankan) Coba dulu di salinan: buat database baru, **Import** berkas cadangan tadi, ubah `DB_DATABASE` di `.env` ke database salinan itu, jalankan langkah 3-4, cek hasilnya, lalu kembalikan `DB_DATABASE` ke aslinya.
3. Jalankan: `php artisan migrate` (jangan memakai `migrate:fresh`, nanti data hilang).
4. Jalankan: `php artisan optimize:clear` dan `php artisan view:clear`.
5. Login ulang (sesi lama direset). Cek: daftar pasien, riwayat konsultasi, hasil rekomendasi, Data Menu, Bobot Kriteria, dan Pembagian Waktu Makan.
Jika migrasi berhenti dengan pesan "Migrasi dibatalkan sebelum mengubah apa pun", perbaiki data yang disebutkan (mis. lengkapi NIK pasien) lalu ulangi.
Untuk kembali ke versi lama: **Import** berkas cadangan ke database yang sama (hapus dulu semua tabelnya) dan pasang kembali kode versi lama.

## Setelah migrasi: isi NIP akun
Setelah `php artisan migrate`, akun yang sudah ada mendapat NIP sementara (TEMP-0001, TEMP-0002, dan seterusnya).
Login seperti biasa dengan email dan password, buka **Manajemen User**, klik **Ubah** pada setiap akun, lalu isi **NIP asli (18 digit)**.
Riwayat konsultasi akun itu ikut berpindah otomatis. Jika yang diubah adalah akun yang sedang dipakai login, sistem akan meminta login ulang.

## Setelah migrasi: isi No. RME pasien
Pasien yang sudah ada mendapat No. RME sementara (TEMP-RME-0001, TEMP-RME-0002, dan seterusnya) dan ditandai "belum diisi" di daftar pasien.
Buka **Data Pasien**, klik **Ubah** pada setiap pasien, lalu isi **No. RME asli** (huruf, angka, titik, atau tanda hubung; maksimal 20 karakter).
Riwayat konsultasi pasien itu ikut berpindah otomatis. Untuk import Excel, tambahkan kolom **no rme** pada file (lihat contoh di `Uji-Import-Excel.zip`).
