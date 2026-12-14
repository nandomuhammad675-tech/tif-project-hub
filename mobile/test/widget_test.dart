import 'dart:ui' as ui;

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:mobile/controllers/auth_controller.dart';
import 'package:mobile/controllers/notification_controller.dart';
import 'package:mobile/controllers/project_controller.dart';
import 'package:mobile/main.dart';
import 'package:mobile/models/notification.dart';
import 'package:mobile/models/project.dart';
import 'package:mobile/services/api.dart';
import 'package:mobile/services/app_locale.dart';
import 'package:mobile/services/app_update_service.dart';
import 'package:mobile/theme/app_theme.dart';
import 'package:mobile/views/actions.dart';
import 'package:mobile/views/claimed_project_detail_page.dart';
import 'package:mobile/views/detail_page.dart';
import 'package:mobile/views/edit_profile_page.dart';
import 'package:mobile/views/home_page.dart';
import 'package:mobile/views/notifications_page.dart';
import 'package:mobile/views/phone_frame.dart';
import 'package:mobile/views/profile_page.dart';
import 'package:mobile/views/projects_page.dart';
import 'package:mobile/views/widgets.dart';
import 'package:mobile/views/wishlist_page.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues(<String, Object>{});
    AppLocale.instance.resetForTest();
  });

  test('Project.fromJson memetakan data katalog dan teknologi', () {
    final project = Project.fromJson({
      'id': 12,
      'title': 'Sistem Perpustakaan Digital',
      'slug': 'sistem-perpustakaan-digital',
      'short_desc': 'Manajemen peminjaman buku kampus.',
      'description': 'Deskripsi lengkap proyek.',
      'thumbnail_url': '/uploads/projects/cover.jpg',
      'category_id': 1,
      'category_name': 'Website',
      'semester_name': 'Semester 3',
      'technologies': ['PHP', 'MySQL', 'Flutter'],
      'view_count': 42,
      'member_count': 0,
      'is_taken': false,
      'can_claim': true,
      'semester_matches': true,
      'is_wishlisted': true,
    });

    expect(project.id, 12);
    expect(project.title, 'Sistem Perpustakaan Digital');
    expect(project.technologies, ['PHP', 'MySQL', 'Flutter']);
    expect(project.canClaim, isTrue);
    expect(project.isWishlisted, isTrue);
  });

  test('ApiService.normalizeBaseUrl dan resolveMediaUrl menangani URL dev/prod', () {
    expect(
      ApiService.normalizeBaseUrl('192.168.1.10:8001'),
      'http://192.168.1.10:8001/api.php',
    );
    expect(
      ApiService.normalizeBaseUrl('https://tifhub.polije.ac.id/api.php/'),
      'https://tifhub.polije.ac.id/api.php',
    );

    final api = ApiService();
    final projectMedia = Uri.parse(
      api.resolveMediaUrl('/uploads/projects/foto%201.jpg'),
    );
    expect(projectMedia.path, endsWith('/api.php/media'));
    expect(projectMedia.queryParameters['bucket'], 'projects');
    expect(projectMedia.queryParameters['file'], 'foto 1.jpg');

    final avatarMedia = Uri.parse(
      api.resolveMediaUrl('/uploads/avatars/ue2c58f61ae639810f7a370fe.jpg'),
    );
    expect(avatarMedia.path, endsWith('/api.php/media'));
    expect(avatarMedia.queryParameters['bucket'], 'avatars');
    expect(avatarMedia.queryParameters['file'], 'ue2c58f61ae639810f7a370fe.jpg');

    // Mode rilis wajib HTTPS untuk host remote, tetap izinkan loopback dev.
    expect(
      ApiService.normalizeBaseUrl(
        'http://tifhub.polije.ac.id',
        enforceHttpsForRemote: true,
      ),
      isNull,
    );
    expect(
      ApiService.normalizeBaseUrl(
        'https://tifhub.polije.ac.id',
        enforceHttpsForRemote: true,
      ),
      'https://tifhub.polije.ac.id/api.php',
    );
    expect(
      ApiService.normalizeBaseUrl(
        'http://127.0.0.1:8001',
        enforceHttpsForRemote: true,
      ),
      'http://127.0.0.1:8001/api.php',
    );
  });

  testWidgets('TifHubApp menampilkan login native tanpa overflow di layar HP 360px', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const TifHubApp(autoRestore: false));
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.text('TIF Hub'), findsOneWidget);
    expect(find.byKey(const ValueKey('login_brand_logo')), findsOneWidget);
    expect(find.byKey(const ValueKey('login_jti_logo')), findsOneWidget);
    expect(find.text('Masuk ke TIF Hub'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
    expect(find.text('Ketik di sini'), findsNWidgets(2));
    expect(find.byIcon(Icons.dns_rounded), findsNothing);
    expect(find.textContaining('Server:'), findsNothing);
    expect(
      AppTheme.light().textTheme.bodyMedium?.fontFamily,
      AppTheme.fontFamily,
    );
    expect(tester.takeException(), isNull);

    await tester.enterText(find.byType(TextFormField).first, 'E41252273');
    await tester.pump(const Duration(milliseconds: 200));
    expect(find.text('Masuk dengan NIM'), findsOneWidget);
    expect(find.text('Mode NIM'), findsNothing);

    await tester.enterText(
      find.byType(TextFormField).first,
      'e41252273@student.polije.ac.id',
    );
    await tester.pump(const Duration(milliseconds: 200));
    expect(find.text('Masuk dengan Email'), findsOneWidget);
    expect(find.text('Mode Email'), findsNothing);

    // Uji pemberitahuan error otomatis hilang setelah 4 detik.
    await tester.enterText(find.byType(TextFormField).first, '');
    await tester.pump(const Duration(milliseconds: 100));
    await tester.ensureVisible(find.byKey(const ValueKey('login_submit_button')));
    await tester.tap(find.byKey(const ValueKey('login_submit_button')));
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.byKey(const ValueKey('login_error_banner')), findsOneWidget);
    expect(find.text('Email atau NIM wajib diisi.'), findsOneWidget);

    await tester.pump(const Duration(milliseconds: 5200));
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.byKey(const ValueKey('login_error_banner')), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('DigitalTicketPass dan ProjectListTileCard tampil ringkas tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final project = Project.fromJson({
      'id': 7,
      'title': 'Aplikasi Monitoring Sensor Laboratorium IoT',
      'slug': 'aplikasi-monitoring-iot',
      'short_desc': 'Pantau sensor lab secara real-time.',
      'description': 'Deskripsi lengkap.',
      'category_name': 'IoT',
      'semester_name': 'Semester 4',
      'technologies': ['Flutter', 'MQTT', 'ESP32'],
      'view_count': 25,
      'member_count': 0,
      'is_taken': false,
      'is_claimable': true,
      'can_claim': true,
      'is_wishlisted': false,
    });

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              const DigitalTicketPass(
                ticketCode: 'TIF-2026-0042',
                projectTitle: 'Aplikasi Monitoring Sensor Laboratorium IoT',
              ),
              const SizedBox(height: 14),
              ProjectListTileCard(
                project: project,
                thumbnailUrl: '',
                showWishlist: true,
                onTap: () {},
                onToggleWishlist: () {},
              ),
            ],
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 200));

    expect(find.text('TIF-2026-0042'), findsOneWidget);
    expect(find.text('Aktif'), findsOneWidget);
    expect(find.text('Tersedia'), findsOneWidget);
    expect(find.text('IoT · Semester 4'), findsOneWidget);
    expect(find.text('Wishlist'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('ProjectsPage menampilkan header Katalog Proyek dan tombol Filter tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = ApiService();
    final auth = AuthController(api);
    final pc = ProjectController(api);
    final nc = NotificationController(_FakeNotificationApiService());
    final focusTrigger = ValueNotifier<int>(0);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: ProjectsPage(
            authController: auth,
            projectController: pc,
            searchFocusTrigger: focusTrigger,
            notificationController: nc,
            onNotificationsTap: () {},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.text('Katalog Project'), findsOneWidget);
    expect(find.text('Filter'), findsOneWidget);
    expect(find.byKey(const ValueKey('projects_notification_button')), findsOneWidget);
    expect(tester.takeException(), isNull);

    focusTrigger.dispose();
    auth.dispose();
    pc.dispose();
    nc.dispose();
  });

  testWidgets('DetailPage menampilkan judul di bar atas dan Tambah Wishlist di bawah status War', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final fakeApi = _FakeStudentApiService();
    final auth = AuthController(fakeApi);
    await tester.runAsync(() => auth.login('E41252273', 'secret123'));
    final pc = ProjectController(fakeApi);

    final project = Project.fromJson({
      'id': 55,
      'title': 'SENTRA SISTEM ENTITAS TANGGAP RESPON AKSI',
      'slug': 'sentra-sistem',
      'short_desc': 'Aplikasi pelaporan sosial.',
      'description': 'Deskripsi proyek lengkap.',
      'category_name': 'Mobile App',
      'semester_name': 'Semester 3',
      'technologies': ['PHP', 'MySQL'],
      'is_taken': false,
      'is_claimable': true,
      'war_active': false,
      'can_claim': false,
      'is_wishlisted': false,
    });

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: DetailPage(
          projectId: 55,
          authController: auth,
          projectController: pc,
          previewProject: project,
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.byKey(const ValueKey('detail_appbar_title')), findsOneWidget);
    final headerTitleWidget = tester.widget<Text>(
      find.byKey(const ValueKey('detail_appbar_title')),
    );
    expect(headerTitleWidget.maxLines, greaterThanOrEqualTo(3));
    expect(find.text('Mobile App · Semester 3'), findsNothing);
    expect(find.byKey(const ValueKey('detail_gallery_card')), findsOneWidget);
    expect(find.text('Project War belum dibuka'), findsOneWidget);
    expect(find.text('Tambah Wishlist'), findsOneWidget);

    // Pastikan galeri foto tidak berubah tinggi/bentuknya saat di-scroll & header tetap pinned.
    final headerTopBefore = tester
        .getRect(find.byKey(const ValueKey('detail_appbar_title')))
        .top;
    final galleryHeightBefore = tester
        .getRect(find.byKey(const ValueKey('detail_gallery_card')))
        .height;
    await tester.drag(find.byType(CustomScrollView), const Offset(0, -100));
    await tester.pump(const Duration(milliseconds: 250));
    final headerTopAfter = tester
        .getRect(find.byKey(const ValueKey('detail_appbar_title')))
        .top;
    final galleryHeightAfter = tester
        .getRect(find.byKey(const ValueKey('detail_gallery_card')))
        .height;
    expect(headerTopAfter, closeTo(headerTopBefore, 0.5));
    expect(galleryHeightAfter, closeTo(galleryHeightBefore, 0.5));

    final warRect = tester.getRect(
      find.byKey(const ValueKey('detail_war_status_banner')),
    );
    final wishRect = tester.getRect(
      find.byKey(const ValueKey('detail_wishlist_button')),
    );
    expect(wishRect.top, greaterThan(warRect.bottom));
    expect(tester.takeException(), isNull);

    auth.dispose();
    pc.dispose();
  });

  testWidgets('Header Wishlist dan Profil tampil seragam tanpa overflow di layar 360px', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = ApiService();
    final auth = AuthController(api);
    final pc = ProjectController(api);
    final nc = NotificationController(_FakeNotificationApiService());

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: WishlistPage(
            authController: auth,
            projectController: pc,
            onBrowseProjects: () {},
            notificationController: nc,
            onNotificationsTap: () {},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Wishlist'), findsOneWidget);
    expect(find.byKey(const ValueKey('wishlist_notification_button')), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: ProfilePage(
            authController: auth,
            projectController: pc,
            notificationController: nc,
            onNotificationsTap: () {},
            onBrowseProjects: () {},
            onWishlistTap: () {},
            onRefresh: () async {},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Profil'), findsOneWidget);
    expect(find.text('Aktif'), findsOneWidget);
    expect(find.byKey(const ValueKey('profile_notification_button')), findsOneWidget);
    expect(find.byKey(const ValueKey('profile_edit_account_button')), findsOneWidget);
    expect(find.text('Ganti Foto'), findsNothing);
    expect(find.text('Server API'), findsNothing);
    expect(tester.takeException(), isNull);

    auth.dispose();
    pc.dispose();
    nc.dispose();
  });

  testWidgets('EditProfilePage menampilkan tab Data Diri, Keamanan, Kelompok tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final fakeApi = _FakeStudentApiService();
    final auth = AuthController(fakeApi);
    await tester.runAsync(() => auth.login('E41252273', 'secret123'));
    final pc = ProjectController(fakeApi);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: EditProfilePage(
          authController: auth,
          projectController: pc,
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.text('Edit Akun'), findsOneWidget);
    expect(find.text('Data Diri'), findsOneWidget);
    expect(find.text('Keamanan'), findsOneWidget);
    expect(find.text('Kelompok'), findsOneWidget);
    expect(find.byKey(const ValueKey('edit_profile_change_photo')), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Keamanan'));
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Simpan Password Baru'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Kelompok'));
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Belum Ada Kelompok Project'), findsOneWidget);
    expect(tester.takeException(), isNull);

    auth.dispose();
    pc.dispose();
  });

  test('categoryVisualFor membedakan AI dan Lainnya dengan ikon & warna unik', () {
    final ai = categoryVisualFor('AI');
    final lainnya = categoryVisualFor('Lainnya');
    final game = categoryVisualFor('Game');

    expect(ai.icon, Icons.psychology_rounded);
    expect(lainnya.icon, Icons.widgets_rounded);
    expect(lainnya.icon, isNot(ai.icon));
    expect(game.accent, isNot(ai.accent));
  });

  testWidgets('HomePage menampilkan jam live estetik dan banner WAJIB DIBACA tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = _FakeStudentApiService();
    final auth = AuthController(api);
    await tester.runAsync(() => auth.login('E41252273', 'secret123'));
    final pc = ProjectController(api);
    final notifApi = _FakeNotificationApiService();
    final nc = NotificationController(notifApi);
    await tester.runAsync(() => nc.loadNotifications());

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: HomePage(
            authController: auth,
            projectController: pc,
            notificationController: nc,
            onNotificationsTap: () {},
            onSearchTap: () {},
            onSeeAllProjects: () {},
            onCategoryTap: (_) {},
            onProfileTap: () {},
            onRefresh: () async {},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 500));

    expect(find.text('LIVE'), findsNothing);
    expect(find.text('WIB'), findsOneWidget);
    expect(find.text('WAJIB DIBACA'), findsOneWidget);
    expect(find.byKey(const ValueKey('home_greeting_name')), findsOneWidget);
    expect(find.text('Semester 3'), findsOneWidget);
    expect(find.text('Project'), findsOneWidget);
    expect(find.text('Project Terbaru'), findsOneWidget);
    expect(find.byIcon(Icons.search_rounded), findsNothing);
    expect(find.byKey(const ValueKey('home_notification_button')), findsOneWidget);
    expect(find.byKey(const ValueKey('home_guide_button')), findsOneWidget);
    expect(find.byKey(const ValueKey('home_war_schedule_strip')), findsOneWidget);
    expect(
      find.text('30 November 2026 · 10:00 – 20:00 WIB'),
      findsOneWidget,
    );
    expect(find.text('30 Nov, 10:00'), findsNothing);
    expect(find.text('2'), findsOneWidget);
    expect(tester.takeException(), isNull);

    // Pastikan kartu Alur & Aturan berada tepat di bawah 3 kotak statistik (Project, Kategori, Semester).
    final statsRect = tester.getRect(find.byKey(const ValueKey('home_stats_row')));
    final guideRect = tester.getRect(find.byKey(const ValueKey('home_guide_banner')));
    expect(guideRect.top, greaterThanOrEqualTo(statsRect.bottom - 1.0));

    // Pastikan baris jam benar-benar di tengah kartu jam.
    final cardRect = tester.getRect(
      find.byKey(const ValueKey('home_centered_clock_card')),
    );
    final clockRowRect = tester.getRect(
      find.byKey(const ValueKey('home_centered_clock_row')),
    );
    expect((clockRowRect.center.dx - cardRect.center.dx).abs(), lessThan(2.0));

    // Pastikan header + jam tetap di atas (pinned) saat konten bawah di-scroll.
    final topBefore = cardRect.top;
    await tester.drag(find.byType(CustomScrollView), const Offset(0, -180));
    await tester.pump(const Duration(milliseconds: 250));
    final topAfter = tester
        .getRect(find.byKey(const ValueKey('home_centered_clock_card')))
        .top;
    expect(topAfter, closeTo(topBefore, 0.5));
    expect(tester.takeException(), isNull);

    // Pastikan timer markWishlistSeen & dispose berjalan bersih.
    await tester.runAsync(() => pc.markWishlistSeen());
    expect(pc.unseenWishlistCount, 0);
    auth.dispose();
    pc.dispose();
    nc.dispose();
  });

  test('Badge wishlist tetap 0 setelah dibaca meski aplikasi di-hot restart', () async {
    final fakeApi = _FakeWishlistApiService([
      {
        'id': 42,
        'title': 'Game Edukasi Matematika',
        'slug': 'game-edukasi-matematika',
        'description': 'Deskripsi singkat.',
        'is_wishlisted': true,
      },
    ]);

    // Sesi pertama: 1 item wishlist belum dibaca -> badge = 1.
    final pc1 = ProjectController(fakeApi);
    pc1.setWishlistOwner(7);
    await pc1.loadWishlist();
    expect(pc1.unseenWishlistCount, 1);

    // User membuka tab Wishlist -> badge langsung hilang (0) dan tersimpan permanen.
    await pc1.markWishlistSeen();
    expect(pc1.unseenWishlistCount, 0);
    pc1.dispose();

    // Simulasi Hot Restart: controller baru dimuat ulang untuk akun yang sama.
    final pc2 = ProjectController(fakeApi);
    pc2.setWishlistOwner(7);
    await pc2.loadWishlist();
    expect(pc2.unseenWishlistCount, 0);

    // Jika ada 1 wishlist baru ditambahkan, hanya yang baru saja yang memunculkan angka 1.
    fakeApi.items.add({
      'id': 99,
      'title': 'Smart Home IoT Controller',
      'slug': 'smart-home-iot',
      'description': 'Deskripsi singkat.',
      'is_wishlisted': true,
    });
    await pc2.loadWishlist();
    expect(pc2.unseenWishlistCount, 1);

    await pc2.markWishlistSeen();
    expect(pc2.unseenWishlistCount, 0);
    pc2.dispose();

    // Hot Restart kedua -> tetap 0.
    final pc3 = ProjectController(fakeApi);
    pc3.setWishlistOwner(7);
    await pc3.loadWishlist();
    expect(pc3.unseenWishlistCount, 0);
    pc3.dispose();
  });

  test('Kategori Lainnya disembunyikan dari daftar kategori mobile', () async {
    final fakeApi = _FakeCategoryApiService();
    final pc = ProjectController(fakeApi);
    await pc.loadHome();

    final names = pc.categories.map((c) => c.name).toList();
    expect(names, isNot(contains('Lainnya')));
    expect(names, containsAll(['AI', 'Desktop', 'Game', 'IoT', 'Mobile App', 'Sistem Informasi', 'Website']));
    expect(names.length, 7);
    pc.dispose();
  });

  testWidgets('NotificationsPage menampilkan notifikasi, tandai dibaca, dan tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final notifApi = _FakeNotificationApiService();
    final auth = AuthController(notifApi);
    final pc = ProjectController(notifApi);
    final nc = NotificationController(notifApi);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: NotificationsPage(
          authController: auth,
          projectController: pc,
          notificationController: nc,
          onNavigateTab: (_) {},
        ),
      ),
    );
    await tester.runAsync(() => nc.loadNotifications());
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.text('Notifikasi'), findsOneWidget);
    expect(find.text('Project War Sudah Dimulai!'), findsOneWidget);
    expect(find.text('Baru'), findsNWidgets(2));
    expect(find.text('Baca Semua'), findsOneWidget);
    expect(nc.unreadCount, 2);
    expect(tester.takeException(), isNull);

    // Tandai 1 dibaca -> unread turun jadi 1.
    await tester.runAsync(() => nc.markAsRead(101));
    await tester.pump(const Duration(milliseconds: 150));
    expect(nc.unreadCount, 1);

    // Tandai semua dibaca -> unread jadi 0 & label berubah "Semua dibaca".
    await tester.runAsync(() => nc.markAllAsRead());
    await tester.pump(const Duration(milliseconds: 150));
    expect(nc.unreadCount, 0);
    expect(find.text('Semua dibaca'), findsOneWidget);
    expect(notificationVisualFor('war_started').icon, Icons.bolt_rounded);

    auth.dispose();
    pc.dispose();
    nc.dispose();
  });

  testWidgets('showAppToast tampil mengambang di bagian atas layar tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    late BuildContext capturedCtx;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Builder(
            builder: (ctx) {
              capturedCtx = ctx;
              return const Center(child: Text('Konten'));
            },
          ),
        ),
      ),
    );

    showAppToast(
      capturedCtx,
      'Foto profil berhasil diperbarui.',
      type: AppToastType.success,
      duration: const Duration(milliseconds: 800),
    );
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.byKey(const ValueKey('toast_brand_icon')), findsOneWidget);
    expect(find.text('TIF Hub'), findsOneWidget);
    expect(find.text('Berhasil'), findsOneWidget);
    expect(find.text('Foto profil berhasil diperbarui.'), findsOneWidget);
    final toastRect = tester.getRect(
      find.byKey(const ValueKey('app_top_floating_toast')),
    );
    expect(toastRect.top, lessThan(80));
    expect(tester.takeException(), isNull);

    // Pastikan auto-dismiss berjalan bersih tanpa timer tersisa.
    await tester.pump(const Duration(milliseconds: 900));
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Foto profil berhasil diperbarui.'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('AvatarCropDialog mendukung atur posisi, zoom, reset, dan ekspor foto di 360px', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final sampleBytes = await tester.runAsync<Uint8List?>(() async {
      final recorder = ui.PictureRecorder();
      final canvas = Canvas(recorder);
      canvas.drawRect(
        const Rect.fromLTWH(0, 0, 80, 50),
        Paint()..color = const Color(0xFF037992),
      );
      final pic = recorder.endRecording();
      final img = await pic.toImage(80, 50);
      final bd = await img.toByteData(format: ui.ImageByteFormat.png);
      img.dispose();
      pic.dispose();
      return bd?.buffer.asUint8List();
    });
    expect(sampleBytes, isNotNull);

    Uint8List? result;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Builder(
            builder: (ctx) => Center(
              child: ElevatedButton(
                onPressed: () async {
                  result = await showAvatarCropDialog(
                    ctx,
                    imageBytes: sampleBytes!,
                  );
                },
                child: const Text('Buka Crop'),
              ),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Buka Crop'));
    await tester.pump();
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 80)));
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.text('Atur Foto Profil'), findsOneWidget);
    expect(find.byKey(const ValueKey('avatar_crop_stage')), findsOneWidget);
    expect(find.text('Zoom 1.0×'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('avatar_crop_zoom_in')));
    await tester.pump();
    expect(find.text('Zoom 1.2×'), findsOneWidget);

    await tester.drag(
      find.byKey(const ValueKey('avatar_crop_stage')),
      const Offset(24, -18),
    );
    await tester.pump();

    await tester.tap(find.byKey(const ValueKey('avatar_crop_reset')));
    await tester.pump();
    expect(find.text('Zoom 1.0×'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('avatar_crop_apply')));
    await tester.pump();
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 120)));
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.text('Perbarui Foto Profil?'), findsOneWidget);
    expect(find.byKey(const ValueKey('avatar_crop_confirm_save')), findsOneWidget);
    expect(find.byKey(const ValueKey('avatar_crop_back')), findsOneWidget);

    // Kembali atur ulang, lalu terapkan dan simpan
    await tester.tap(find.byKey(const ValueKey('avatar_crop_back')));
    await tester.pump();
    expect(find.text('Atur Foto Profil'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('avatar_crop_apply')));
    await tester.pump();
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 120)));
    await tester.pump(const Duration(milliseconds: 250));

    await tester.tap(find.byKey(const ValueKey('avatar_crop_confirm_save')));
    await tester.pump(const Duration(milliseconds: 250));

    expect(result, isNotNull);
    expect(result!.length, greaterThan(100));
    expect(tester.takeException(), isNull);
  });

  testWidgets('TifHubApp menampilkan splash screen halus lalu berpindah ke Login di 360px', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      const TifHubApp(
        autoRestore: true,
        splashDuration: Duration(milliseconds: 650),
      ),
    );
    await tester.pump(const Duration(milliseconds: 220));

    expect(find.byKey(const ValueKey('splash')), findsOneWidget);
    expect(find.byKey(const ValueKey('splash_brand_icon')), findsOneWidget);
    expect(find.text('PORTAL PROJECT MAHASISWA'), findsOneWidget);
    expect(find.text('Politeknik Negeri Jember'), findsOneWidget);
    // Pastikan splash mengisi lebar layar penuh dan kontennya benar-benar di tengah.
    final splashRect = tester.getRect(find.byKey(const ValueKey('splash')));
    expect(splashRect.width, closeTo(360.0, 0.5));
    final titleRect = tester.getRect(find.text('TIF Hub'));
    expect(titleRect.center.dx, closeTo(180.0, 2.0));
    expect(tester.takeException(), isNull);

    // Setelah durasi splash & restore sesi selesai, otomatis masuk ke halaman Login.
    await tester.pump(const Duration(milliseconds: 500));
    await tester.pump(const Duration(milliseconds: 500));

    expect(find.byKey(const ValueKey('splash')), findsNothing);
    expect(find.text('Masuk ke TIF Hub'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  test('loadDetail otomatis menyinkronkan viewCount terbaru ke Katalog, Beranda, dan Wishlist', () async {
    final fakeApi = _FakeViewSyncApiService();
    final pc = ProjectController(fakeApi);

    await pc.loadHome();
    await pc.loadProjects(refresh: true);
    await pc.loadWishlist();

    expect(pc.projects.first.viewCount, 25);
    expect(pc.homeProjects.first.viewCount, 25);
    expect(pc.wishlistProjects.first.viewCount, 25);

    await pc.loadDetail(55);

    expect(pc.selectedProject?.viewCount, 26);
    expect(pc.projects.first.viewCount, 26);
    expect(pc.homeProjects.first.viewCount, 26);
    expect(pc.wishlistProjects.first.viewCount, 26);
    pc.dispose();
  });

  testWidgets('Pengaturan Bahasa di Profil mengganti UI Indonesia <-> English secara instan', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = ApiService();
    final auth = AuthController(api);
    final pc = ProjectController(api);
    final nc = NotificationController(_FakeNotificationApiService());

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: ProfilePage(
            authController: auth,
            projectController: pc,
            notificationController: nc,
            onNotificationsTap: () {},
            onBrowseProjects: () {},
            onWishlistTap: () {},
            onRefresh: () async {},
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.text('Profil'), findsOneWidget);
    expect(find.text('PENGATURAN'), findsOneWidget);

    await tester.drag(find.byType(CustomScrollView), const Offset(0, -340));
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.byKey(const ValueKey('profile_language_setting')), findsOneWidget);
    expect(find.text('Bahasa'), findsOneWidget);
    expect(find.text('Indonesia'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('profile_language_setting')));
    await tester.pumpAndSettle();

    expect(find.text('Pilih Bahasa'), findsOneWidget);
    expect(find.byKey(const ValueKey('lang_option_id')), findsOneWidget);
    expect(find.byKey(const ValueKey('lang_option_en')), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('lang_option_en')));
    await tester.pump(const Duration(milliseconds: 300));
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 40)));
    await tester.pump(const Duration(milliseconds: 250));

    expect(AppLocale.instance.isEn, isTrue);
    expect(find.text('Profile'), findsOneWidget);
    expect(find.text('SETTINGS'), findsOneWidget);
    expect(find.text('Language'), findsOneWidget);
    expect(find.text('English'), findsOneWidget);
    expect(find.text('Sign Out'), findsOneWidget);

    // Tunggu auto-dismiss toast selesai (4,8 detik) agar tidak ada timer tersisa.
    await tester.pump(const Duration(milliseconds: 5100));
    await tester.pump(const Duration(milliseconds: 300));
    expect(tester.takeException(), isNull);

    auth.dispose();
    pc.dispose();
    nc.dispose();
  });

  testWidgets('Pop-up dialog dan TifHubLoader menampilkan logo resmi TIF Hub tanpa overflow', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    late BuildContext capturedCtx;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Builder(
            builder: (ctx) {
              capturedCtx = ctx;
              return const Center(
                child: TifHubLoader(size: 52, label: 'Memuat...'),
              );
            },
          ),
        ),
      ),
    );
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.byKey(const ValueKey('tif_hub_loader')), findsOneWidget);
    expect(find.text('Memuat...'), findsOneWidget);
    expect(tester.takeException(), isNull);

    showAppConfirmDialog(
      capturedCtx,
      icon: Icons.logout_rounded,
      title: 'Keluar dari TIF Hub?',
      message: 'Sesi login kamu di perangkat ini akan diakhiri.',
      confirmLabel: 'Keluar',
      isDanger: true,
    );
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.byKey(const ValueKey('dialog_brand_icon')), findsOneWidget);
    // Pastikan di lencana pop-up dialog hanya ada logo TIF Hub tanpa ikon tambahan.
    expect(
      find.descendant(
        of: find.byType(AppDialogBrandBadge),
        matching: find.byType(Icon),
      ),
      findsNothing,
    );
    expect(find.text('Keluar dari TIF Hub?'), findsOneWidget);
    // Pastikan teks tombol Batal tampil rapi 1 baris (tidak patah ke 2 baris).
    final batalSize = tester.getSize(find.text('Batal'));
    expect(batalSize.height, lessThan(28));
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Batal'));
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Keluar dari TIF Hub?'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  test('parseSafeExternalUrl hanya mengizinkan skema http/https yang valid', () {
    expect(
      parseSafeExternalUrl('https://github.com/polije-tif/smart-home'),
      Uri.parse('https://github.com/polije-tif/smart-home'),
    );
    expect(
      parseSafeExternalUrl('http://demo.tifhub.polije.ac.id/app'),
      Uri.parse('http://demo.tifhub.polije.ac.id/app'),
    );
    expect(
      parseSafeExternalUrl('github.com/polije-tif/smart-home'),
      Uri.parse('https://github.com/polije-tif/smart-home'),
    );
    expect(parseSafeExternalUrl('javascript:alert(1)'), isNull);
    expect(parseSafeExternalUrl('file:///etc/passwd'), isNull);
    expect(parseSafeExternalUrl('   '), isNull);
  });

  testWidgets(
    'DetailPage menampilkan Mata Kuliah & Tahun Ajaran utuh serta tautan GitHub dan Demo/Hosted URL',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(360, 780);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      final api = _FakeDetailLinksApiService();
      final auth = AuthController(api);
      final pc = ProjectController(api);
      await auth.login('e41252273@student.polije.ac.id', 'secret');

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          home: DetailPage(
            projectId: 88,
            authController: auth,
            projectController: pc,
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 350));

      // Metadata Mata Kuliah & Tahun Ajaran tampil penuh tanpa terpotong.
      expect(find.text('Internet of Things'), findsOneWidget);
      expect(find.text('2023/2024'), findsOneWidget);
      expect(find.text('158 kali'), findsOneWidget);

      // Scroll ke bagian Tautan.
      await tester.drag(find.byType(CustomScrollView), const Offset(0, -420));
      await tester.pump(const Duration(milliseconds: 250));

      expect(find.byKey(const ValueKey('detail_link_github')), findsOneWidget);
      expect(find.byKey(const ValueKey('detail_link_demo')), findsOneWidget);
      expect(find.text('GitHub'), findsOneWidget);
      expect(find.text('Demo/Hosted URL'), findsOneWidget);
      expect(find.text('Salin GitHub'), findsNothing);
      expect(find.text('Salin Demo'), findsNothing);
      expect(find.text('github.com/polije-tif/smart-home-iot'), findsOneWidget);
      expect(find.text('demo.tifhub.polije.ac.id'), findsOneWidget);
      expect(tester.takeException(), isNull);

      auth.dispose();
      pc.dispose();
    },
  );

  test('AppUpdateInfo & AppUpdateService mendeteksi update opsional, wajib, dan dismiss', () async {
    final api = ApiService();
    await api.setBaseUrl('https://tifhub.polije.ac.id/api.php');

    final upToDate = AppUpdateInfo.fromJson({
      'app': {
        'latest_version': '1.0.0',
        'latest_build': 1,
        'min_supported_build': 1,
        'force_update': false,
        'download_url': '/downloads/tif-hub-v1.0.0.apk',
        'release_notes': '',
      },
    }, api: api);
    expect(upToDate.hasUpdate, isFalse);
    expect(await AppUpdateService.shouldAutoPrompt(upToDate), isFalse);

    final optionalUpdate = AppUpdateInfo.fromJson({
      'app': {
        'latest_version': '1.1.0',
        'latest_build': 2,
        'min_supported_build': 1,
        'force_update': false,
        'download_url': '/downloads/tif-hub-v1.1.0.apk',
        'release_notes': 'Perbaikan performa dan fitur baru.',
      },
    }, api: api);
    expect(optionalUpdate.hasUpdate, isTrue);
    expect(optionalUpdate.isForced, isFalse);
    expect(
      optionalUpdate.downloadUrl,
      'https://tifhub.polije.ac.id/downloads/tif-hub-v1.1.0.apk',
    );
    expect(await AppUpdateService.shouldAutoPrompt(optionalUpdate), isTrue);

    await AppUpdateService.dismissBuild(2);
    expect(await AppUpdateService.shouldAutoPrompt(optionalUpdate), isFalse);

    final forcedUpdate = AppUpdateInfo.fromJson({
      'app': {
        'latest_version': '1.2.0',
        'latest_build': 2,
        'min_supported_build': 2,
        'force_update': true,
        'download_url': 'https://tifhub.polije.ac.id/downloads/tif-hub-v1.2.0.apk',
        'release_notes': 'Pembaruan keamanan wajib.',
      },
    });
    expect(forcedUpdate.isForced, isTrue);
    // Update wajib tetap memunculkan dialog meski sebelumnya pernah ditutup.
    expect(await AppUpdateService.shouldAutoPrompt(forcedUpdate), isTrue);
  });

  testWidgets('Pop-up Update Aplikasi dan menu Cek Update di Profil tampil rapi di 360px', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    late BuildContext capturedCtx;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Builder(
            builder: (ctx) {
              capturedCtx = ctx;
              return const SizedBox.expand();
            },
          ),
        ),
      ),
    );

    const info = AppUpdateInfo(
      latestVersion: '1.1.0',
      latestBuild: 2,
      minSupportedBuild: 1,
      forceUpdate: false,
      downloadUrl: 'https://tifhub.polije.ac.id/downloads/tif-hub-v1.1.0.apk',
      releaseNotes: 'Peningkatan kecepatan dan tampilan baru.',
    );
    showAppUpdateDialog(capturedCtx, info);
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.byKey(const ValueKey('dialog_brand_icon')), findsOneWidget);
    expect(
      find.descendant(
        of: find.byType(AppDialogBrandBadge),
        matching: find.byType(Icon),
      ),
      findsNothing,
    );
    expect(find.text('Update Aplikasi Tersedia'), findsOneWidget);
    expect(find.byKey(const ValueKey('update_version_pill')), findsOneWidget);
    expect(find.text('v1.0.0  →  v1.1.0'), findsOneWidget);
    expect(find.byKey(const ValueKey('update_download_button')), findsOneWidget);
    expect(find.byKey(const ValueKey('update_later_button')), findsOneWidget);
    expect(tester.getSize(find.text('Nanti')).height, lessThan(28));
    expect(tester.takeException(), isNull);

    await tester.tap(find.byKey(const ValueKey('update_later_button')));
    await tester.pumpAndSettle();
    expect(find.text('Update Aplikasi Tersedia'), findsNothing);
    expect(await AppUpdateService.shouldAutoPrompt(info), isFalse);
  });

  testWidgets(
    'Countdown War tampil tanpa detik dan tidak ada banner paksaan ganti password NIM',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(360, 780);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      final api = _FakeActiveWarPasswordApiService();
      final auth = AuthController(api);
      await tester.runAsync(() => auth.login('E41252273', 'E41252273'));
      final pc = ProjectController(api);

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: HomePage(
              authController: auth,
              projectController: pc,
              onSearchTap: () {},
              onSeeAllProjects: () {},
              onCategoryTap: (_) {},
              onProfileTap: () {},
              onRefresh: () async {},
            ),
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 350));

      // Countdown hanya menampilkan 3 unit simetris (HARI, JAM, MENIT) tanpa detik.
      expect(find.byKey(const ValueKey('home_war_countdown')), findsOneWidget);
      final countdownTexts = tester
          .widgetList<Text>(
            find.descendant(
              of: find.byKey(const ValueKey('home_war_countdown')),
              matching: find.byType(Text),
            ),
          )
          .map((t) => t.data ?? '')
          .toList();
      // 1 label ("Berakhir dalam") + 3 angka + 3 satuan (HARI, JAM, MENIT) = 7 Text.
      expect(countdownTexts.length, 7);
      expect(countdownTexts, containsAll(<String>['HARI', 'JAM', 'MENIT']));
      expect(
        countdownTexts.any((s) => s.toUpperCase().contains('DETIK') || s.toUpperCase().contains('SEC')),
        isFalse,
      );
      expect(countdownTexts.any((s) => RegExp(r'^\d{2}d$').hasMatch(s)), isFalse);

      // Tidak menampilkan banner paksaan ganti password awal NIM walau must_change_password true.
      expect(find.byKey(const ValueKey('home_password_alert')), findsNothing);
      expect(tester.takeException(), isNull);

      auth.dispose();
      pc.dispose();
    },
  );

  testWidgets(
    'Tap tiket pada HomePage membuka ClaimedProjectDetailPage lengkap tanpa overflow',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(360, 780);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.reset);

      final api = _FakeClaimedProjectApiService();
      final auth = AuthController(api);
      await tester.runAsync(() => auth.login('E41241244', 'E41241244'));
      final pc = ProjectController(api);

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: HomePage(
              authController: auth,
              projectController: pc,
              onSearchTap: () {},
              onSeeAllProjects: () {},
              onCategoryTap: (_) {},
              onProfileTap: () {},
              onRefresh: () async {},
            ),
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 350));

      expect(find.byType(DigitalTicketPass), findsOneWidget);
      expect(find.byKey(const ValueKey('home_claimed_detail_btn')), findsOneWidget);
      expect(find.text('WAR-2026-XYZ9'), findsOneWidget);
      expect(tester.takeException(), isNull);

      // Tap tombol Detail Project Saya untuk membuka ClaimedProjectDetailPage.
      await tester.tap(find.byKey(const ValueKey('home_claimed_detail_btn')));
      await tester.pumpAndSettle();

      expect(find.byType(ClaimedProjectDetailPage), findsOneWidget);
      expect(find.byKey(const ValueKey('claimed_ticket_hero_card')), findsOneWidget);
      expect(find.byKey(const ValueKey('claimed_ticket_code')), findsOneWidget);
      expect(find.byKey(const ValueKey('claimed_project_summary_card')), findsOneWidget);
      expect(find.text('WAR-2026-XYZ9'), findsOneWidget);
      expect(find.text('Smart Campus Attendance'), findsWidgets);

      // Scroll ke bawah untuk memeriksa tombol detail penuh, kartu tim, & langkah selanjutnya.
      final listFinder = find.descendant(
        of: find.byType(ClaimedProjectDetailPage),
        matching: find.byType(Scrollable),
      );
      await tester.scrollUntilVisible(
        find.byKey(const ValueKey('claimed_open_full_project_btn')),
        220,
        scrollable: listFinder.first,
      );
      expect(
        find.byKey(const ValueKey('claimed_open_full_project_btn')),
        findsOneWidget,
      );
      expect(find.text('Workshop Mobile Applications'), findsOneWidget);

      await tester.scrollUntilVisible(
        find.byKey(const ValueKey('claimed_team_card')),
        240,
        scrollable: listFinder.first,
      );
      expect(find.byKey(const ValueKey('claimed_team_card')), findsOneWidget);
      expect(find.text('Kelompok 3B'), findsOneWidget);
      expect(find.text('SINDY SILVIA SARI'), findsOneWidget);

      await tester.scrollUntilVisible(
        find.text('Langkah Selanjutnya'),
        240,
        scrollable: listFinder.first,
      );
      expect(find.text('Langkah Selanjutnya'), findsOneWidget);
      expect(tester.takeException(), isNull);

      auth.dispose();
      pc.dispose();
    },
  );

  testWidgets(
    'PhoneFrame membungkus tampilan dalam bingkai HP 390x844 pada layar desktop lebar',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(1280, 720);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      Size? innerSize;
      double? innerTopPadding;

      await tester.pumpWidget(
        TifHubApp(
          autoRestore: false,
          forceDesktopFrameForTest: true,
          apiService: _FakeStudentApiService(),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const ValueKey('phone_frame_shell')), findsOneWidget);
      expect(find.byKey(const ValueKey('phone_frame_notch')), findsOneWidget);
      expect(tester.takeException(), isNull);

      await tester.pumpWidget(
        MaterialApp(
          home: PhoneFrame(
            forceDesktopForTest: true,
            child: Builder(
              builder: (context) {
                final mq = MediaQuery.of(context);
                innerSize = mq.size;
                innerTopPadding = mq.padding.top;
                return const SizedBox.shrink();
              },
            ),
          ),
        ),
      );

      expect(innerSize, const Size(390, 844));
      expect(innerTopPadding, 34);
    },
  );

  testWidgets(
    'PhoneFrame tidak menampilkan bingkai HP pada layar sempit mobile (< 520px)',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(360, 780);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      await tester.pumpWidget(
        const MaterialApp(
          home: PhoneFrame(
            forceDesktopForTest: true,
            child: SizedBox(key: ValueKey('mobile_child')),
          ),
        ),
      );

      expect(find.byKey(const ValueKey('phone_frame_shell')), findsNothing);
      expect(find.byKey(const ValueKey('mobile_child')), findsOneWidget);
    },
  );

  testWidgets(
    'PhoneFrame tetap fullscreen tanpa bingkai pada target Android bawaan',
    (WidgetTester tester) async {
      tester.view.physicalSize = const Size(1280, 720);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      await tester.pumpWidget(
        const MaterialApp(
          home: PhoneFrame(
            child: SizedBox(key: ValueKey('native_android_child')),
          ),
        ),
      );

      expect(find.byKey(const ValueKey('phone_frame_shell')), findsNothing);
      expect(find.byKey(const ValueKey('native_android_child')), findsOneWidget);
    },
  );
}

