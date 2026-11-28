# BroSeven! Math Rope

> **Think Fast. Pull Hard. Win Together!**

BroSeven! Math Rope adalah game edukasi matematika berbasis web. Dua pemain berhadapan di satu arena tarik tambang dan beradu cepat menjawab soal. Setiap jawaban benar menarik tali ke arah pemain, dan yang lebih dulu membawa tali ke garis kemenangan adalah pemenangnya. Seluruh permainan berjalan **realtime** dan **dikendalikan server**.

## Daftar isi

- [Fitur](#fitur)
- [Aturan game](#aturan-game)
- [Teknologi](#teknologi)
- [Persyaratan sistem](#persyaratan-sistem)
- [Persiapan dan instalasi](#persiapan-dan-instalasi)
- [Konfigurasi .env](#konfigurasi-env)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Akun](#akun)
- [Struktur proyek](#struktur-proyek)
- [Ringkasan API](#ringkasan-api)
- [Event realtime](#event-realtime)
- [Pengujian](#pengujian)
- [Perintah Artisan khusus](#perintah-artisan-khusus)
- [Deployment produksi](#deployment-produksi)
- [Keamanan](#keamanan)
- [Pemecahan masalah](#pemecahan-masalah)
- [Lisensi](#lisensi)

## Fitur

### Untuk pemain

- **Akun lengkap**: daftar, login dengan email atau username, lupa dan reset password, serta pengaturan akun (nama, username, email, password, foto profil).
- **Dashboard bergaya gaming**: sapaan dan avatar, tombol *Play Now*, *Create Room*, dan *Join Room*, kartu statistik (total main, menang, kalah, win rate, peringkat, akurasi jawaban), 5 riwayat terbaru, 5 peringkat teratas, dan pratinjau arena.
- **Setup game langsung di dashboard** (tanpa halaman terpisah):
  - level angka 5 sampai 100 (preset 10, 20, 50, 100, atau kustom);
  - satu atau lebih jenis operasi: perkalian, penjumlahan, pengurangan, pembagian;
  - waktu per soal 5 sampai 60 detik;
  - mode soal **sama** atau **berbeda** untuk dua pemain;
  - penalti jawaban salah (opsional).
  Pengaturan terakhir diingat otomatis.
- **Room multiplayer**: kode room 6 karakter, bergabung dengan kode, konfirmasi setup room sebelum bergabung, tombol Ready, host memulai pertandingan, batal atau keluar dari room.
- **Riwayat pertandingan**: lawan, operasi, level, hasil, durasi, tanggal; filter hasil dan tanggal (format `dd/mm/yyyy`).
- **Leaderboard**: tiga papan (kemenangan, win rate, total pertandingan) dengan aturan peringkat yang adil.

### Arena realtime

- Tali, penanda tengah, garis kemenangan, soal, timer, skor, dan status koneksi.
- Countdown sebelum mulai dan pergantian soal otomatis saat waktu habis.
- Indikator koneksi: *Realtime aktif*, *Menyambung...*, atau *Mode cadangan* (polling) bila WebSocket putus.
- Penanganan **disconnect dan reconnect**: lawan yang terputus ditandai, dan otomatis kalah bila tidak kembali.
- Nyaman dimainkan di layar ponsel.

### Untuk Super Admin

- **Dashboard**: total pengguna (aktif/nonaktif), room, pertandingan, pertandingan berlangsung, dan grafik 7 hari.
- **Manajemen pengguna**: daftar, pencarian, filter status dan tanggal registrasi, pagination, detail, serta aktifkan atau nonaktifkan akun. Akun yang dinonaktifkan langsung keluar dari semua sesi dan dikeluarkan dari room atau pertandingan aktif. Super Admin tidak dapat menonaktifkan dirinya sendiri.
- **Pengaturan website** (tersimpan di database): nama, tagline, deskripsi, email kontak, logo, favicon, hero (judul, subjudul, tombol, gambar), tentang, judul section operasi, cara bermain (langkah dapat ditambah, dihapus, dan diurutkan), dan tampilan pendukung.
- **Kelola FAQ**: tambah, ubah, hapus, sembunyikan, dan atur urutan.
- **Statistik game**: status pertandingan, durasi rata-rata, akurasi jawaban per operasi, mode soal, aktivitas 7/14/30 hari, dan pemain teratas.

### Landing page

Beranda publik dengan navbar responsif, hero beranimasi, tentang game, empat kartu operasi, cara bermain, dan FAQ. **Seluruh kontennya diambil dari database** dan dapat diubah Super Admin.

### Antarmuka

CSS manual tanpa framework CSS. Palet utama tetap:

| Warna | Hex |
|---|---|
| Navy | `#06065D` |
| Blue | `#0E49B5` |
| Light Cyan | `#A2DAE0` |
| Red | `#ED0101` |
| Dark Red | `#A70107` |

Font Outfit dan Plus Jakarta Sans (Google Fonts), scrollbar kustom, animasi ringan, dukungan `prefers-reduced-motion`, dan tata letak mobile-first.

## Aturan game

| Aturan | Nilai |
|---|---|
| Soal | Satu operator per soal. Operand berada di rentang 1 sampai level |
| Pengurangan | Tidak pernah negatif (angka pertama selalu lebih besar atau sama) |
| Pembagian | Hasil selalu bilangan bulat; pembagi minimal 2 |
| Jawaban benar | Menarik tali 1 langkah ke arah penjawab |
| Bonus cepat | +1 langkah bila dijawab dalam seperempat waktu soal (antara 1 dan 3 detik). Maksimal 2 langkah per jawaban |
| Jawaban salah | Tidak menarik. Dengan penalti aktif, tali bergeser 1 langkah ke arah lawan |
| Posisi tali | Mulai dari 0, dibatasi -10 sampai 10. Mencapai batas berarti menang |
| Mode soal sama | Satu soal untuk dua pemain. Ditutup saat ada yang benar, kedua pemain salah, atau waktu habis |
| Mode soal berbeda | Tiap pemain punya soal dan timer sendiri |
| Countdown | 3 detik, dan jeda 1,5 detik antar soal |
| Menyerah / keluar | Keluar saat bermain dihitung kalah. Keluar saat countdown membatalkan tanpa statistik |
| Disconnect | Terputus setelah 10 detik tanpa heartbeat, kalah otomatis setelah 30 detik. Di room tunggu, dikeluarkan setelah 60 detik |

**Aturan peringkat**: papan kemenangan diurutkan menurut menang, win rate, lalu total main. Papan win rate hanya untuk pemain dengan minimal **5** pertandingan. Nilai yang identik berbagi peringkat yang sama. Akun nonaktif dan Super Admin tidak diikutkan.

## Teknologi

- **Backend**: Laravel 13, PHP 8.3+, Eloquent ORM, MySQL atau MariaDB.
- **Frontend**: Vue 3 (Composition API), Vue Router, Pinia, Axios, Vite, CSS manual.
- **Realtime**: Laravel Reverb dan Laravel Echo (presence channel).
- **Autentikasi**: sesi cookie Laravel dengan role middleware dan policy.
- **Pengujian**: PHPUnit (SQLite memori).

## Persyaratan sistem

- PHP 8.3 atau lebih baru dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- Composer 2.
- Node.js 22 atau lebih baru dan NPM.
- MySQL 8 atau MariaDB.
- Git.

Periksa dengan:

```powershell
php -v
php -m
composer --version
node -v
npm -v
mysql --version
git --version
```

## Persiapan dan instalasi

Perintah di bawah memakai Windows PowerShell (misalnya terminal Visual Studio Code).

**1. Ambil kode dan pasang dependency**

```powershell
git clone <URL-REPOSITORI> broseven-math-rope
cd broseven-math-rope
composer install
npm install
```

**2. Siapkan file lingkungan**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

**3. Buat database**

```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS broseven_math_rope CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

**4. Atur `.env`** (lihat bagian berikutnya), lalu jalankan migrasi dan seeder:

```powershell
php artisan migrate
php artisan storage:link
php artisan db:seed
```

Jika `storage:link` gagal di Windows karena hak akses, pakai junction:

```powershell
cmd /c mklink /J public\storage storage\app\public
```

## Konfigurasi .env

Atur minimal nilai berikut:

```
APP_NAME="BroSeven Math Rope"
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=broseven_math_rope
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database

SUPER_ADMIN_NAME="Super Admin"
SUPER_ADMIN_EMAIL=admin@broseven.test
SUPER_ADMIN_PASSWORD="GantiPasswordIni#2026"

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=broseven
REVERB_APP_KEY=isi-kunci-acak
REVERB_APP_SECRET=isi-rahasia-acak
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

- Buat nilai acak untuk `REVERB_APP_KEY` dan `REVERB_APP_SECRET` dengan:

  ```powershell
  php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
  ```

- Ganti `SUPER_ADMIN_PASSWORD` sebelum menjalankan seeder.
- Variabel `VITE_*` dibaca saat Vite dimulai, jadi **restart `npm run dev`** setiap kali nilainya berubah.
- Setelah mengubah `.env`, jalankan `php artisan config:clear`.
- Queue worker **tidak diperlukan**, karena event realtime dikirim langsung.

## Menjalankan aplikasi

Buka **tiga terminal** di folder proyek:

```powershell
npm run dev
```

```powershell
php artisan serve
```

```powershell
php artisan reverb:start --debug
```

Lalu buka `http://localhost:8000`. Gunakan host yang persis sama dengan `APP_URL` (jangan `127.0.0.1`), karena URL logo dan avatar dibuat dari `APP_URL`.

Jika Reverb tidak berjalan, game tetap berfungsi lewat polling cadangan (badge *Mode cadangan*).

## Akun

**Super Admin** dibuat dari nilai `SUPER_ADMIN_*` di `.env`:

```powershell
php artisan db:seed --class=SuperAdminSeeder
```

Seeder aman diulang dan tidak mereset password akun yang sudah ada. Untuk mengganti password Super Admin:

```powershell
php artisan tinker --execute="App\Models\User::where('email','admin@broseven.test')->first()->update(['password' => 'PasswordBaru123']);"
```

**Akun demo** (hanya dibuat saat `APP_ENV=local`):

| Email | Password |
|---|---|
| `player1@broseven.test` sampai `player4@broseven.test` | `password` |

Data pertandingan demo (untuk riwayat, peringkat, dan statistik):

```powershell
php artisan db:seed --class=DemoMatchSeeder
```

Pendaftar baru selalu berperan sebagai Pengguna. Role tidak dapat dipilih saat daftar. Jangan memakai akun demo di produksi.

## Struktur proyek

```
app/
  Broadcasting/       Otorisasi channel room
  Console/Commands/   broseven:cleanup-rooms, broseven:audit
  Enums/              Role, status room/match, operasi, mode soal, sisi pemain
  Events/             12 event realtime (presence channel room)
  Http/
    Controllers/Api/  Auth, akun, game, admin
    Middleware/       Role, akun aktif, header keamanan
    Requests/         Form Request (validasi)
    Resources/        Bentuk respons JSON
  Models/             Eloquent model dan relasi
  Policies/           Otorisasi (room, status akun)
  Services/           Logika game, room, skor, hasil, presence, leaderboard, statistik
config/broseven.php   Batas game, presence, leaderboard, keamanan
database/             Migration dan seeder
deploy/               Contoh Nginx, Supervisor, skrip deploy
resources/
  css/                CSS manual (variabel, komponen, arena, admin, landing, dll.)
  js/
    components/       common, game, layout, admin, public
    composables/      useRoomRealtime, useApiErrors, format
    layouts/          Public, Auth, User, Admin
    pages/            public, auth, user, admin
    router/           Vue Router dengan guard role
    services/         Klien HTTP, Echo, game, admin
    stores/           Pinia (auth, toast, situs)
routes/               web.php, api.php, channels.php, console.php
tests/                Unit dan Feature test
```

## Ringkasan API

Semua endpoint berprefiks `/api`. Selain yang publik, wajib login dan akun aktif.

| Area | Endpoint |
|---|---|
| Publik | `GET /public/site` |
| Autentikasi | `POST /register`, `POST /login`, `POST /logout`, `GET /user`, `POST /forgot-password`, `POST /reset-password`, `GET /csrf-token` |
| Akun | `PUT /account/profile`, `PUT /account/password`, `POST /account/avatar`, `DELETE /account/avatar` |
| Game (role Pengguna) | `GET /game/overview`, `GET /game/history`, `GET /game/leaderboard` |
| Room | `POST /game/rooms`, `POST /game/rooms/lookup`, `POST /game/rooms/join`, `GET /game/rooms/{kode}`, `POST /game/rooms/{kode}/ready`, `POST /game/rooms/{kode}/leave`, `DELETE /game/rooms/{kode}` |
| Pertandingan | `POST /game/rooms/{kode}/start`, `GET /game/rooms/{kode}/match`, `POST /game/rooms/{kode}/answer`, `POST /game/rooms/{kode}/heartbeat` |
| Admin (role Super Admin) | `GET /admin/dashboard`, `GET /admin/game-stats`, `GET /admin/users`, `GET /admin/users/{id}`, `PATCH /admin/users/{id}/status`, `GET` dan `PUT /admin/website-settings`, `POST` dan `DELETE /admin/website-settings/images/{key}`, `GET` `POST` `PUT` `DELETE /admin/faqs`, `PUT /admin/faqs/reorder` |

Otorisasi channel WebSocket ada di `POST /broadcasting/auth`.

## Event realtime

Seluruh event dikirim ke presence channel `room.{kode}` dan hanya dapat diterima anggota room yang aktif. Payload tidak memuat teks soal maupun jawaban benar. Klien mengambil state lengkap dari server saat event datang.

`PlayerJoinedRoom`, `PlayerReady`, `RoomUpdated`, `GameCountdownStarted`, `GameStarted`, `QuestionGenerated`, `AnswerSubmitted`, `AnswerResult`, `RopePositionUpdated`, `PlayerDisconnected`, `PlayerReconnected`, `GameFinished`.

## Pengujian

```powershell
php artisan test
```

Terdapat lebih dari 120 test (autentikasi, akun, room, logika game, mode soal, realtime dan presence, riwayat dan leaderboard, panel admin, keamanan, dan operasional). Test memakai SQLite memori dan broadcaster `null`, sehingga database MySQL pengembangan tidak tersentuh dan Reverb tidak perlu berjalan. Test akan berhenti otomatis bila `DB_CONNECTION` bukan `sqlite`.

Menjalankan sebagian test:

```powershell
php artisan test --filter=GameMatchTest
```

Memeriksa build frontend:

```powershell
npm run build
```

## Perintah Artisan khusus

| Perintah | Fungsi |
|---|---|
| `php artisan reverb:start --debug` | Menjalankan server WebSocket |
| `php artisan reverb:restart` | Memulai ulang Reverb setelah deploy |
| `php artisan broseven:cleanup-rooms --minutes=30` | Menutup room yang ditinggalkan semua pemainnya |
| `php artisan broseven:audit` | Memeriksa kesiapan produksi (keamanan dan konfigurasi) |
| `php artisan schedule:list` | Melihat jadwal otomatis (pembersihan room tiap 5 menit) |

## Deployment produksi

Contoh berkas ada di folder `deploy/`: `nginx.conf.example`, `supervisor-reverb.conf.example`, dan `deploy.sh`. Template lingkungan produksi ada di `.env.production.example`.

1. Siapkan server (PHP-FPM 8.3, Nginx, MySQL, Node 22, Composer, Supervisor) dan sertifikat TLS.
2. Salin `.env.production.example` menjadi `.env`, isi semua nilai, lalu `php artisan key:generate`.
3. Buat Super Admin tanpa data demo: `php artisan db:seed --class=SuperAdminSeeder --force`.
4. Pasang konfigurasi Nginx dan Supervisor, lalu jalankan `bash deploy/deploy.sh`.
5. Tambahkan cron scheduler: `* * * * * cd /var/www/broseven-math-rope && php artisan schedule:run >> /dev/null 2>&1`.
6. Jalankan `php artisan broseven:audit` dan perbaiki semua baris `ERROR`.
7. Setelah halaman berjalan normal dan Console browser bersih dari pelanggaran CSP, ubah `SECURITY_CSP=enforce`.

Catatan Reverb di produksi: WebSocket dilayani di path `/app` dan API di `/apps`, diteruskan Nginx ke `127.0.0.1:8080`. Batasi `REVERB_ALLOWED_ORIGINS` ke domain Anda. Untuk lebih dari sekitar 1.000 koneksi, naikkan batas file terbuka di server.

## Keamanan

- Password di-hash (bcrypt), cookie sesi `HttpOnly`, proteksi CSRF, dan akses dibatasi role middleware serta policy.
- Akun nonaktif kehilangan akses seketika dan sesinya dihapus.
- Rate limiting pada login, daftar, lupa password, dan endpoint game.
- Logika game server-authoritative: soal, jawaban benar, skor, waktu, tali, dan pemenang tidak dipercaya dari browser.
- Jawaban ganda dicegah pengecekan server dan unique index database; state game dikunci dalam transaksi database.
- Upload gambar divalidasi tipe isi, ukuran, dan dimensi (SVG ditolak).
- Header keamanan, CSP bertahap (`off`, `report`, `enforce`), HSTS, dan perintah destruktif database diblokir di produksi.
- Channel realtime hanya untuk anggota room yang aktif, dan payload event tidak memuat jawaban.

## Pemecahan masalah

| Gejala | Solusi |
|---|---|
| Badge *Mode cadangan* | Reverb belum berjalan atau `VITE_REVERB_*` belum terbaca. Jalankan `php artisan reverb:start --debug` dan restart `npm run dev` |
| Error tabel `sessions` tidak ada | Jalankan `php artisan migrate` |
| Logo atau avatar tidak tampil | Jalankan `php artisan storage:link` dan buka lewat host yang sama dengan `APP_URL` |
| Perubahan `.env` tidak terbaca | `php artisan config:clear` (atau `php artisan optimize:clear`) |
| Error ekstensi `curl` saat `composer` atau `artisan` | Aktifkan `extension=curl` di `php.ini` |
| Perintah `mysql` tidak dikenali (Laragon) | Tambahkan folder `bin\mysql\...\bin` Laragon ke PATH atau gunakan terminal Laragon |
| Halaman kosong saat `npm run build` lama tidak dijalankan | Jalankan `npm run dev` (pengembangan) atau `npm run build` (produksi) |

## Lisensi

Hak cipta (c) 2026 **BroSeven! Developer**.

Proyek ini dilisensikan di bawah **Lisensi MIT**. Teks lengkapnya ada di berkas [LICENSE](LICENSE). Anda bebas menggunakan, menyalin, mengubah, menggabungkan, menerbitkan, mendistribusikan, dan menjual salinan perangkat lunak ini, selama pemberitahuan hak cipta dan lisensi ikut disertakan. Perangkat lunak disediakan "apa adanya", tanpa jaminan apa pun.

Nama dan logo "BroSeven!" adalah identitas BroSeven! Developer. Lisensi MIT tidak memberikan hak atas nama dan logo tersebut.

**Lisensi pihak ketiga.** Proyek ini memakai komponen sumber terbuka yang tetap berada di bawah lisensinya masing-masing: Laravel, Laravel Reverb, Laravel Echo, Vue, Vue Router, Pinia, Vite, Axios, dan pusher-js (MIT), serta font Outfit dan Plus Jakarta Sans dari Google Fonts (SIL Open Font License).