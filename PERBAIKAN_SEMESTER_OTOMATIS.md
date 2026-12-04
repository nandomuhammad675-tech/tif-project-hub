# Perbaikan Semester Otomatis

## Perilaku setelah perbaikan

1. Jika tanggal hari ini masuk ke rentang kalender resmi yang disimpan di `academic_period_calendar`, periode resmi tersebut diprioritaskan.
2. Jika belum ada rentang resmi yang mencakup tanggal hari ini, sistem tetap menghitung semester menggunakan fallback otomatis Asia/Jakarta:
   - Januari–Juli: Genap pada tahun akademik yang dimulai pada tahun kalender sebelumnya.
   - Agustus–Desember: Ganjil pada tahun akademik yang dimulai pada tahun kalender berjalan.
3. Contoh: 3 Desember 2026 = Ganjil 2026/2027; mahasiswa angkatan 2024 yang masuk Ganjil dihitung Semester 5.
4. Contoh: Januari–Juli 2027 = Genap 2026/2027; mahasiswa angkatan 2024 dihitung Semester 6.
5. `users.semester` tetap disinkronkan ke periode fallback agar alur kelompok dan klaim yang menggunakan nilai turunan tersebut tidak menjadi NULL ketika kalender resmi belum diisi.

## Cara menerapkan ke project lokal

1. Buat salinan cadangan dari tiga file berikut:
   - `app/Models/Semester.php`
   - `app/Models/AcademicPeriod.php`
   - `app/Views/admin/academic_settings.php`
2. Ekstrak patch dan timpa hanya tiga file tersebut pada folder project lokal.
3. Jangan mengganti `.env`, folder `.git`, atau database.
4. Jalankan `php -l` pada tiga file untuk memeriksa sintaks.
5. Jika migrasi kalender akademik sudah pernah diterapkan, backup database lalu jalankan hanya `database/migrations_academic_period_automatic_fallback.sql` satu kali untuk memperbarui view `current_academic_period`.
6. Jika migrasi kalender belum pernah diterapkan, ikuti urutan migrasi pada README; jalankan `migrations_automatic_academic_calendar.sql`, kemudian `migrations_academic_period_automatic_fallback.sql`.
7. Pastikan `database/migrations_seed_semesters_6_to_8.sql` sudah diterapkan agar master semester 6–8 tersedia.

Jangan menjalankan ulang migrasi ALTER TABLE yang sudah pernah diterapkan. Migrasi SQL belum dijalankan oleh proses pembuatan patch ini.