class _FakeClaimedProjectApiService extends _FakeStudentApiService {
  @override
  Future<Map<String, dynamic>> post(
    String endpoint, [
    Map<String, dynamic>? body,
  ]) async {
    return {
      'token': 'fake-token',
      'user': {
        'id': 9,
        'nim': 'E41241244',
        'name': 'SINDY SILVIA SARI',
        'email': 'e41241244@student.polije.ac.id',
        'role': 'mahasiswa',
        'semester_label': 'Semester 5',
        'must_change_password': false,
      },
      'war': {
        'is_active': true,
        'status': 'active',
        'starts_at': '2026-12-14 08:00:00',
        'ends_at': '2026-12-15 20:00:00',
      },
      'active_claim': {
        'ticket_code': 'WAR-2026-XYZ9',
        'project_id': 77,
        'project_title': 'Smart Campus Attendance',
        'claimed_at': '2026-12-14 09:10:00',
        'status': 'claimed',
      },
    };
  }

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    if (endpoint == '/claims/mine') {
      return {
        'claim': {
          'ticket_code': 'WAR-2026-XYZ9',
          'status': 'claimed',
          'claimed_at': '2026-12-14 09:10:00',
          'project_id': 77,
          'project_title': 'Smart Campus Attendance',
          'category_name': 'Mobile App',
          'semester_name': 'Semester 5',
          'academic_year': '2026/2027',
          'claimed_term': 'Ganjil',
          'course_name': 'Workshop Mobile Applications',
          'student_name': 'SINDY SILVIA SARI',
          'student_nim': 'E41241244',
          'group_id': 12,
          'group_name': 'Kelompok 3B',
          'members': [
            {
              'name': 'SINDY SILVIA SARI',
              'nim': 'E41241244',
              'role_in_project': 'Ketua',
            },
            {
              'name': 'Rizky Ramadhan',
              'nim': 'E41241250',
              'role_in_project': 'Anggota',
            },
          ],
        },
        'project': {
          'id': 77,
          'title': 'Smart Campus Attendance',
          'slug': 'smart-campus-attendance',
          'short_desc': 'Presensi mahasiswa berbasis QR dinamis dan geofencing.',
          'description': 'Aplikasi presensi kampus realtime untuk mahasiswa JTI.',
          'category_name': 'Mobile App',
          'semester_name': 'Semester 5',
          'course_name': 'Workshop Mobile Applications',
          'technologies': ['Flutter', 'PHP', 'MySQL'],
          'is_taken': true,
          'is_claimable': false,
          'war_active': true,
          'can_claim': false,
          'is_wishlisted': false,
        },
      };
    }
    return super.get(endpoint, query: query);
  }
}

