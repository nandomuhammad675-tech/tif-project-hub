import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'home_page.dart';
import 'profile_page.dart';
import 'projects_page.dart';
import 'wishlist_page.dart';

/// Kerangka utama aplikasi dengan transisi tab halus & Floating Capsule Nav Bar.
class MainShell extends StatefulWidget {
  const MainShell({
    super.key,
    required this.authController,
    required this.projectController,
    required this.notificationController,
  });

  final AuthController authController;
  final ProjectController projectController;
  final NotificationController notificationController;

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  static const int _tabHome = 0;
  static const int _tabProjects = 1;
  static const int _tabWishlist = 2;
  static const int _tabProfile = 3;

  int _index = _tabHome;
  final ValueNotifier<int> _searchFocusTrigger = ValueNotifier<int>(0);
  Timer? _notifPollTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadInitial();
    });
    // Sinkronisasi notifikasi berkala (45 detik) mirip polling dropdown notifikasi di web.
    _notifPollTimer = Timer.periodic(const Duration(seconds: 45), (_) {
      if (!mounted || !widget.authController.isAuthenticated) return;
      widget.notificationController.loadNotifications(
        refresh: true,
        silent: true,
      );
    });
  }

  @override
  void dispose() {
    _notifPollTimer?.cancel();
    _searchFocusTrigger.dispose();
    super.dispose();
  }

  Future<void> _loadInitial() async {
    final pc = widget.projectController;
    final nc = widget.notificationController;
    pc.setWishlistOwner(widget.authController.user?.id);
    pc.setWishlistTabActive(_index == _tabWishlist);
    await Future.wait([
      pc.loadHome(),
      pc.loadProjects(refresh: true),
      widget.authController.refreshProfile(),
      nc.loadNotifications(refresh: true, silent: true),
    ]);
    final user = widget.authController.user;
    pc.setWishlistOwner(user?.id);
    if (user?.isStudent == true) {
      await pc.loadWishlist(markAsSeen: _index == _tabWishlist);
    }
  }

  Future<void> _refreshHome() async {
    await Future.wait([
      widget.projectController.loadHome(),
      widget.authController.refreshProfile(),
      widget.notificationController.loadNotifications(
        refresh: true,
        silent: true,
      ),
    ]);
  }

  Future<void> _refreshProfile() async {
    await Future.wait([
      widget.authController.refreshProfile(),
      widget.projectController.loadHome(),
      widget.notificationController.loadNotifications(
        refresh: true,
        silent: true,
      ),
    ]);
  }

  void _openNotifications() {
    openNotificationsPage(
      context,
      authController: widget.authController,
      projectController: widget.projectController,
      notificationController: widget.notificationController,
      onNavigateTab: _goTo,
    );
  }

  void _goTo(int index) {
    final pc = widget.projectController;
    pc.setWishlistOwner(widget.authController.user?.id);
    pc.setWishlistTabActive(index == _tabWishlist);
    if (_index == index) {
      if (index == _tabWishlist) {
        pc.markWishlistSeen();
      }
      return;
    }
    setState(() => _index = index);
    if (index == _tabWishlist) {
      pc.markWishlistSeen();
      if (widget.authController.user?.isStudent == true) {
        pc.loadWishlist(markAsSeen: true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = widget.authController;
    final pc = widget.projectController;
    final nc = widget.notificationController;

    final pages = [
      HomePage(
        authController: auth,
        projectController: pc,
        notificationController: nc,
        onNotificationsTap: _openNotifications,
        onSearchTap: () {
          _goTo(_tabProjects);
          _searchFocusTrigger.value++;
        },
        onSeeAllProjects: () => _goTo(_tabProjects),
        onCategoryTap: (id) {
          pc.setCategory(id);
          _goTo(_tabProjects);
        },
        onProfileTap: () => _goTo(_tabProfile),
        onRefresh: _refreshHome,
      ),
      ProjectsPage(
        authController: auth,
        projectController: pc,
        searchFocusTrigger: _searchFocusTrigger,
        notificationController: nc,
        onNotificationsTap: _openNotifications,
      ),
      WishlistPage(
        authController: auth,
        projectController: pc,
        onBrowseProjects: () => _goTo(_tabProjects),
        notificationController: nc,
        onNotificationsTap: _openNotifications,
      ),
      ProfilePage(
        authController: auth,
        projectController: pc,
        notificationController: nc,
        onNotificationsTap: _openNotifications,
        onBrowseProjects: () => _goTo(_tabProjects),
        onWishlistTap: () => _goTo(_tabWishlist),
        onRefresh: _refreshProfile,
      ),
    ];

    return PopScope(
      canPop: _index == _tabHome,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) setState(() => _index = _tabHome);
      },
      child: Scaffold(
        backgroundColor: AppColors.bg,
        extendBody: true,
        body: IndexedStack(
          index: _index,
          children: [
            for (var i = 0; i < pages.length; i++)
              TickerMode(
                enabled: _index == i,
                child: RepaintBoundary(child: pages[i]),
              ),
          ],
        ),
        bottomNavigationBar: ListenableBuilder(
          listenable: Listenable.merge([pc, AppLocale.instance]),
          builder: (context, _) => _FloatingCapsuleNav(
            currentIndex: _index,
            wishlistBadgeCount: pc.unseenWishlistCount,
            onSelect: _goTo,
          ),
        ),
      ),
    );
  }
}

