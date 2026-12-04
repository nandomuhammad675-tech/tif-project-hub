/* TIF Hub — Bilingual Translator (ID <-> EN) for Student, Admin & Auth */
(function () {
    'use strict';

    var STORAGE_KEY = 'tif_lang';
    var COOKIE_KEY = 'tif_lang';
    var ATTRS = ['placeholder', 'title', 'aria-label', 'data-label', 'data-ph', 'data-confirm', 'data-confirm-title', 'data-confirm-ok'];
    var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, CODE: 1, PRE: 1, TEXTAREA: 1, SVG: 1 };
    var SKIP_SELECTOR = '[data-no-translate], [data-count], .hero-stats strong, .stat-card .value, .kpi-value, .adm-kpi-val, .dsh-kpi-val, .war-timer .t-cell b, .dsh-clock b, .user-name, .st-name, .st-email, .stu-td-name strong, .stu-td-email, .ap-name, .ap-email, .adm-uname, .pf-name, .cd-code, .ticket-code-pill, .adm-copy, #cd-code';

    var origText = new WeakMap();
    var origAttr = new WeakMap();
    var origTitle = document.title;
    var isApplying = false;

    /* ---------- Kamus Frasa Eksak (ID -> EN) ---------- */
    var DICT = {
        // Navigasi & Shell
        'Beranda': 'Home',
        'Proyek': 'Projects',
        'Wishlist': 'Wishlist',
        'Profil': 'Profile',
        'Profil Saya': 'My Profile',
        'Profil Admin': 'Admin Profile',
        'Profil Administrator': 'Administrator Profile',
        'Dashboard': 'Dashboard',
        'Mahasiswa': 'Students',
        'Project War': 'Project War',
        'Tiket Klaim': 'Claim Tickets',
        'Pelanggaran': 'Violations',
        'Pelanggaran Klaim': 'Claim Violations',
        'Pengaturan Akademik': 'Academic Settings',
        'Kelola Proyek': 'Manage Projects',
        'Kelola Mahasiswa': 'Manage Students',
        'Menu Utama': 'Main Menu',
        'Panel Admin': 'Admin Panel',
        'Notifikasi': 'Notifications',
        'Semua Notifikasi': 'All Notifications',
        'Tandai dibaca': 'Mark read',
        'Tandai semua dibaca': 'Mark all as read',
        'Lihat Semua': 'View All',
        'Lihat semua': 'View all',
        'Keluar': 'Log out',
        'Logout': 'Log out',
        'Keluar / Logout': 'Log out',
        'Masuk': 'Sign In',
        'Masuk ke TIF Hub': 'Sign in to TIF Hub',
        'Jurusan Teknologi Informasi': 'Information Technology Dept.',
        'Platform Karya Mahasiswa Teknik Informatika': 'Informatics Engineering Student Project Platform',
        'Administrator': 'Administrator',
        'Administrator Penuh': 'Full Administrator',
        'Administrator TIF Hub': 'TIF Hub Administrator',
        'Mahasiswa Teknik Informatika': 'Informatics Engineering Student',

        // Login
        'Temukan proyek,': 'Discover projects,',
        'klaim yang kamu incar.': 'claim the one you want.',
        'Temukan proyek, klaim yang kamu incar.': 'Discover projects, claim the one you want.',
        'Masuk ke': 'Sign in to',
        'Masuk menggunakan NIM': 'Signing in with Student ID (NIM)',
        'Masuk menggunakan email': 'Signing in with email',
        'Memproses…': 'Processing…',
        'Sembunyikan password': 'Hide password',
        'Tampilkan password': 'Show password',
        'TIF Hub memudahkan kamu menjelajahi proyek mahasiswa TIF Politeknik Negeri Jember dari PSDKU Nganjuk dan mengklaim proyek untuk semester kamu.': 'TIF Hub helps you explore TIF student projects at Politeknik Negeri Jember (PSDKU Nganjuk) and claim a project for your semester.',
        'Jelajahi proyek': 'Explore projects',
        'Cari lewat kata kunci, lalu saring berdasarkan kategori, semester, atau teknologi. Simpan favoritmu ke wishlist.': 'Search by keyword, then filter by category, semester, or technology. Save your favorites to wishlist.',
        'Klaim proyek semestermu': 'Claim your semester project',
        'Saat jadwal klaim dibuka, pilih satu proyek yang masih tersedia dan dapatkan tiket digitalnya.': 'When the claim schedule opens, pick an available project and receive your digital ticket.',
        'Lihat karya secara lengkap': 'View full project details',
        'Buka detail proyek beserta foto, teknologi, anggota kelompok, serta link GitHub dan demo-nya.': 'Open project details with photos, tech stack, team members, plus GitHub and demo links.',
        'Email atau NIM': 'Email or Student ID (NIM)',
        'nama@email.com atau NIM': 'name@email.com or NIM',
        'Password': 'Password',
        'Kata Sandi': 'Password',
        'Masukkan password': 'Enter password',
        'Caps Lock sedang aktif': 'Caps Lock is on',
        'Silakan login terlebih dahulu.': 'Please sign in first.',
        'Masuk menggunakan akun Mahasiswa (Email/NIM) atau Administrator.': 'Sign in using a Student (Email/NIM) or Administrator account.',
        'Jelajahi karya mahasiswa TIF & amankan proyek semestermu.': 'Explore TIF student works & secure your semester project.',
        'Project War Real-time': 'Real-time Project War',
        'Tiket Klaim Digital': 'Digital Claim Tickets',
        'Terintegrasi Akun Kampus': 'Campus Account Integrated',
        'Mendukung akses akun resmi': 'Supports official campus accounts',
        'Mahasiswa (Email / NIM)': 'Student (Email / NIM)',
        'Identitas akun mahasiswa hanya dapat diperbarui oleh Admin.': 'Student account identity can only be updated by Admin.',
        'Demi keamanan akun, wajib ganti password awal (NIM) terlebih dahulu sebelum melanjutkan.': 'For account security, you must change your initial NIM password before continuing.',
        'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.': 'Your session expired due to inactivity. Please sign in again.',
        'Gunakan tombol Keluar pada aplikasi untuk mengakhiri sesi.': 'Use the Log out button in the app to end your session.',

        // Hero & Beranda Mahasiswa
        'Karya Keren Lahir': 'Awesome Works Built',
        'dari Mahasiswa TIF': 'by TIF Students',
        'Karya Keren Lahir dari Mahasiswa TIF': 'Awesome Works Built by TIF Students',
        'Cari inspirasi, intip karya teman-temanmu, lalu amankan proyek incaranmu sebelum keduluan!': 'Find inspiration, explore peer works, and secure your target project before someone else claims it!',
        'Cari proyek, teknologi, atau ide seru…': 'Search projects, tech stack, or cool ideas…',
        'Kategori': 'Categories',
        'Semester': 'Semesters',
        'Cari': 'Search',
        'Cara ikut Project War': 'How to Join Project War',
        'Tiga langkah singkat supaya proyek incaranmu aman.': 'Three quick steps to secure your target project.',
        '⚡ 3 Langkah Cepat': '⚡ 3 Quick Steps',
        'Langkah 01': 'Step 01',
        'Langkah 02': 'Step 02',
        'Langkah 03': 'Step 03',
        'Aturan main Project War': 'Project War Rules',
        'Aturan singkat supaya pemilihan proyek tetap adil dan tertib untuk semua.': 'Brief rules to keep project selection fair and orderly for everyone.',
        'Wajib dibaca sebelum klaim!': 'Must read before claiming!',
        '⚖️ Prinsip Fair Play': '⚖️ Fair Play Principles',
        'Pahami Sebelum Mengunci Pilihan': 'Read Before Locking Your Choice',
        'Klaim dan Pilih Proyek': 'Claim & Choose Project',
        'Pantau Status War': 'Monitor War Status',
        'Mahasiswa melihat': 'Students can view',
        'status dan jadwal Project War': 'Project War status and schedule',
        '. Sistem menampilkan countdown dan tombol klaim aktif sesuai periode admin.': '. The system shows a live countdown and active claim button during the admin window.',
        'Pilih proyek yang kamu mau. Kalau sudah punya kelompok, hubungkan klaimnya ke kelompok lewat Profil.': 'Pick the project you want. If you already have a team, link your claim to the team via Profile.',
        'Tiketmu otomatis tersimpan di Profil. Kalau klaimnya dihubungkan ke kelompok, semua anggota bisa melihatnya.': 'Your ticket is saved automatically in Profile. When linked to a team, all members can view it.',
        'Satu proyek, satu pemilik klaim': 'One project, one claim owner',
        'Pemilik Tunggal': 'Single Owner',
        'Satu proyek hanya dapat memiliki': 'Each project can only have',
        'satu klaim per semester': 'one claim per semester',
        ', oleh mahasiswa atau kelompok.': ', by an individual student or team.',
        'Satu klaim per semester': 'One claim per semester',
        'Satu Jatah': 'One Quota',
        'Setiap kelompok atau mahasiswa tanpa kelompok hanya dapat memiliki': 'Each team or solo student can only hold',
        'satu proyek per semester': 'one project per semester',
        'Klaim kedua ditolak': 'Second claim rejected',
        'Klaim kedua pada semester yang sama': 'A second claim in the same semester is',
        'ditolak otomatis': 'automatically rejected',
        'Validasi otomatis': 'Automatic validation',
        'Cek Otomatis': 'Auto Check',
        'Setiap klaim diperiksa untuk periode, semester, ketersediaan proyek, dan kepemilikan.': 'Every claim is verified for period, semester, project availability, and ownership.',
        'Kalau klaim mau dihubungkan ke kelompok, pastikan dulu pilihan proyeknya sudah disepakati bersama.': 'If linking your claim to a team, make sure everyone has agreed on the project choice first.',
        '1 jatah klaim': '1 claim quota',
        'per mahasiswa atau kelompok setiap semester.': 'per student or team each semester.',
        'Pelanggaran klaim': 'Claim violations are',
        'ditolak dan dicatat': 'rejected and logged',
        'oleh sistem.': 'by the system.',
        'Project War · Semua Semester': 'Project War · All Semesters',
        'Perkiraan tampilan, validasi tetap dilakukan server.': 'Estimated display; final validation is enforced by the server.',
        '⏳ War dimulai dalam': '⏳ War starts in',
        '🔥 War berakhir dalam': '🔥 War ends in',
        'Belum dijadwalkan': 'Not scheduled yet',
        'Mulai': 'Starts',
        'Berakhir': 'Ends',
        '1× 1 jatah klaim per mahasiswa atau kelompok setiap semester.': '1× claim quota per student or team each semester.',
        'Proyekmu sudah aman! 🎉': 'Your project is secured! 🎉',
        'Kelompokmu sudah mengamankan satu proyek untuk semester ini. Selamat mengerjakan!': 'Your team has secured a project for this semester. Happy building!',
        'Project War sedang berlangsung!': 'Project War is live now!',
        'Pilih proyek yang kamu minati dan buka detailnya untuk informasi lengkap.': 'Browse projects you like and open details for complete information.',
        'Project War segera dimulai': 'Project War starting soon',
        'Siapkan dulu proyek incaranmu. Tombol klaim aktif begitu war dibuka.': 'Prepare your target project now. The claim button activates as soon as war opens.',
        'Project War telah berakhir': 'Project War has ended',
        'Terima kasih sudah ikut! Pantau terus, periode berikutnya akan dibuka admin.': 'Thanks for participating! Stay tuned for the next period opened by admin.',
        'Project War belum dibuka': 'Project War is not open yet',
        'Admin akan membuka periode war. Sambil menunggu, pahami aturan di atas atau jelajahi menu Proyek.': 'Admin will open the war period soon. Meanwhile, review the rules above or browse Projects.',
        'Sedang berlangsung': 'Live now',
        'Sedang dibuka': 'Open now',
        'Terjadwal': 'Scheduled',
        'Selesai': 'Ended',
        'Sudah berakhir': 'Ended',
        'Belum dibuka': 'Not open yet',
        'Ditutup': 'Closed',
        'Hari': 'Days',
        'Jam': 'Hours',
        'Menit': 'Mins',
        'Detik': 'Secs',
        '🎯 Klaim Proyek Sekarang!': '🎯 Claim Project Now!',
        '🎯 Klaim Proyek Sekarang': '🎯 Claim Project Now',
        '🎯 Klaim Proyek Belum Tersedia': '🎯 Project Claim Unavailable',
        'Tombol ini aktif saat Admin membuka Project War.': 'This button activates when Admin opens Project War.',
        'Lihat Tiketku': 'View My Ticket',
        'Lihat Tiket': 'View Ticket',
        'Lihat tiket saya': 'View my ticket',
        'Lihat proyek saya': 'View my project',
        'Menuju Kotak Klaim': 'Go to Claim Box',
        'Proyek tersedia': 'Available projects',
        'Proyek tersedia untuk diklaim': 'Projects available to claim',
        'Tersedia diklaim': 'Available to claim',
        'Sudah diklaim': 'Already claimed',
        'Sudah Diklaim': 'Claimed',
        'Belum Diambil': 'Unclaimed',
        'Belum diambil': 'Unclaimed',
        'Ada Kelompok': 'Has Team',
        'Tersedia': 'Available',
        'Tidak Dibuka': 'Not Open',
        'Tidak tersedia': 'Unavailable',
        '● Tersedia': '● Available',
        '● Sudah Diklaim': '● Claimed',
        '● Tidak Dibuka': '● Closed',
        '● Terklaim': '● Claimed',
        'Terklaim': 'Claimed',
        'Terkunci': 'Locked',
        '✓ Aman': '✓ Secured',
        '✓ Diklaim': '✓ Claimed',
        'Ke Beranda': 'Go Home',

        // Katalog Proyek & Detail Proyek
        'Katalog Proyek': 'Project Catalog',
        'Cari proyek yang kamu suka. Ketik kata kunci, atau persempit pilihan lewat kategori dan status.': 'Find a project you love. Type keywords or narrow down by category and status.',
        'Cari nama proyek atau teknologi, misalnya: Laravel, IoT, kasir…': 'Search project title or tech stack, e.g.: Laravel, IoT, POS…',
        'Proyek yang sedang kamu kerjakan': 'Your active project',
        'Lihat proyek →': 'View project →',
        'Status proyek': 'Project status',
        'Urutkan berdasarkan': 'Sort by',
        'Terbaru': 'Newest',
        'Terpopuler': 'Most Popular',
        'Judul A-Z': 'Title A–Z',
        'Semua': 'All',
        'Semua semester': 'All semesters',
        'Semua Semester': 'All Semesters',
        'Semua Angkatan': 'All Cohorts',
        'Filter aktif:': 'Active filters:',
        'Reset semua filter': 'Reset all filters',
        'Reset Filter': 'Reset Filter',
        'Reset': 'Reset',
        'Lihat Detail →': 'View Details →',
        'Lihat Detail Proyek': 'View Project Details',
        'Lihat detail →': 'View details →',
        'Buka →': 'Open →',
        'Buka proyek →': 'Open project →',
        'Tambah ke Wishlist': 'Add to Wishlist',
        'Sudah di Wishlist': 'In Wishlist',
        'Hapus dari wishlist': 'Remove from wishlist',
        'Hapus dari wishlist?': 'Remove from wishlist?',
        'Klaim Proyek': 'Claim Project',
        'Klaim proyek ini?': 'Claim this project?',
        'Ya, klaim proyek': 'Yes, claim project',
        'Semester tidak sesuai': 'Semester mismatch',
        'Semester proyek tidak sesuai': 'Project semester mismatch',
        'Sudah ada klaim aktif': 'Active claim exists',
        'Klaim belum dibuka': 'Claim not open',
        'Periode klaim ditutup': 'Claim period closed',
        'Periode klaim belum dibuka': 'Claim period not open yet',
        'Jelajahi Proyek': 'Browse Projects',
        'Jelajahi Proyek →': 'Browse Projects →',
        'Jelajahi Katalog': 'Browse Catalog',
        'Kembali ke Katalog': 'Back to Catalog',
        '← Kembali ke Beranda': '← Back to Home',
        '← Kembali ke Profil': '← Back to Profile',
        '← Kembali ke Detail Proyek': '← Back to Project Details',
        '← Kembali ke tiket klaim': '← Back to Claim Tickets',
        '← Sebelumnya': '← Previous',
        'Berikutnya →': 'Next →',
        'Kembali': 'Back',
        'Deskripsi Proyek': 'Project Description',
        'Informasi Proyek': 'Project Information',
        'Mata Kuliah': 'Course',
        'Mata kuliah': 'Course',
        'Teknologi': 'Technologies',
        'Teknologi & Tautan': 'Tech & Links',
        'Repository GitHub': 'GitHub Repository',
        'Link Demo': 'Demo Link',
        'Lihat Demo': 'View Demo',
        'Anggota Kelompok': 'Team Members',
        'Anggota kelompok': 'Team members',
        'Klik untuk memperbesar': 'Click to zoom',
        'Edit proyek': 'Edit project',
        'Edit Proyek': 'Edit Project',
        'Anda mengerjakan proyek ini': 'You are working on this project',
        'Proyek belum dibuka untuk klaim': 'Project is not open for claiming',
        'Klaim sekarang, atau simpan ke Wishlist dulu untuk nanti.': 'Claim now, or save to Wishlist for later.',
        'Yah, belum ada proyek yang cocok. Coba kata kunci lain atau kurangi filternya.': 'No matching projects found. Try different keywords or adjust filters.',

        // Wishlist
        'Wishlist Saya': 'My Wishlist',
        'Proyek yang kamu simpan ada di sini, tinggal buka lagi kapan pun kamu mau.': 'Projects you saved appear here — open them anytime you like.',
        'Wishlist masih kosong': 'Wishlist is empty',
        'Belum ada proyek yang kamu simpan. Lihat katalog, lalu tekan Tambah ke Wishlist di proyek yang menarik buatmu.': 'No saved projects yet. Browse the catalog and click Add to Wishlist on projects you like.',
        'Bisa diklaim': 'Claimable',
        'Bisa diklaim sekarang': 'Available to claim now',
        'Klaim saya': 'My claim',
        'Sudah kamu klaim': 'Claimed by you',
        'Tidak bisa diklaim': 'Unavailable',
        'Kamu sudah punya proyek': 'You already have a project',

        // Klaim Proyek & Tiket
        'War Proyek Dibuka': 'Project War Open',
        'Pilih Proyek untuk Diklaim': 'Choose a Project to Claim',
        'Lihat-lihat dulu, lalu buka detail proyek yang menarik sebelum kamu klaim.': 'Browse first, then open project details before claiming.',
        'Cari judul, teknologi, atau mata kuliah…': 'Search title, tech stack, or course…',
        'Pilihan kamu': 'Your selection',
        'Belum ada proyek yang bisa diklaim saat ini.': 'No projects are available to claim right now.',
        'Tiket Digital Proyek': 'Digital Project Ticket',
        'ID Tiket': 'Ticket ID',
        'Nama kelompok': 'Team name',
        'Pemilik klaim': 'Claim owner',
        'Anggota': 'Members',
        'Nama proyek': 'Project title',
        'Tanggal & waktu klaim': 'Claim date & time',
        'Status': 'Status',
        'Salin kode': 'Copy code',
        'Salin kode tiket': 'Copy ticket code',
        'Tersalin!': 'Copied!',
        'Tersalin': 'Copied',
        'Salin': 'Copy',

        // Notifikasi
        'Kabar Project War, proyek baru, wishlist, pelanggaran, dan aktivitas kelompokmu.': 'Updates on Project War, new projects, wishlist, violations, and team activity.',
        'Belum ada notifikasi.': 'No notifications yet.',
        'Belum ada notifikasi': 'No notifications yet',
        'Kabar jadwal Project War, proyek baru, klaim, dan kelompokmu akan muncul di sini.': 'Project War schedules, new projects, claims, and team updates will appear here.',
        'Kabar Project War, proyek baru, klaim, dan kelompokmu akan muncul di sini.': 'Project War updates, new projects, claims, and team activity will appear here.',
        'Baru': 'New',
        'Project War Sudah Dimulai!': 'Project War Has Started!',
        'Jadwal Project War Diumumkan': 'Project War Schedule Announced',
        'Project War Ditutup': 'Project War Closed',
        'Proyek Baru di Katalog': 'New Project in Catalog',
        'Proyek Wishlist Sudah Diklaim': 'Wishlist Project Claimed',
        'Proyek Berhasil Diklaim': 'Project Successfully Claimed',
        'Pakta Integritas Baru Tersedia': 'New Integrity Pact Available',
        'Hasil Tinjauan Pelanggaran Klaim': 'Claim Violation Review Result',
        'Laporan Pelanggaran Ditolak': 'Violation Report Rejected',
        'Ikut Project War →': 'Join Project War →',
        'Notifikasi belum bisa dimuat': 'Failed to load notifications',
        'Periksa koneksi internetmu, lalu coba lagi.': 'Check your internet connection and try again.',
        'Coba lagi': 'Try again',

        // Profil Mahasiswa & Edit Profil
        'Biodata, tiket, proyek, dan kelompokmu ada di satu tempat.': 'Your profile, tickets, projects, and teams all in one place.',
        'Edit Profil': 'Edit Profile',
        'Edit Akun & Password': 'Edit Account & Password',
        'Edit Akun & Kata Sandi': 'Edit Account & Password',
        'Tiket Proyek': 'Project Tickets',
        'Tiket Proyek Saya': 'My Project Tickets',
        'Tiket Proyek Tersimpan': 'Saved Project Tickets',
        'Proyek Saya': 'My Projects',
        'Kelompok': 'Team',
        'Kelompok Proyek': 'Project Team',
        'Pakta Integritas': 'Integrity Pact',
        'Pakta Integritas Project War': 'Project War Integrity Pact',
        'Download Pakta Integritas': 'Download Integrity Pact',
        'Dokumen Pakta Integritas belum tersedia.': 'Integrity Pact document is not available yet.',
        'Belum ada tiket proyek.': 'No project tickets yet.',
        'Belum ada proyek': 'No projects yet',
        'Proyek yang kamu kerjakan akan tampil di sini.': 'Projects you are working on will appear here.',
        'Belum ada kelompok proyek': 'No project team yet',
        'Kelola Anggota': 'Manage Members',
        'Kelola Kelompok': 'Manage Team',
        'Buat Kelompok': 'Create Team',
        'Ketua Kelompok': 'Team Leader',
        'Ketua Kelompok Belum Ditentukan': 'Team Leader Not Assigned',
        'Keluar dari kelompok': 'Leave team',
        'Keluar dari kelompok?': 'Leave team?',
        'Keluarkan anggota?': 'Remove member?',
        'Keluarkan dari kelompok': 'Remove from team',
        'Undangan Kelompok': 'Team Invitations',
        'Undangan Pending': 'Pending Invitations',
        'Terima Undangan': 'Accept Invitation',
        'Tolak': 'Decline',
        'Kirim Undangan': 'Send Invite',
        'Hubungkan ke Kelompok': 'Link to Team',
        'Hubungkan klaim ke kelompok?': 'Link claim to team?',
        'Cari & undang anggota': 'Search & invite members',
        'Ubah nama kelompok': 'Change team name',
        'Simpan nama': 'Save name',
        'Simpan Ketua': 'Save Leader',
        'Kembali ke profil': 'Back to profile',
        'Perbarui datamu dan jaga akunmu tetap aman.': 'Update your details and keep your account secure.',
        'Perbarui data dirimu dan jaga keamanan akun administrator.': 'Update your details and keep your administrator account secure.',
        'Informasi Akun': 'Account Information',
        'Informasi Akun & Akademik': 'Account & Academic Information',
        'Data ini tampil di profil dan navbar kamu.': 'This info appears in your profile and navbar.',
        'Data ini tampil di profil dan sidebar administrator.': 'This info appears in your profile and admin sidebar.',
        'Nama Lengkap': 'Full Name',
        'Nama lengkap *': 'Full name *',
        'Email': 'Email',
        'Email *': 'Email *',
        'Email Login': 'Login Email',
        'NIM': 'NIM',
        'NIM *': 'NIM *',
        'Kelas': 'Class',
        'Kelas (opsional)': 'Class (optional)',
        'Golongan': 'Group',
        'Golongan (opsional)': 'Group (optional)',
        'Program Studi': 'Study Program',
        'Program studi': 'Study program',
        'Program studi *': 'Study program *',
        'Angkatan': 'Cohort',
        'Angkatan / Awal Masuk': 'Cohort / Entry Term',
        'Tahun angkatan *': 'Admission year *',
        'Semester awal masuk': 'Entry term',
        'Ganti foto': 'Change photo',
        'Hapus foto': 'Remove photo',
        'Hapus foto profil?': 'Remove profile photo?',
        'Atur Foto Profil': 'Adjust Profile Photo',
        'Geser foto dan atur zoom sampai posisinya pas di dalam lingkaran.': 'Drag photo and zoom until it fits nicely inside the circle.',
        'Pakai foto ini?': 'Use this photo?',
        'Ya, simpan foto': 'Yes, save photo',
        'Ya, hapus foto': 'Yes, remove photo',
        'Ganti Password': 'Change Password',
        'Ganti password': 'Change password',
        'Ganti sandi →': 'Change password →',
        'Password saat ini': 'Current password',
        'Password baru': 'New password',
        'Ulangi password baru': 'Confirm new password',
        'Simpan perubahan': 'Save changes',
        'Simpan Perubahan': 'Save Changes',
        'Simpan': 'Save',
        'Batal': 'Cancel',
        'Batalkan': 'Cancel',
        'Lanjut': 'Continue',
        'Ada perubahan belum disimpan': 'Unsaved changes',
        '(Kamu)': '(You)',

        // Modal Logout & Konfirmasi
        'Yakin ingin keluar?': 'Are you sure you want to log out?',
        'Kamu akan keluar dari akun ini dan perlu login lagi untuk masuk ke TIF Hub.': 'You will be signed out and need to sign in again to access TIF Hub.',
        'Ya, keluar': 'Yes, log out',
        'Ya, hapus': 'Yes, delete',
        'Ya, aktifkan': 'Yes, activate',
        'Ya, nonaktifkan': 'Yes, deactivate',
        'Ya, keluarkan': 'Yes, remove',
        'Ya, hubungkan': 'Yes, link',
        'Ya, reset password': 'Yes, reset password',

        // Admin Dashboard
        'Pantau proyek, mahasiswa, dan jalannya Project War dalam satu tampilan. Semua yang perlu perhatianmu hari ini ada di bawah.': 'Monitor projects, students, and Project War progress in one view. Everything needing your attention today is below.',
        'Total Mahasiswa': 'Total Students',
        'Total Proyek': 'Total Projects',
        'Proyek Dikerjakan': 'Active Projects',
        'Status Proyek': 'Project Status',
        'Proyek per Kategori': 'Projects by Category',
        'Proyek per Semester': 'Projects by Semester',
        'Proyek Terbaru': 'Latest Projects',
        'Tiket Klaim Terbaru': 'Latest Claim Tickets',
        'Mahasiswa Terbaru': 'Latest Students',
        'Lihat semua tiket klaim →': 'View all claim tickets →',
        'Lihat pelanggaran klaim →': 'View claim violations →',
        'Lihat semua ringkasan': 'View full summary',
        'Pantau Status War': 'Monitor War Status',

        // Admin Proyek
        'Atur daftar proyek katalog, kategori semester, dokumentasi foto, dan status publikasi.': 'Manage catalog projects, semester categories, photo gallery, and publish status.',
        'Tambah Proyek': 'Add Project',
        'Tambah Proyek Pertama': 'Add First Project',
        'Published': 'Published',
        'Draft': 'Draft',
        'Terdaftar di katalog admin': 'Listed in admin catalog',
        'Tampil untuk mahasiswa': 'Visible to students',
        'Disembunyikan sementara': 'Temporarily hidden',
        'Siap diklaim saat Project War': 'Ready to claim during Project War',
        'Cari judul, kategori, atau semester…': 'Search title, category, or semester…',
        'Galeri': 'Gallery',
        'Dilihat': 'Views',
        'Aksi': 'Actions',
        'Edit': 'Edit',
        'Hapus': 'Delete',
        'Hapus proyek?': 'Delete project?',
        'Tidak ada proyek yang cocok': 'No matching projects',
        'Coba ubah kata kunci pencarian atau pilih tab filter status yang lain.': 'Try changing search keywords or selecting another status tab.',
        'Kembali ke daftar proyek': 'Back to project list',
        'Info Dasar': 'Basic Info',
        'Informasi Dasar': 'Basic Information',
        'Galeri Foto': 'Photo Gallery',
        'Foto Proyek': 'Project Photos',
        'Akademik': 'Academic',
        'Kategori & Akademik': 'Category & Academic',
        'Publikasi': 'Publishing',
        'Judul *': 'Title *',
        'Judul Proyek': 'Project Title',
        'Judul Proyek *': 'Project Title *',
        'Deskripsi Singkat': 'Short Description',
        'Deskripsi Lengkap *': 'Full Description *',
        'Semester Proyek': 'Project Semester',
        'Pilih kategori': 'Select category',
        'Pilih semester proyek': 'Select project semester',
        'Status Publikasi': 'Publish Status',
        'Published — tampil di katalog': 'Published — visible in catalog',
        'Draft — disembunyikan': 'Draft — hidden',
        'Simpan Proyek': 'Save Project',
        'Seret & lepas foto di sini': 'Drag & drop photos here',
        'Tambah foto baru': 'Add new photos',

        // Admin Mahasiswa & Import & Akademik
        'Pantau daftar akun mahasiswa TIF Hub, cek identitas akademik, serta aktif/nonaktifkan akses login.': 'Monitor TIF Hub student accounts, verify academic details, and activate/deactivate login access.',
        'Import Excel': 'Import Excel',
        'Tambah Mahasiswa': 'Add Student',
        'Edit Mahasiswa': 'Edit Student',
        'Detail Mahasiswa': 'Student Details',
        'Seluruh akun mahasiswa di sistem': 'All student accounts in the system',
        'Pada Halaman Ini': 'On This Page',
        'Aktif (Halaman)': 'Active (Page)',
        'Nonaktif (Halaman)': 'Inactive (Page)',
        'Dapat masuk & klaim proyek': 'Can sign in & claim projects',
        'Akses login ditangguhkan': 'Login access suspended',
        'Tampilkan data yang perlu dilengkapi': 'Show incomplete records',
        'Tutup pemberitahuan': 'Dismiss notice',
        'Cari nama, NIM, atau email…': 'Search name, NIM, or email…',
        'Belum dilengkapi': 'Incomplete',
        'Belum Memulai': 'Not Started',
        'Status mahasiswa': 'Student status',
        'Status Mahasiswa': 'Student Status',
        'Status mahasiswa *': 'Student status *',
        'Status akun': 'Account status',
        'Status Akun': 'Account Status',
        'Status akun login': 'Login account status',
        'Status akun login *': 'Login account status *',
        'Aktif': 'Active',
        'Tidak Aktif': 'Inactive',
        'Mengundurkan Diri': 'Withdrawn',
        'Belum Membayar UKT': 'Unpaid Tuition',
        'Nonaktif': 'Inactive',
        'Nonaktifkan': 'Deactivate',
        'Aktifkan': 'Activate',
        'Nonaktifkan akun': 'Deactivate account',
        'Nonaktifkan akun?': 'Deactivate account?',
        'Aktifkan akun': 'Activate account',
        'Aktifkan akun?': 'Activate account?',
        'Tampilkan': 'Show',
        'Perlu dilengkapi Admin': 'Needs Admin completion',
        'Tidak ada mahasiswa yang cocok': 'No matching students',
        'Tidak ada mahasiswa yang cocok di halaman ini': 'No matching students on this page',
        'Kembali ke daftar mahasiswa': 'Back to student list',
        'Kembali ke Mahasiswa': 'Back to Students',
        'Kembali ke Kelola Mahasiswa': 'Back to Manage Students',
        'Akun Aktif': 'Active Account',
        'Akun Nonaktif': 'Inactive Account',
        'Reset Password': 'Reset Password',
        'Reset password mahasiswa?': 'Reset student password?',
        'Import Mahasiswa dari Excel': 'Import Students from Excel',
        'Unduh Template': 'Download Template',
        '1. Unggah File': '1. Upload File',
        'Pilih file Excel berisi data mahasiswa': 'Choose Excel file containing student data',
        'Pratinjau Data': 'Preview Data',
        'Pratinjau Impor Mahasiswa': 'Student Import Preview',
        'Unggah Ulang': 'Re-upload',
        'Baris': 'Row',
        'Nama': 'Name',
        'Prodi': 'Program',
        'Validasi': 'Validation',
        'Siap disimpan': 'Ready to save',
        'Hasil Impor Mahasiswa': 'Student Import Result',
        'Impor Lagi': 'Import Again',
        'Unduh Laporan CSV': 'Download CSV Report',
        'Status Impor': 'Import Status',
        'Keterangan': 'Notes',
        'Berhasil': 'Success',
        'Gagal': 'Failed',
        'Periode Akademik Saat Ini:': 'Current Academic Period:',
        'Riwayat Jadwal Akademik': 'Academic Schedule History',
        'Arsip': 'Archive',
        'Arsip saja': 'Archive only',
        'Tahun Akademik': 'Academic Year',
        'Tanggal Mulai': 'Start Date',
        'Tanggal Akhir': 'End Date',
        'Belum Ada Riwayat Jadwal': 'No Schedule History Yet',
        'Ganjil': 'Odd',
        'Genap': 'Even',

        // Admin War, Klaim & Pelanggaran
        'Atur semester aktif, jadwal, dan periode klaim proyek.': 'Configure active semester, schedule, and project claim window.',
        'Progres klaim': 'Claim progress',
        'Semester aktif': 'Active semester',
        'Buka war': 'Open war',
        'War dibuka': 'War open',
        'War ditutup': 'War closed',
        'Jadwal war': 'War schedule',
        'Waktu mulai': 'Start time',
        'Waktu berakhir': 'End time',
        'Pilih tanggal & jam mulai': 'Pick start date & time',
        'Pilih tanggal & jam berakhir': 'Pick end date & time',
        '⚡ Atur cepat': '⚡ Quick presets',
        'Mulai sekarang': 'Start now',
        'Durasi 1 jam': '1 hour duration',
        '3 jam': '3 hours',
        '1 hari': '1 day',
        '3 hari': '3 days',
        '1 minggu': '1 week',
        'Hapus jadwal': 'Clear schedule',
        'Ringkasan pengaturan': 'Settings summary',
        'Simpan pengaturan': 'Save settings',
        'Filter semester': 'Filter semester',
        'Kode tiket': 'Ticket code',
        'Waktu klaim': 'Claim time',
        'Dicabut': 'Revoked',
        'Belum ada tiket klaim.': 'No claim tickets yet.',
        'Detail Tiket Klaim': 'Claim Ticket Details',
        'Informasi lengkap klaim proyek oleh mahasiswa.': 'Full details of student project claim.',
        'Klaim atas nama': 'Claimed on behalf of',
        'Mahasiswa individu': 'Individual student',
        'Lihat profil mahasiswa →': 'View student profile →',
        'Proyek yang diklaim': 'Claimed project',
        'Tanpa kategori': 'Uncategorized',
        'Percobaan klaim ganda tercatat otomatis di sini. Sanksi pengurangan nilai hanya berlaku setelah Anda setujui.': 'Duplicate claim attempts are logged automatically here. Score penalties apply only after your approval.',
        'Lihat Tiket Klaim': 'View Claim Tickets',
        'Total Laporan': 'Total Reports',
        'Menunggu Review': 'Pending Review',
        'Menunggu': 'Pending',
        'Menunggu Peninjauan': 'Pending Review',
        'Disetujui Sanksi': 'Penalty Approved',
        'Ditolak / Bebas': 'Rejected / Cleared',
        'Ditolak': 'Rejected',
        'Cari nama mahasiswa, NIM, atau proyek…': 'Search student name, NIM, or project…',
        'Alasan Tercatat': 'Recorded Reason',
        'Keputusan Peninjauan': 'Review Decision',
        'Poin Pengurangan Nilai': 'Score Deduction Points',
        'Catatan Admin (opsional)': 'Admin Note (optional)',
        'Tulis keterangan hasil tinjauan…': 'Write review notes…',
        'Setujui Sanksi': 'Approve Penalty',
        'Tolak (Abaikan)': 'Reject (Dismiss)',
        'Tidak ada catatan pelanggaran': 'No violation records',
        'Tidak ada catatan yang cocok': 'No matching records',

        // Admin Profile
        'Kelola biodata, foto profil, dan keamanan kata sandi administrator di satu tempat.': 'Manage administrator bio, profile photo, and password security in one place.',
        'Biodata & Email': 'Bio & Email',
        'Foto Profil': 'Profile Photo',
        'Pengaturan Profil & Keamanan': 'Profile & Security Settings',
        'Panduan Keamanan Administrator': 'Administrator Security Guide',
        'Hak Akses': 'Access Level',
        'Status Aktif': 'Active Status',
        'Peran': 'Role',
        'Terverifikasi': 'Verified',
        'Ubah biodata →': 'Edit bio →',
        'Pilih foto →': 'Choose photo →',
        'Selamat pagi': 'Good morning',
        'Selamat siang': 'Good afternoon',
        'Selamat sore': 'Good evening',
        'Selamat malam': 'Good evening',
        'Halo': 'Hello',
        'Kembali ke atas': 'Back to top',
        'Tersalin': 'Copied',
        'Tersalin!': 'Copied!',
        'Salin kode': 'Copy code',
        'Tidak ada proyek pada kategori ini.': 'No projects in this category.',
        'Proyek tidak ditemukan': 'No projects found',
        'Coba kata kunci lain atau ganti filter kategori.': 'Try another keyword or switch category filter.',

        // Admin Dashboard, Academic Settings, War, Claims, Violations, Students, Projects, Profile (lengkap)
        'Sudah dikerjakan vs masih tersedia': 'Claimed vs still available',
        'dikerjakan': 'claimed',
        'Dikerjakan': 'Claimed',
        'Belum ada proyek. Tambahkan proyek pertama untuk melihat statistiknya.': 'No projects yet. Add your first project to view statistics.',
        'Kategori dengan proyek terbanyak': 'Categories with the most projects',
        'Belum ada data kategori.': 'No category data yet.',
        'Sebaran proyek di tiap semester': 'Project distribution per semester',
        'Belum ada data semester.': 'No semester data yet.',
        'Enam proyek yang terakhir ditambahkan': 'Six most recently added projects',
        'Belum ada proyek.': 'No projects yet.',
        'Klaim proyek oleh mahasiswa': 'Project claims by students',
        'Akun yang baru mendaftar': 'Recently registered accounts',
        'Belum ada mahasiswa.': 'No students yet.',
        'tiket klaim': 'claim tickets',
        'Tiket akan muncul di sini setelah mahasiswa berhasil mengklaim proyek.': 'Tickets will appear here once students successfully claim projects.',
        'Semester mahasiswa dihitung otomatis berdasarkan tahun angkatan dan tanggal server Asia/Jakarta. Admin tidak perlu mengatur kalender secara manual.': 'Student semesters are calculated automatically from admission cohort and Asia/Jakarta server date. Admin does not need to manage the calendar manually.',
        'Semester mahasiswa diperbarui berdasarkan angkatan dan tanggal server secara otomatis.': 'Student semesters are updated automatically from admission cohort and server date.',
        'Perhitungan semester otomatis tersedia.': 'Automatic semester calculation is active.',
        'Periode akademik ditentukan berdasarkan tanggal server Asia/Jakarta.': 'Academic period is determined by Asia/Jakarta server date.',
        'Jadwal lama hanya disimpan sebagai arsip. Data tersebut tidak digunakan untuk menentukan semester mahasiswa saat ini.': 'Legacy schedules are archived for reference only and are not used to calculate current student semesters.',
        'Semester mahasiswa tetap dihitung secara otomatis berdasarkan tahun angkatan dan tanggal server.': 'Student semesters continue to be calculated automatically from admission cohort and server date.',
        'Rincian identitas yang digunakan pada panel administrator TIF Hub.': 'Identity details used on the TIF Hub administrator panel.',
        'Terakhir Diperbarui': 'Last Updated',
        'Pilih bagian yang ingin Anda perbarui dengan cepat.': 'Choose a section to update quickly.',
        'Ubah nama tampilan dan alamat email untuk masuk ke admin.': 'Update display name and login email for admin access.',
        'Ganti kata sandi secara berkala untuk menjaga keamanan akun.': 'Change your password regularly to keep the account secure.',
        'Unggah foto baru, atur crop lingkaran, atau kembalikan ke inisial.': 'Upload a new photo, adjust circular crop, or revert to initials.',
        'Langkah sederhana agar akun pengelola TIF Hub tetap aman.': 'Simple steps to keep the TIF Hub administrator account secure.',
        'Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol minimal 8 karakter saat mengganti kata sandi.': 'Use a mix of uppercase, lowercase, numbers, and symbols (at least 8 characters) when changing your password.',
        'Klik langsung ikon kamera pada foto profil di samping kiri untuk mengganti dan memotong foto secara instan.': 'Click the camera icon on the left profile photo to instantly upload and crop a new photo.',
        'Pastikan selalu keluar (': 'Always make sure to sign out (',
        ') setelah selesai mengelola data di perangkat bersama.': ') after managing data on a shared device.',
        'Atur ulang': 'Adjust again',
        'Foto profil akan dihapus dan tampilan kembali ke inisial nama.': 'Your profile photo will be removed and replaced with initials.',
        'Salin alamat email': 'Copy email address',
        'Perkecil': 'Zoom out',
        'Perbesar': 'Zoom in',
        'Data Diri': 'Personal Info',
        'Nama lengkap, email login': 'Full name, login email',
        'Keamanan': 'Security',
        'Masukkan password lama untuk memastikan ini benar-benar kamu.': 'Enter your current password to verify it is really you.',
        'Minimal 8 karakter, makin panjang makin aman.': 'At least 8 characters — longer is stronger.',
        'Kombinasikan huruf besar, huruf kecil, angka, dan simbol.': 'Combine uppercase, lowercase, numbers, and symbols.',
        'Kekuatan password': 'Password strength',
        'Fotomu akan diganti dengan inisial': 'Your photo will be replaced with initials',
        '. Kamu bisa unggah foto baru kapan saja.': '. You can upload a new photo anytime.',
        'Beginilah tampilan foto profilmu di TIF Hub. Foto lamamu akan diganti.': 'Here is how your profile photo will look on TIF Hub. Your previous photo will be replaced.',
        'Beginilah tampilan foto profil Anda di panel administrator TIF Hub.': 'Here is how your profile photo will look in the TIF Hub admin panel.',
        'Pengaturan akun administrator': 'Administrator account settings',
        'Pilih satu foto sebagai': 'Choose one photo as',
        'cover': 'cover',
        '(tampil di katalog dan selalu pertama di galeri). Geser foto atau pakai tombol ‹ › untuk mengatur urutan. Centang': '(shown in the catalog and first in the gallery). Drag photos or use ‹ › buttons to reorder. Check',
        'untuk membuang foto — semua berlaku setelah menekan Simpan.': 'to remove photos — all changes apply after clicking Save.',
        'atau': 'or',
        'klik untuk memilih': 'click to browse',
        'Foto otomatis dikecilkan agar upload cepat': 'Photos are automatically resized for faster upload',
        'Foto pertama yang diunggah otomatis menjadi cover. Anda bisa mengubahnya nanti.': 'The first uploaded photo becomes the cover automatically. You can change it later.',
        'Pilih satu kategori semester, atau Semua Semester jika proyek ini berlaku untuk seluruh semester.': 'Choose a specific semester, or All Semesters if this project applies to every semester.',
        'Teknologi (pisahkan dengan koma)': 'Technologies (comma separated)',
        'Pastikan judul, deskripsi, dan cover foto sudah sesuai sebelum menyimpan.': 'Ensure the title, description, and cover photo are accurate before saving.',
        'Langkah formulir proyek': 'Project form steps',
        'Contoh: Sistem Informasi Perpustakaan': 'e.g.: Digital Library Information System',
        'Satu kalimat yang menarik perhatian': 'One compelling summary sentence',
        'Geser ke kiri': 'Move left',
        'Geser ke kanan': 'Move right',
        'Menampilkan': 'Showing',
        'dari': 'of',
        'proyek': 'projects',
        'Klik': 'Click',
        'untuk mengatur foto sampul, deskripsi, atau status publikasi.': 'to manage cover photo, description, or publication status.',
        'anggota': 'members',
        'foto': 'photos',
        'Tambahkan proyek pertama agar mahasiswa bisa menelusuri katalog dan mengklaim saat Project War.': 'Add your first project so students can browse the catalog and claim during Project War.',
        'Cari proyek': 'Search projects',
        'Bersihkan pencarian': 'Clear search',
        'Filter status proyek': 'Filter project status',
        'Proyek ini beserta seluruh foto galeri dan data kelompoknya akan dihapus permanen.': 'This project along with all gallery photos and team data will be permanently deleted.',
        'Akun login dibuat dan dikelola oleh Admin. Password awal menggunakan NIM; mahasiswa dapat menggantinya melalui Profil → Keamanan.': 'Login accounts are created and managed by Admin. Initial password is the student NIM; students can change it via Profile → Security.',
        'Default mahasiswa adalah Ganjil. Ubah ke Genap hanya jika mahasiswa memang mulai kuliah pada semester Genap.': 'Default intake term is Odd (Ganjil). Change to Even (Genap) only if the student started in an Even semester.',
        'Masukkan tahun angkatan untuk melihat hasil perhitungan.': 'Enter admission year to preview calculated semester.',
        'Semester dihitung otomatis berdasarkan angkatan dan kalender akademik resmi yang telah dikonfigurasi Admin. Mahasiswa baru secara default dianggap mulai pada semester Ganjil.': 'Semester is automatically calculated from admission cohort and official academic calendar. New students default to Odd (Ganjil) intake.',
        'Perubahan data akan diterapkan ke profil mahasiswa. Riwayat yang sudah tercatat tetap dipertahankan.': 'Data changes will be applied to the student profile. Existing history will be preserved.',
        'Simpan perubahan mahasiswa?': 'Save student changes?',
        'Unggah data mahasiswa sekaligus, periksa pratinjau, lalu simpan dalam satu transaksi.': 'Upload student records in bulk, review preview, then save in a single transaction.',
        'Impor belum dapat diproses:': 'Import could not be processed:',
        'Gunakan template resmi agar nama kolom sesuai. Format yang didukung:': 'Use the official template so column headers match. Supported formats:',
        ', maksimal 10 MB.': ', max 10 MB.',
        'Kolom wajib: Nama Lengkap, NIM, Email, Program Studi, Angkatan, Status Mahasiswa.': 'Required columns: Full Name, NIM, Email, Study Program, Admission Year, Student Status.',
        'Kolom opsional: Kelas dan Golongan.': 'Optional columns: Class and Section (Golongan).',
        'NIM disimpan sebagai teks dan menjadi password awal mahasiswa.': 'NIM is stored as text and serves as the initial student password.',
        'Semester awal masuk otomatis Ganjil; semester berjalan dihitung dari angkatan.': 'Initial intake term defaults to Odd (Ganjil); active semester is computed from cohort year.',
        'NIM dan email harus unik, baik di dalam file maupun di database.': 'NIM and email must be unique both within the file and in the database.',
        'Data tidak langsung disimpan. Kamu akan melihat pratinjau dan konfirmasi terlebih dahulu.': 'Data is not saved immediately. You will review a preview and confirm first.',
        'Periksa data di bawah. Hanya baris valid yang akan disimpan, dan penyimpanan dilakukan dalam satu transaksi.': 'Review the records below. Only valid rows will be imported, saved atomically in one transaction.',
        'baris valid': 'valid rows',
        'baris bermasalah': 'invalid rows',
        'total baris': 'total rows',
        'Laporan ini menunjukkan baris yang berhasil dibuat dan baris yang perlu diperbaiki.': 'This report shows rows that succeeded and rows that need fixing.',
        'berhasil': 'succeeded',
        'gagal': 'failed',
        'Terdaftar': 'Registered',
        'data mahasiswa perlu dilengkapi.': 'student records need completion.',
        'Angkatan yang kosong tidak ditebak; lengkapi melalui aksi Edit Mahasiswa. Semester awal masuk yang kosong otomatis dianggap Ganjil.': 'Missing admission years are not guessed; fill them in via Edit Student. Missing entry terms default to Odd (Ganjil).',
        'Coba kata kunci lain atau pilih tampilkan': 'Try another keyword or choose to display',
        'agar seluruh daftar mahasiswa ikut disaring.': 'so the entire student list is filtered.',
        'cocok di tampilan)': 'matching in view)',
        'mahasiswa (': 'students (',
        'Ubah filter pencarian atau tambahkan mahasiswa baru melalui menu Admin.': 'Adjust search filters or add a new student from the Admin menu.',
        'Cari mahasiswa': 'Search students',
        'Filter status di halaman ini': 'Filter status on this page',
        'Klik untuk salin NIM': 'Click to copy NIM',
        'Klik untuk menyalin NIM': 'Click to copy NIM',
        'Lihat detail mahasiswa': 'View student details',
        'Akun akan dinonaktifkan dan tidak bisa login. Riwayat klaim serta tiket tetap tersimpan.': 'Account will be deactivated and unable to sign in. Claim and ticket history remain preserved.',
        'Akun akan diaktifkan kembali dan dapat login.': 'Account will be reactivated and able to sign in again.',
        'Navigasi halaman mahasiswa': 'Student pagination',
        'Halaman sebelumnya': 'Previous page',
        'Halaman berikutnya': 'Next page',
        'Informasi profil dan identitas akademik terdaftar mahasiswa (mode lihat).': 'Registered student profile and academic identity details (view mode).',
        'Semester Otomatis': 'Auto Semester',
        'Terdaftar Pada': 'Registered On',
        'Password tidak ditampilkan di halaman ini. Password awal dan hasil reset menggunakan NIM; mahasiswa dapat menggantinya melalui Profil → Keamanan.': 'Password is hidden for security. Initial and reset passwords use the student NIM; students can update it under Profile → Security.',
        'Password akan diganti dan password lama tidak dapat digunakan.': 'Password will be reset and the previous password will stop working.',
        'Semua catatan percobaan klaim': 'All duplicate claim attempt logs',
        'Perlu keputusan admin': 'Needs admin decision',
        'Pengurangan poin diterapkan': 'Point deduction applied',
        'Tidak dikenai pengurangan poin': 'No point deduction applied',
        'Ditolak · Tanpa Sanksi': 'Rejected · No Penalty',
        'Proyek dicoba:': 'Attempted project:',
        'Laporan Ditolak · Tidak Ada Sanksi': 'Report Rejected · No Penalty',
        'Ditinjau oleh': 'Reviewed by',
        'Catatan:': 'Note:',
        'Ubah kata kunci pencarian untuk melihat data pelanggaran lainnya.': 'Change search keywords to see other violation records.',
        'Lihat Semua Status': 'View All Statuses',
        'Cari pelanggaran': 'Search violations',
        'Filter status pelanggaran': 'Filter violation status',
        'Contoh: 5 atau 10 (wajib jika disetujui)': 'e.g.: 5 or 10 (required if approved)',
        'Proyek yang masih bisa dipilih mahasiswa': 'Projects still available for students to pick',
        'Semester ini otomatis digunakan untuk semua proyek baru dan validasi klaim Project War.': 'This semester is automatically used for new projects and Project War claim validation.',
        'Saklar utama. Kalau mati, tombol klaim terkunci walaupun jadwal sudah diisi.': 'Master switch. When off, the claim button stays locked even if a schedule is set.',
        'Klaim berlaku untuk semua semester di antara waktu mulai dan berakhir (waktu server).': 'Claims apply across all semesters between start and end times (server time).',
        'Kosongkan salah satunya kalau tidak ingin membatasi waktu mulai atau berakhir.': 'Leave either blank if you do not want to restrict the start or end time.',
        'Cakupan': 'Scope',
        'Semua semester (1–8)': 'All semesters (1–8)',
        'Tanpa batas': 'No limit',
        'Durasi': 'Duration',
        'Unggah dokumen resmi penyelenggara dalam format PDF (maksimal 10 MB). File baru disimpan sebagai draft; dokumen yang sudah terbit tetap aktif sampai draft baru diterbitkan.': 'Upload the official PDF document (max 10 MB). New files are saved as drafts; the currently published document stays live until a new draft is published.',
        'Lihat Dokumen': 'View Document',
        'Tarik Publikasi': 'Unpublish',
        'Terbitkan': 'Publish',
        'Hapus Draft': 'Delete Draft',
        'Judul dokumen': 'Document title',
        'Deskripsi singkat': 'Short description',
        'File PDF resmi': 'Official PDF file',
        'Unggah sebagai Draft': 'Upload as Draft',
        'Pilih waktu mulai': 'Pick start time',
        'Pilih waktu berakhir': 'Pick end time',
        'Draft dokumen Pakta Integritas akan dihapus permanen.': 'This Integrity Pact draft document will be permanently deleted.',
        'Hapus draft?': 'Delete draft?',
        'Deskripsi metadata dokumen resmi': 'Official document metadata description',
        'Bulan sebelumnya': 'Previous month',
        'Bulan berikutnya': 'Next month',
        'Bilah atas admin': 'Admin top bar',
        'Tutup menu': 'Close menu',
        'Buka menu': 'Open menu',
        'War dibuka': 'War is open',
        'War ditutup': 'War is closed',
        'Lihat semua tiket': 'View all tickets',
        'tidak ada antrean': 'no pending queue',
        'menunggu peninjauan': 'awaiting review',
        'Pantau seluruh tiket klaim proyek mahasiswa di setiap semester.': 'Monitor all student project claim tickets across every semester.'
    };

    /* ---------- Pola Dinamis (Regex ID -> EN) ---------- */
    var PATTERNS = [
        [/^Semua semester(\s*·\s*.+)$/i, 'All semesters$1'],
        [/^Terlalu banyak percobaan login gagal\. Coba lagi dalam (\d+) menit\.$/i, 'Too many failed login attempts. Try again in $1 minute(s).'],
        [/^(\d+)\s+data mahasiswa perlu dilengkapi\.$/i, '$1 student records need completion.'],
        [/^(\d+)\s+tiket klaim$/i, '$1 claim tickets'],
        [/^(\d+)\s+Terdaftar$/i, '$1 Registered'],
        [/^(\d+)\s+anggota$/i, '$1 members'],
        [/^(\d+)\s+foto$/i, '$1 photos'],
        [/^(\d+)\s+dilihat$/i, '$1 views'],
        [/^(\d+)\s+proyek ditemukan$/i, '$1 projects found'],
        [/^proyek ditemukan sesuai filter$/i, 'projects found matching filters'],
        [/^proyek ditemukan$/i, 'projects found'],
        [/^Menampilkan\s+(\d+)\s+dari\s+(\d+)\s+proyek$/i, 'Showing $1 of $2 projects'],
        [/^Menampilkan\s+(\d+)\s+proyek$/i, 'Showing $1 projects'],
        [/^(\d+)\s+proyek tersimpan$/i, '$1 saved projects'],
        [/^(\d+)\s+proyek terdaftar$/i, '$1 registered projects'],
        [/^(\d+)\s+baris valid$/i, '$1 valid rows'],
        [/^(\d+)\s+baris bermasalah$/i, '$1 invalid rows'],
        [/^(\d+)\s+total baris$/i, '$1 total rows'],
        [/^(\d+)\s+berhasil$/i, '$1 succeeded'],
        [/^(\d+)\s+gagal$/i, '$1 failed'],
        [/^(\d+)\s+notifikasi$/i, '$1 notifications'],
        [/^Simpan\s+(\d+)\s+Mahasiswa Valid$/i, 'Save $1 Valid Students'],
        [/^Baris ke\s+(.+)$/i, 'Rows $1'],
        [/^Berakhir\s+(.+)$/i, 'Ends $1'],
        [/^✓\s*Diklaim\s+(.+)$/i, '✓ Claimed $1'],
        [/^Halaman\s+(\d+)\s+dari\s+(\d+)$/i, 'Page $1 of $2'],
        [/^Halaman\s+(\d+)\s+dari\s+(\d+)\s*·\s*(\d+)\s+notifikasi$/i, 'Page $1 of $2 · $3 notifications'],
        [/^Disetujui\s*·\s*-([0-9.]+)\s+poin$/i, 'Approved · -$1 pts'],
        [/^Sanksi Disetujui\s*·\s*Pengurangan\s+([0-9.]+)\s+poin$/i, 'Penalty Approved · -$1 pts deduction'],
        [/^Tips:\s*geser gambar atau scroll mouse untuk zoom \(maks\.\s*([0-9.]+)\s*MB\)\.$/i, 'Tip: drag image or scroll to zoom (max $1 MB).'],
        [/^Tips:\s*scroll mouse juga bisa untuk zoom \(maks\.\s*([0-9.]+)\s*MB\)\.$/i, 'Tip: you can also use mouse scroll to zoom (max $1 MB).'],
        [/^Foto saat ini\s*\((\d+)\)$/i, 'Current photos ($1)'],
        [/^\/\s*(\d+)\s+karakter$/i, '/ $1 chars'],
        [/^dari\s+(\d+)\s+proyek terdaftar$/i, 'of $1 registered projects'],
        [/^(\d+)\s+sudah punya proyek$/i, '$1 already have a project'],
        [/^(\d+)\s+dipublikasikan$/i, '$1 published'],
        [/^(\d+)\s+masih tersedia$/i, '$1 still available'],
        [/^Halo,\s*(.+?)!$/i, 'Hello, $1!'],
        [/^Selamat datang kembali di panel admin TIF Hub\.$/i, 'Welcome back to the TIF Hub admin panel.'],
        [/^Selamat datang kembali di TIF Hub\. Yuk, jelajahi karya terbaru teman-temanmu!$/i, 'Welcome back to TIF Hub. Explore your peers\' latest projects!'],
        [/^Kategori:\s*(.+)$/i, 'Category: $1'],
        [/^Kata kunci:\s*(.+)$/i, 'Keyword: $1'],
        [/^Status:\s*(.+)$/i, 'Status: $1'],
        [/^Baru saja$/i, 'Just now'],
        [/^(\d+)\s+detik yang lalu$/i, '$1s ago'],
        [/^(\d+)\s+menit yang lalu$/i, '$1m ago'],
        [/^(\d+)\s+jam yang lalu$/i, '$1h ago'],
        [/^(\d+)\s+hari yang lalu$/i, '$1d ago'],
        [/^Notifikasi,\s*(\d+)\s+belum dibaca$/i, 'Notifications, $1 unread'],
        [/^Proyek "(.+?)" dengan nomor tiket (.+?) berhasil diklaim\.$/i, 'Project "$1" with ticket $2 has been claimed.'],
        [/^Sesi Project War(.*?) sedang berlangsung!(.*)$/i, 'Project War session$1 is now live!$2'],
        [/^Project War(.*?) dijadwalkan mulai (.+?)\. Siapkan wishlist proyek incaranmu!$/i, 'Project War$1 is scheduled to start $2. Prepare your project wishlist!'],
        [/^Proyek baru "(.+?)" sudah dipublikasikan ke katalog\. Cek detailnya dan simpan ke wishlist-mu!$/i, 'New project "$1" has been published to the catalog. Check its details and save to your wishlist!'],
        [/^Proyek "(.+?)" di wishlist-mu baru saja diklaim mahasiswa\/kelompok lain\. Cek wishlist untuk memilih proyek cadangan!$/i, 'Project "$1" in your wishlist was just claimed by another student/team. Check your wishlist to pick a backup!'],
        [/^Sesi Project War saat ini telah ditutup oleh Admin\..*$/i, 'The current Project War session has been closed by Admin. Watch the Home page for upcoming schedules.'],
        [/^Dokumen Pakta Integritas terbaru telah dipublikasikan oleh Admin\..*$/i, 'A new Integrity Pact document has been published by Admin. Check details on your Profile page.']
    ];

    function translateText(raw) {
        if (!raw || typeof raw !== 'string') return raw;
        var lead = (raw.match(/^\s*/) || [''])[0];
        var trail = (raw.match(/\s*$/) || [''])[0];
        var core = raw.trim().replace(/\s+/g, ' ');
        if (!core) return raw;

        if (Object.prototype.hasOwnProperty.call(DICT, core)) {
            return lead + DICT[core] + trail;
        }
        for (var i = 0; i < PATTERNS.length; i++) {
            if (PATTERNS[i][0].test(core)) {
                return lead + core.replace(PATTERNS[i][0], PATTERNS[i][1]) + trail;
            }
        }
        return raw;
    }

    function shouldSkip(el) {
        if (!el || el.nodeType !== 1) return false;
        if (SKIP_TAGS[el.tagName]) return true;
        return !!(el.closest && el.closest(SKIP_SELECTOR));
    }

    function applyToSubtree(root, lang) {
        if (!root) return;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var node;
        while ((node = walker.nextNode())) {
            var parent = node.parentElement;
            if (!parent || shouldSkip(parent)) continue;
            var currentVal = node.nodeValue || '';
            if (!origText.has(node)) {
                // Jangan sentuh atau simpan teks angka murni (counter animasi, jam, timer)
                if (!/[A-Za-z]/.test(currentVal)) continue;
                var translated = translateText(currentVal);
                if (translated === currentVal) continue;
                origText.set(node, currentVal);
                if (lang === 'en') node.nodeValue = translated;
                continue;
            }
            var original = origText.get(node);
            var target = lang === 'en' ? translateText(original) : original;
            if (node.nodeValue !== target) {
                node.nodeValue = target;
            }
        }

        var els = root.nodeType === 1 ? [root] : [];
        if (root.querySelectorAll) {
            var all = root.querySelectorAll('*');
            for (var i = 0; i < all.length; i++) els.push(all[i]);
        }
        for (var j = 0; j < els.length; j++) {
            var el = els[j];
            if (shouldSkip(el)) continue;
            var map = origAttr.get(el);
            for (var k = 0; k < ATTRS.length; k++) {
                var a = ATTRS[k];
                if (!el.hasAttribute(a)) continue;
                // Jangan timpa placeholder input hero-search yang dianimasikan oleh animations.js
                if (a === 'placeholder' && el.matches && el.matches('.hero-search input')) continue;
                if (!map || !Object.prototype.hasOwnProperty.call(map, a)) {
                    var curAttr = el.getAttribute(a) || '';
                    if (!/[A-Za-z]/.test(curAttr)) continue;
                    var trAttr = translateText(curAttr);
                    if (trAttr === curAttr) continue;
                    if (!map) {
                        map = {};
                        origAttr.set(el, map);
                    }
                    map[a] = curAttr;
                    if (lang === 'en') el.setAttribute(a, trAttr);
                    continue;
                }
                var origVal = map[a];
                var nextVal = lang === 'en' ? translateText(origVal) : origVal;
                if (el.getAttribute(a) !== nextVal) {
                    el.setAttribute(a, nextVal);
                }
            }
        }
    }

    function readCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }

    function getLang() {
        var stored = '';
        try { stored = localStorage.getItem(STORAGE_KEY) || ''; } catch (e) {}
        if (!stored) stored = readCookie(COOKIE_KEY);
        return stored === 'en' ? 'en' : 'id';
    }

    function persistLang(lang) {
        try { localStorage.setItem(STORAGE_KEY, lang); } catch (e) {}
        var sec = (window.location && window.location.protocol === 'https:') ? '; Secure' : '';
        document.cookie = COOKIE_KEY + '=' + encodeURIComponent(lang) + '; path=/; max-age=31536000; SameSite=Lax' + sec;
    }

    function syncButtons(lang) {
        document.querySelectorAll('[data-lang-set]').forEach(function (btn) {
            var active = btn.getAttribute('data-lang-set') === lang;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
            if (btn.getAttribute('role') === 'menuitemradio') {
                btn.setAttribute('aria-checked', String(active));
            }
        });
        document.querySelectorAll('[data-lang-current]').forEach(function (el) {
            el.textContent = lang === 'en' ? 'EN' : 'ID';
        });
        document.querySelectorAll('[data-lang-toggle]').forEach(function (btn) {
            btn.textContent = lang === 'en' ? 'EN' : 'ID';
            btn.setAttribute('title', lang === 'en' ? 'English — klik untuk ubah ke Bahasa Indonesia' : 'Bahasa Indonesia — click to switch to English');
        });
    }

    function preserveSplitHeadings(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('.hero h1, .page-head h1').forEach(function (el) {
            if (!el.hasAttribute('data-i18n-orig') && !el.hasAttribute('data-split-orig')) {
                el.setAttribute('data-i18n-orig', el.innerHTML);
            }
        });
    }

    function unwrapSplitHeadings(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('[data-split-orig]').forEach(function (el) {
            var origHtml = el.getAttribute('data-i18n-orig') || el.getAttribute('data-split-orig');
            if (origHtml !== null) {
                el.innerHTML = origHtml;
                el.removeAttribute('data-split-orig');
            }
        });
    }

    function closeAllLangMenus() {
        document.querySelectorAll('[data-lang-dd]').forEach(function (dd) {
            dd.classList.remove('open');
            var trg = dd.querySelector('[data-lang-dd-btn]');
            var pop = dd.querySelector('[data-lang-dd-pop]');
            if (trg) trg.setAttribute('aria-expanded', 'false');
            if (pop) pop.hidden = true;
        });
    }

    function applyLang(lang, root, isSwitch) {
        isApplying = true;
        try {
            document.documentElement.lang = lang;
            if (!root || root === document.body) {
                preserveSplitHeadings(document.body);
                if (isSwitch) unwrapSplitHeadings(document.body);
                var parts = origTitle.split(' - ');
                document.title = lang === 'en'
                    ? parts.map(function (p) { return translateText(p); }).join(' - ')
                    : origTitle;
            }
            applyToSubtree(root || document.body, lang);
            syncButtons(lang);
        } finally {
            isApplying = false;
        }
    }

    function setLang(lang) {
        var normalized = lang === 'en' ? 'en' : 'id';
        persistLang(normalized);
        closeAllLangMenus();
        applyLang(normalized, document.body, true);
        try {
            window.dispatchEvent(new CustomEvent('tif:langchange', { detail: { lang: normalized } }));
        } catch (e) {}
    }

    function init() {
        var current = getLang();
        persistLang(current);

        document.addEventListener('click', function (e) {
            var ddBtn = e.target.closest ? e.target.closest('[data-lang-dd-btn]') : null;
            if (ddBtn) {
                e.preventDefault();
                e.stopPropagation();
                var dd = ddBtn.closest('[data-lang-dd]');
                var pop = dd ? dd.querySelector('[data-lang-dd-pop]') : null;
                var willOpen = pop ? pop.hidden : false;
                closeAllLangMenus();
                if (dd && pop && willOpen) {
                    dd.classList.add('open');
                    pop.hidden = false;
                    ddBtn.setAttribute('aria-expanded', 'true');
                }
                return;
            }
            var setBtn = e.target.closest ? e.target.closest('[data-lang-set]') : null;
            if (setBtn) {
                e.preventDefault();
                setLang(setBtn.getAttribute('data-lang-set'));
                return;
            }
            var toggleBtn = e.target.closest ? e.target.closest('[data-lang-toggle]') : null;
            if (toggleBtn) {
                e.preventDefault();
                setLang(getLang() === 'en' ? 'id' : 'en');
                return;
            }
            if (!e.target.closest || !e.target.closest('[data-lang-dd]')) {
                closeAllLangMenus();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllLangMenus();
        });

        applyLang(current, document.body, false);
        if (current === 'en') {
            try {
                window.dispatchEvent(new CustomEvent('tif:langchange', { detail: { lang: current } }));
            } catch (e) {}
        }

        if ('MutationObserver' in window) {
            var pending = false;
            var mo = new MutationObserver(function () {
                if (isApplying || getLang() !== 'en' || pending) return;
                pending = true;
                requestAnimationFrame(function () {
                    pending = false;
                    if (getLang() === 'en') applyLang('en', document.body);
                });
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    }

    window.TifI18n = {
        getLang: getLang,
        setLang: setLang,
        toggle: function () { setLang(getLang() === 'en' ? 'id' : 'en'); },
        translateString: function (str) { return getLang() === 'en' ? translateText(str) : str; }
    };

    if (document.body) {
        init();
    } else {
        document.addEventListener('DOMContentLoaded', init);
    }
})();
