# Laporan Final Project PBKK — TiketinDewa19

## 1. Identitas proyek

| Komponen | Keterangan |
|---|---|
| Judul | TiketinDewa19 |
| Mata kuliah | Pemrograman Berbasis Kerangka Kerja (PBKK), kelas C |
| Anggota 1 | Antonius Andy Martono — 5025241191 |
| Anggota 2 | Sinurat, Federico — 5025241244 |
| Contributor | ricodotzed, sesuai informasi tim |
| Collaborator | ricodotzed, sesuai informasi tim; status akses GitHub belum diverifikasi |
| Repository tujuan | https://github.com/andymartono11/PBKK-C--FINAL-PRAKTIKUM |
| Alamat deployment | https://tiketindewa19.my.id — proses upload, sesuai informasi tim |
| Video demo versi final | [link youtube](https://youtu.be/hHfUKPNtYkQ) |

Dokumen ini disusun berdasarkan pemeriksaan source code lokal pada 16 Desember 2026. Status implementasi dibedakan dari hasil pengujian langsung. Dokumentasi disiapkan untuk publikasi repository final project; ketersediaan website belum diverifikasi.

## 2. Latar belakang dan tujuan

TiketinDewa19 merupakan pengembangan aplikasi TIKETIN yang sebelumnya melayani pemesanan berbagai jenis acara. Pada final project, ruang lingkup aplikasi diarahkan pada pemesanan tiket konser Dewa 19 dan antarmuka disesuaikan dengan identitas konser tersebut. Pengguna dapat menelusuri jadwal berdasarkan kota, memilih kategori tiket dan kursi, melakukan pemesanan, menyelesaikan simulasi pembayaran, serta memperoleh e-ticket.

Tujuan proyek adalah menerapkan pola MVC pada framework modern, mengelola transaksi tiket dan persediaan secara konsisten, membagi akses berdasarkan peran, dan menghasilkan laporan penjualan PDF. Pengembangan mencakup analisis kebutuhan, desain data dan antarmuka, implementasi, serta pengujian aturan bisnis. Hasilnya menjadi portofolio aplikasi web yang relevan dengan kebutuhan pengguna konser.

Data tur pada seeder merupakan data demonstrasi fiktif, bukan jadwal konser resmi. Aplikasi belum mengintegrasikan pembayaran uang nyata.

## 3. Kebutuhan pengguna dan ruang lingkup

| Peran | Kebutuhan dan akses |
|---|---|
| Customer | Registrasi, login/logout, pencarian kota, detail konser, pemesanan tiket, pemilihan kursi, pembayaran simulasi, riwayat pesanan, unduh e-ticket PDF |
| Administrator | Pengelolaan event dan kategori tiket, pengaturan role/status akun, penghapusan yang diizinkan, pemantauan transaksi dan kehadiran, check-in, ekspor laporan |
| Event organizer | Pengelolaan event miliknya beserta kategori tiket, kuota dan kursi; pemantauan transaksi, kehadiran dan laporan sesuai kepemilikan |
| Ticket officer | Validasi token tiket/check-in sesuai penugasan event |

Penghapusan data dengan riwayat transaksi dibatasi agar data pemesanan tetap terjaga. Administrator tidak dapat menghapus akunnya sendiri melalui endpoint penghapusan pengguna.

## 4. Teknologi dan arsitektur

| Teknologi | Implementasi |
|---|---|
| Framework | CodeIgniter 4; dependensi composer mensyaratkan ^4.7, runtime verifikasi menunjukkan 4.7.6 |
| Backend | PHP, persyaratan composer ^8.2 |
| Frontend | HTML, CSS, Bootstrap lokal, JavaScript |
| Database aplikasi | MySQL/MariaDB melalui konfigurasi aplikasi dan skema SQL |
| Database pengujian | SQLite dalam memori untuk smoke test aturan bisnis |
| PDF generator | PdfService buatan aplikasi; tidak menggunakan Dompdf |
| Dependency management | Composer dan composer.lock |
| Version control | Git dan GitHub |
| Deployment | Konfigurasi serta petunjuk Rumahweb tersedia; domain masih dalam proses upload |

Alur arsitektur adalah browser → route → controller → model/query builder dan service → database → view atau berkas unduhan. `Portal.php` mengelola permintaan, sesi, hak akses dan penyajian data. `EventModel.php` serta `UserModel.php` menjadi model entitas. `BookingService.php` memusatkan aturan reservasi, pembayaran, kursi, penghapusan dan check-in. `portal.php` menyajikan antarmuka, sedangkan `PdfService.php` membentuk dokumen PDF.

Model tetap tersedia, tetapi banyak operasi database dilakukan melalui Query Builder di controller dan service. Implementasi ini tidak mengasumsikan seluruh akses data harus melalui kelas Model.

## 5. Desain database

| Tabel | Fungsi dan relasi utama |
|---|---|
| users | Akun, password hash, role dan status aktif; terkait pemilik event dan pemesan |
| events | Nama konser, kategori, lokasi, waktu, deskripsi, status publikasi dan owner_id |
| tickets | Kategori tiket suatu event, harga, kuota, reserved, sold dan batas pembelian |
| bookings | Kode pesanan, customer, kategori tiket, jumlah, total, peserta, status dan waktu kedaluwarsa |
| payments | Pembayaran simulasi untuk booking, metode, jumlah dan waktu pembayaran |
| seats | Nomor kursi kategori tiket dan booking yang menguasai kursi |
| etickets | Tiket individual, token unik, kursi jika ada, status validasi dan waktu check-in |
| event_officers | Penugasan petugas pada event |

Satu event mempunyai banyak kategori tiket; satu kategori dapat mempunyai banyak kursi dan booking. Booking menghasilkan pembayaran serta e-ticket sejumlah tiket yang dibeli. Relasi event dan officer dicatat melalui tabel penghubung. Skema tersedia di `schema.sql` dan migrasi pada `app/Database/Migrations/`.

## 6. Implementasi fitur dan kesesuaian ketentuan

Daftar sepuluh ide aplikasi pada gambar merupakan contoh tema. Proyek ini mengambil domain tiket konser dan memetakan implementasinya terhadap ketentuan umum serta fitur wajib pada gambar.

| Ketentuan/fitur wajib | Implementasi dan bukti source code | Status pemeriksaan |
|---|---|---|
| CodeIgniter 4 atau Laravel | CodeIgniter 4 pada composer.json | Ditemukan |
| CRUD minimal dua modul | Event dan kategori tiket: daftar, tambah, ubah, hapus; Routes.php, Portal.php, BookingService.php | Ditemukan; aturan penghapusan diuji |
| Authentication login/logout | authenticate(), logout(), signup(); password_hash/password_verify dan sesi | Ditemukan; alur browser belum diuji |
| Minimal dua role | customer, admin, organizer, officer; pemeriksaan auth() dan kepemilikan event | Empat role ditemukan |
| Database MySQL | schema.sql dan konfigurasi database | Ditemukan; koneksi MySQL tidak diuji pada pemeriksaan ini |
| Generate laporan PDF | reportPdf() dan PdfService; tersedia pula ticketPdf() | Ditemukan; hasil render PDF aplikasi belum diuji |
| Dashboard statistik | Total event, tiket terjual, booking, pendapatan dari transaksi Paid | Ditemukan pada portal.php |
| Pencarian dan filter | Pencarian venue/kota; filter transaksi berdasarkan event dan status | Ditemukan pada Portal.php |
| Responsif desktop/mobile | Meta viewport, grid fleksibel, media queries 860/760/650 piksel | Ditemukan; tampilan perangkat belum diuji langsung |
| Validasi input | Email, panjang password, tanggal/status event, harga, kuota, kursi dan jumlah pembelian | Ditemukan; sebagian aturan service diuji |
| Dapat dijalankan/didemonstrasikan | Skrip lokal, migrasi, seeder, command smoke test | Smoke test berhasil; demo browser dan deployment perlu verifikasi |

Teknologi rekomendasi pada gambar tidak seluruhnya merupakan kewajiban pilihan library. Fitur PDF menggunakan generator sendiri, sehingga laporan tidak mengklaim penggunaan Dompdf.

## 7. Alur transaksi dan aturan bisnis

1. Customer mendaftar atau login, kemudian memilih konser yang dipublikasikan dan masih akan berlangsung.
2. Customer memilih kategori. Festival merupakan area berdiri; kategori berkursi menggunakan pemilihan nomor kursi.
3. Server memvalidasi jumlah, stok, kursi dan peserta. Total dihitung dari harga tiket dikalikan jumlah, ditambah biaya admin Rp5.000 per booking.
4. Booking berstatus Pending menahan stok/kursi selama 15 menit. Proses pemeriksaan kedaluwarsa melepaskan reservasi yang telah lewat batas waktu.
5. Customer menggunakan metode QRIS Demo, Transfer Demo atau Virtual Account Demo. Pembayaran berhasil mengubah booking menjadi Paid, mengurangi reservasi dan menambah jumlah terjual.
6. Sistem menerbitkan satu e-ticket per tiket yang dibeli, dengan token unik serta nomor kursi bila berlaku.
7. Petugas memvalidasi token. Tiket yang berhasil dipakai menjadi Used dan penggunaan berulang ditolak.

Contoh berdasarkan harga Festival dalam seeder: dua tiket × Rp350.000 + Rp5.000 biaya admin = Rp705.000. Ini ilustrasi aturan perhitungan, bukan bukti transaksi pada video.

Operasi transaksi menggunakan database transaction. Pada driver selain SQLite, service menggunakan `FOR UPDATE` untuk penguncian baris. Smoke test SQLite tidak membuktikan perilaku locking dan konkurensi pada MySQL. Layout kursi dikunci setelah ada pemesanan, tetapi harga kategori tetap dapat diperbarui sesuai implementasi.

## 8. Perubahan antarmuka dari TIKETIN

Antarmuka difokuskan pada Dewa 19 melalui hero video, identitas visual band, bagian biografi, galeri foto, musik, jadwal tur, kategori tiket dan syarat konser. Navigasi mengarahkan pengunjung ke informasi konser, jadwal, musik, autentikasi, serta tiket atau dashboard sesuai role. Aset CSS dan JavaScript mendukung tampilan serta interaksi pemesanan/denah.

Data demo baru berisi konser di Surabaya, Jakarta, Bandung dan Yogyakarta, dengan kategori Festival, Tribun, VIP dan Platinum. Seeder tidak mengganti event ketika tabel events telah berisi data; database lama tidak otomatis berubah hanya dengan menjalankan seeder kembali.

Masih terdapat penamaan internal TIKETIN pada judul halaman dan keluaran PDF, serta `tiketin_quiz` pada skema database. Hal tersebut merupakan sisa branding versi awal dan perlu diselaraskan bila tim menghendaki konsistensi nama penuh. File tersebut tetap diperlukan aplikasi dan bukan kandidat penghapusan.

## 9. Laporan PDF aplikasi

Administrator dan organizer dapat mengunduh laporan penjualan melalui `/report/pdf`. Laporan mengikuti filter status dan event, serta pembatasan kepemilikan organizer. Ringkasannya memuat tanggal laporan, filter, jumlah booking dan pendapatan dari booking Paid, diikuti rincian transaksi. Ekspor CSV tersedia melalui `/report`.

Customer dapat mengunduh e-ticket melalui `/ticket/{id}/pdf`. Isi mencakup konser, booking, peserta, kategori/kursi, waktu, lokasi, token dan status. PdfService mendukung pemecahan halaman serta pembuatan QR token pada e-ticket. Generator menggunakan font standar dan mengganti karakter di luar ASCII, sehingga dukungan karakter dan tata letaknya terbatas.

## 10. Pengujian dan hasil

Command `ticketin:smoke` dijalankan pada salinan aplikasi di workspace terpisah, menggunakan SQLite dalam memori tanpa mengubah database aplikasi pengguna. Hasilnya **26 pemeriksaan PASS**.

| Kelompok | Hasil yang diperiksa |
|---|---|
| Reservasi | Stok ditahan, overselling ditolak, total dihitung server, stok kedaluwarsa dilepas |
| Pembayaran dan e-ticket | Stok berpindah ke terjual, tiket sesuai jumlah, pembayaran berulang ditolak |
| Check-in | Status menjadi Used dan check-in berulang ditolak |
| Kursi | Kursi pilihan dipesan, kursi terpakai ditolak disertai rollback, area berdiri menolak kursi, area berkursi mewajibkan kursi |
| Kedaluwarsa kursi | Reservasi kursi dilepas dan e-ticket membawa relasi kursi yang benar |
| Penghapusan | Kategori/event/pengguna dengan riwayat ditolak; event kosong beserta kategori/kursinya dan pengguna tanpa riwayat dapat dihapus |
| Layout kategori | Kursi dibuat sesuai kuota, perubahan kuota/baris membentuk ulang kursi, area berdiri tidak mempunyai kursi, lebih dari 26 baris ditolak, layout dikunci setelah booking, harga tetap dapat diubah |

Pengujian ini belum mencakup login dan otorisasi melalui HTTP, render desktop/mobile, unduhan PDF di browser, pemindaian QR nyata, konkurensi MySQL, maupun akses domain publik. Keberadaan implementasi tidak disamakan dengan keberhasilan pengujian seluruh aplikasi.

Skenario demo lanjutan: registrasi/login customer → cari kota → pilih konser dan kursi → pesan dan bayar simulasi → unduh e-ticket → login pengelola → CRUD event/kategori → filter dan unduh laporan → check-in → tunjukkan penolakan tiket yang dipakai ulang → logout. Tambahkan demonstrasi tampilan mobile.

## 11. Instalasi dan deployment

Pasang PHP sesuai composer.json beserta ekstensi yang diperlukan CodeIgniter dan driver database, MySQL/MariaDB, serta Composer. Jalankan `composer install`, buat `.env` dari contoh, isi URL dan kredensial lokal, siapkan database, kemudian jalankan migrasi dan `php spark db:seed DemoSeeder` pada database demo yang sesuai. Gunakan document root `public/`.

Skrip lokal yang tersedia menggunakan lokasi XAMPP `C:\xampp`, port database 3314 dan server aplikasi 8094; sesuaikan dengan lingkungan pengguna. `start-app.cmd` menjalankan skema, migrasi dan seeder sehingga harus dipahami sebelum digunakan pada database berisi data penting. Petunjuk deployment ada pada `DEPLOY-RUMAHWEB.md`; direktori `deploy/` disediakan untuk hasil command ekspor SQL.

Domain yang direncanakan adalah https://tiketindewa19.my.id. Status masih proses upload berdasarkan informasi tim. Kredensial `.env`, password demo hasil ekspor, data database lokal, log dan paket deploy tidak dimasukkan ke repository publik.

## 12. Kesimpulan dan pengembangan berikutnya

TiketinDewa19 mengadaptasi TIKETIN menjadi aplikasi tiket konser dengan antarmuka Dewa 19, empat role, CRUD event/kategori, reservasi kursi, pembayaran simulasi, e-ticket, check-in dan ekspor laporan. Implementasinya mencakup kategori fitur wajib dalam ketentuan final project. Pengujian terisolasi menunjukkan 26 pemeriksaan aturan bisnis berhasil.

Tautan video demo final tersedia pada bagian identitas proyek. Sebelum menyatakan aplikasi siap digunakan secara daring, tim perlu memverifikasi deployment, alur browser, tampilan responsif, hasil PDF dan transaksi pada MySQL. Pengembangan selanjutnya dapat mencakup konsistensi branding, integrasi payment gateway, pengiriman tiket melalui email, serta pengujian akses dan transaksi bersamaan.

## 13. Sumber pemeriksaan

Sumber utama adalah file lokal `composer.json`, `composer.lock`, `app/Config/Routes.php`, `app/Config/Filters.php`, `app/Controllers/Portal.php`, `app/Services/BookingService.php`, `app/Services/PdfService.php`, `app/Views/portal.php`, `public/css/tiketin.css`, `app/Database/Seeds/DemoSeeder.php`, `schema.sql`, `app/Commands/SmokeTest.php` dan `start-app.cmd`. Identitas tim, contributor/collaborator dan status domain berasal dari informasi tim. Pemetaan ketentuan berasal dari gambar tugas yang disertakan.
