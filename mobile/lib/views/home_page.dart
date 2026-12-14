import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Beranda aplikasi mobile native (ringan & responsif tanpa animasi berat):
/// - Seluruh area header atas (Sapaan + Jam HH:MM di tengah + Search + Project War) tetap/pinned
/// - Jam digital bersih hanya Jam & Menit + WIB (tanpa detik)
/// - Grid kategori 4 kolom ke bawah
/// - Carousel Proyek Terbaru manual geser oleh user (snap di tengah, super ringan)
class HomePage extends StatefulWidget {
  const HomePage({
    super.key,
    required this.authController,
    required this.projectController,
    this.notificationController,
    this.onNotificationsTap,
    required this.onSearchTap,
    required this.onSeeAllProjects,
    required this.onCategoryTap,
    required this.onProfileTap,
    required this.onRefresh,
  });

  final AuthController authController;
  final ProjectController projectController;
  final NotificationController? notificationController;
  final VoidCallback? onNotificationsTap;
  final VoidCallback onSearchTap;
  final VoidCallback onSeeAllProjects;
  final void Function(int categoryId) onCategoryTap;
  final VoidCallback onProfileTap;
  final Future<void> Function() onRefresh;

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  Timer? _clockTimer;
  late final ValueNotifier<DateTime> _clockNotifier;
  late final ValueNotifier<int> _hourNotifier;

