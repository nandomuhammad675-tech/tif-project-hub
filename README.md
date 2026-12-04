# TIF Hub

Platform karya mahasiswa Program Studi Teknik Informatika.

Konsep: **Marketplace Proyek + Sistem Tiket** (bukan CRUD kampus biasa).

## Teknologi

- PHP Native 8.4
- MySQL + PDO
- HTML5, CSS3, JavaScript Vanilla
- Arsitektur MVC sederhana (tanpa framework)

## Fitur

### Mahasiswa
- Login / Logout (session + role)
- Beranda marketplace (proyek terbaru, populer, kategori, semester)
- Katalog proyek dengan search, filter, sorting, pagination
- Detail proyek + link GitHub & demo
- Tiket klaim Project War untuk mahasiswa atau kelompok
- Profil + daftar proyek kelompok
- Pembuatan kelompok, undangan anggota dengan akun mahasiswa, dan penetapan ketua secara manual
- **Project War**: klaim proyek dari Beranda/katalog/Wishlist, tiket pribadi di Profil, dan pengaitan klaim ke kelompok

### Admin
- Dashboard statistik
- Manajemen akun mahasiswa oleh Admin (buat, edit, aktifkan/nonaktifkan, reset password)
- Pengaturan periode akademik di halaman Mahasiswa dan perhitungan semester otomatis dari angkatan
- CRUD Proyek (publish/unpublish, kategori semester per proyek atau semua semester, anggota kelompok)
- **Upload foto proyek** (multi foto, drag & drop, preview, pilih cover, hapus foto, **atur urutan foto**)
- **Project War**: semester aktif, jadwal war, dokumen Pakta Integritas, daftar tiket klaim, tinjau pelanggaran

## Instalasi

### 1. Import database

**Cara termudah (XAMPP / Laragon): lewat phpMyAdmin atau HeidiSQL**

1. Buat database `tif_hub` dengan charset `utf8mb4`.
2. Pilih database tersebut, lalu import `database/tif_hub.sql`.
3. Import migrasi berikut satu per satu sesuai urutan:
   - `database/migrations_group_account_semester.sql`
   - `database/migrations_group_claim_constraints.sql`
   - `database/migrations_individual_group_invitations.sql`
   - `database/migrations_manual_group_members.sql`
   - `database/migrations_project_all_semesters.sql`
   - `database/migrations_individual_claims_group_semester.sql`
   - `database/migrations_student_management_academic.sql`
   - `database/migrations_automatic_academic_calendar.sql`
   - `database/migrations_first_login_password.sql`

**Lewat terminal** (gunakan **Command Prompt / cmd**, bukan PowerShell karena operator `<` tidak didukung di PowerShell):

```bash
mysql -u root -p -e "CREATE DATABASE tif_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
mysql -u root -p tif_hub < database/tif_hub.sql
mysql -u root -p tif_hub < database/migrations_group_account_semester.sql
mysql -u root -p tif_hub < database/migrations_group_claim_constraints.sql
mysql -u root -p tif_hub < database/migrations_individual_group_invitations.sql
mysql -u root -p tif_hub < database/migrations_manual_group_members.sql
mysql -u root -p tif_hub < database/migrations_project_all_semesters.sql
mysql -u root -p tif_hub < database/migrations_individual_claims_group_semester.sql
mysql -u root -p tif_hub < database/migrations_student_management_academic.sql
mysql -u root -p tif_hub < database/migrations_automatic_academic_calendar.sql
mysql -u root -p tif_hub < database/migrations_first_login_password.sql
```

> **Sudah memiliki database berisi data?** Backup terlebih dahulu. Periksa struktur tabel,
> indeks, constraint, dan `schema_migrations` sebelum memilih migrasi. Tidak semua migrasi
> tercatat di `schema_migrations`; file migrasi mengubah tabel (`ALTER TABLE`) dan tidak boleh
> dijalankan ulang secara membabi buta.
>
> Sebelum menjalankan `migrations_student_management_academic.sql`, jalankan dan tinjau tiga
> query preflight di bagian awal file. Migrasi memberi klaim lama periode berdasarkan `claimed_at`
> (Agustus–Januari = Ganjil; Februari–Juli = Genap); selesaikan konflik indeks yang terdeteksi
> tanpa menghapus riwayat klaim.
>
> Jalankan `migrations_automatic_academic_calendar.sql` satu kali setelah migrasi tersebut.
> Migrasi ini menambahkan tabel jadwal resmi yang masih kosong; Admin harus mengisi tanggal
> kampus yang benar, dan tidak ada tanggal aktif yang diasumsikan atau dimasukkan otomatis.
>
> Jalankan `migrations_first_login_password.sql` satu kali setelah migrasi manajemen mahasiswa.
> Password awal akun baru dan hasil reset menggunakan NIM dan disimpan dalam bentuk hash.
> Mahasiswa dapat masuk ke dashboard langsung, lalu mengganti password melalui Profil → Keamanan.

### 2. Konfigurasi `.env`