class _FloatingCapsuleNav extends StatelessWidget {
  const _FloatingCapsuleNav({
    required this.currentIndex,
    required this.wishlistBadgeCount,
    required this.onSelect,
  });

  final int currentIndex;
  final int wishlistBadgeCount;
  final ValueChanged<int> onSelect;

  List<(IconData, IconData, String)> get _items => <(IconData, IconData, String)>[
        (Icons.home_outlined, Icons.home_rounded, tr('Beranda', 'Home')),
        (
          Icons.grid_view_outlined,
          Icons.grid_view_rounded,
          tr('Project', 'Projects'),
        ),
        (Icons.bookmark_border_rounded, Icons.bookmark_rounded, 'Wishlist'),
        (Icons.person_outline_rounded, Icons.person_rounded, tr('Profil', 'Profile')),
      ];

  @override
  Widget build(BuildContext context) {
    final items = _items;
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        child: Container(
          height: 64,
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [Color(0xFF041C29), Color(0xFF0A2E40)],
            ),
            borderRadius: BorderRadius.circular(28),
            border: Border.all(
              color: AppColors.accentGlow.withValues(alpha: 0.16),
            ),
            boxShadow: AppShadows.floatingNav,
          ),
          child: Row(
            children: [
              for (var i = 0; i < items.length; i++)
                Expanded(
                  child: _CapsuleNavItem(
                    icon: items[i].$1,
                    activeIcon: items[i].$2,
                    label: items[i].$3,
                    selected: currentIndex == i,
                    badgeCount: i == 2 ? wishlistBadgeCount : 0,
                    onTap: () => onSelect(i),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CapsuleNavItem extends StatelessWidget {
  const _CapsuleNavItem({
    required this.icon,
    required this.activeIcon,
    required this.label,
    required this.selected,
    required this.badgeCount,
    required this.onTap,
  });

  final IconData icon;
  final IconData activeIcon;
  final String label;
  final bool selected;
  final int badgeCount;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 240),
        curve: Curves.easeOutCubic,
        decoration: BoxDecoration(
          gradient: selected ? AppGradients.ocean : null,
          borderRadius: BorderRadius.circular(22),
          boxShadow: selected
              ? [
                  BoxShadow(
                    color: AppColors.accent.withValues(alpha: 0.34),
                    blurRadius: 12,
                    offset: const Offset(0, 3),
                  ),
                ]
              : null,
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(
                  selected ? activeIcon : icon,
                  size: 21,
                  color: selected
                      ? Colors.white
                      : Colors.white.withValues(alpha: 0.62),
                ),
                Positioned(
                  right: -9,
                  top: -5,
                  child: AnimatedScale(
                    scale: badgeCount > 0 ? 1.0 : 0.0,
                    duration: const Duration(milliseconds: 240),
                    curve: Curves.easeOutBack,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 5,
                        vertical: 1.5,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFDE047),
                        borderRadius: BorderRadius.circular(999),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(0xFFFDE047).withValues(alpha: 0.45),
                            blurRadius: 8,
                          ),
                        ],
                      ),
                      child: Text(
                        badgeCount > 9 ? '9+' : '$badgeCount',
                        style: const TextStyle(
                          fontSize: 9,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF3B2F00),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 2.5),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: selected ? FontWeight.w800 : FontWeight.w500,
                color: selected
                    ? Colors.white
                    : Colors.white.withValues(alpha: 0.62),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
