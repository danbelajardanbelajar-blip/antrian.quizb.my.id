# Giliran

Antrean dan booking untuk usaha kecil: barbershop, klinik, salon, bengkel. PHP 8.1+ dan MySQL/MariaDB, tanpa Node.js.

- Pelanggan memindai QR, lalu mengambil nomor atau booking jam tanpa akun (`u.php`, `tiket.php`).
- Petugas memanggil dari `dashboard.php`; nomor tampil dan berbunyi di TV atau tablet (`layar.php`).
- Gratis sampai 10 antrean dan booking per hari. Pro Rp15.000 untuk 30 hari, tanpa batas.

## Mencoba di komputer sendiri

1. Jalankan `composer install`, lalu `jalankan-lokal.bat`. Berkas `.env` dibuat otomatis dan data disimpan di `data/antrian.sqlite`.
2. Buka `http://localhost:8089` dan pilih "Coba akun demo".
3. Untuk login Google, tambahkan redirect URI `http://localhost:8089/login.php` di Google Cloud Console, lalu isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`.

Server bawaan PHP hanya untuk mencoba dan tidak membaca `.htaccess`, jadi jangan dibuka ke internet.

## Memasang di server

1. Buat database, impor `database/schema.sql`, jalankan `composer install --no-dev`.
2. Salin `.env.example` menjadi `.env`, lalu isi. `APP_URL=https://antrian.quizb.my.id`, `DB_DRIVER=mysql`.
3. Tambahkan redirect URI `https://antrian.quizb.my.id/login.php` di Google Cloud Console.
4. Nginx tidak membaca `.htaccess`. Tambahkan ini di blok `server`, sebelum `location` untuk PHP:

```nginx
location ~ ^/(includes|database|data|vendor|tests)(/|$) { return 403; }
location ~ /\.(?!well-known) { return 403; }
location ~ \.(sql|md|json|lock|log|ps1|bat|sqlite)$ { return 403; }
```

Menjadi admin: isi `ADMIN_EMAIL` di `.env` dengan email Google Anda, lalu keluar dan masuk lagi.
Midtrans hanya untuk langganan Pro: isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_MODE`.

## Aturan yang perlu diketahui

- Nomor antrean langsung diawali A, booking diawali B. Keduanya mulai dari 1 setiap hari.
- "Panggil berikutnya" mendahulukan booking yang jamnya sudah tiba, lalu antrean langsung. Booking yang belum waktunya hanya bisa dipanggil lewat daftar.
- Kuota gratis dihitung per tanggal; yang batal tidak dihitung.
- Jumlah booking per jam sama dengan jumlah tempat layanan.
- Jam buka tidak bisa melewati tengah malam.

Uji: `php tests/uji.php` (perlu ekstensi pdo_sqlite dan mbstring).
