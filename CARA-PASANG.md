# Nutrisia SPK — Frontend (v46) + Backend Tersambung

Frontend v46 yang kamu unggah, kini SUDAH tersambung ke backend:
model, controller, route (nama `ahligizi.*` / `operator.*`), service MOORA,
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
    Operator  → operator / password
    Ahli Gizi → ahligizi / password

## Catatan penting
- Menu menyimpan 7 nilai gizi (termasuk GULA), tapi MOORA memakai 6 KRITERIA
  (gula tidak diberi bobot) — sesuai keputusan desain & ERD-mu.
- Alur Ahli Gizi: Konsultasi → pilih pasien → (Konsultasi Baru) tinjau data →
  Lihat Hasil (MOORA, skor Yi asli) → Simpan → tampil di Riwayat. Cetak via tombol.
- Bobot Kriteria: 1 "set" = 1 penyakit. Tambah/Edit dgn validasi total 100% live.
- Import Excel di Manajemen Menu masih berupa UI (belum ada handler) — bisa
  ditambah nanti bila diperlukan.

## Login (diperbarui)
Halaman login kini HANYA meminta **email + password**. Tidak ada lagi tombol
"Masuk sebagai Ahli Gizi / Operator" — sistem membaca kolom `users.role` dan
mengarahkan sendiri:
    role = operator   → /operator/dashboard
    role = ahli_gizi  → /ahli-gizi/dashboard

Perilaku tambahan:
- Password salah / email tidak terdaftar → "Email atau password salah."
- Akun dinonaktifkan Operator        → "Akun Anda dinonaktifkan. Hubungi Operator."
- Maksimal 5 percobaan gagal per menit (anti brute force).
- Centang "Ingat saya" untuk sesi yang lebih lama.
- Bila user membuka area yang bukan haknya, otomatis dialihkan ke dashboard-nya
  sendiri (bukan halaman 403).
- Logout mengembalikan ke halaman login beserta pesan konfirmasi.

## Import Menu dari Excel/CSV (SUDAH BERFUNGSI)
Operator → Manajemen Menu → pilih kategori → tombol **Import Excel**.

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
- Aktivitas import tercatat di Log Aktivitas.

## Bobot & Jenis (Cost/Benefit) PER PENYAKIT — diperbarui
Keduanya kini tersimpan di pivot `bobot_kriteria (penyakit_id, kriteria_id, bobot, tipe)`,
sehingga SATU kriteria bisa berbeda sifat antar penyakit.

Operator → Bobot Kriteria → Edit:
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
    role (operator | ahli_gizi), is_active, timestamps

- LOGIN memakai **email + password**; peran dibaca dari kolom `role`.
- Kolom `aktif` diganti menjadi **`is_active`** agar sama dengan ERD.
- Username tetap ada (sesuai ERD) sebagai identitas tampilan, bukan untuk login.
- Form Manajemen User kini punya kolom **Email** (wajib & unik).
- Pencarian user di daftar memakai nama / email.

Akun bawaan seeder:
    operator@nutrisia.id  / password   (Rina Astuti)
    ahligizi@nutrisia.id  / password   (Chalvina Rahayu)

WAJIB jalankan ulang: php artisan migrate:fresh --seed

## Revisi bagian Operator
1. **Minimal satu Operator aktif.** Operator terakhir yang aktif tidak dapat
   dinonaktifkan, dan perannya tidak dapat diubah menjadi Ahli Gizi. Operator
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

## Revisi lanjutan Operator (v50)
1. **Tambah Set Bobot** — penyakit yang sudah punya bobot tetap tampil di
   dropdown tetapi tidak dapat dipilih (diberi keterangan "sudah punya bobot").
   Dicegah juga di server; untuk mengubah gunakan menu Edit.
2. **Laporan Data Pasien** — ditambah kolom "Terakhir Konsultasi"
   (berisi "Belum pernah" bila pasien belum pernah dikonsultasikan).
3. **Laporan Data Menu** — dapat difilter per waktu makan lewat tab.
   Judul laporan dan hasil unduhan mengikuti filter yang sedang aktif.
4. **Pagination** — semua tabel besar (pasien, menu, user, riwayat, konsultasi,
   log aktivitas, laporan) kini menampilkan 10 baris per halaman, dengan tombol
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
