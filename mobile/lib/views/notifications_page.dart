import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../models/notification.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'detail_page.dart';
import 'widgets.dart';

/// Halaman Pusat Notifikasi mobile yang seragam dengan header aurora app
/// dan tersinkron 100% dengan sistem notifikasi versi web.
class NotificationsPage extends StatefulWidget {
  const NotificationsPage({
    super.key,
    required this.authController,
    required this.projectController,
    required this.notificationController,
    required this.onNavigateTab,
  });

  final AuthController authController;
  final ProjectController projectController;
  final NotificationController notificationController;
  final void Function(int tabIndex) onNavigateTab;

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  final _scrollCtrl = ScrollController();
  bool _onlyUnread = false;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      widget.notificationController.loadNotifications(refresh: true);
    });
  }

  @override
  void dispose() {
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollCtrl.hasClients) return;
    final pos = _scrollCtrl.position;
    if (pos.pixels >= pos.maxScrollExtent - 240) {
      widget.notificationController.loadMore();
    }
  }

  Future<void> _handleTap(AppNotification item) async {
    if (!item.isRead) {
      await widget.notificationController.markAsRead(item.id);
    }
    if (!mounted) return;

    final url = (item.url ?? '').trim();
    if (url.isEmpty || url == '/notifications') return;

    // /projects/{id} -> langsung buka halaman Detail Proyek
    final projIdMatch = RegExp(r'^/projects/(\d+)$').firstMatch(url);
    if (projIdMatch != null) {
      final projectId = int.tryParse(projIdMatch.group(1)!);
      if (projectId != null && projectId > 0) {
        await Navigator.of(context).push(
          buildSmoothRoute(
            DetailPage(
              projectId: projectId,
              authController: widget.authController,
              projectController: widget.projectController,
              onRequirePasswordChange: () => openEditProfilePage(
                context,
                authController: widget.authController,
                projectController: widget.projectController,
                initialTab: 1,
              ),
            ),
          ),
        );
        return;
      }
    }

    // Rute internal lain yang dipakai web -> arahkan ke tab mobile yang sesuai.
    if (url.startsWith('/projects') || url.startsWith('/claims/select')) {
      Navigator.of(context).pop();
      widget.onNavigateTab(1);
      return;
    }
    if (url.startsWith('/wishlists')) {
      Navigator.of(context).pop();
      widget.onNavigateTab(2);
      return;
    }
    if (url.startsWith('/claims') ||
        url.startsWith('/profile') ||
        url.startsWith('/groups') ||
        url.startsWith('/violations')) {
      Navigator.of(context).pop();
      widget.onNavigateTab(3);
      return;
    }
    if (url == '/') {
      Navigator.of(context).pop();
      widget.onNavigateTab(0);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      body: ListenableBuilder(
        listenable: Listenable.merge([
          widget.notificationController,
          AppLocale.instance,
        ]),
        builder: (context, _) {
          final nc = widget.notificationController;
          final allItems = nc.items;
          final visible = _onlyUnread
              ? allItems.where((n) => !n.isRead).toList()
              : allItems;

          return Column(
            children: [
              _buildPinnedHeader(context, nc),
              Expanded(
                child: RefreshIndicator(
                  color: AppColors.primary,
                  onRefresh: () => nc.loadNotifications(refresh: true),
                  child: CustomScrollView(
                    controller: _scrollCtrl,
                    physics: const AlwaysScrollableScrollPhysics(),
                    slivers: [
                      if (allItems.isNotEmpty)
                        SliverToBoxAdapter(
                          child: _buildFilterBar(
                            total: allItems.length,
                            unread: nc.unreadCount,
                          ),
                        ),
                      if (nc.isLoading && allItems.isEmpty)
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                          sliver: SliverList.separated(
                            itemCount: 4,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 10),
                            itemBuilder: (_, _) => const _NotifSkeleton(),
                          ),
                        )
                      else if (nc.errorMessage != null && allItems.isEmpty)
                        SliverFillRemaining(
                          hasScrollBody: false,
                          child: StateMessage(
                            icon: Icons.wifi_off_rounded,
                            title: 'Gagal memuat notifikasi',
                            message: nc.errorMessage!,
                            actionLabel: 'Coba Lagi',
                            onAction: () => nc.loadNotifications(refresh: true),
                          ),
                        )
                      else if (allItems.isEmpty)
                        SliverFillRemaining(
                          hasScrollBody: false,
                          child: StateMessage(
                            icon: Icons.notifications_none_rounded,
                            iconColor: AppColors.primary,
                            title: tr(
                              'Belum ada notifikasi',
                              'No notifications yet',
                            ),
                            message: tr(
                              'Kabar jadwal Project War, project baru, klaim, wishlist, pelanggaran, dan kelompokmu akan muncul di sini.',
                              'Updates on Project War schedule, new projects, claims, wishlist, violations, and your group will appear here.',
                            ),
                            actionLabel: tr(
                              'Jelajahi Project',
                              'Explore Projects',
                            ),
                            onAction: () {
                              Navigator.of(context).pop();
                              widget.onNavigateTab(1);
                            },
                          ),
                        )
                      else if (visible.isEmpty)
                        const SliverFillRemaining(
                          hasScrollBody: false,
                          child: StateMessage(
                            icon: Icons.mark_email_read_rounded,
                            iconColor: AppColors.successDark,
                            title: 'Semua sudah dibaca',
                            message:
                                'Tidak ada notifikasi baru yang belum terbaca saat ini.',
                          ),
                        )
                      else ...[
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          sliver: SliverList.separated(
                            itemCount: visible.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 10),
                            itemBuilder: (context, index) {
                              final item = visible[index];
                              return RevealSlideFade(
                                delayMs: (index * 35).clamp(0, 180),
                                offsetY: 12,
                                child: _NotificationCard(
                                  item: item,
                                  onTap: () => _handleTap(item),
                                ),
                              );
                            },
                          ),
                        ),
                        if (nc.isLoadingMore)
                          const SliverToBoxAdapter(
                            child: Padding(
                              padding: EdgeInsets.only(bottom: 24),
                              child: Center(
                                child: TifHubLoader(size: 36),
                              ),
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
      ),
    );
  }

  Widget _buildPinnedHeader(
    BuildContext context,
    NotificationController nc,
  ) {
    final hasUnread = nc.unreadCount > 0;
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
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 14),
              child: Row(
                children: [
                  TapScale(
                    onTap: () => Navigator.of(context).maybePop(),
                    child: Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: Colors.white.withValues(alpha: 0.26),
                        ),
                      ),
                      child: const Icon(
                        Icons.arrow_back_rounded,
                        color: Colors.white,
                        size: 20,
                      ),
                    ),
                  ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          tr('Notifikasi', 'Notifications'),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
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
                                  horizontal: 7.5,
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
                                      decoration: BoxDecoration(
                                        color: hasUnread
                                            ? const Color(0xFFFDE047)
                                            : const Color(0xFF34D399),
                                        shape: BoxShape.circle,
                                      ),
                                    ),
                                    const SizedBox(width: 4.5),
                                    Flexible(
                                      child: Text(
                                        hasUnread
                                            ? tr(
                                                '${nc.unreadCount} Belum dibaca',
                                                '${nc.unreadCount} Unread',
                                              )
                                            : tr('Semua dibaca', 'All read'),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontSize: 10.2,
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
                  if (hasUnread) ...[
                    const SizedBox(width: 8),
                    TapScale(
                      onTap: nc.isMarkingAll
                          ? null
                          : () async {
                              final confirmed = await showAppConfirmDialog(
                                context,
                                icon: Icons.done_all_rounded,
                                title: 'Tandai Semua Dibaca?',
                                message:
                                    'Seluruh ${nc.unreadCount} notifikasi belum dibaca akan ditandai sebagai sudah dibaca.',
                                confirmLabel: 'Ya, Tandai',
                              );
                              if (!confirmed || !context.mounted) return;
                              final ok = await nc.markAllAsRead();
                              if (ok && context.mounted) {
                                showAppToast(
                                  context,
                                  'Semua notifikasi ditandai sudah dibaca.',
                                  type: AppToastType.success,
                                );
                              }
                            },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 8.5,
                        ),
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                            colors: [
                              Colors.white.withValues(alpha: 0.22),
                              Colors.white.withValues(alpha: 0.11),
                            ],
                          ),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.28),
                          ),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            if (nc.isMarkingAll)
                              const TifHubLoader(size: 18, lightRing: true)
                            else
                              const Icon(
                                Icons.done_all_rounded,
                                size: 15.5,
                                color: Colors.white,
                              ),
                            const SizedBox(width: 4.5),
                            const Text(
                              'Baca Semua',
                              style: TextStyle(
                                fontSize: 11.2,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ),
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

  Widget _buildFilterBar({required int total, required int unread}) {
    Widget tabBtn({
      required String label,
      required bool selected,
      required VoidCallback onTap,
    }) {
      return Expanded(
        child: TapScale(
          onTap: onTap,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            height: 38,
            decoration: BoxDecoration(
              gradient: selected ? AppGradients.ocean : null,
              color: selected ? null : Colors.white,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(
                color: selected ? Colors.transparent : AppColors.border,
              ),
              boxShadow: selected
                  ? AppShadows.coloredGlow(AppColors.primary)
                  : AppShadows.soft,
            ),
            alignment: Alignment.center,
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 12.2,
                fontWeight: FontWeight.w800,
                color: selected ? Colors.white : AppColors.body,
              ),
            ),
          ),
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      child: Row(
        children: [
          tabBtn(
            label: 'Semua ($total)',
            selected: !_onlyUnread,
            onTap: () => setState(() => _onlyUnread = false),
          ),
          const SizedBox(width: 8),
          tabBtn(
            label: 'Belum dibaca ($unread)',
            selected: _onlyUnread,
            onTap: () => setState(() => _onlyUnread = true),
          ),
        ],
      ),
    );
  }
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    required this.item,
    required this.onTap,
  });

  final AppNotification item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final vis = notificationVisualFor(item.type);
    final unread = !item.isRead;

    return TapScale(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        padding: const EdgeInsets.all(13),
        decoration: BoxDecoration(
          gradient: unread
              ? const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [Color(0xFFEEF9FC), Colors.white],
                )
              : null,
          color: unread ? null : Colors.white,
          borderRadius: BorderRadius.circular(19),
          border: Border.all(
            color: unread
                ? AppColors.primary.withValues(alpha: 0.32)
                : AppColors.border,
            width: unread ? 1.3 : 1.0,
          ),
          boxShadow: AppShadows.soft,
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                gradient: vis.gradient,
                color: vis.gradient == null ? vis.bg : null,
                borderRadius: BorderRadius.circular(14),
                boxShadow: vis.gradient != null
                    ? [
                        BoxShadow(
                          color: const Color(0xFFEAB308).withValues(
                            alpha: 0.32,
                          ),
                          blurRadius: 10,
                          offset: const Offset(0, 3),
                        ),
                      ]
                    : null,
              ),
              child: Icon(vis.icon, size: 20, color: vis.fg),
            ),
            const SizedBox(width: 11),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          item.title,
                          style: TextStyle(
                            fontSize: 13.6,
                            fontWeight:
                                unread ? FontWeight.w800 : FontWeight.w700,
                            color: AppColors.ink,
                            height: 1.25,
                          ),
                        ),
                      ),
                      if (unread) ...[
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            gradient: AppGradients.ocean,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: const Text(
                            'Baru',
                            style: TextStyle(
                              fontSize: 9.8,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    item.message,
                    style: const TextStyle(
                      fontSize: 12.4,
                      color: AppColors.body,
                      height: 1.45,
                    ),
                  ),
                  const SizedBox(height: 7),
                  Row(
                    children: [
                      if ((vis.tag ?? '').isNotEmpty) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: vis.bg,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            vis.tag!,
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              color: vis.fg,
                            ),
                          ),
                        ),
                        const SizedBox(width: 7),
                      ],
                      Icon(
                        Icons.schedule_rounded,
                        size: 12,
                        color: AppColors.subtle,
                      ),
                      const SizedBox(width: 3.5),
                      Flexible(
                        child: Text(
                          item.displayTime,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: AppColors.subtle,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _NotifSkeleton extends StatelessWidget {
  const _NotifSkeleton();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(19),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: AppColors.surfaceSoft,
              borderRadius: BorderRadius.circular(14),
            ),
          ),
          const SizedBox(width: 11),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  height: 13,
                  width: 150,
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(6),
                  ),
                ),
                const SizedBox(height: 8),
                Container(
                  height: 11,
                  width: double.infinity,
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(6),
                  ),
                ),
                const SizedBox(height: 5),
                Container(
                  height: 11,
                  width: 190,
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(6),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