Salin `.env.example` menjadi `.env`, lalu sesuaikan nilainya dengan MySQL lokal. Jangan memasukkan
password database ke source code atau membagikannya.

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=tif_hub
DB_USER=root
DB_PASS=
```

### 3. Jalankan server

Cara termudah (sudah memakai batas upload 10 MB/foto dan 40 MB/total):

```bash
# Windows: klik dua kali / jalankan
serve.bat

# macOS / Linux
./serve.sh
```

Atau manual:

```bash
php -d upload_max_filesize=10M -d post_max_size=40M -S localhost:8001 -t public
```

> Tanpa flag `-d` di atas, PHP memakai batas bawaan (2 MB/file, 8 MB/total) sehingga foto besar bisa ditolak.

Buka: **http://localhost:8001**

### Laragon / Apache / hosting

- Arahkan document root ke folder `public/`, **atau** biarkan di root project: file `.htaccess` di root meneruskan semua request ke `public/`.
- `public/.htaccess` mengarahkan URL cantik (`/admin/projects`) ke `index.php`.
- Di hosting seperti InfinityFree, upload isi project ke `htdocs/` apa adanya. Pastikan `public/uploads/projects/` dapat ditulis (chmod 755/775).

### Jika muncul halaman "Ups, terjadi kesalahan"

Set `APP_DEBUG=true` di `.env` untuk melihat detail error. Pastikan seluruh migrasi dalam urutan instalasi telah diterapkan dan MySQL sedang berjalan.

## Akun dan Login

- Registrasi mandiri mahasiswa tidak tersedia; Admin membuat akun dari menu **Mahasiswa**.
- Password awal dibuat acak dan ditampilkan satu kali setelah akun dibuat atau password direset.
- Hash password tidak pernah ditampilkan. Akun Admin tetap menggunakan data akun yang sudah tersimpan di database.
- Admin memasukkan rentang tanggal resmi kalender akademik melalui bagian **Pengaturan Akademik** di halaman **Mahasiswa**. Periode aktif ditentukan otomatis berdasarkan tanggal server (Asia/Jakarta); tanpa rentang yang mencakup hari ini, akun tetap dapat dikelola tetapi semesternya belum dihitung dan klaim dinonaktifkan.
- Mahasiswa baru otomatis memakai semester awal masuk **Ganjil**; pengecualian **Genap** hanya tersedia saat Edit Mahasiswa.
- Data mahasiswa lama tanpa angkatan ditandai **Perlu dilengkapi Admin**; semester awal yang kosong dianggap **Ganjil** bila angkatan tersedia. Sistem tidak menebak tahun angkatan atau memakai semester lama sebagai hasil otomatis.

## Struktur Folder

```
tif-project-hub/
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   ├── Core/
│   └── Helpers/
├── config/
├── public/          ← document root
├── routes/
├── database/
├── storage/
├── .env
└── README.md
```

## Upload Foto Proyek

- Admin → **Proyek** → Tambah/Edit → bagian **Foto Proyek**.
- Format: JPG, PNG, WEBP, GIF · maks 5 MB/foto · hingga 10 foto sekali simpan.
- Foto dikecilkan otomatis di browser (maks 1600px) agar upload cepat. JPG tetap JPG, PNG/WEBP menjadi WEBP (transparansi aman), GIF tidak diubah.
- Batas per foto dan total upload dibaca dari server; foto yang melewati batas ditolak dengan pesan jelas sebelum dikirim.
- Urutan foto: seret & lepas (desktop) atau tombol ‹ › (HP). Foto cover selalu tampil pertama di galeri.
- Foto pertama otomatis jadi **cover** (tampil di katalog); bisa diganti di halaman Edit.
- File disimpan di `public/uploads/projects/` dengan nama acak. Validasi MIME asli, bukan hanya ekstensi.
- Jika upload gagal karena batas server, jalankan lewat `serve.bat` / `serve.sh`, atau naikkan `upload_max_filesize` dan `post_max_size` di `php.ini` (mis. 10M dan 40M).

## Catatan

- Source code proyek **tidak** disimpan di server, hanya metadata + URL GitHub.
- Password di-hash dengan `password_hash()` / `password_verify()`.
- CSRF protection aktif pada semua form POST.
- Role guard: mahasiswa ↔ admin terpisah.

## 🎨 Tema Warna (Atlantic Ocean)

Warna seluruh website mengikuti referensi desain "Atlantic Ocean": biru laut dan teal dengan aksen putih seperti buih.
Semua warna terpusat di variabel `:root` pada `public/assets/css/app.css`, jadi mudah diganti.

| Peran | Variabel | Warna |
|---|---|---|
| Biru laut paling gelap (sidebar admin) | `--ink` | `#021a26` |
| Teal gelap | `--primary-dark` | `#024c5d` |
| Teal utama (tombol, link) | `--primary` | `#037992` |
| Aqua (aksen) | `--accent` | `#299cb8` |
| Buih / latar terang | `--primary-light` | `#e3f3f7` |