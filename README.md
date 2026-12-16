# TiketinDewa19

Aplikasi pemesanan tiket konser Dewa 19 berbasis CodeIgniter 4, dikembangkan dari TIKETIN dengan fokus konser dan pembaruan UI untuk Final Project PBKK-C.

| Anggota | NRP |
|---|---|
| Antonius Andy Martono | 5025241191 |
| Sinurat, Federico | 5025241244 |

Contributor dan collaborator yang dicantumkan tim: [ricodotzed](https://github.com/ricodotzed). Basis pengembangan: [tiketin-dewa-19](https://github.com/ricodotzed/tiketin-dewa-19).

Website: [tiketindewa19.my.id](https://tiketindewa19.my.id) — proses deployment, belum diverifikasi aktif.

## Dokumentasi

- [Laporan final project dan pemetaan fitur wajib](docs/LAPORAN.md)
- [Contoh laporan penjualan PDF dari aplikasi](docs/laporan-tiketin.pdf)
- [Panduan deployment](DEPLOY-RUMAHWEB.md)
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

## Menjalankan lokal

1. Clone repository dan jalankan `composer install`.
2. Salin `.env.example` menjadi `.env`. Atur URL dan kredensial database sesuai lingkungan lokal.
3. Buat database MySQL kosong sesuai `.env`. Contoh konfigurasi memakai `tiketin_quiz` dan port 3314.
4. Pastikan ekstensi PHP intl, mbstring dan mysqli tersedia. Isi `demo.password` di `.env` untuk menentukan password akun demo.
5. Jalankan perintah berikut:

```sh
php spark migrate
php spark db:seed DemoSeeder
php spark serve --host 127.0.0.1 --port 8094
```

Buka http://127.0.0.1:8094/. Akun demo memakai email admin@tiketin.test, customer@tiketin.test, organizer@tiketin.test, dan officer@tiketin.test. 
Akun demo (password semuanya Demo12345!):

  admin@tiketin.test: dashboard lengkap dan kelola pengguna
  organizer@tiketin.test: kelola event miliknya sendiri
  officer@tiketin.test: check-in tiket
  customer@tiketin.test: beli tiket

Seeder hanya membuat event demo ketika tabel event kosong.

Skrip start-db.cmd, start-app.cmd dan stop-db.cmd khusus Windows/XAMPP pada C:\xampp; periksa konfigurasi sebelum menjalankannya. Gunakan document root public/ pada web server.

## Pengujian

Dengan ekstensi SQLite3 aktif:

```sh
php spark ticketin:smoke
```

Pemeriksaan 16 Desember 2026 menghasilkan 26 PASS pada SQLite dalam memori: stok, pembayaran, e-ticket, check-in, kursi dan penghapusan. Hasil ini belum membuktikan tampilan browser, deployment atau konkurensi MySQL.

## Struktur dan publikasi

app/ memuat konfigurasi, controller, model, service, view, migrasi dan seeder. public/ memuat entry point dan aset aktif. schema.sql memuat skema alternatif dan docs/ memuat laporan.

Repository tidak menyertakan .env, vendor, database lokal, log/cache/session, unggahan pengguna, dump data, password hasil ekspor, ZIP deployment atau video demo besar. Instal dependency melalui Composer. Kredit aset dan LICENSE tetap dipertahankan.

