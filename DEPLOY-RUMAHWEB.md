# Deployment TiketinDewa19

Target domain: https://tiketindewa19.my.id. Status deployment perlu diverifikasi. Panduan ini tidak bergantung pada skrip build yang telah dihapus dari proyek.

1. Siapkan PHP sesuai composer.json (minimal 8.2), ekstensi intl, mbstring dan mysqli, serta MySQL/MariaDB.
2. Jalankan `composer install --no-dev --optimize-autoloader` pada salinan deployment. Tanpa Composer di hosting, instal dependency lokal lalu unggah vendor bersama source.
3. Arahkan document root domain ke public/. Simpan app, vendor, writable dan .env di luar direktori publik. Jika struktur hosting berbeda, sesuaikan jalur bootstrap public/index.php.
4. Buat .env dari .env.production.example. Isi domain, kredensial database dan password demo. Gunakan environment production; aktifkan pemaksaan HTTPS setelah SSL berfungsi.
5. Buat database kosong lalu jalankan migrasi dan seeder melalui CLI bila tersedia. Seeder hanya untuk lingkungan demonstrasi yang memang memerlukan data demo.
6. Tanpa CLI hosting, jalankan `php spark tiketin:export-sql` secara lokal dengan SQLite3 aktif. Direktori deploy/ harus tersedia. Impor deploy/tiketin-db.sql sekali ke database hosting kosong melalui phpMyAdmin. Password hasil ekspor ada di deploy/demo-password.txt.
7. Pastikan writable dapat ditulis PHP, aktifkan SSL dan uji autentikasi, CRUD, booking, pembayaran simulasi, e-ticket, check-in, laporan PDF serta desktop/mobile.

Jangan unggah .git, video demo, database lokal atau log ke direktori publik. Jangan commit .env, SQL hasil ekspor, password atau ZIP. Cadangkan database sebelum pembaruan; jangan impor ulang data demo ke database yang berisi transaksi penting.

Situs merupakan proyek akademik, bukan situs resmi Dewa 19. Pertahankan disclaimer, kredit foto dan lisensi aset. Aset CDN memerlukan internet.
