import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/app_locale.dart';
import '../services/app_update_service.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Halaman Profil bergaya aplikasi modern dengan latar aurora melengkung,
/// stat warna-warni, tiket gradien, dan menu pengaturan berwarna lembut.
class ProfilePage extends StatelessWidget {
  const ProfilePage({
    super.key,
    required this.authController,
    required this.projectController,
    this.notificationController,
    this.onNotificationsTap,
    required this.onBrowseProjects,
    required this.onWishlistTap,
    required this.onRefresh,
  });

  final AuthController authController;
  final ProjectController projectController;
  final NotificationController? notificationController;
  final VoidCallback? onNotificationsTap;
  final VoidCallback onBrowseProjects;
  final VoidCallback onWishlistTap;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final listenables = <Listenable>[
      authController,
      projectController,
      AppLocale.instance,
      ?notificationController,
    ];
    return ListenableBuilder(
      listenable: Listenable.merge(listenables),
      builder: (context, _) {
        final auth = authController;
        final pc = projectController;
        final user = auth.user;
        final ticket = pc.activeTicketCode ?? auth.activeTicketCode;
        final hasTicket = (ticket ?? '').isNotEmpty;

        return Column(
          children: [
            _buildPinnedTopBar(user),
            Expanded(
              child: RefreshIndicator(
                color: AppColors.primary,
                onRefresh: onRefresh,
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    SliverPadding(
                      padding: const EdgeInsets.fromLTRB(16, 14, 16, 102),
                      sliver: SliverList.list(
                        children: [
                          RevealSlideFade(
                            delayMs: 20,
                            child: _buildIdentityCard(
                              context,
                              user,
                              pc,
                              hasTicket,
                            ),
                          ),
                          if (user?.mustChangePassword == true) ...[
                            const SizedBox(height: 12),
                            _buildPasswordAlert(context),
                          ],
                          if (user?.isStudent == true) ...[
                            const SizedBox(height: 16),
                            _GroupLabel(tr('TIKET PROJECT', 'PROJECT TICKET')),
                            const SizedBox(height: 8),
                            if (hasTicket)
                              DigitalTicketPass(
                                ticketCode: ticket!,
                                projectTitle: auth.activeClaimTitle,
                              )
                            else
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 12,
                                ),
                                decoration: BoxDecoration(
                                  gradient: const LinearGradient(
                                    colors: [Color(0xFFE9F6FA), Colors.white],
                                  ),
                                  borderRadius: BorderRadius.circular(18),
                                  border: Border.all(
                                    color:
                                        AppColors.primary.withValues(alpha: 0.2),
                                  ),
                                ),
                                child: Row(
                                  children: [
                                    Container(
                                      width: 38,
                                      height: 38,
                                      decoration: BoxDecoration(
                                        gradient: AppGradients.ocean,
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: const Icon(
                                        Icons.confirmation_number_outlined,
                                        size: 18,
                                        color: Colors.white,
                                      ),
                                    ),
                                    const SizedBox(width: 11),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            tr(
                                              'Belum ada klaim project',
                                              'No claimed project yet',
                                            ),
                                            style: const TextStyle(
                                              fontSize: 13.2,
                                              color: AppColors.ink,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                          const SizedBox(height: 1.5),
                                          Text(
                                            tr(
                                              'Jelajahi project semester ini.',
                                              'Explore projects for this semester.',
                                            ),
                                            style: const TextStyle(
                                              fontSize: 11.4,
                                              color: AppColors.muted,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    TapScale(
                                      onTap: onBrowseProjects,
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 11,
                                          vertical: 7.5,
                                        ),
                                        decoration: BoxDecoration(
                                          gradient: AppGradients.ocean,
                                          borderRadius:
                                              BorderRadius.circular(11),
                                        ),
                                        child: Text(
                                          tr('Cari', 'Browse'),
                                          style: const TextStyle(
                                            fontSize: 11.8,
                                            fontWeight: FontWeight.w800,
                                            color: Colors.white,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                          ],
                          const SizedBox(height: 16),
                          _GroupLabel(
                            tr('INFORMASI AKUN', 'ACCOUNT INFORMATION'),
                          ),
                          const SizedBox(height: 8),
                          RevealSlideFade(
                            delayMs: 80,
                            child: _buildAccountInfoGroup(user),
                          ),
                          const SizedBox(height: 16),
                          _GroupLabel(tr('PENGATURAN', 'SETTINGS')),
                          const SizedBox(height: 8),
                          RevealSlideFade(
                            delayMs: 140,
                            child: _buildSettingsGroup(context),
                          ),
                          const SizedBox(height: 16),
                          TapScale(
                            onTap: auth.isLoading
                                ? null
                                : () => confirmLogout(
                                      context,
                                      auth,
                                      pc,
                                      notificationController:
                                          notificationController,
                                    ),
                            child: Container(
                              height: 48,
                              decoration: BoxDecoration(
                                color: AppColors.dangerBg,
                                borderRadius: BorderRadius.circular(16),
                                border: Border.all(
                                  color: AppColors.dangerBorder,
                                ),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  const Icon(
                                    Icons.logout_rounded,
                                    size: 18,
                                    color: AppColors.dangerDark,
                                  ),
                                  const SizedBox(width: 8),
                                  Text(
                                    tr('Keluar dari Akun', 'Sign Out'),
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800,
                                      color: AppColors.dangerDark,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildPinnedTopBar(UserProfile? user) {
    final rolePill = user?.semesterLabel ??
        (user?.isAdmin == true
            ? tr('Admin Jurusan', 'Department Admin')
            : tr('Mahasiswa TIF', 'TIF Student'));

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
                          color: AppColors.accentGlow.withValues(alpha: 0.25),
                          blurRadius: 12,
                        ),
                      ],
                    ),
                    child: const Icon(
                      Icons.person_rounded,
                      color: AppColors.accentGlow,
                      size: 21,
                    ),
                  ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          tr('Profil', 'Profile'),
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
                                    const Icon(
                                      Icons.school_rounded,
                                      size: 10.5,
                                      color: AppColors.accentGlow,
                                    ),
                                    const SizedBox(width: 4.5),
                                    Flexible(
                                      child: Text(
                                        rolePill,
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
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 8.5,
                    ),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFFDCFCE7), Color(0xFFBBF7D0)],
                      ),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppColors.successBorder),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const PulsingDot(color: AppColors.success, size: 6.5),
                        const SizedBox(width: 4.5),
                        Text(
                          tr('Aktif', 'Active'),
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: AppColors.successDark,
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (onNotificationsTap != null) ...[
                    const SizedBox(width: 7),
                    HeaderNotificationBell(
                      buttonKey: const ValueKey('profile_notification_button'),
                      unreadCount: notificationController?.unreadCount ?? 0,
                      onTap: onNotificationsTap!,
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

  Widget _buildIdentityCard(
    BuildContext context,
    UserProfile? user,
    ProjectController pc,
    bool hasTicket,
  ) {
    Widget statTile({
      required String value,
      required String label,
      required Color bg,
      required Color accent,
      VoidCallback? onTap,
    }) {
      return Expanded(
        child: TapScale(
          onTap: onTap,
          child: Container(
            padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(15),
              border: Border.all(color: accent.withValues(alpha: 0.16)),
            ),
            child: Column(
              children: [
                SizedBox(
                  height: 20,
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Text(
                      value,
                      maxLines: 1,
                      style: TextStyle(
                        fontSize: 15.5,
                        fontWeight: FontWeight.w800,
                        color: accent,
                        height: 1.1,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: AppColors.muted,
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.card,
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          // Banner cover mini + avatar terpusat (ganti foto dipusatkan di dalam Edit Akun).
          SizedBox(
            height: 112,
            child: Stack(
              alignment: Alignment.topCenter,
              children: [
                Container(
                  height: 70,
                  width: double.infinity,
                  decoration: const BoxDecoration(
                    gradient: AppGradients.auroraHeader,
                  ),
                  child: Stack(
                    children: [
                      Positioned(
                        right: -24,
                        top: -30,
                        child: Container(
                          width: 110,
                          height: 110,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Colors.white.withValues(alpha: 0.12),
                          ),
                        ),
                      ),
                      Positioned(
                        left: 20,
                        bottom: -32,
                        child: Container(
                          width: 68,
                          height: 68,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Colors.white.withValues(alpha: 0.10),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Positioned(
                  top: 26,
                  child: Container(
                    padding: const EdgeInsets.all(3.5),
                    decoration: const BoxDecoration(
                      color: Colors.white,
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: Color(0x24022533),
                          blurRadius: 14,
                          offset: Offset(0, 5),
                        ),
                      ],
                    ),
                    child: UserAvatar(
                      user: user,
                      imageUrl: pc.resolveMediaUrl(user?.avatarUrl),
                      radius: 36,
                      showGradientRing: true,
                    ),
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
            child: Column(
              children: [
                Text(
                  user?.name ?? '-',
                  textAlign: TextAlign.center,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 17.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                    letterSpacing: -0.3,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  user?.nim ?? user?.email ?? '',
                  textAlign: TextAlign.center,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12.4,
                    color: AppColors.muted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                BadgePill(
                  text: user?.isAdmin == true
                      ? 'Admin Jurusan'
                      : (user?.program ?? 'Teknik Informatika'),
                  bg: AppColors.tint,
                  fg: AppColors.primaryDark,
                  fontSize: 10.8,
                ),
                const SizedBox(height: 14),
                // Satu tombol utama penuh: Edit Akun (termasuk Ganti Foto, Data Diri, Keamanan & Kelompok).
                TapScale(
                  onTap: () => openEditProfilePage(
                    context,
                    authController: authController,
                    projectController: pc,
                  ),
                  child: Container(
                    key: const ValueKey('profile_edit_account_button'),
                    width: double.infinity,
                    height: 42,
                    padding: const EdgeInsets.symmetric(horizontal: 14),
                    decoration: BoxDecoration(
                      gradient: AppGradients.ocean,
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: AppShadows.coloredGlow(AppColors.primary),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.edit_rounded,
                          size: 16,
                          color: Colors.white,
                        ),
                        const SizedBox(width: 7),
                        Flexible(
                          child: Text(
                            tr('Edit Akun', 'Edit Account'),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    statTile(
                      value: hasTicket ? '1' : '0',
                      label: tr('Tiket', 'Tickets'),
                      bg: const Color(0xFFEAF7FB),
                      accent: AppColors.primaryDark,
                    ),
                    const SizedBox(width: 8),
                    statTile(
                      value: '${pc.wishlistProjects.length}',
                      label: 'Wishlist',
                      bg: AppColors.warnBg,
                      accent: AppColors.warnDark,
                      onTap: user?.isStudent == true ? onWishlistTap : null,
                    ),
                    const SizedBox(width: 8),
                    statTile(
                      value: user?.semesterNumber != null
                          ? 'Semester ${user!.semesterNumber}'
                          : (user?.isAdmin == true ? 'Admin' : '-'),
                      label: 'Status',
                      bg: AppColors.successBg,
                      accent: AppColors.successDark,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPasswordAlert(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
      decoration: BoxDecoration(
        gradient: AppGradients.warmGlow,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.warnBorder),
      ),
      child: Row(
        children: [
          const Icon(
            Icons.shield_outlined,
            size: 18,
            color: AppColors.warnDark,
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Text(
              tr(
                'Segera ganti password awal NIM untuk keamanan & klaim project.',
                'Please change your default Student ID password to stay secure & claim projects.',
              ),
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AppColors.warnText,
              ),
            ),
          ),
          TextButton(
            onPressed: () => showChangePasswordSheet(context, authController),
            child: Text(
              tr('Ganti', 'Change'),
              style: const TextStyle(fontSize: 12.5),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAccountInfoGroup(UserProfile? user) {
    final rows = <(IconData, Color, String, String?)>[
      (Icons.mail_outline_rounded, AppColors.primary, 'Email', user?.email),
      (
        Icons.badge_outlined,
        AppColors.indigo,
        tr('NIM', 'Student ID'),
        user?.nim,
      ),
      (
        Icons.class_outlined,
        AppColors.violet,
        tr('Kelas', 'Class'),
        user?.className,
      ),
      (
        Icons.school_outlined,
        AppColors.successDark,
        'Semester',
        user?.semesterLabel,
      ),
      (
        Icons.calendar_today_outlined,
        AppColors.warnDark,
        tr('Angkatan', 'Batch Year'),
        user?.admissionYear?.toString(),
      ),
      (
        Icons.groups_outlined,
        AppColors.primaryDark,
        tr('Kelompok', 'Group'),
        user?.groupName,
      ),
    ].where((r) => (r.$4 ?? '').isNotEmpty).toList();

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: Column(
        children: [
          for (var i = 0; i < rows.length; i++) ...[
            if (i > 0)
              const Padding(
                padding: EdgeInsets.only(left: 60),
                child: Divider(height: 1),
              ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    margin: const EdgeInsets.only(top: 1),
                    decoration: BoxDecoration(
                      color: rows[i].$2.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(rows[i].$1, size: 17, color: rows[i].$2),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          rows[i].$3,
                          style: const TextStyle(
                            fontSize: 11.4,
                            fontWeight: FontWeight.w600,
                            color: AppColors.muted,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          rows[i].$4!,
                          style: const TextStyle(
                            fontSize: 13.4,
                            fontWeight: FontWeight.w800,
                            color: AppColors.ink,
                            height: 1.28,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSettingsGroup(BuildContext context) {
    Widget row({
      Key? key,
      required IconData icon,
      required Color accent,
      required String title,
      String? trailingText,
      required VoidCallback onTap,
    }) {
      return ListTile(
        key: key,
        dense: true,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 3),
        leading: Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: accent.withValues(alpha: 0.13),
            borderRadius: BorderRadius.circular(11),
          ),
          child: Icon(icon, size: 18, color: accent),
        ),
        title: Text(
          title,
          style: const TextStyle(
            fontSize: 13.8,
            fontWeight: FontWeight.w700,
            color: AppColors.ink,
          ),
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (trailingText != null)
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 120),
                child: Text(
                  trailingText,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.muted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            const SizedBox(width: 4),
            const Icon(
              Icons.chevron_right_rounded,
              size: 19,
              color: AppColors.subtle,
            ),
          ],
        ),
        onTap: onTap,
      );
    }

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      clipBehavior: Clip.antiAlias,
      child: Material(
        type: MaterialType.transparency,
        child: Column(
          children: [
            row(
              icon: Icons.manage_accounts_rounded,
              accent: AppColors.primaryDark,
              title: authController.user?.isStudent == true
                  ? tr('Edit Akun & Kelompok', 'Edit Account & Group')
                  : tr('Edit Akun', 'Edit Account'),
              onTap: () => openEditProfilePage(
                context,
                authController: authController,
                projectController: projectController,
              ),
            ),
            const Padding(
              padding: EdgeInsets.only(left: 62),
              child: Divider(height: 1),
            ),
            if (onNotificationsTap != null) ...[
              row(
                icon: Icons.notifications_rounded,
                accent: AppColors.primary,
                title: tr('Notifikasi', 'Notifications'),
                trailingText: (notificationController?.unreadCount ?? 0) > 0
                    ? tr(
                        '${notificationController!.unreadCount} baru',
                        '${notificationController!.unreadCount} unread',
                      )
                    : tr('Semua dibaca', 'All read'),
                onTap: onNotificationsTap!,
              ),
              const Padding(
                padding: EdgeInsets.only(left: 62),
                child: Divider(height: 1),
              ),
            ],
            row(
              key: const ValueKey('profile_language_setting'),
              icon: Icons.translate_rounded,
              accent: AppColors.indigo,
              title: tr('Bahasa', 'Language'),
              trailingText: AppLocale.instance.displayName,
              onTap: () => showLanguagePickerSheet(context),
            ),
            const Padding(
              padding: EdgeInsets.only(left: 62),
              child: Divider(height: 1),
            ),
            row(
              icon: Icons.lock_reset_rounded,
              accent: AppColors.successDark,
              title: tr('Ganti Password', 'Change Password'),
              onTap: () => openEditProfilePage(
                context,
                authController: authController,
                projectController: projectController,
                initialTab: 1,
              ),
            ),
            const Padding(
              padding: EdgeInsets.only(left: 62),
              child: Divider(height: 1),
            ),
            row(
              icon: Icons.menu_book_rounded,
              accent: AppColors.warnDark,
              title: tr('Panduan Project War', 'Project War Guide'),
              onTap: () => showWarGuideSheet(context),
            ),
            const Padding(
              padding: EdgeInsets.only(left: 62),
              child: Divider(height: 1),
            ),
            row(
              key: const ValueKey('profile_check_update_setting'),
              icon: Icons.system_update_alt_rounded,
              accent: AppColors.primary,
              title: tr('Cek Update Aplikasi', 'Check App Updates'),
              trailingText: AppUpdateService.versionLabel,
              onTap: () => checkAppUpdateManually(context, authController.api),
            ),
          ],
        ),
      ),
    );
  }
}

class _GroupLabel extends StatelessWidget {
  const _GroupLabel(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: 4),
      child: Text(
        text,
        style: const TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w800,
          letterSpacing: 0.7,
          color: AppColors.muted,
        ),
      ),
    );
  }
}