class _FakeActiveWarPasswordApiService extends _FakeStudentApiService {
  @override
  Future<Map<String, dynamic>> post(
    String endpoint, [
    Map<String, dynamic>? body,
  ]) async {
    final now = DateTime.now();
    final end = now.add(const Duration(hours: 5, minutes: 30));
    String fmt(DateTime d) =>
        '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')} '
        '${d.hour.toString().padLeft(2, '0')}:${d.minute.toString().padLeft(2, '0')}:00';
    return {
      'token': 'fake-token',
      'user': {
        'id': 7,
        'nim': 'E41252273',
        'name': 'Muhammad Vernando Susanto',
        'email': 'e41252273@student.polije.ac.id',
        'role': 'mahasiswa',
        'semester_label': 'Semester 3',
        'must_change_password': true,
      },
      'war': {
        'is_active': true,
        'status': 'active',
        'starts_at': fmt(now.subtract(const Duration(hours: 1))),
        'ends_at': fmt(end),
      },
    };
  }
}

class _FakeDetailLinksApiService extends _FakeStudentApiService {
  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    return {
      'project': {
        'id': 88,
        'title': 'Smart Home IoT Controller',
        'slug': 'smart-home-iot-controller',
        'short_desc': 'Kontrol perangkat rumah via web + sensor IoT.',
        'description': 'Sistem kontrol rumah pintar berbasis ESP32 dan dashboard web.',
        'category_name': 'IoT',
        'semester_name': 'Semester 5',
        'course_name': 'Internet of Things',
        'academic_year': '2023/2024',
        'view_count': 158,
        'member_count': 0,
        'github_url': 'https://github.com/polije-tif/smart-home-iot',
        'demo_url': 'https://demo.tifhub.polije.ac.id',
        'technologies': ['ESP32', 'MQTT', 'PHP'],
        'is_taken': false,
        'is_claimable': true,
        'war_active': false,
        'can_claim': false,
        'is_wishlisted': false,
      },
    };
  }
}

