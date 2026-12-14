import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Katalog proyek bergaya aplikasi modern dengan header gradien melengkung,
/// chip kategori berwarna, dan daftar tile horizontal penuh warna.
class ProjectsPage extends StatefulWidget {
  const ProjectsPage({
    super.key,
    required this.authController,
    required this.projectController,
    required this.searchFocusTrigger,
    this.notificationController,
    this.onNotificationsTap,
  });

  final AuthController authController;
  final ProjectController projectController;
  final ValueNotifier<int> searchFocusTrigger;
  final NotificationController? notificationController;
  final VoidCallback? onNotificationsTap;

  @override
  State<ProjectsPage> createState() => _ProjectsPageState();
}

class _ProjectsPageState extends State<ProjectsPage> {
  final _searchCtrl = TextEditingController();
  final _searchFocus = FocusNode();
  final _scrollCtrl = ScrollController();
  Timer? _searchDebounce;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    widget.searchFocusTrigger.addListener(_focusSearch);
  }

  @override
  void dispose() {
    widget.searchFocusTrigger.removeListener(_focusSearch);
    _searchDebounce?.cancel();
    _searchCtrl.dispose();
    _searchFocus.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _focusSearch() {
    if (!mounted) return;
    _searchFocus.requestFocus();
  }

  void _onScroll() {
    if (!_scrollCtrl.hasClients) return;
    final pos = _scrollCtrl.position;
    if (pos.pixels >= pos.maxScrollExtent - 260) {
      widget.projectController.loadMore();
    }
  }

  void _onSearchChanged(String value) {
    setState(() {});
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 350), () {
      widget.projectController.setSearch(value);
    });
  }

  Future<void> _refresh() => widget.projectController.loadProjects(refresh: true);

  String _sortLabel(String sort) {
    switch (sort) {
      case 'popular':
        return tr('Populer', 'Popular');
      case 'title':
        return 'A-Z';
      default:
        return tr('Terbaru', 'Newest');
    }
  }

  Future<void> _openFilterSheet() async {
    final pc = widget.projectController;
    var semId = pc.selectedSemesterId;
    var avail = pc.availability;
    var sort = pc.sort;

    Widget label(String text) => Padding(
          padding: const EdgeInsets.only(top: 16, bottom: 9),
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

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final hasSheetChanges =
              semId != null || avail.isNotEmpty || sort != 'newest';
          return SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          gradient: AppGradients.ocean,
                          borderRadius: BorderRadius.circular(13),
                          boxShadow: AppShadows.coloredGlow(AppColors.primary),
                        ),
                        child: const Icon(
                          Icons.tune_rounded,
                          size: 19,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(width: 11),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Filter & Urutkan',
                              style: TextStyle(
                                fontSize: 17.5,
                                fontWeight: FontWeight.w800,
                                color: AppColors.ink,
                                letterSpacing: -0.3,
                              ),
                            ),
                            Text(
                              'Saring project sesuai kebutuhanmu',
                              style: TextStyle(
                                fontSize: 11.8,
                                fontWeight: FontWeight.w600,
                                color: AppColors.muted,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      TapScale(
                        onTap: hasSheetChanges
                            ? () => setSheetState(() {
                                  semId = null;
                                  avail = '';
                                  sort = 'newest';
                                })
                            : null,
                        child: AnimatedContainer(
                          duration: const Duration(milliseconds: 200),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 11,
                            vertical: 7,
                          ),
                          decoration: BoxDecoration(
                            color: hasSheetChanges
                                ? AppColors.dangerBg
                                : AppColors.surfaceSoft,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(
                              color: hasSheetChanges
                                  ? AppColors.danger.withValues(alpha: 0.35)
                                  : AppColors.border,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.restart_alt_rounded,
                                size: 15,
                                color: hasSheetChanges
                                    ? AppColors.dangerDark
                                    : AppColors.subtle,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                'Reset Filter',
                                style: TextStyle(
                                  fontSize: 11.8,
                                  fontWeight: FontWeight.w800,
                                  color: hasSheetChanges
                                      ? AppColors.dangerDark
                                      : AppColors.subtle,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  label('STATUS KETERSEDIAAN'),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilterPill(
                        label: 'Semua',
                        selected: avail == '',
                        onTap: () => setSheetState(() => avail = ''),
                      ),
                      FilterPill(
                        label: 'Tersedia',
                        selected: avail == 'available',
                        accentColor: AppColors.successDark,
                        activeGradient: const LinearGradient(
                          colors: [Color(0xFF059669), Color(0xFF14B8A6)],
                        ),
                        onTap: () => setSheetState(() => avail = 'available'),
                      ),
                      FilterPill(
                        label: 'Sudah Diklaim',
                        selected: avail == 'taken',
                        accentColor: AppColors.warnDark,
                        activeGradient: AppGradients.leaderAmber,
                        onTap: () => setSheetState(() => avail = 'taken'),
                      ),
                    ],
                  ),
                  if (pc.semesters.isNotEmpty) ...[
                    label('SEMESTER'),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        FilterPill(
                          label: 'Semua',
                          selected: semId == null,
                          onTap: () => setSheetState(() => semId = null),
                        ),
                        for (final s in pc.semesters)
                          FilterPill(
                            label: s.name,
                            selected: semId == s.id,
                            onTap: () => setSheetState(() => semId = s.id),
                          ),
                      ],
                    ),
                  ],
                  label('URUTKAN'),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilterPill(
                        label: 'Terbaru',
                        selected: sort == 'newest',
                        onTap: () => setSheetState(() => sort = 'newest'),
                      ),
                      FilterPill(
                        label: 'Terpopuler',
                        selected: sort == 'popular',
                        onTap: () => setSheetState(() => sort = 'popular'),
                      ),
                      FilterPill(
                        label: 'Judul A-Z',
                        selected: sort == 'title',
                        onTap: () => setSheetState(() => sort = 'title'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 22),
                  OceanGradientButton(
                    label: tr('Terapkan Filter', 'Apply Filter'),
                    leadingIcon: Icons.check_rounded,
                    height: 48,
                    onPressed: () {
                      Navigator.of(ctx).pop();
                      pc.applyFilters(
                        semesterId: semId,
                        availability: avail,
                        sort: sort,
                      );
                    },
                  ),
                ],
              ),
            ),
          );
        },
      ),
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
        final auth = widget.authController;
        final pc = widget.projectController;

        return Column(
          children: [
            _buildPinnedHeader(pc),
            Expanded(
              child: RefreshIndicator(
                color: AppColors.primary,
                onRefresh: _refresh,
                child: CustomScrollView(
                  controller: _scrollCtrl,
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    if (pc.categories.isNotEmpty)
                      SliverToBoxAdapter(child: _buildCategoryChips(pc)),
                    SliverToBoxAdapter(child: _buildMetaStrip(pc)),
                    if (pc.isLoading && pc.projects.isEmpty)
                      SliverPadding(
                        padding: const EdgeInsets.fromLTRB(16, 4, 16, 102),
                        sliver: SliverList.separated(
                          itemCount: 4,
                          separatorBuilder: (_, _) =>
                              const SizedBox(height: 11),
                          itemBuilder: (_, _) => const ProjectCardSkeleton(),
                        ),
                      )
                    else if (pc.errorMessage != null && pc.projects.isEmpty)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: StateMessage(
                          icon: Icons.wifi_off_rounded,
                          title: 'Gagal memuat project',
                          message: pc.errorMessage!,
                          actionLabel: 'Coba Lagi',
                          onAction: _refresh,
                        ),
                      )
                    else if (pc.projects.isEmpty)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: StateMessage(
                          icon: Icons.search_off_rounded,
                          title: 'Project tidak ditemukan',
                          message:
                              'Coba ganti kata kunci atau reset filter yang aktif.',
                          actionLabel:
                              pc.hasActiveFilters ? 'Reset Filter' : null,
                          onAction: () {
                            _searchCtrl.clear();
                            pc.resetFilters();
                          },
                        ),
                      )
                    else ...[
                      SliverPadding(
                        padding: const EdgeInsets.fromLTRB(16, 4, 16, 18),
                        sliver: SliverList.separated(
                          itemCount: pc.projects.length,
                          separatorBuilder: (_, _) =>
                              const SizedBox(height: 11),
                          itemBuilder: (context, index) {
                            final project = pc.projects[index];
                            return RevealSlideFade(
                              delayMs: (index * 45).clamp(0, 220),
                              offsetY: 14,
                              child: ProjectListTileCard(
                                project: project,
                                thumbnailUrl:
                                    pc.resolveMediaUrl(project.thumbnailUrl),
                                showWishlist: false,
                                onTap: () => openProjectDetail(
                                  context,
                                  project: project,
                                  authController: auth,
                                  projectController: pc,
                                ),
                              ),
                            );
                          },
                        ),
                      ),
                      if (pc.isLoadingMore)
                        const SliverToBoxAdapter(
                          child: Padding(
                            padding: EdgeInsets.only(bottom: 102),
                            child: Center(
                              child: TifHubLoader(size: 36),
                            ),
                          ),
                        )
                      else
                        const SliverToBoxAdapter(child: SizedBox(height: 92)),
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

  Widget _buildPinnedHeader(ProjectController pc) {
    var activeFilterCount = 0;
    if (pc.selectedSemesterId != null) activeFilterCount++;
    if (pc.availability.isNotEmpty) activeFilterCount++;
    if (pc.sort != 'newest') activeFilterCount++;
    final hasExtraFilter = activeFilterCount > 0;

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
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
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
                              color: AppColors.accentGlow.withValues(
                                alpha: 0.25,
                              ),
                              blurRadius: 12,
                            ),
                          ],
                        ),
                        child: const Icon(
                          Icons.auto_awesome_mosaic_rounded,
                          size: 20,
                          color: AppColors.accentGlow,
                        ),
                      ),
                      const SizedBox(width: 11),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              tr('Katalog Project', 'Project Catalog'),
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
                                      color:
                                          Colors.white.withValues(alpha: 0.16),
                                      borderRadius: BorderRadius.circular(999),
                                      border: Border.all(
                                        color: Colors.white
                                            .withValues(alpha: 0.22),
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Container(
                                          width: 5.5,
                                          height: 5.5,
                                          decoration: const BoxDecoration(
                                            color: AppColors.accentGlow,
                                            shape: BoxShape.circle,
                                          ),
                                        ),
                                        const SizedBox(width: 4.5),
                                        Flexible(
                                          child: Text(
                                            pc.hasActiveFilters
                                                ? tr(
                                                    '${pc.total} Project · Filter',
                                                    '${pc.total} Projects · Filtered',
                                                  )
                                                : tr(
                                                    '${pc.total} Project',
                                                    '${pc.total} Projects',
                                                  ),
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
                      if (widget.onNotificationsTap != null) ...[
                        HeaderNotificationBell(
                          buttonKey:
                              const ValueKey('projects_notification_button'),
                          unreadCount:
                              widget.notificationController?.unreadCount ?? 0,
                          onTap: widget.onNotificationsTap!,
                        ),
                        const SizedBox(width: 7),
                      ],
                      TapScale(
                        onTap: _openFilterSheet,
                        child: Tooltip(
                          message: 'Filter & Urutkan Project',
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 11,
                              vertical: 8.5,
                            ),
                            decoration: BoxDecoration(
                              gradient: hasExtraFilter
                                  ? const LinearGradient(
                                      colors: [
                                        Color(0xFFFDE047),
                                        Color(0xFFFACC15),
                                      ],
                                    )
                                  : LinearGradient(
                                      begin: Alignment.topLeft,
                                      end: Alignment.bottomRight,
                                      colors: [
                                        Colors.white.withValues(alpha: 0.22),
                                        Colors.white.withValues(alpha: 0.11),
                                      ],
                                    ),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(
                                color: hasExtraFilter
                                    ? const Color(0xFFFEF08A)
                                    : Colors.white.withValues(alpha: 0.28),
                              ),
                              boxShadow: hasExtraFilter
                                  ? [
                                      BoxShadow(
                                        color: const Color(0xFFFACC15)
                                            .withValues(alpha: 0.35),
                                        blurRadius: 10,
                                        offset: const Offset(0, 3),
                                      ),
                                    ]
                                  : null,
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.tune_rounded,
                                  size: 16.5,
                                  color: hasExtraFilter
                                      ? const Color(0xFF3B2F00)
                                      : Colors.white,
                                ),
                                const SizedBox(width: 5),
                                Text(
                                  'Filter',
                                  style: TextStyle(
                                    fontSize: 11.6,
                                    fontWeight: FontWeight.w800,
                                    color: hasExtraFilter
                                        ? const Color(0xFF3B2F00)
                                        : Colors.white,
                                  ),
                                ),
                                if (hasExtraFilter) ...[
                                  const SizedBox(width: 5),
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 5.5,
                                      vertical: 1,
                                    ),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF3B2F00),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      '$activeFilterCount',
                                      style: const TextStyle(
                                        fontSize: 9.8,
                                        fontWeight: FontWeight.w800,
                                        color: Color(0xFFFDE047),
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                // Garis kaca tipis pemisah bar judul & kolom pencarian.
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
                  child: Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: const [
                        BoxShadow(
                          color: Color(0x1E011624),
                          blurRadius: 12,
                          offset: Offset(0, 4),
                        ),
                      ],
                    ),
                    child: TextField(
                      controller: _searchCtrl,
                      focusNode: _searchFocus,
                      textInputAction: TextInputAction.search,
                      onChanged: _onSearchChanged,
                      onSubmitted: pc.setSearch,
                      decoration: InputDecoration(
                        fillColor: Colors.white,
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 11.5,
                        ),
                        hintText: tr(
                          'Cari judul, teknologi, mata kuliah…',
                          'Search title, tech stack, course…',
                        ),
                        prefixIcon: const Icon(
                          Icons.search_rounded,
                          size: 20,
                          color: AppColors.primary,
                        ),
                        suffixIcon: _searchCtrl.text.isNotEmpty
                            ? IconButton(
                                tooltip: 'Hapus pencarian',
                                icon: const Icon(Icons.close_rounded, size: 18),
                                onPressed: () {
                                  _searchCtrl.clear();
                                  pc.setSearch('');
                                  setState(() {});
                                },
                              )
                            : null,
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(16),
                          borderSide: BorderSide.none,
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(16),
                          borderSide: const BorderSide(
                            color: AppColors.accent,
                            width: 1.8,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCategoryChips(ProjectController pc) {
    final entries = <({
      int? id,
      String label,
      IconData icon,
      Color accent,
      Gradient gradient,
    })>[
      (
        id: null,
        label: 'Semua',
        icon: Icons.apps_rounded,
        accent: AppColors.primaryDark,
        gradient: AppGradients.ocean,
      ),
      for (final cat in pc.categories)
        () {
          final vis = categoryVisualFor(cat.name);
          return (
            id: cat.id,
            label: cat.name,
            icon: vis.icon,
            accent: vis.accent,
            gradient: vis.gradient,
          );
        }(),
    ];

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 10, 16, 4),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        padding: EdgeInsets.zero,
        itemCount: entries.length,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          mainAxisSpacing: 8,
          crossAxisSpacing: 8,
          mainAxisExtent: 40,
        ),
        itemBuilder: (context, index) {
          final item = entries[index];
          final selected = pc.selectedCategoryId == item.id;
          return TapScale(
            onTap: () => pc.setCategory(item.id),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              curve: Curves.easeOutCubic,
              padding: const EdgeInsets.symmetric(horizontal: 10),
              decoration: BoxDecoration(
                gradient: selected ? item.gradient : null,
                color: selected ? null : AppColors.surfaceSoft,
                borderRadius: BorderRadius.circular(13),
                border: Border.all(
                  color: selected
                      ? Colors.transparent
                      : item.accent.withValues(alpha: 0.16),
                ),
                boxShadow: selected
                    ? [
                        BoxShadow(
                          color: item.accent.withValues(alpha: 0.28),
                          blurRadius: 10,
                          offset: const Offset(0, 3),
                        ),
                      ]
                    : null,
              ),
              child: Row(
                children: [
                  Container(
                    width: 24,
                    height: 24,
                    decoration: BoxDecoration(
                      color: selected
                          ? Colors.white.withValues(alpha: 0.22)
                          : item.accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      item.icon,
                      size: 14,
                      color: selected ? Colors.white : item.accent,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      item.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: selected ? Colors.white : AppColors.ink,
                      ),
                    ),
                  ),
                  if (selected)
                    const Icon(
                      Icons.check_circle_rounded,
                      size: 14,
                      color: Colors.white,
                    ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildMetaStrip(ProjectController pc) {
    final onlyAvail = pc.availability == 'available';
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 6, 16, 8),
      child: Row(
        children: [
          Expanded(
            child: TapScale(
              onTap: () {
                pc.applyFilters(
                  semesterId: pc.selectedSemesterId,
                  availability: onlyAvail ? '' : 'available',
                );
              },
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                height: 38,
                padding: const EdgeInsets.symmetric(horizontal: 10),
                decoration: BoxDecoration(
                  color: onlyAvail ? AppColors.successBg : Colors.white,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(
                    color:
                        onlyAvail ? AppColors.successBorder : AppColors.border,
                  ),
                  boxShadow: AppShadows.soft,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      onlyAvail
                          ? Icons.check_circle_rounded
                          : Icons.circle_outlined,
                      size: 15,
                      color:
                          onlyAvail ? AppColors.successDark : AppColors.subtle,
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        tr('Hanya tersedia', 'Available only'),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: onlyAvail
                              ? AppColors.successDark
                              : AppColors.body,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: TapScale(
              onTap: _openFilterSheet,
              child: Container(
                height: 38,
                padding: const EdgeInsets.symmetric(horizontal: 10),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(color: AppColors.border),
                  boxShadow: AppShadows.soft,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(
                      Icons.swap_vert_rounded,
                      size: 15.5,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 5),
                    Flexible(
                      child: Text(
                        '${tr('Urut', 'Sort')}: ${_sortLabel(pc.sort)}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppColors.body,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          if (pc.hasActiveFilters) ...[
            const SizedBox(width: 8),
            TapScale(
              onTap: () {
                _searchCtrl.clear();
                pc.resetFilters();
              },
              child: Container(
                height: 38,
                padding: const EdgeInsets.symmetric(horizontal: 11),
                decoration: BoxDecoration(
                  color: AppColors.dangerBg,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(
                    color: AppColors.danger.withValues(alpha: 0.34),
                  ),
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      Icons.restart_alt_rounded,
                      size: 15,
                      color: AppColors.dangerDark,
                    ),
                    SizedBox(width: 4),
                    Text(
                      'Reset',
                      style: TextStyle(
                        fontSize: 11.8,
                        fontWeight: FontWeight.w800,
                        color: AppColors.dangerDark,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