  late final PageController _carouselCtrl;
  int _carouselIndex = 0;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _clockNotifier = ValueNotifier<DateTime>(now);
    _hourNotifier = ValueNotifier<int>(now.hour);
    _carouselCtrl = PageController(viewportFraction: 0.78);
    // Cek perubahan menit setiap 5 detik (hanya repaint saat menit benar-benar berganti).
    _clockTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!mounted || !TickerMode.valuesOf(context).enabled) return;
      final current = DateTime.now();
      if (current.minute != _clockNotifier.value.minute ||
          current.hour != _clockNotifier.value.hour ||
          current.day != _clockNotifier.value.day) {
        _clockNotifier.value = current;
      }
      if (_hourNotifier.value != current.hour) {
        _hourNotifier.value = current.hour;
      }
    });
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    _clockNotifier.dispose();
    _hourNotifier.dispose();
    _carouselCtrl.dispose();
    super.dispose();
  }

  DateTime? _parseServerDate(String? raw) {
    if (raw == null || raw.trim().isEmpty) return null;
    return DateTime.tryParse(raw.trim().replaceFirst(' ', 'T'));
  }

  String _fullMonthName(int month) {
    final months = AppLocale.instance.isEn
        ? const [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December',
          ]
        : const [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
          ];
    return months[(month - 1).clamp(0, 11)];
  }

  String _formatTime(DateTime dt) {
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    return '$hh:$mm';
  }

  String _fullDateTimeLabel(DateTime dt) {
    return '${dt.day} ${_fullMonthName(dt.month)} ${dt.year}, ${_formatTime(dt)} WIB';
  }

  bool _isSameCalendarDay(DateTime a, DateTime b) {
    return a.year == b.year && a.month == b.month && a.day == b.day;
  }

  String _fullIndonesianDate(DateTime dt) {
    final days = AppLocale.instance.isEn
        ? const [
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday',
          ]
        : const [
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
            'Minggu',
          ];
    final months = AppLocale.instance.isEn
        ? const [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December',
          ]
        : const [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
          ];
    return '${days[dt.weekday - 1]}, ${dt.day} ${months[dt.month - 1]} ${dt.year}';
  }

  (String greeting, IconData icon, Color iconGlow) _timeOfDayGreeting(
    DateTime dt,
  ) {
    final h = dt.hour;
    if (h >= 4 && h < 11) {
      return (
        tr('Selamat pagi', 'Good morning'),
        Icons.wb_sunny_rounded,
        const Color(0xFFFDE047),
      );
    }
    if (h >= 11 && h < 15) {
      return (
        tr('Selamat siang', 'Good afternoon'),
        Icons.light_mode_rounded,
        const Color(0xFFFBBF24),
      );
    }
    if (h >= 15 && h < 18) {
      return (
        tr('Selamat sore', 'Good evening'),
        Icons.wb_twilight_rounded,
        const Color(0xFFFB923C),
      );
    }
    return (
      tr('Selamat malam', 'Good night'),
      Icons.nights_stay_rounded,
      AppColors.accentGlow,
    );
  }

  @override
  Widget build(BuildContext context) {
    final listenables = <Listenable>[
      widget.authController,
      widget.projectController,
      AppLocale.instance,
      ?widget.notificationController,
    ];
    return ListenableBuilder(
      listenable: Listenable.merge(listenables),
      builder: (context, _) {
        final user = widget.authController.user;
        final pc = widget.projectController;
        final war = pc.war ?? widget.authController.war;

        return Column(
          children: [
            // Header atas FIXED/PINNED yang ramping: Sapaan + Jam Tengah + Search Bar.
            _buildPinnedHeroHeader(context, user, pc),
            // Konten di bawahnya yang bisa di-scroll dengan lega (termasuk kartu Project War terpisah).
            Expanded(
              child: RefreshIndicator(
                color: AppColors.primary,
                onRefresh: widget.onRefresh,
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    if (war != null)
                      SliverToBoxAdapter(
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 2),
                          child: _buildWarPassCard(context, war, pc),
                        ),
                      ),
                    SliverToBoxAdapter(
                      child: RevealSlideFade(
                        delayMs: 110,
                        child: _buildColorfulStats(pc),
                      ),
                    ),
                    SliverToBoxAdapter(
                      child: RevealSlideFade(
                        delayMs: 135,
                        child: _buildWarmGuideBanner(context),
                      ),
                    ),
                    if (pc.categories.isNotEmpty) ...[
                      SliverToBoxAdapter(
                        child: SectionHeader(
                          title: tr('Kategori', 'Categories'),
                        ),
                      ),
                      SliverToBoxAdapter(
                        child: RevealSlideFade(
                          delayMs: 160,
                          child: _buildCategoryGrid(pc),
                        ),
                      ),
                    ],
                    SliverToBoxAdapter(
                      child: SectionHeader(
                        title: tr('Project Terbaru', 'Latest Projects'),
                        actionLabel: tr('Lihat semua', 'See all'),
                        onAction: widget.onSeeAllProjects,
                      ),
                    ),
                    SliverToBoxAdapter(
                      child: RevealSlideFade(
                        delayMs: 190,
                        child: _buildAutoLatestCarousel(context, pc),
                      ),
                    ),
                    const SliverToBoxAdapter(child: SizedBox(height: 102)),
                  ],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  /// Area header atas yang TETAP (pinned) dan ramping:
  /// Top Bar Sapaan + Jam Live di tengah + Search Bar (kartu Project War dipisah ke body scroll).
  Widget _buildPinnedHeroHeader(
    BuildContext context,
    UserProfile? user,
    ProjectController pc,
  ) {
    final maxHeroHeight =
        (MediaQuery.sizeOf(context).height * 0.44).clamp(220.0, 320.0);

    return RepaintBoundary(
      child: Container(
        width: double.infinity,
        decoration: const BoxDecoration(
          gradient: AppGradients.auroraHeader,
          borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
          boxShadow: [
            BoxShadow(
              color: Color(0x2E011624),
              blurRadius: 22,
              offset: Offset(0, 9),
            ),
          ],
        ),
        clipBehavior: Clip.antiAlias,
        child: Stack(
          children: [
            // Orb cahaya aurora lembut di sudut kanan atas & kiri bawah.
            Positioned(
              right: -36,
              top: -42,
              child: IgnorePointer(
                child: Container(
                  width: 156,
                  height: 156,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    gradient: RadialGradient(
                      colors: [
                        AppColors.accentGlow.withValues(alpha: 0.28),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),
              ),
            ),
            Positioned(
              left: -46,
              bottom: -48,
              child: IgnorePointer(
                child: Container(
                  width: 164,
                  height: 164,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    gradient: RadialGradient(
                      colors: [
                        const Color(0xFF38BDF8).withValues(alpha: 0.20),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),
              ),
            ),
            SafeArea(
              bottom: false,
              child: ConstrainedBox(
                constraints: BoxConstraints(maxHeight: maxHeroHeight),
                child: SingleChildScrollView(
                  physics: const ClampingScrollPhysics(),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // 1. Header paling atas (hanya rebuild saat jam/user berubah).
                      ValueListenableBuilder<int>(
                        valueListenable: _hourNotifier,
                        builder: (context, _, _) => _buildPolishedTopBar(
                          context,
                          user,
                          pc,
                          _timeOfDayGreeting(_clockNotifier.value),
                        ),
                      ),
                      // Garis kaca tipis pemisah top bar dengan isi hero.
                      Container(
                        height: 1,
                        margin: const EdgeInsets.symmetric(horizontal: 18),
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [
                              Colors.transparent,
                              Colors.white.withValues(alpha: 0.18),
                              Colors.transparent,
                            ],
                          ),
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                        child: RepaintBoundary(
                          child: ValueListenableBuilder<DateTime>(
                            valueListenable: _clockNotifier,
                            builder: (_, now, _) {
                              final tod = _timeOfDayGreeting(now);
                              return _buildCenteredClockCard(
                                now,
                                tod.$2,
                                tod.$3,
                              );
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// Header paling atas yang dipoles: avatar bercahaya dengan titik aktif,
  /// sapaan + pil semester di baris atas, nama mahasiswa lega di baris bawah,
  /// dan tombol notifikasi + panduan kompak simetris.
  Widget _buildPolishedTopBar(
    BuildContext context,
    UserProfile? user,
    ProjectController pc,
    (String, IconData, Color) tod,
  ) {
    final fullName = (user?.name ?? '').trim();
    final greetingName = fullName.isEmpty ? 'TIF Hub Polije' : fullName;

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
      child: Row(
        children: [
          TapScale(
            onTap: widget.onProfileTap,
            child: Stack(
              clipBehavior: Clip.none,
              children: [
                Container(
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.accentGlow.withValues(alpha: 0.34),
                        blurRadius: 12,
                        spreadRadius: 1,
                      ),
                    ],
                  ),
                  child: UserAvatar(
                    user: user,
                    imageUrl: pc.resolveMediaUrl(user?.avatarUrl),
                    radius: 20,
                    showGradientRing: true,
                  ),
                ),
                Positioned(
                  right: 0,
                  bottom: 0,
                  child: Container(
                    width: 11,
                    height: 11,
                    decoration: BoxDecoration(
                      color: const Color(0xFF34D399),
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: const Color(0xFF042636),
                        width: 2,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 11),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        tod.$1,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11.4,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withValues(alpha: 0.84),
                          height: 1.15,
                        ),
                      ),
                    ),
                    if (user?.semesterLabel != null) ...[
                      const SizedBox(width: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 7,
                          vertical: 1.8,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.16),
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.22),
                          ),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(
                              Icons.school_rounded,
                              size: 10,
                              color: AppColors.accentGlow,
                            ),
                            const SizedBox(width: 3.5),
                            Text(
                              user!.semesterLabel!,
                              maxLines: 1,
                              style: const TextStyle(
                                fontSize: 9.8,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 3.5),
                Text(
                  greetingName,
                  key: const ValueKey('home_greeting_name'),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 14.2,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                    letterSpacing: -0.2,
                    height: 1.18,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          if (widget.onNotificationsTap != null) ...[
            HeaderNotificationBell(
              buttonKey: const ValueKey('home_notification_button'),
              unreadCount: widget.notificationController?.unreadCount ?? 0,
              onTap: widget.onNotificationsTap!,
            ),
            const SizedBox(width: 7),
          ],
          TapScale(
            onTap: () => showWarGuideSheet(context),
            child: Tooltip(
              message: 'Panduan Project War',
              child: Container(
                key: const ValueKey('home_guide_button'),
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [
                      Colors.white.withValues(alpha: 0.20),
                      Colors.white.withValues(alpha: 0.10),
                    ],
                  ),
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.28),
                  ),
                ),
                child: const Icon(
                  Icons.auto_stories_rounded,
                  size: 18,
                  color: Colors.white,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  /// Kartu Jam Digital Estetik tepat di tengah (ringan, hanya Jam & Menit + pil WIB, tanpa detik).
  Widget _buildCenteredClockCard(
    DateTime now,
    IconData todIcon,
    Color todColor,
  ) {
    final hh = now.hour.toString().padLeft(2, '0');
    final mm = now.minute.toString().padLeft(2, '0');

    return Container(
      key: const ValueKey('home_centered_clock_card'),
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(14, 11, 14, 10),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            Colors.white.withValues(alpha: 0.14),
            Colors.white.withValues(alpha: 0.07),
          ],
        ),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.22),
        ),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // Baris jam digital (hanya Jam:Menit + pil WIB terpisah, tepat di tengah).
          Center(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: Row(
                key: const ValueKey('home_centered_clock_row'),
                mainAxisSize: MainAxisSize.min,
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Text(
                    hh,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 38,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -1.0,
                      height: 1.0,
                      fontFeatures: [FontFeature.tabularFigures()],
                    ),
                  ),
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 3),
                    child: Text(
                      ':',
                      style: TextStyle(
                        color: AppColors.accentGlow,
                        fontSize: 34,
                        fontWeight: FontWeight.w800,
                        height: 1.0,
                      ),
                    ),
                  ),
                  Text(
                    mm,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 38,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -1.0,
                      height: 1.0,
                      fontFeatures: [FontFeature.tabularFigures()],
                    ),
                  ),
                  const SizedBox(width: 9),
                  // Pil WIB terpisah rapi.
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8.5,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(9),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.24),
                      ),
                    ),
                    child: const Text(
                      'WIB',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.6,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 7),
          // Pill tanggal lengkap + ikon waktu tepat di tengah bawah jam.
          Center(
            child: Container(
              padding: const EdgeInsets.symmetric(
                horizontal: 11,
                vertical: 4,
              ),
              decoration: BoxDecoration(
                color: Colors.black.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(999),
                border: Border.all(
                  color: Colors.white.withValues(alpha: 0.15),
                ),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(todIcon, size: 13.5, color: todColor),
                  const SizedBox(width: 6),
                  Flexible(
                    child: Text(
                      _fullIndonesianDate(now),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.92),
                        fontSize: 11.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWarPassCard(
    BuildContext context,
    WarSummary war,
    ProjectController pc,
  ) {
    final ticketCode =
        pc.activeTicketCode ?? widget.authController.activeTicketCode;
    final hasTicket = (ticketCode ?? '').isNotEmpty;
    final active = war.isActive;

    String headline;
    String subline;
    if (hasTicket) {
      headline = tr('Project-mu sudah aman!', 'Your project is secured!');
      subline = tr(
        'Tiket aktif kamu siap digunakan untuk semester ini.',
        'Your active ticket is ready for this semester.',
      );
    } else if (active) {
      headline = tr('Project War Sedang Dibuka!', 'Project War is Live!');
      subline = tr(
        'Segera amankan project incaranmu sebelum keduluan.',
        'Claim your target project before someone else does.',
      );
    } else if (war.status == 'scheduled') {
      headline = tr('Project War Segera Dimulai', 'Project War Starting Soon');
      subline = tr(
        'Simpan project favorit ke wishlist sambil menunggu.',
        'Save favorite projects to your wishlist while waiting.',
      );
    } else if (war.status == 'ended') {
      headline = tr('Project War Selesai', 'Project War Ended');
      subline = tr(
        'Tunggu jadwal periode berikutnya dari admin.',
        'Wait for the next schedule from admin.',
      );
    } else {
      headline = tr('Project War Belum Dibuka', 'Project War Not Open Yet');
      subline = tr(
        'Jelajahi project dan siapkan pilihanmu dulu.',
        'Explore projects and prepare your choices first.',
      );
    }

    final startsAt = _parseServerDate(war.startsAt);
    final endsAt = _parseServerDate(war.endsAt);

    DateTime? countdownTarget;
    String? countdownTag;
    if (!hasTicket) {
      if (war.status == 'scheduled') {
        countdownTarget = startsAt;
        countdownTag = tr('Mulai dalam', 'Starts in');
      } else if (war.status == 'active') {
        countdownTarget = endsAt;
        countdownTag = tr('Berakhir dalam', 'Ends in');
      }
    }

    return Container(
      key: const ValueKey('home_war_pass_card'),
      decoration: BoxDecoration(
        gradient: active || hasTicket
            ? AppGradients.warActive
            : AppGradients.warIdle,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
          color: AppColors.accentGlow.withValues(alpha: 0.24),
        ),
        boxShadow: const [
          BoxShadow(
            color: Color(0x26011624),
            blurRadius: 18,
            offset: Offset(0, 7),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned(
            right: -35,
            top: -38,
            child: IgnorePointer(
              child: Container(
                width: 132,
                height: 132,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      AppColors.accentGlow.withValues(alpha: 0.28),
                      Colors.transparent,
                    ],
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            left: -30,
            bottom: -45,
            child: IgnorePointer(
              child: Container(
                width: 112,
                height: 112,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      const Color(0xFF6366F1).withValues(alpha: 0.25),
                      Colors.transparent,
                    ],
                  ),
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(15, 14, 15, 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 9.5,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(
                          color: Colors.white.withValues(alpha: 0.20),
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (active)
                            const PulsingDot(
                              color: Color(0xFF34D399),
                              size: 6,
                            )
                          else
                            Container(
                              width: 6,
                              height: 6,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: hasTicket
                                    ? const Color(0xFF34D399)
                                    : (war.status == 'scheduled'
                                        ? const Color(0xFFFBBF24)
                                        : AppColors.accentGlow),
                              ),
                            ),
                          const SizedBox(width: 5.5),
                          Text(
                            hasTicket
                                ? tr('Tiket Aktif', 'Active Ticket')
                                : switch (war.status) {
                                    'active' =>
                                      tr('Sedang berlangsung', 'Live Now'),
                                    'scheduled' => tr('Terjadwal', 'Scheduled'),
                                    'ended' => tr('Selesai', 'Ended'),
                                    _ => tr('Ditutup', 'Closed'),
                                  },
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 10.6,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.1,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 9),
                Text(
                  headline,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.3,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  subline,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.84),
                    fontSize: 11.8,
                    height: 1.35,
                  ),
                ),
                if (hasTicket) ...[
                  const SizedBox(height: 12),
                  DigitalTicketPass(
                    ticketCode: ticketCode!,
                    projectTitle: widget.authController.activeClaimTitle,
                    compact: true,
                    onTap: () => openClaimedProjectDetail(
                      context,
                      authController: widget.authController,
                      projectController: widget.projectController,
                    ),
                  ),
                  const SizedBox(height: 10),
                  _buildClaimedWarActionRow(context),
                ] else ...[
                  if (startsAt != null ||
                      endsAt != null ||
                      (countdownTarget != null && countdownTag != null)) ...[
                    const SizedBox(height: 12),
                    _buildWarInfoPanel(
                      startsAt: startsAt,
                      endsAt: endsAt,
                      countdownTag: countdownTag,
                      countdownTarget: countdownTarget,
                    ),
                  ],
                  const SizedBox(height: 12),
                  _buildWarActionRow(context, active),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Panel kaca gelap terpadu yang menyatukan jadwal Project War (sejajar rapi)
  /// dan hitung mundur simetris 3 kolom (Hari · Jam · Menit tanpa detik).
  Widget _buildWarInfoPanel({
    required DateTime? startsAt,
    required DateTime? endsAt,
    required String? countdownTag,
    required DateTime? countdownTarget,
  }) {
    final hasSchedule = startsAt != null || endsAt != null;
    final hasCountdown = countdownTag != null && countdownTarget != null;
    final sameDay = startsAt != null &&
        endsAt != null &&
        _isSameCalendarDay(startsAt, endsAt);

    Widget scheduleRow(Color dotColor, String label, String value) {
      return Padding(
        padding: const EdgeInsets.only(top: 5),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 6,
              height: 6,
              margin: const EdgeInsets.only(top: 5),
              decoration: BoxDecoration(
                color: dotColor,
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 7),
            Text(
              label,
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.76),
                fontSize: 11.4,
                fontWeight: FontWeight.w600,
                height: 1.35,
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                value,
                textAlign: TextAlign.right,
                softWrap: true,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 11.6,
                  fontWeight: FontWeight.w800,
                  height: 1.35,
                ),
              ),
            ),
          ],
        ),
      );
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.22),
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (hasSchedule)
            Column(
              key: const ValueKey('home_war_schedule_strip'),
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.calendar_month_rounded,
                      size: 14,
                      color: AppColors.accentGlow,
                    ),
                    const SizedBox(width: 6),
                    Text(
                      tr('JADWAL PROJECT WAR', 'PROJECT WAR SCHEDULE'),
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.76),
                        fontSize: 10.2,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 3),
                if (sameDay)
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(
                      '${startsAt.day} ${_fullMonthName(startsAt.month)} ${startsAt.year} · ${_formatTime(startsAt)} – ${_formatTime(endsAt)} WIB',
                      softWrap: true,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        height: 1.35,
                      ),
                    ),
                  )
                else ...[
                  if (startsAt != null)
                    scheduleRow(
                      const Color(0xFF34D399),
                      tr('Mulai', 'Starts'),
                      _fullDateTimeLabel(startsAt),
                    ),
                  if (endsAt != null)
                    scheduleRow(
                      const Color(0xFFFBBF24),
                      tr('Berakhir', 'Ends'),
                      _fullDateTimeLabel(endsAt),
                    ),
                ],
              ],
            ),
          if (hasSchedule && hasCountdown)
            Container(
              height: 1,
              margin: const EdgeInsets.symmetric(vertical: 10),
              color: Colors.white.withValues(alpha: 0.12),
            ),
          if (hasCountdown)
            _buildInlineCountdown(countdownTag, countdownTarget),
        ],
      ),
    );
  }

  Widget _buildInlineCountdown(String tag, DateTime target) {
    return RepaintBoundary(
      key: const ValueKey('home_war_countdown'),
      child: ValueListenableBuilder<DateTime>(
        valueListenable: _clockNotifier,
        builder: (_, now, _) {
          final diff = target.difference(now);
          final totalMinutes =
              diff.isNegative ? 0 : (diff.inSeconds / 60).ceil();
          final d = (totalMinutes ~/ 1440).toString().padLeft(2, '0');
          final h = ((totalMinutes % 1440) ~/ 60).toString().padLeft(2, '0');
          final m = (totalMinutes % 60).toString().padLeft(2, '0');

          Widget unitBox(String value, String label) => Expanded(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFF011B29).withValues(alpha: 0.48),
                    borderRadius: BorderRadius.circular(11),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.14),
                    ),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        value,
                        maxLines: 1,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16.5,
                          fontWeight: FontWeight.w800,
                          height: 1.05,
                          fontFeatures: [FontFeature.tabularFigures()],
                        ),
                      ),
                      const SizedBox(height: 2.5),
                      Text(
                        label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.72),
                          fontSize: 9.6,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.4,
                          height: 1.05,
                        ),
                      ),
                    ],
                  ),
                ),
              );

          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(
                    Icons.timer_outlined,
                    size: 13.5,
                    color: AppColors.accentGlow,
                  ),
                  const SizedBox(width: 5.5),
                  Expanded(
                    child: Text(
                      tag,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.84),
                        fontSize: 11.2,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  unitBox(d, tr('HARI', 'DAYS')),
                  const SizedBox(width: 8),
                  unitBox(h, tr('JAM', 'HRS')),
                  const SizedBox(width: 8),
                  unitBox(m, tr('MENIT', 'MIN')),
                ],
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildClaimedWarActionRow(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: TapScale(
            onTap: () => openClaimedProjectDetail(
              context,
              authController: widget.authController,
              projectController: widget.projectController,
            ),
            child: Container(
              key: const ValueKey('home_claimed_detail_btn'),
              height: 42,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF34D399), Color(0xFF22D3EE)],
                ),
                borderRadius: BorderRadius.circular(13),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF22D3EE).withValues(alpha: 0.28),
                    blurRadius: 10,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(
                    Icons.assignment_turned_in_rounded,
                    size: 16,
                    color: Color(0xFF042231),
                  ),
                  const SizedBox(width: 6),
                  Flexible(
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(
                        tr('Detail Project Saya', 'My Claimed Project'),
                        maxLines: 1,
                        softWrap: false,
                        style: const TextStyle(
                          fontSize: 12.8,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF042231),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(width: 8),
        TapScale(
          onTap: () => showWarGuideSheet(context),
          child: Container(
            height: 42,
            padding: const EdgeInsets.symmetric(horizontal: 14),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
            ),
            child: Text(
              tr('Aturan', 'Rules'),
              style: const TextStyle(
                color: Colors.white,
                fontSize: 12.4,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildWarActionRow(BuildContext context, bool active) {
    return Row(
      children: [
        Expanded(
          child: TapScale(
            onTap: widget.onSeeAllProjects,
            child: Container(
              height: 42,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                gradient: active
                    ? const LinearGradient(
                        colors: [Color(0xFFFDE047), Color(0xFFFACC15)],
                      )
                    : const LinearGradient(
                        colors: [Color(0xFF22D3EE), Color(0xFF38BDF8)],
                      ),
                borderRadius: BorderRadius.circular(13),
                boxShadow: [
                  BoxShadow(
                    color: (active
                            ? const Color(0xFFFACC15)
                            : const Color(0xFF22D3EE))
                        .withValues(alpha: 0.30),
                    blurRadius: 10,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    active ? Icons.bolt_rounded : Icons.explore_rounded,
                    size: 16,
                    color: const Color(0xFF042231),
                  ),
                  const SizedBox(width: 6),
                  Flexible(
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(
                        active
                            ? tr('Klaim Sekarang', 'Claim Now')
                            : tr('Jelajahi Project', 'Explore Projects'),
                        maxLines: 1,
                        softWrap: false,
                        style: const TextStyle(
                          fontSize: 12.8,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF042231),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(width: 8),
        TapScale(
          onTap: () => showWarGuideSheet(context),
          child: Container(
            height: 42,
            padding: const EdgeInsets.symmetric(horizontal: 14),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
            ),
            child: Text(
              tr('Aturan', 'Rules'),
              style: const TextStyle(
                color: Colors.white,
                fontSize: 12.4,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// 3 Kartu statistik mini berwarna lembut (Ocean · Indigo · Emerald).
  Widget _buildColorfulStats(ProjectController pc) {
    Widget statCard({
      required IconData icon,
      required String value,
      required String label,
      required List<Color> bgColors,
      required List<Color> iconGrad,
      required Color accent,
    }) {
      return Expanded(
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 10),
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: bgColors,
            ),
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: accent.withValues(alpha: 0.18)),
            boxShadow: AppShadows.soft,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(
                    width: 28,
                    height: 28,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: iconGrad,
                      ),
                      borderRadius: BorderRadius.circular(9),
                    ),
                    child: Icon(icon, size: 15, color: Colors.white),
                  ),
                  const SizedBox(width: 7),
                  Flexible(
                    child: Text(
                      value,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        color: accent,
                        height: 1.1,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 11.2,
                  fontWeight: FontWeight.w700,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
        ),
      );
    }

    return Padding(
      key: const ValueKey('home_stats_row'),
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Row(
        children: [
          statCard(
            icon: Icons.folder_copy_rounded,
            value: '${pc.catalogTotal}',
            label: tr('Project', 'Projects'),
            bgColors: const [Color(0xFFE6F7FC), Colors.white],
            iconGrad: const [Color(0xFF0284C7), Color(0xFF06B6D4)],
            accent: AppColors.primaryDark,
          ),
          const SizedBox(width: 9),
          statCard(
            icon: Icons.category_rounded,
            value: '${pc.categories.length}',
            label: tr('Kategori', 'Categories'),
            bgColors: const [Color(0xFFF1EEFF), Colors.white],
            iconGrad: const [Color(0xFF4F46E5), Color(0xFF8B5CF6)],
            accent: AppColors.indigo,
          ),
          const SizedBox(width: 9),
          statCard(
            icon: Icons.school_rounded,
            value: '${pc.semesters.length}',
            label: tr('Semester', 'Semesters'),
            bgColors: const [Color(0xFFE7FBF2), Colors.white],
            iconGrad: const [Color(0xFF059669), Color(0xFF14B8A6)],
            accent: AppColors.successDark,
          ),
        ],
      ),
    );
  }

  /// Grid Kategori 4 kolom ke bawah (simetris 2 baris × 4 kolom tanpa geser samping).
  Widget _buildCategoryGrid(ProjectController pc) {
    final tiles = <({
      String label,
      IconData icon,
      Gradient gradient,
      Color accent,
      VoidCallback onTap,
    })>[
      for (final cat in pc.categories)
        () {
          final vis = categoryVisualFor(cat.name);
          return (
            label: cat.name,
            icon: vis.icon,
            gradient: vis.gradient,
            accent: vis.accent,
            onTap: () => widget.onCategoryTap(cat.id),
          );
        }(),
      (
        label: tr('Semua', 'All'),
        icon: Icons.apps_rounded,
        gradient: AppGradients.ocean,
        accent: AppColors.primary,
        onTap: widget.onSeeAllProjects,
      ),
    ];

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 18),
      padding: const EdgeInsets.fromLTRB(10, 14, 10, 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        padding: EdgeInsets.zero,
        itemCount: tiles.length,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 4,
          mainAxisSpacing: 10,
          crossAxisSpacing: 6,
          mainAxisExtent: 84,
        ),
        itemBuilder: (context, i) {
          final tile = tiles[i];
          return TapScale(
            onTap: tile.onTap,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    gradient: tile.gradient,
                    borderRadius: BorderRadius.circular(16),
                    boxShadow: AppShadows.coloredGlow(tile.accent),
                  ),
                  child: Stack(
                    alignment: Alignment.center,
                    children: [
                      Positioned(
                        top: -9,
                        right: -9,
                        child: Container(
                          width: 24,
                          height: 24,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Colors.white.withValues(alpha: 0.18),
                          ),
                        ),
                      ),
                      Icon(tile.icon, size: 21, color: Colors.white),
                    ],
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  tile.label,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 10.4,
                    fontWeight: FontWeight.w700,
                    color: AppColors.ink,
                    height: 1.15,
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  /// Carousel Proyek Terbaru manual geser oleh user:
  /// - Setiap kartu berhenti tepat di tengah layar (padEnds: true)
  /// - Tanpa auto-slide dan tanpa blur/animasi berat agar super ringan & bebas lag
  Widget _buildAutoLatestCarousel(BuildContext context, ProjectController pc) {
    if (pc.isLoadingHome && pc.homeProjects.isEmpty) {
      return SizedBox(
        height: 234,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 18),
          itemCount: 3,
          separatorBuilder: (_, _) => const SizedBox(width: 12),
          itemBuilder: (_, _) => const SizedBox(
            width: 220,
            child: ProjectCardSkeleton(horizontal: false),
          ),
        ),
      );
    }

    if (pc.homeErrorMessage != null && pc.homeProjects.isEmpty) {
      return StateMessage(
        icon: Icons.wifi_off_rounded,
        title: 'Tidak bisa memuat project',
        message: pc.homeErrorMessage!,
        actionLabel: 'Coba Lagi',
        onAction: widget.onRefresh,
      );
    }

    if (pc.homeProjects.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(horizontal: 18),
        child: Text(
          'Belum ada project yang dipublikasikan.',
          style: TextStyle(color: AppColors.muted, fontSize: 13),
        ),
      );
    }

    final items = pc.homeProjects;
    final activeIdx = _carouselIndex.clamp(0, items.length - 1);

    return Column(
      children: [
        RepaintBoundary(
          child: SizedBox(
            height: 248,
            child: PageView.builder(
              key: const ValueKey('home_spotlight_carousel'),
              controller: _carouselCtrl,
              padEnds: true,
              itemCount: items.length,
              onPageChanged: (i) {
                if (mounted) setState(() => _carouselIndex = i);
              },
              itemBuilder: (context, i) {
                final project = items[i];
                final isCurrent = i == activeIdx;
                return Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: isCurrent ? 6 : 12,
                  ),
                  child: MiniProjectCard(
                    width: double.infinity,
                    project: project,
                    thumbnailUrl: pc.resolveMediaUrl(project.thumbnailUrl),
                    onTap: () {
                      if (!isCurrent && _carouselCtrl.hasClients) {
                        _carouselCtrl.animateToPage(
                          i,
                          duration: const Duration(milliseconds: 280),
                          curve: Curves.easeOutCubic,
                        );
                        return;
                      }
                      openProjectDetail(
                        context,
                        project: project,
                        authController: widget.authController,
                        projectController: pc,
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ),
        if (items.length > 1) ...[
          const SizedBox(height: 4),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: List.generate(
              items.length,
              (i) {
                final selected = i == activeIdx;
                return GestureDetector(
                  onTap: () {
                    if (_carouselCtrl.hasClients) {
                      _carouselCtrl.animateToPage(
                        i,
                        duration: const Duration(milliseconds: 280),
                        curve: Curves.easeOutCubic,
                      );
                    }
                  },
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    width: selected ? 20 : 7,
                    height: 7,
                    decoration: BoxDecoration(
                      gradient: selected ? AppGradients.ocean : null,
                      color: selected ? null : AppColors.border,
                      borderRadius: BorderRadius.circular(99),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ],
    );
  }

  /// Kartu panduan dengan penekanan jelas "WAJIB DIBACA" sebelum klaim proyek.
  Widget _buildWarmGuideBanner(BuildContext context) {
    return Padding(
      key: const ValueKey('home_guide_banner'),
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: TapScale(
        onTap: () => showWarGuideSheet(context),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            gradient: AppGradients.warmGlow,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppColors.warnBorder, width: 1.4),
            boxShadow: const [
              BoxShadow(
                color: Color(0x1FF59E0B),
                blurRadius: 16,
                offset: Offset(0, 6),
              ),
            ],
          ),
          child: Row(
            children: [
              Container(
                width: 46,
                height: 46,
                decoration: BoxDecoration(
                  gradient: AppGradients.leaderAmber,
                  borderRadius: BorderRadius.circular(15),
                  boxShadow: AppShadows.coloredGlow(AppColors.warn),
                ),
                child: const Icon(
                  Icons.verified_user_rounded,
                  size: 22,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2.5,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(
                          color: AppColors.warn.withValues(alpha: 0.45),
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const PulsingDot(color: Color(0xFFD97706), size: 5.5),
                          const SizedBox(width: 2),
                          Text(
                            tr('WAJIB DIBACA', 'MUST READ'),
                            style: const TextStyle(
                              fontSize: 9.8,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.6,
                              color: AppColors.warnText,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      tr(
                        'Alur & Aturan Project War',
                        'Project War Flow & Rules',
                      ),
                      style: const TextStyle(
                        fontSize: 14.2,
                        fontWeight: FontWeight.w800,
                        color: AppColors.warnText,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      tr(
                        'Penting! Wajib dipahami sebelum mengklaim project.',
                        'Important! Read carefully before claiming a project.',
                      ),
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFFA16207),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              Container(
                width: 30,
                height: 30,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.85),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.chevron_right_rounded,
                  size: 19,
                  color: AppColors.warnDark,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
