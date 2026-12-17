# Peta kode fitur wajib TiketinDewa19

Dokumen ini menunjukkan bagian source yang menjalankan ketentuan pada gambar tugas. Tautan file mengarah ke repository ini. Potongan kode disederhanakan untuk menjelaskan alur; buka file tertaut untuk implementasi lengkap. Panduan memasang aplikasi ada di [README utama](../README.md).

## Ketentuan umum project

| Ketentuan | Kode yang menjalankan | Penjelasan |
|---|---|---|
| CodeIgniter 4 | [composer.json](../composer.json), [spark](../spark), [Routes.php](../app/Config/Routes.php) | Composer memasang `codeigniter4/framework ^4.7`; `spark` menjalankan command framework; route menghubungkan URL dengan controller. |
| CRUD | [Portal.php](../app/Controllers/Portal.php), [BookingService.php](../app/Services/BookingService.php), [portal.php](../app/Views/portal.php) | Event dan kategori tiket mempunyai form tambah/ubah, daftar, dan aksi hapus. Service menolak penghapusan data yang sudah punya transaksi. |
| Login dan logout | [Routes.php](../app/Config/Routes.php), [Portal.php](../app/Controllers/Portal.php) | Route POST login memanggil `authenticate()`; password dicek dengan `password_verify()`, sesi dibuat, dan `logout()` menghancurkan sesi. |
| Minimal dua role | [Portal.php](../app/Controllers/Portal.php), [schema.sql](../schema.sql) | Role `customer`, `admin`, `organizer`, dan `officer` disimpan di database; `auth([...])` membatasi aksi. |
| MySQL | [Database.php](../app/Config/Database.php), [.env.example](../.env.example), [schema.sql](../schema.sql) | Konfigurasi memakai driver `MySQLi`; skema mendefinisikan tabel akun, konser, tiket, booking, pembayaran, kursi, dan e-ticket. |
| Laporan PDF | [Portal.php](../app/Controllers/Portal.php), [PdfService.php](../app/Services/PdfService.php) | `reportPdf()` menghitung booking dan pendapatan Paid; `PdfService::make()` membentuk dokumen. Contoh lama ada di [lampiran PDF](laporan-tiketin.pdf). |
| Desktop dan mobile | [portal.php](../app/Views/portal.php), [tiketin.css](../public/css/tiketin.css) | Meta viewport dan aturan `@media` mengubah susunan pada layar sempit. |
| Bisa dijalankan dan didemonstrasikan | [README utama](../README.md), [DemoSeeder.php](../app/Database/Seeds/DemoSeeder.php), [SmokeTest.php](../app/Commands/SmokeTest.php) | README memandu instalasi, seeder menyediakan data demo, dan smoke test memeriksa aturan bisnis. [Video demo](https://youtu.be/hHfUKPNtYkQ). |

Contoh alur route dan pembatasan role:

```php
$routes->post('login', 'Portal::authenticate');
$routes->post('event/save', 'Portal::saveEvent');
$routes->get('report/pdf', 'Portal::reportPdf');

// Pada controller:
$u = $this->auth(['admin', 'organizer']);
```

## Fitur wajib setiap project

| Fitur | Path dan kode penting | Cara kerjanya |
|---|---|---|
| Authentication | [Portal.php](../app/Controllers/Portal.php): `authenticate()`, `logout()`, `signup()`; [Filters.php](../app/Config/Filters.php) | Password disimpan sebagai hash; login membandingkan hash dan membuat sesi. Filter CSRF melindungi form POST. |
| CRUD minimal dua modul | [Portal.php](../app/Controllers/Portal.php): `saveEvent()`, `deleteEvent()`, `saveTicket()`, `deleteTicket()`; [BookingService.php](../app/Services/BookingService.php) | Event dan kategori tiket bisa dibuat, dibaca di dashboard, diubah, dan dihapus dengan aturan riwayat transaksi. |
| Multi role | [Portal.php](../app/Controllers/Portal.php): `auth()`, `allowedEvent()`, `manage()`; [schema.sql](../schema.sql) | Customer memesan; admin mengelola semua; organizer dibatasi ke event miliknya; officer memvalidasi tiket yang ditugaskan. |
| Laporan PDF | [Portal.php](../app/Controllers/Portal.php): `reportPdf()`, `ticketPdf()`; [PdfService.php](../app/Services/PdfService.php) | Admin/organizer mengunduh laporan penjualan; customer mengunduh e-ticket beserta token QR. |
| Dashboard statistik | [portal.php](../app/Views/portal.php), [Portal.php](../app/Controllers/Portal.php): `manage()` | Dashboard menghitung total event, tiket terjual, booking, dan pendapatan dari booking berstatus Paid. |
| Pencarian dan filter | [Portal.php](../app/Controllers/Portal.php): `home()`, `orderFilter()` | Pencarian konser memakai venue/kota; transaksi dan ekspor bisa difilter menurut status dan event. |
| Responsif | [tiketin.css](../public/css/tiketin.css), [portal.php](../app/Views/portal.php) | Grid dan breakpoint 860, 760, 650 piksel menyesuaikan tampilan; halaman menetapkan viewport perangkat. |
| Validasi input | [Portal.php](../app/Controllers/Portal.php), [BookingService.php](../app/Services/BookingService.php) | Email/password, tanggal, status, harga, kuota, stok, pemilihan kursi, serta izin role diperiksa di server. |

Contoh inti login dan validasi pembelian:

```php
if (!$u || !password_verify($this->post('password'), $u['password'])) {
    return $this->flash('login', 'Email atau password salah.', true);
}
session()->regenerate(true);
session()->set('uid', $u['id']);

// BookingService memeriksa stok dan jumlah sebelum membuat booking.
if (!$t || $qty < 1 || $qty > $t['max_qty']
    || $qty > $t['quota'] - $t['reserved'] - $t['sold']) {
    throw new RuntimeException('Jumlah tiket atau data peserta tidak valid.');
}
```

## Teknologi yang dipakai

| Komponen pada gambar | Pilihan proyek | Bukti kode |
|---|---|---|
| Framework | CodeIgniter 4 | [composer.json](../composer.json), [Routes.php](../app/Config/Routes.php) |
| Frontend | HTML, CSS, Bootstrap 5, JavaScript | [portal.php](../app/Views/portal.php), [tiketin.css](../public/css/tiketin.css), [aset Bootstrap](../public/assets/lib/bootstrap/) |
| Backend | PHP 8.2+ | [composer.json](../composer.json), [Portal.php](../app/Controllers/Portal.php) |
| Database | MySQL/MariaDB | [Database.php](../app/Config/Database.php), [schema.sql](../schema.sql) |
| PDF generator | `PdfService` buatan proyek | [PdfService.php](../app/Services/PdfService.php); proyek tidak memasang Dompdf |
| Version control | Git dan GitHub | [repository ini](https://github.com/andymartono11/PBKK-C--FINAL-PRAKTIKUM) |
| Domain aplikasi | [tiketindewa19.kozow.com](https://tiketindewa19.kozow.com/) | Alamat terbaru dari tim; akses belum terverifikasi dari lingkungan ini |

## Mengikuti satu transaksi dari awal sampai akhir

1. [Routes.php](../app/Config/Routes.php) mengirim request `book` ke `Portal::book()`.
2. [Portal.php](../app/Controllers/Portal.php) mengecek role customer lalu memanggil [BookingService.php](../app/Services/BookingService.php) untuk memeriksa stok, menahan kursi, dan membuat booking Pending.
3. Dari halaman pesanan, request `pay/{id}` memanggil `Portal::pay()`; service mengubah booking menjadi Paid dan membuat e-ticket.
4. [Portal.php](../app/Controllers/Portal.php) melayani `ticket/{id}/pdf` atau `report/pdf`, lalu [PdfService.php](../app/Services/PdfService.php) menghasilkan unduhan.

Database lama diperbarui oleh [migrasi seat_id](../app/Database/Migrations/2026-12-17-000001_AddEticketSeat.php), agar e-ticket berkursi dapat dibaca tanpa menghapus transaksi sebelumnya.
