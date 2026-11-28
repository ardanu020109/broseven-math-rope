# BroSeven! Math Rope

> **Think Fast. Pull Hard. Win Together!**

Game edukasi matematika tarik tambang untuk dua pemain, realtime. Dibangun dengan Laravel 13, Vue 3, Vite, MySQL/MariaDB, dan Laravel Reverb. Seluruh tampilan memakai CSS manual (tanpa framework CSS).

## Fitur

- Landing page yang kontennya dikelola Super Admin (hero, tentang, cara bermain, FAQ, logo, favicon).
- Autentikasi lengkap (daftar, login, lupa/reset password) dengan dua role: **Super Admin** dan **Pengguna**.
- Room dua pemain dengan kode unik, siap/mulai, dan setup game: level angka, jenis operasi, waktu per soal, mode soal sama/berbeda, penalti jawaban salah.
- Logika game sepenuhnya di server: soal, jawaban benar, skor, posisi tali, dan pemenang tidak dipercaya dari browser.
- Realtime lewat Reverb (presence channel), dengan polling cadangan, heartbeat, deteksi disconnect/reconnect.
- Riwayat pertandingan, leaderboard yang adil, statistik pemain, dan statistik game untuk Super Admin.

## Persyaratan sistem

- PHP 8.3 atau lebih baru dengan ekstensi: bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip.
- Composer 2, Node.js 22+ dan NPM, Git.
- MySQL 8 atau MariaDB.

## Instalasi lokal (Windows PowerShell)

```powershell
git clone <url-repo> broseven-math-rope
cd broseven-math-rope
composer install
npm install
copy .env.example .env
php artisan key:generate
```

## Konfigurasi `.env`

Atur minimal bagian berikut:
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=broseven_math_rope
DB_USERNAME=root
DB_PASSWORD=

SUPER_ADMIN_NAME="Super Admin"
SUPER_ADMIN_EMAIL=admin@broseven.test
SUPER_ADMIN_PASSWORD="GantiPasswordIni#2026"


Jika variabel `REVERB_*` dan `VITE_REVERB_*` belum ada, jalankan `php artisan install:broadcasting --reverb` (atau `php artisan reverb:install`) dan pastikan `BROADCAST_CONNECTION=reverb`.

## Database

```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS broseven_math_rope CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate
php artisan storage:link
php artisan db:seed
```

`db:seed` membuat Super Admin, pengaturan website, FAQ, dan (hanya saat `APP_ENV=local`) empat akun demo `player1..4@broseven.test` dengan password `password`. Data pertandingan demo opsional: `php artisan db:seed --class=DemoMatchSeeder`.

## Menjalankan (tiga terminal)

```powershell
npm run dev
```
```powershell
php artisan serve
```
```powershell
php artisan reverb:start --debug
```

Buka `http://localhost:8000`. Queue worker tidak diperlukan (event dikirim langsung). Scheduler (pembersihan room terlantar) hanya perlu di server produksi.

## Membuat akun Super Admin

Isi `SUPER_ADMIN_EMAIL` dan `SUPER_ADMIN_PASSWORD` di `.env`, lalu:

```powershell
php artisan db:seed --class=SuperAdminSeeder
```

Seeder aman diulang dan tidak mereset password akun yang sudah ada. Untuk mengganti password:

```powershell
php artisan tinker --execute="App\Models\User::where('email','admin@broseven.test')->first()->update(['password' => 'PasswordBaru123']);"
```

## Pengujian

```powershell
php artisan test
```

Test memakai SQLite memori dan broadcaster `null`, jadi database MySQL pengembangan tidak tersentuh dan Reverb tidak perlu berjalan.

## Cara bermain

1. Daftar atau login.
2. Di dashboard, atur level, jenis operasi, waktu per soal, dan mode soal.
3. Klik **Buat Room** lalu bagikan kodenya, atau **Join Room** dan masukkan kode dari teman.
4. Setelah dua pemain masuk, keduanya menekan **Ready**, lalu pembuat room menekan **Mulai Pertandingan**.
5. Jawab soal secepat mungkin. Jawaban benar menarik tali ke arahmu (bonus kecil bila cepat).
6. Pemain pertama yang membawa tali ke garis kemenangan menang.

## Deployment produksi

Berkas contoh ada di folder `deploy/`: `nginx.conf.example`, `supervisor-reverb.conf.example`, dan `deploy.sh`. Template lingkungan: `.env.production.example`.

1. Siapkan server (PHP-FPM 8.3, Nginx, MySQL, Node 22, Composer, Supervisor) dan sertifikat TLS.
2. Salin `.env.production.example` menjadi `.env`, isi semua nilai, lalu `php artisan key:generate`.
3. `php artisan db:seed --class=SuperAdminSeeder --force` (jangan menjalankan seeder demo).
4. Pasang konfigurasi Nginx dan Supervisor, lalu jalankan `bash deploy/deploy.sh`.
5. Tambahkan cron untuk scheduler: `* * * * * cd /var/www/broseven-math-rope && php artisan schedule:run >> /dev/null 2>&1`.
6. Jalankan `php artisan broseven:audit` dan perbaiki semua baris `ERROR`.
7. Setelah halaman berjalan normal dan Console browser bersih dari pelanggaran CSP, ubah `SECURITY_CSP=enforce` lalu `php artisan config:cache`.

Setiap deploy: `php artisan reverb:restart` agar Reverb memuat kode terbaru.

## Keamanan

- Password di-hash (bcrypt), sesi berbasis cookie `HttpOnly`, proteksi CSRF, dan role dijaga middleware serta policy.
- Akun nonaktif langsung kehilangan akses dan sesinya dihapus.
- Rate limiting pada login, daftar, lupa password, dan endpoint game.
- Jawaban dicegah ganda oleh pengecekan server dan unique index database; state game dikunci dalam transaksi.
- Upload gambar divalidasi tipe isi, ukuran, dan dimensi (SVG ditolak).
- Header keamanan, CSP bertahap, HSTS, dan penguncian perintah destruktif di produksi.
- Channel realtime hanya untuk anggota room yang aktif; payload event tidak memuat soal atau jawaban.

## Pemecahan masalah

- **Badge "Mode cadangan"**: Reverb belum jalan atau variabel `VITE_REVERB_*` belum terbaca. Jalankan `php artisan reverb:start --debug` lalu restart `npm run dev`.
- **Error `sessions` tidak ada**: jalankan `php artisan migrate`.
- **Gambar logo/avatar tidak tampil**: jalankan `php artisan storage:link` dan buka lewat host yang sama dengan `APP_URL`.
- **Perubahan `.env` tidak terbaca**: `php artisan config:clear` (atau `optimize:clear`).