class _FakeViewSyncApiService extends ApiService {
  int _views = 25;

  Map<String, dynamic> _projectMap() => {
        'id': 55,
        'title': 'SENTRA SISTEM ENTITAS TANGGAP RESPON AKSI',
        'slug': 'sentra-sistem',
        'description': 'Deskripsi proyek.',
        'view_count': _views,
        'member_count': 0,
        'is_taken': false,
        'is_wishlisted': true,
      };

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    if (endpoint == '/projects/55') {
      _views += 1;
      return {'project': _projectMap()};
    }
    return {
      'projects': [_projectMap()],
      'meta': {'page': 1, 'total_pages': 1, 'total': 1},
    };
  }
}

class _FakeNotificationApiService extends ApiService {
  final List<Map<String, dynamic>> _rows = [
    {
      'id': 101,
      'type': 'war_started',
      'title': 'Project War Sudah Dimulai!',
      'message': 'Segera klaim proyek incaranmu sebelum ditutup.',
      'url': '/claims/select',
      'is_read': false,
      'created_at_formatted': '2 menit lalu',
    },
    {
      'id': 102,
      'type': 'project_published',
      'title': 'Proyek Baru Tersedia',
      'message': 'Sistem Monitoring Lab IoT baru saja dipublikasikan.',
      'url': '/projects/55',
      'is_read': false,
      'created_at_formatted': '10 menit lalu',
    },
  ];

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    final unread = _rows.where((r) => r['is_read'] == false).length;
    return {
      'unread_count': unread,
      'notifications': _rows,
      'meta': {'page': 1, 'per_page': 20, 'total': _rows.length, 'total_pages': 1},
    };
  }

  @override
  Future<Map<String, dynamic>> post(
    String endpoint, [
    Map<String, dynamic>? body,
  ]) async {
    if (endpoint == '/notifications/read-all') {
      for (final row in _rows) {
        row['is_read'] = true;
      }
      return {'unread_count': 0};
    }
    final m = RegExp(r'^/notifications/(\d+)/read$').firstMatch(endpoint);
    if (m != null) {
      final id = int.parse(m.group(1)!);
      for (final row in _rows) {
        if (row['id'] == id) row['is_read'] = true;
      }
      final unread = _rows.where((r) => r['is_read'] == false).length;
      return {'notification_id': id, 'unread_count': unread};
    }
    return <String, dynamic>{};
  }
}

