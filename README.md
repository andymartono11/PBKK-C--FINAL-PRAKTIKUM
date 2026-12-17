# TiketinDewa19

Aplikasi pemesanan tiket konser Dewa 19 berbasis CodeIgniter 4, dikembangkan dari TIKETIN dengan fokus konser dan pembaruan UI untuk Final Project PBKK-C.

| Anggota | NRP |
|---|---|
| Antonius Andy Martono | 5025241191 |
| Sinurat, Federico | 5025241244 |

Contributor dan collaborator yang dicantumkan tim: [ricodotzed](https://github.com/ricodotzed). Basis pengembangan: [tiketin-dewa-19](https://github.com/ricodotzed/tiketin-dewa-19).

Website: [tiketindewa19.my.id](https://tiketindewa19.my.id/) — alamat terbaru dari tim; akses belum terverifikasi dari lingkungan ini.

## Dokumentasi

- [Laporan final project dan pemetaan fitur wajib](docs/LAPORAN.md)
- [Contoh laporan penjualan PDF dari aplikasi](docs/laporan-tiketin.pdf)
- **Video demo:** [Tonton demo TiketinDewa19 di YouTube](https://youtu.be/hHfUKPNtYkQ). Video lokal tidak disertakan dalam repository source.

Laporan final project memuat tabel ketentuan umum, teknologi rekomendasi, delapan fitur wajib, CRUD dua modul, transaksi dan rekap dari PDF, serta manfaat proyek sesuai gambar ketentuan tugas. Contoh PDF memuat lima booking dengan pendapatan Paid Rp4.260.000.

## Fitur

- Registrasi, login, logout dan empat role: customer, admin, organizer, officer.
- CRUD event dan kategori tiket; pengaturan pengguna sesuai hak akses.
- Pencarian konser berdasarkan kota/venue dan filter transaksi berdasarkan status/event.
- Pemesanan area berdiri atau kursi bernomor dengan reservasi 15 menit.
- Simulasi pembayaran, e-ticket PDF dengan QR, dan check-in sekali pakai.
- Dashboard statistik, riwayat transaksi, daftar kehadiran, laporan PDF/CSV.
- Antarmuka bertema Dewa 19 dengan aturan CSS responsif.

Pembayaran belum terhubung payment gateway. Jadwal seeder adalah data demo fiktif. Proyek ini bukan situs resmi Dewa 19.

## Teknologi

PHP ^8.2, CodeIgniter ^4.7, MySQL/MariaDB, HTML/CSS, Bootstrap, JavaScript dan Composer. PDF dihasilkan PdfService aplikasi, bukan Dompdf. Beberapa aset frontend memerlukan internet.

## Menjalankan di komputer baru (Windows)

Panduan ini memakai XAMPP dan Composer. Contoh memakai PHP di `C:\xampp\php\php.exe`, MySQL port **3306**, dan aplikasi port **8094**. Anda dapat mengunduh source tanpa Git.

### 1. Pasang alat

1. Pasang [XAMPP untuk Windows](https://www.apachefriends.org/download.html) dengan **PHP 8.2 atau lebih baru** di `C:\xampp`.
2. Pasang [Composer untuk Windows](https://getcomposer.org/download/). Ketika diminta lokasi PHP, pilih `C:\xampp\php\php.exe`.
3. Buka XAMPP Control Panel, klik **Start** pada **MySQL** sampai hijau. Apache hanya diperlukan untuk membuka phpMyAdmin.
4. Buka PowerShell dari menu Start. Jalankan `& 'C:\xampp\php\php.exe' -v` dan `composer --version`. Keduanya harus menampilkan versi. Jika Composer belum dikenal, buka ulang PowerShell.

### 2. Unduh source

1. Di [repository ini](https://github.com/andymartono11/PBKK-C--FINAL-PRAKTIKUM), pilih **Code → Download ZIP**.
2. Ekstrak ZIP, misalnya ke `C:\Projects\TiketinDewa19`. Masuk ke folder yang berisi `composer.json`, `spark`, `app`, dan `public`.
3. Klik bilah alamat File Explorer, ketik `powershell`, tekan Enter. Semua perintah di bawah dijalankan pada folder itu.
4. Jalankan `composer install` dan tunggu sampai folder `vendor` muncul.

### 3. Buat database dan atur aplikasi

1. Jalankan `Copy-Item .env.example .env`. Buka `.env` dengan Notepad. Jika tersembunyi, aktifkan **View → Show → Hidden items** di File Explorer.
2. Untuk XAMPP baru dengan MySQL port **3306** dan user root tanpa password, gunakan isi berikut:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8094/'
database.default.hostname = 127.0.0.1
database.default.database = tiketin_quiz
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
app.appTimezone = Asia/Jakarta
demo.password = Demo12345!
```

3. Simpan file. Bila MySQL Anda memakai port atau password lain, sesuaikan dua nilai tersebut di `.env`. Port dapat dilihat di XAMPP Control Panel → **Config → Service and Port Settings**. Tetapkan password demo sebelum membuat akun.
4. Nyalakan Apache di XAMPP untuk membuka [phpMyAdmin](http://localhost/phpmyadmin/). Klik **New**, isi nama `tiketin_quiz`, lalu **Create**. Biarkan database kosong. Apache boleh dihentikan sesudahnya; MySQL harus tetap berjalan.

### 4. Jalankan aplikasi

Jalankan perintah berikut **satu per satu** di PowerShell pada folder proyek:

```powershell
& 'C:\xampp\php\php.exe' -d extension=intl spark migrate
& 'C:\xampp\php\php.exe' -d extension=intl spark db:seed DemoSeeder
& 'C:\xampp\php\php.exe' -d extension=intl -S localhost:8094 -t public vendor/codeigniter4/framework/system/rewrite.php
```

Biarkan jendela PowerShell terakhir terbuka. Kunjungi [http://localhost:8094/](http://localhost:8094/). Untuk berhenti, tekan **Ctrl+C**. Lain kali, nyalakan MySQL dan jalankan **hanya perintah server terakhir**. Jangan ulangi seeder pada database yang sudah dipakai.

Password keempat akun di bawah mengikuti `demo.password` ketika seeder pertama dijalankan (contoh: `Demo12345!`):

| Email | Fungsi |
|---|---|
| `customer@tiketin.test` | Memesan tiket |
| `admin@tiketin.test` | Mengelola data dan laporan |
| `organizer@tiketin.test` | Mengelola event miliknya |
| `officer@tiketin.test` | Check-in tiket |

Untuk mencoba, masuk sebagai customer, pilih konser dan tiket, klik **Lanjut bayar**, pilih metode pembayaran demo, lalu buka **Tiket saya**. Pembayaran hanya simulasi.

### Jika ada kendala

| Gejala | Solusi |
|---|---|
| Composer tidak dikenal | Buka ulang PowerShell; pastikan Composer memakai PHP XAMPP. |
| MySQL gagal Start | Periksa apakah port 3306 dipakai program lain. Samakan port yang dipakai XAMPP dengan `.env`. |
| Gagal terhubung ke database | Pastikan MySQL hijau, database sudah dibuat, dan host, port, user, password pada `.env` benar. |
| Ekstensi `intl` atau `mysqli` hilang | Buka `C:\xampp\php\php.ini`, aktifkan `extension=intl` dan `extension=mysqli` dengan menghapus tanda `;` di awal baris, simpan, lalu ulangi perintah. |
| Halaman 500 | Periksa log terbaru di `writable/logs/`, hasil `composer install`, dan versi PHP minimal 8.2. |
| Port 8094 terpakai | Ganti 8094 pada `app.baseURL` dan perintah server ke port lain yang sama. |
| Error `Unknown column x.seat_id` | Hentikan server, jalankan `& 'C:\xampp\php\php.exe' -d extension=intl spark migrate`, lalu mulai lagi. |
| Password demo salah | Periksa password saat seeder pertama dijalankan. Mengubah `.env` setelah akun dibuat tidak mengubah password akun lama. |

Skrip `start-db.cmd`, `start-app.cmd`, dan `stop-db.cmd` memakai port MySQL 3314 khusus komputer pengembang. Untuk XAMPP baru, ikuti langkah manual di atas.

## Pengujian

Dengan ekstensi SQLite3 aktif:

```sh
php spark ticketin:smoke
```

Pemeriksaan 16 Desember 2026 menghasilkan 26 PASS pada SQLite dalam memori: stok, pembayaran, e-ticket, check-in, kursi dan penghapusan. Hasil ini belum membuktikan tampilan browser, deployment atau konkurensi MySQL.

## Struktur dan publikasi

app/ memuat konfigurasi, controller, model, service, view, migrasi dan seeder. public/ memuat entry point dan aset aktif. schema.sql memuat skema alternatif dan docs/ memuat laporan.

Repository tidak menyertakan .env, vendor, database lokal, log/cache/session, unggahan pengguna, dump data, password hasil ekspor, ZIP deployment atau video demo besar. Instal dependency melalui Composer. Kredit aset dan LICENSE tetap dipertahankan.

