# Checklist Deploy Hosting — Project War / TIF Hub

Paket ini berisi source code dan dependency Composer (`vendor/`) yang diperlukan. File `.env`, folder `.git`, dan backup database di `database/backups/` sengaja tidak disertakan.

## Persyaratan
- PHP 8.1–8.4.
- MySQL/MariaDB dengan InnoDB, foreign key, dan dukungan VIEW.
- Ekstensi PHP: `pdo_mysql`, `fileinfo`, `mbstring`, `zip`, `gd`, `dom`, `xml`, `xmlreader`, `xmlwriter`, `simplexml`, `iconv`, `libxml`, `ctype`, dan `zlib`.
- HTTPS direkomendasikan untuk deployment publik.

## Langkah deploy
1. Buat database kosong dengan charset `utf8mb4`.
2. Import `database/tif_hub.sql`.
3. Jalankan seluruh migrasi sesuai urutan pada bagian Instalasi di `README.md`. Jangan menjalankan ulang migrasi `ALTER TABLE` pada database yang sudah pernah dimigrasikan.
4. Salin `.env.example` menjadi `.env`.
5. Isi `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS` dengan kredensial hosting.
6. Ubah `APP_ENV=production`, `APP_DEBUG=false`, dan pertahankan `APP_TIMEZONE=Asia/Jakarta`.
7. Arahkan document root ke folder `public/`. Bila panel hosting tidak mengizinkan, gunakan `.htaccess` root yang disediakan dan pastikan Apache mengizinkan `mod_rewrite` serta `AllowOverride`.
8. Pastikan `public/uploads/projects/` dapat ditulis oleh PHP. Jangan memberi izin tulis ke seluruh source code.
9. Masuk sebagai Admin dengan kredensial Admin yang telah ditetapkan untuk database tersebut. Jangan mengasumsikan password dari akun seed.
10. Sistem menghitung semester otomatis dari angkatan. Jika rentang kalender resmi sudah dimasukkan dan mencakup tanggal hari ini, kalender resmi menjadi acuan. Jika belum ada rentang yang mencakup hari ini, sistem memakai fallback tanggal Asia/Jakarta: Januari–Juli = Genap (tahun akademik mulai tahun sebelumnya), Agustus–Desember = Ganjil (tahun akademik mulai tahun berjalan). Admin dapat memasukkan tanggal resmi melalui Pengaturan Akademik untuk menyesuaikan kalender kampus.
11. Uji login, import satu mahasiswa percobaan, kewajiban ganti password, notifikasi, undangan kelompok, edit proyek, klaim, dan tiket sebelum dibuka ke semua mahasiswa.

## Import mahasiswa
- Gunakan template yang tersedia dari menu Manajemen Mahasiswa.
- NIM harus tetap berupa teks.
- Import menampilkan preview dan hasil validasi sebelum penyimpanan.
- Password awal dibuat dari NIM dan mahasiswa wajib menggantinya saat login pertama.

## Reset data mahasiswa lama
Reset tidak dijalankan saat penyusunan paket ini. Script `database/reset_student_data.php` tersedia untuk pemeriksaan dry-run dan dibatasi untuk environment `local`, `development`, atau `testing` serta database `tif_hub`. Script sengaja menolak eksekusi pada production. Jangan mengubah pembatasan tersebut untuk melewati pengaman. Lakukan reset pada database development setelah backup, periksa ringkasan, lalu deploy database yang sudah bersih.

## Status verifikasi paket
- Pemeriksaan sintaks PHP: 70 file lolos `php -l`.
- Pemeriksaan JavaScript `public/assets/js/app.js`: lolos `node --check`.
- Perhitungan semester otomatis: 7 kasus uji logika lolos.
- PhpSpreadsheet: autoload dependency terdeteksi.
- Koneksi dan migrasi MySQL belum diuji di lingkungan penyusunan paket karena driver PDO database tidak tersedia. Wajib uji koneksi dan migrasi pada database hosting/staging sebelum dipakai mahasiswa.