class _FakeCategoryApiService extends ApiService {
  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    return {
      'projects': <Map<String, dynamic>>[],
      'meta': {
        'page': 1,
        'total_pages': 1,
        'total': 0,
        'categories': [
          {'id': 1, 'name': 'AI', 'slug': 'ai'},
          {'id': 2, 'name': 'Desktop', 'slug': 'desktop'},
          {'id': 3, 'name': 'Game', 'slug': 'game'},
          {'id': 4, 'name': 'IoT', 'slug': 'iot'},
          {'id': 5, 'name': 'Lainnya', 'slug': 'lainnya'},
          {'id': 6, 'name': 'Mobile App', 'slug': 'mobile-app'},
          {'id': 7, 'name': 'Sistem Informasi', 'slug': 'sistem-informasi'},
          {'id': 8, 'name': 'Website', 'slug': 'website'},
        ],
      },
    };
  }
}

class _FakeWishlistApiService extends ApiService {
  _FakeWishlistApiService(this.items);

  final List<Map<String, dynamic>> items;

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    return {
      'projects': items,
      'meta': {'page': 1, 'total_pages': 1, 'total': items.length},
    };
  }
}

class _FakeStudentApiService extends ApiService {
  @override
  Future<Map<String, dynamic>> post(
    String endpoint, [
    Map<String, dynamic>? body,
  ]) async {
    return {
      'token': 'fake-token',
      'user': {
        'id': 7,
        'nim': 'E41252273',
        'name': 'Muhammad',
        'email': 'e41252273@student.polije.ac.id',
        'role': 'mahasiswa',
        'semester_label': 'Semester 3',
        'must_change_password': false,
      },
      'war': {
        'is_active': false,
        'status': 'ended',
        'starts_at': '2026-11-30 10:00:00',
        'ends_at': '2026-11-30 20:00:00',
      },
    };
  }

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    if (endpoint == '/profile/overview') {
      return {
        'user': {
          'id': 7,
          'nim': 'E41252273',
          'name': 'Muhammad',
          'email': 'e41252273@student.polije.ac.id',
          'role': 'mahasiswa',
          'semester_label': 'Semester 3',
          'entry_term': 'Ganjil',
          'academic_status': 'aktif',
          'status': 'active',
        },
        'group': null,
        'invitations': <Map<String, dynamic>>[],
        'pending_invitations': <Map<String, dynamic>>[],
      };
    }
    return {
      'project': {
        'id': 55,
        'title': 'SENTRA SISTEM ENTITAS TANGGAP RESPON AKSI',
        'slug': 'sentra-sistem',
        'short_desc': 'Aplikasi pelaporan sosial.',
        'description': 'Deskripsi proyek lengkap.',
        'category_name': 'Mobile App',
        'semester_name': 'Semester 3',
        'technologies': ['PHP', 'MySQL'],
        'is_taken': false,
        'is_claimable': true,
        'war_active': false,
        'can_claim': false,
        'is_wishlisted': false,
      },
    };
  }
}
