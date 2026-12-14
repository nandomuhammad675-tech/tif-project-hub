import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Halaman Wishlist berwarna segar dengan header melengkung & kartu tile penuh warna.
class WishlistPage extends StatefulWidget {
  const WishlistPage({
    super.key,
    required this.authController,
    required this.projectController,
    required this.onBrowseProjects,
    this.notificationController,
    this.onNotificationsTap,
  });

  final AuthController authController;
  final ProjectController projectController;
  final VoidCallback onBrowseProjects;
  final NotificationController? notificationController;
  final VoidCallback? onNotificationsTap;

  @override
  State<WishlistPage> createState() => _WishlistPageState();
}

class _WishlistPageState extends State<WishlistPage> {
  String _filter = 'all';

  ({String group, String label, Color fg, Color bg}) _statusFor(
    Project p,
    bool warActive,
  ) {
    if (p.claimInfo?.isMine == true) {
      return (
        group: 'mine',
        label: 'Milikmu',
        fg: AppColors.successDark,
        bg: AppColors.successBg,
      );
    }
    if (!p.isPublished || !p.isClaimable) {
      return (
        group: 'closed',
        label: 'Belum Dibuka',
        fg: AppColors.subtle,
        bg: AppColors.surfaceSoft,
      );
    }
    if (p.isTaken) {
      return (
        group: 'closed',
        label: 'Diklaim',
        fg: AppColors.warnText,
        bg: AppColors.warnBg,
      );
    }
    if (!p.semesterMatches) {
      return (
        group: 'closed',
        label: 'Beda Smt',
        fg: AppColors.warnText,
        bg: AppColors.warnBg,
      );
    }
    if (p.hasUserClaim) {
      return (
        group: 'closed',
        label: 'Ada Tiket',
        fg: AppColors.primaryDark,
        bg: AppColors.tint,
      );
    }
    if (warActive || p.canClaim) {
      return (
        group: 'open',
        label: 'Bisa Klaim',
        fg: AppColors.successDark,
        bg: AppColors.successBg,
      );
    }
    return (
      group: 'open',
      label: 'Tersedia',
      fg: AppColors.primaryDark,
      bg: AppColors.tint,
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
        final pc = widget.projectController;
        final isStudent = widget.authController.user?.isStudent == true;
        final war = pc.war ?? widget.authController.war;
        final warActive = war?.isActive == true;
        final items = pc.wishlistProjects;

        final evaluated = items
            .map((p) => (project: p, st: _statusFor(p, warActive)))
            .toList();

        var openCount = 0;
        var mineCount = 0;
        var closedCount = 0;
        for (final e in evaluated) {
          if (e.st.group == 'open') openCount++;
          if (e.st.group == 'mine') mineCount++;
          if (e.st.group == 'closed') closedCount++;
        }

        final groupCount = (openCount > 0 ? 1 : 0) +
            (mineCount > 0 ? 1 : 0) +
            (closedCount > 0 ? 1 : 0);
        final activeFilter = groupCount > 1 ? _filter : 'all';

        final visible = activeFilter == 'all'
            ? evaluated
            : evaluated.where((e) => e.st.group == activeFilter).toList();

        return Column(
          children: [
            _buildPinnedHeader(
              count: items.length,
              war: war,
              isStudent: isStudent,
            ),
            Expanded(
              child: RefreshIndicator(
                color: AppColors.primary,
                onRefresh: pc.loadWishlist,
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    if (!isStudent)
                      const SliverFillRemaining(
                        hasScrollBody: false,
                        child: StateMessage(
                          icon: Icons.lock_outline_rounded,
                          title: 'Khusus mahasiswa',
                          message:
                              'Fitur wishlist hanya tersedia untuk akun mahasiswa.',
                        ),
                      )
                    else if (pc.isLoadingWishlist && items.isEmpty)
                      SliverPadding(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 102),
                        sliver: SliverList.separated(
                          itemCount: 3,
                          separatorBuilder: (_, _) =>
                              const SizedBox(height: 11),
                          itemBuilder: (_, _) => const ProjectCardSkeleton(),
                        ),
                      )
                    else if (pc.wishlistErrorMessage != null && items.isEmpty)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: StateMessage(
                          icon: Icons.wifi_off_rounded,
                          title: 'Gagal memuat wishlist',
                          message: pc.wishlistErrorMessage!,
                          actionLabel: 'Coba Lagi',
                          onAction: pc.loadWishlist,
                        ),
                      )
                    else if (items.isEmpty)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: StateMessage(
                          icon: Icons.bookmark_border_rounded,
                          iconColor: AppColors.warn,
                          title: 'Belum ada wishlist',
                          message:
                              'Ketuk ikon bookmark di project favoritmu agar mudah dibuka saat Project War.',
                          actionLabel: 'Jelajahi Project',
                          onAction: widget.onBrowseProjects,
                        ),
                      )
                    else ...[
                      if (groupCount > 1)
                        SliverToBoxAdapter(
                          child: SizedBox(
                            height: 50,
                            child: ListView(
                              scrollDirection: Axis.horizontal,
                              padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
                              children: [
                                FilterPill(
                                  label: 'Semua',
                                  count: items.length,
                                  selected: activeFilter == 'all',
                                  onTap: () => setState(() => _filter = 'all'),
                                ),
                                if (openCount > 0) ...[
                                  const SizedBox(width: 7),
                                  FilterPill(
                                    label: 'Bisa diklaim',
                                    count: openCount,
                                    accentColor: AppColors.successDark,
                                    activeGradient: const LinearGradient(
                                      colors: [
                                        Color(0xFF059669),
                                        Color(0xFF14B8A6),
                                      ],
                                    ),
                                    selected: activeFilter == 'open',
                                    onTap: () =>
                                        setState(() => _filter = 'open'),
                                  ),
                                ],
                                if (mineCount > 0) ...[
                                  const SizedBox(width: 7),
                                  FilterPill(
                                    label: 'Klaim saya',
                                    count: mineCount,
                                    accentColor: AppColors.indigo,
                                    activeGradient: const LinearGradient(
                                      colors: [
                                        Color(0xFF4F46E5),
                                        Color(0xFF8B5CF6),
                                      ],
                                    ),
                                    selected: activeFilter == 'mine',
                                    onTap: () =>
                                        setState(() => _filter = 'mine'),
                                  ),
                                ],
                                if (closedCount > 0) ...[
                                  const SizedBox(width: 7),
                                  FilterPill(
                                    label: 'Belum bisa klaim',
                                    count: closedCount,
                                    accentColor: AppColors.warnDark,
                                    activeGradient: AppGradients.leaderAmber,
                                    selected: activeFilter == 'closed',
                                    onTap: () =>
                                        setState(() => _filter = 'closed'),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ),
                      if (visible.isEmpty)
                        SliverFillRemaining(
                          hasScrollBody: false,
                          child: StateMessage(
                            icon: Icons.filter_alt_off_outlined,
                            title: 'Kosong di filter ini',
                            message:
                                'Tidak ada project wishlist pada kategori ini.',
                            actionLabel: 'Lihat Semua',
                            onAction: () => setState(() => _filter = 'all'),
                          ),
                        )
                      else
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 102),
                          sliver: SliverList.separated(
                            itemCount: visible.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 11),
                            itemBuilder: (context, index) {
                              final entry = visible[index];
                              return RevealSlideFade(
                                delayMs: (index * 55).clamp(0, 260),
                                child: ProjectListTileCard(
                                  project: entry.project,
                                  thumbnailUrl: pc.resolveMediaUrl(
                                    entry.project.thumbnailUrl,
                                  ),
                                  showWishlist: true,
                                  wishlistDeleteStyle: true,
                                  statusOverrideLabel: entry.st.label,
                                  statusOverrideColor: entry.st.fg,
                                  statusOverrideBg: entry.st.bg,
                                  onTap: () => openProjectDetail(
                                    context,
                                    project: entry.project,
                                    authController: widget.authController,
                                    projectController: pc,
                                  ),
                                  onToggleWishlist: () async {
                                    final ok = await showAppConfirmDialog(
                                      context,
                                      icon: Icons.delete_outline_rounded,
                                      title: 'Hapus dari Wishlist?',
                                      message:
                                          'Project "${entry.project.title}" akan dihapus dari daftar wishlist kamu.',
                                      confirmLabel: 'Ya, Hapus',
                                      isDanger: true,
                                    );
                                    if (!ok || !context.mounted) return;
                                    final msg = await pc
                                        .toggleWishlist(entry.project.id);
                                    if (msg != null && context.mounted) {
                                      showAppToast(context, msg);
                                    }
                                  },
                                ),
                              );
                            },
                          ),
                        ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildPinnedHeader({
    required int count,
    required WarSummary? war,
    required bool isStudent,
  }) {
    final warActive = war?.isActive == true;
    final statusPillText = switch (war?.status) {
      'active' => tr('War Dibuka', 'War Live'),
      'scheduled' => tr('Terjadwal', 'Scheduled'),
      'ended' => tr('War Selesai', 'War Ended'),
      _ => tr('War Tutup', 'War Closed'),
    };

    return Container(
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
          Positioned(
            right: -34,
            top: -40,
            child: IgnorePointer(
              child: Container(
                width: 146,
                height: 146,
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
            left: -40,
            bottom: -44,
            child: IgnorePointer(
              child: Container(
                width: 148,
                height: 148,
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
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: [
                          Colors.white.withValues(alpha: 0.24),
                          Colors.white.withValues(alpha: 0.10),
                        ],
                      ),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.28),
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFFFDE047).withValues(
                            alpha: 0.24,
                          ),
                          blurRadius: 12,
                        ),
                      ],
                    ),
                    child: const Icon(
                      Icons.bookmark_rounded,
                      color: Color(0xFFFDE047),
                      size: 20,
                    ),
                  ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Wishlist',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                            letterSpacing: -0.35,
                            height: 1.15,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Flexible(
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 2,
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
                                    Container(
                                      width: 5.5,
                                      height: 5.5,
                                      decoration: const BoxDecoration(
                                        color: Color(0xFFFDE047),
                                        shape: BoxShape.circle,
                                      ),
                                    ),
                                    const SizedBox(width: 4.5),
                                    Flexible(
                                      child: Text(
                                        isStudent
                                            ? tr(
                                                '$count Tersimpan',
                                                '$count Saved',
                                              )
                                            : tr('Favorit', 'Favorites'),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontSize: 10.4,
                                          fontWeight: FontWeight.w800,
                                          color: Colors.white,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  if (isStudent) ...[
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 8.5,
                      ),
                      decoration: BoxDecoration(
                        gradient: warActive
                            ? const LinearGradient(
                                colors: [Color(0xFFDCFCE7), Color(0xFFBBF7D0)],
                              )
                            : LinearGradient(
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                                colors: [
                                  Colors.white.withValues(alpha: 0.20),
                                  Colors.white.withValues(alpha: 0.10),
                                ],
                              ),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: warActive
                              ? AppColors.successBorder
                              : Colors.white.withValues(alpha: 0.28),
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (warActive)
                            const PulsingDot(
                              color: AppColors.success,
                              size: 6.5,
                            )
                          else
                            Container(
                              width: 6,
                              height: 6,
                              decoration: const BoxDecoration(
                                color: AppColors.accentGlow,
                                shape: BoxShape.circle,
                              ),
                            ),
                          const SizedBox(width: 5),
                          Text(
                            statusPillText,
                            style: TextStyle(
                              fontSize: 10.8,
                              fontWeight: FontWeight.w800,
                              color: warActive
                                  ? AppColors.successDark
                                  : Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  if (widget.onNotificationsTap != null) ...[
                    const SizedBox(width: 7),
                    HeaderNotificationBell(
                      buttonKey: const ValueKey('wishlist_notification_button'),
                      unreadCount:
                          widget.notificationController?.unreadCount ?? 0,
                      onTap: widget.onNotificationsTap!,
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
