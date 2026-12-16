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

Dokumen ini disusun berdasarkan pemeriksaan source code lokal pada 16 Desember 2026 dan direvisi pada 17 Desember 2026 untuk memetakan seluruh bagian ketentuan yang ditandai pada gambar tugas. Lampiran PDF penjualan diperiksa melalui ekstraksi teks dan render satu halaman. Status implementasi dibedakan dari hasil pengujian langsung; ketersediaan website belum diverifikasi.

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

### 4.1 Tabel report teknologi yang direkomendasikan

| Komponen pada gambar | Rekomendasi | Implementasi TiketinDewa19 | Bukti/keterangan |
|---|---|---|---|
| Framework | CodeIgniter 4 / Laravel | CodeIgniter 4, persyaratan ^4.7; runtime pemeriksaan 4.7.6 | composer.json dan hasil command aplikasi |
| Frontend | HTML5, CSS3, Bootstrap 5 | HTML, CSS responsif, Bootstrap lokal dan JavaScript | app/Views/portal.php; public/css/; public/assets/lib/bootstrap/ |
| Backend | PHP | PHP dengan persyaratan ^8.2 | composer.json; controller dan service |
| Database | MySQL | MySQL/MariaDB untuk aplikasi | schema.sql; app/Config/Database.php; contoh konfigurasi |
| PDF generator | Dompdf / Laravel Dompdf | PdfService buatan aplikasi | Library berbeda dari rekomendasi; menghasilkan PDF penjualan dan e-ticket |
| Version control | Git & GitHub | Git dan repository GitHub final project | [Repository TiketinDewa19](https://github.com/andymartono11/PBKK-C--FINAL-PRAKTIKUM) |
| Deployment | Hosting / VPS | Konfigurasi dan panduan Rumahweb; target tiketindewa19.my.id | Proses upload menurut tim; layanan daring belum diverifikasi |

Teknologi pendukungnya adalah Composer untuk dependency dan SQLite dalam memori untuk smoke test. SQLite dipakai pada pengujian terisolasi, bukan dinyatakan sebagai pengganti database MySQL aplikasi.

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

### 6.1 Tabel report ketentuan umum project

| No. | Ketentuan pada gambar | Implementasi/bukti | Hasil pemeriksaan |
|---|---|---|---|
| 1 | Menggunakan CodeIgniter 4 atau Laravel | CodeIgniter 4 pada composer.json | Terimplementasi |
| 2 | Memiliki CRUD | Modul event dan kategori tiket, melalui controller, service dan form dashboard | Empat operasi tersedia; aturan penghapusan diuji |
| 3 | Authentication login & logout | authenticate(), logout(), signup(), password hash dan sesi | Implementasi ditemukan; alur HTTP belum diuji pada pemeriksaan ini |
| 4 | Minimal 2 role pengguna | customer, admin, organizer, officer dengan pembatasan akses/kepemilikan | Empat role ditemukan |
| 5 | Menggunakan database MySQL | Skema SQL dan konfigurasi MySQL/MariaDB | Konfigurasi tersedia; pengujian service memakai SQLite |
| 6 | Generate laporan PDF | reportPdf(), PdfService dan lampiran laporan-tiketin.pdf | Contoh PDF 1 halaman terbaca dan telah dirender |
| 7 | Responsif desktop & mobile | Meta viewport, grid fleksibel dan media queries | Dukungan CSS ditemukan; tampilan perangkat belum diuji langsung |
| 8 | Dapat dijalankan dan didemonstrasikan | Skrip lokal, migrasi, seeder, 26 smoke test PASS dan [tautan demo](https://youtu.be/hHfUKPNtYkQ) | Command aplikasi berjalan; isi video dan deployment tidak diverifikasi pada revisi ini |

### 6.2 Tabel report fitur wajib setiap project

| No. | Fitur wajib | Penerapan pada aplikasi | Keluaran/bukti |
|---|---|---|---|
| 1 | Authentication (login & logout) | Registrasi customer, verifikasi password, pembentukan sesi dan logout | Portal.php; route login/register/logout |
| 2 | CRUD (minimal 2 modul) | Pengelolaan event serta kategori tiket | Tabel CRUD pada bagian 6.3 |
| 3 | Multi role (minimal 2 role) | Empat role dengan akses sesuai tanggung jawab | Tabel peran pada bagian 3; auth() dan allowedEvent() |
| 4 | Laporan PDF (generate) | Laporan penjualan bagi admin/organizer; e-ticket bagi customer | [Lampiran PDF penjualan](laporan-tiketin.pdf); bagian 9 |
| 5 | Dashboard (statistik) | Jumlah event, tiket terjual, jumlah booking, pendapatan booking Paid | portal.php; ringkasan berdasarkan data pengguna yang berhak |
| 6 | Pencarian & filter | Pencarian kota/venue; filter transaksi berdasarkan status dan event | home(), orderFilter(); hasil ekspor mengikuti filter |
| 7 | Responsif (desktop & mobile) | Layout fleksibel dan breakpoint CSS 860/760/650 piksel | public/css/tiketin.css dan meta viewport |
| 8 | Validasi input | Validasi email, password, tanggal/status, harga, kuota, stok dan kursi | Validasi controller; aturan service sebagian diuji smoke test |

### 6.3 Tabel report CRUD dua modul utama

| Modul | Create | Read | Update | Delete |
|---|---|---|---|---|
| Event konser | Tambah nama, waktu, venue, kategori, deskripsi dan status | Daftar/detail konser dan dashboard | Ubah data melalui saveEvent() | deleteEvent(); event dengan booking tidak dapat dihapus |
| Kategori tiket | Tambah kategori, harga, kuota dan pengaturan kursi | Detail konser dan daftar kategori di dashboard | saveTicket(); layout kursi dikunci setelah ada booking | deleteTicket(); kategori dengan booking tidak dapat dihapus |

Kedua modul diperuntukkan bagi admin dan organizer sesuai kepemilikan event. Pembatasan penghapusan menjaga riwayat transaksi.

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

### 9.1 Tabel report komponen contoh laporan PDF

Lampiran asli: **[laporan-tiketin.pdf](laporan-tiketin.pdf)**. Berkas dari tim disimpan tanpa mengubah isinya sebagai bukti keluaran aplikasi. Tabel berikut menyajikan ulang isinya agar mudah dibandingkan dengan contoh pada gambar tugas.

| Komponen contoh pada gambar | Isi pada lampiran TiketinDewa19 | Catatan |
|---|---|---|
| Judul laporan | Laporan penjualan, header TIKETIN | Branding keluaran masih TIKETIN |
| Tanggal/periode | Tanggal laporan 16-12-2026 | Tidak ada rentang periode atau tanggal per transaksi dalam PDF |
| Filter | Semua status; semua event | Sampel transaksi yang tercetak seluruhnya konser Surabaya |
| Identitas transaksi | Lima kode booking | Tabel 9.2 menambahkan nomor urut untuk keterbacaan |
| Keterangan | Nama event, jumlah tiket dan status booking | Tanggal transaksi/nama customer tidak tercantum pada lampiran |
| Nominal | Total nominal masing-masing booking | Nominal booking termasuk biaya admin sesuai aturan aplikasi |
| Total | Total booking 5; pendapatan Rp4.260.000 | Pendapatan hanya menjumlahkan status Paid |
| Format dokumen | PDF satu halaman | Data tercetak sebagai baris teks dengan pemisah, belum tabel bergaris seperti contoh gambar |

### 9.2 Tabel report transaksi dari PDF

Tanggal laporan: **16 Desember 2026**. Filter: **semua status dan semua event**. Tanggal laporan ini tidak dianggap sebagai tanggal setiap transaksi.

| No. | Kode booking | Keterangan event | Jumlah tiket | Nilai booking | Status |
|---|---|---|---:|---:|---|
| 1 | TK-A9E5C9545D70 | Dewa 19 Live in Concert - Surabaya | 5 | Rp1.755.000 | Paid |
| 2 | TK-DF58763C8DFF | Dewa 19 Live in Concert - Surabaya | 2 | Rp1.005.000 | Expired |
| 3 | TK-218E8CD4EF20 | Dewa 19 Live in Concert - Surabaya | 2 | Rp1.005.000 | Expired |
| 4 | TK-10A3F2F94A0A | Dewa 19 Live in Concert - Surabaya | 3 | Rp1.055.000 | Expired |
| 5 | TK-5F7428B8B603 | Dewa 19 Live in Concert - Surabaya | 2 | Rp2.505.000 | Paid |

Pada PDF asli, pemisah sebelum nama kota tampil sebagai `???`. Dalam tabel dokumentasi ini pemisah ditulis sebagai tanda hubung; kode booking, jumlah, nominal dan status dipertahankan sesuai sumber.

### 9.3 Tabel report rekap transaksi

| Status | Jumlah booking | Jumlah tiket dalam booking | Total nominal booking | Diakui sebagai pendapatan |
|---|---:|---:|---:|---:|
| Paid | 2 | 7 | Rp4.260.000 | Rp4.260.000 |
| Expired | 3 | 7 | Rp3.065.000 | Rp0 |
| Pending | 0 | 0 | Rp0 | Rp0 |
| **Total** | **5** | **14** | **Rp7.325.000** | **Rp4.260.000** |

Rekap dihitung dari kelima baris PDF. Pendapatan Rp1.755.000 + Rp2.505.000 = **Rp4.260.000**, sesuai ringkasan PDF. Jumlah 14 adalah jumlah tiket yang pernah dipesan pada sampel, bukan seluruhnya tiket terjual; hanya 7 tiket berada pada booking Paid. Nilai booking Expired tidak dihitung sebagai pendapatan.

### 9.4 Evaluasi hasil laporan

| Aspek | Hasil pemeriksaan lampiran | Pengembangan yang dapat dilakukan |
|---|---|---|
| Keterbacaan | Satu halaman berhasil dirender; lima transaksi dan ringkasan terlihat | Susun keluaran aplikasi sebagai tabel berkolom dengan pembungkusan teks |
| Konsistensi total | Lima booking sesuai rincian; pendapatan sesuai dua booking Paid | Pertahankan pemisahan pendapatan dan nominal booking kedaluwarsa |
| Karakter | Nama event memuat `???` pada pemisah | Gunakan font/generator dengan dukungan Unicode |
| Periode | Tersedia tanggal cetak dan filter status/event | Tambahkan filter rentang tanggal serta tanggal transaksi jika diperlukan |
| Identitas | Header/footer masih memakai TIKETIN | Selaraskan branding keluaran dengan TiketinDewa19 |

Revisi ini memperbarui dokumentasi dan menambahkan PDF asli. Format generator PDF dalam source aplikasi tidak diubah.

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

Pengujian ini belum mencakup login dan otorisasi melalui HTTP, render desktop/mobile, unduhan PDF di browser, pemindaian QR nyata, konkurensi MySQL, maupun akses domain publik. Pada revisi 17 Desember 2026, contoh PDF dari tim berhasil dibaca dan dirender; jumlah booking dan pendapatan dicocokkan dengan rincian pada bagian 9. Pemeriksaan lampiran ini tidak sama dengan pengujian endpoint unduhan. Keberadaan implementasi tidak disamakan dengan keberhasilan pengujian seluruh aplikasi.

Skenario demo lanjutan: registrasi/login customer → cari kota → pilih konser dan kursi → pesan dan bayar simulasi → unduh e-ticket → login pengelola → CRUD event/kategori → filter dan unduh laporan → check-in → tunjukkan penolakan tiket yang dipakai ulang → logout. Tambahkan demonstrasi tampilan mobile.

## 11. Instalasi dan deployment

Pasang PHP sesuai composer.json beserta ekstensi yang diperlukan CodeIgniter dan driver database, MySQL/MariaDB, serta Composer. Jalankan `composer install`, buat `.env` dari contoh, isi URL dan kredensial lokal, siapkan database, kemudian jalankan migrasi dan `php spark db:seed DemoSeeder` pada database demo yang sesuai. Gunakan document root `public/`.

Skrip lokal yang tersedia menggunakan lokasi XAMPP `C:\xampp`, port database 3314 dan server aplikasi 8094; sesuaikan dengan lingkungan pengguna. `start-app.cmd` menjalankan skema, migrasi dan seeder sehingga harus dipahami sebelum digunakan pada database berisi data penting. Petunjuk deployment ada pada `DEPLOY-RUMAHWEB.md`; direktori `deploy/` disediakan untuk hasil command ekspor SQL.

Domain yang direncanakan adalah https://tiketindewa19.my.id. Status masih proses upload berdasarkan informasi tim. Kredensial `.env`, password demo hasil ekspor, data database lokal, log dan paket deploy tidak dimasukkan ke repository publik.

## 12. Kesimpulan dan pengembangan berikutnya

### 12.1 Tabel report manfaat project bagi mahasiswa

| Manfaat pada gambar | Penerapan dalam TiketinDewa19 | Hasil/dokumentasi pendukung |
|---|---|---|
| Menerapkan konsep MVC pada framework modern | Routing, controller, model/view serta service bisnis dipisahkan dalam CodeIgniter 4 | Uraian arsitektur bagian 4 dan source app/ |
| Melatih analisis, desain, implementasi dan pengujian sistem | Kebutuhan empat role, desain delapan tabel, alur booking/kursi dan pengujian aturan bisnis | Bagian 3, 5, 7 dan 10; 26 pemeriksaan PASS |
| Menghasilkan aplikasi relevan dengan kebutuhan Gen Z | Akses informasi konser, pilihan area/kursi dan tiket digital melalui web | Fitur customer serta UI konser; relevansi berupa tujuan desain, belum hasil survei pengguna |
| Meningkatkan portofolio digital yang siap untuk dunia kerja | Source, dokumentasi, video demo dan contoh laporan PDF tersedia di repository | Artefak portofolio proyek; bukan klaim aplikasi telah siap produksi |

### 12.2 Kesimpulan

TiketinDewa19 mengadaptasi TIKETIN menjadi aplikasi tiket konser dengan antarmuka Dewa 19, empat role, CRUD event/kategori, reservasi kursi, pembayaran simulasi, e-ticket, check-in dan ekspor laporan. Implementasinya mencakup kategori fitur wajib dalam ketentuan final project. Pengujian terisolasi menunjukkan 26 pemeriksaan aturan bisnis berhasil.

Tautan video demo final tersedia pada bagian identitas proyek. Sebelum menyatakan aplikasi siap digunakan secara daring, tim perlu memverifikasi deployment, alur browser, tampilan responsif, hasil PDF dan transaksi pada MySQL. Pengembangan selanjutnya dapat mencakup konsistensi branding, integrasi payment gateway, pengiriman tiket melalui email, serta pengujian akses dan transaksi bersamaan.

## 13. Sumber pemeriksaan

Sumber utama adalah file lokal `composer.json`, `composer.lock`, `app/Config/Routes.php`, `app/Config/Filters.php`, `app/Controllers/Portal.php`, `app/Services/BookingService.php`, `app/Services/PdfService.php`, `app/Views/portal.php`, `public/css/tiketin.css`, `app/Database/Seeds/DemoSeeder.php`, `schema.sql`, `app/Commands/SmokeTest.php` dan `start-app.cmd`. Identitas tim, contributor/collaborator dan status domain berasal dari informasi tim. Pemetaan ketentuan berasal dari gambar tugas yang disertakan.

Sumber tabel transaksi dan rekap adalah [laporan-tiketin.pdf](laporan-tiketin.pdf), satu halaman, tanggal laporan 16-12-2026, diberikan oleh tim dan diperiksa pada 17 Desember 2026. Tabel rekap merupakan perhitungan ulang atas data lampiran, bukan transaksi tambahan.
