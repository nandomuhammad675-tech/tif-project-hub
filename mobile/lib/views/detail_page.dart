import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart' show MissingPluginException;
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../controllers/auth_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Validasi & normalisasi URL eksternal agar hanya skema `http`/`https` yang dibuka.
Uri? parseSafeExternalUrl(String raw) {
  final trimmed = raw.trim();
  if (trimmed.isEmpty) return null;
  final hasScheme = RegExp(r'^[a-zA-Z][a-zA-Z0-9+.-]*:').hasMatch(trimmed);
  final candidate = hasScheme ? trimmed : 'https://$trimmed';
  final uri = Uri.tryParse(candidate);
  if (uri == null) return null;
  final scheme = uri.scheme.toLowerCase();
  if (scheme != 'http' && scheme != 'https') return null;
  if (uri.host.isEmpty) return null;
  return uri;
}

/// Halaman Detail Proyek dengan hero artwork gradien kategori,
/// metrik berwarna lembut, dan bar klaim bawah bergaya aplikasi modern.
class DetailPage extends StatefulWidget {
  const DetailPage({
    super.key,
    required this.projectId,
    required this.authController,
    required this.projectController,
    this.previewProject,
    this.onRequirePasswordChange,
  });

  final int projectId;
  final AuthController authController;
  final ProjectController projectController;
  final Project? previewProject;
  final VoidCallback? onRequirePasswordChange;

  @override
  State<DetailPage> createState() => _DetailPageState();
}

class _DetailPageState extends State<DetailPage> {
  final PageController _pageCtrl = PageController();
  int _galleryIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      widget.projectController.loadDetail(
        widget.projectId,
        preview: widget.previewProject,
      );
    });
  }

  @override
  void dispose() {
    _pageCtrl.dispose();
    super.dispose();
  }

  Future<void> _confirmClaim(Project project) async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        icon: const AppDialogBrandBadge(),
        title: Text(
          tr('Klaim Project Ini?', 'Claim This Project?'),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontWeight: FontWeight.w800,
            fontSize: 18,
            color: AppColors.ink,
          ),
        ),
        content: Text(
          tr(
            'Project "${project.title}" akan diklaim untuk akun/kelompok kamu pada semester aktif dan kamu langsung mendapat kode tiket.',
            'Project "${project.title}" will be claimed for your account/group in the active semester and you will receive a ticket code immediately.',
          ),
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.muted, height: 1.45),
        ),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
        actions: [
          Row(
            children: [
              Expanded(
                flex: 4,
                child: OutlinedButton(
                  onPressed: () => Navigator.of(ctx).pop(false),
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(0, 46),
                    padding: const EdgeInsets.symmetric(horizontal: 10),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Text(
                      tr('Batal', 'Cancel'),
                      maxLines: 1,
                      softWrap: false,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                flex: 5,
                child: OceanGradientButton(
                  label: tr('Ya, Klaim', 'Yes, Claim'),
                  height: 46,
                  compact: true,
                  onPressed: () => Navigator.of(ctx).pop(true),
                ),
              ),
            ],
          ),
        ],
      ),
    );
    if (yes != true || !mounted) return;

    final result = await widget.projectController.claimProject(project.id);
    if (!mounted) return;

    if (result.success) {
      await widget.authController.refreshProfile();
      if (!mounted) return;
      final openTicket = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          backgroundColor: Colors.white,
          surfaceTintColor: Colors.transparent,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(24),
          ),
          icon: const AppDialogBrandBadge(),
          title: Text(
            tr('Klaim Berhasil!', 'Claim Successful!'),
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontWeight: FontWeight.w800,
              fontSize: 19,
              color: AppColors.ink,
            ),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                result.message,
                textAlign: TextAlign.center,
                style: const TextStyle(color: AppColors.muted, height: 1.45),
              ),
              if ((result.ticketCode ?? '').isNotEmpty) ...[
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    gradient: AppGradients.ticketPass,
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Column(
                    children: [
                      Text(
                        tr('KODE TIKET KLAIM', 'CLAIM TICKET CODE'),
                        style: TextStyle(
                          fontSize: 10,
                          letterSpacing: 0.9,
                          fontWeight: FontWeight.w800,
                          color: Colors.white.withValues(alpha: 0.85),
                        ),
                      ),
                      const SizedBox(height: 5),
                      SelectableText(
                        result.ticketCode!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 20,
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
          actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
          actions: [
            Row(
              children: [
                Expanded(
                  flex: 4,
                  child: OutlinedButton(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 44),
                      padding: const EdgeInsets.symmetric(horizontal: 10),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                      ),
                    ),
                    onPressed: () => Navigator.of(ctx).pop(false),
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(
                        tr('Tutup', 'Close'),
                        maxLines: 1,
                        softWrap: false,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 9),
                Expanded(
                  flex: 6,
                  child: OceanGradientButton(
                    label: tr('Detail Tiket', 'View Ticket'),
                    height: 44,
                    compact: true,
                    onPressed: () => Navigator.of(ctx).pop(true),
                  ),
                ),
              ],
            ),
          ],
        ),
      );
      if (openTicket == true && mounted) {
        openClaimedProjectDetail(
          context,
          authController: widget.authController,
          projectController: widget.projectController,
        );
      }
      return;
    }

    showAppToast(context, result.message, type: AppToastType.error);
    // Sinkronkan ulang detail, beranda, dan profil agar status tombol langsung akurat
    // (mis. jika project baru saja diklaim oleh tim/perangkat lain atau klaim aktif sudah ada).
    await Future.wait([
      widget.projectController.loadDetail(project.id, preview: project),
      widget.projectController.loadHome(),
      widget.authController.refreshProfile(),
    ]);
    if (!mounted) return;
    if (result.requiresPasswordChange &&
        widget.onRequirePasswordChange != null) {
      widget.onRequirePasswordChange!();
    }
  }

  Future<void> _toggleWishlist(Project project) async {
    final removing = project.isWishlisted;
    final confirmed = await showAppConfirmDialog(
      context,
      icon: removing
          ? Icons.delete_outline_rounded
          : Icons.bookmark_add_rounded,
      title: removing ? 'Hapus dari Wishlist?' : 'Tambah ke Wishlist?',
      message: removing
          ? 'Project "${project.title}" akan dihapus dari daftar wishlist kamu.'
          : 'Simpan "${project.title}" ke wishlist agar mudah diakses saat Project War?',
      confirmLabel: removing ? 'Ya, Hapus' : 'Ya, Tambah',
      isDanger: removing,
      accentColor: removing ? AppColors.danger : AppColors.warnDark,
    );
    if (!confirmed || !mounted) return;

    final msg = await widget.projectController.toggleWishlist(project.id);
    if (msg != null && mounted) {
      showAppToast(context, msg);
    }
  }

  Future<void> _openExternalLink(String label, String rawUrl) async {
    final uri = parseSafeExternalUrl(rawUrl);
    if (uri == null) {
      if (!mounted) return;
      showAppToast(
        context,
        tr(
          'Tautan $label tidak valid.',
          '$label link is not valid.',
        ),
        type: AppToastType.error,
      );
      return;
    }

    try {
      final modes = kIsWeb
          ? const <LaunchMode>[LaunchMode.platformDefault]
          : const <LaunchMode>[
              LaunchMode.externalApplication,
              LaunchMode.platformDefault,
              LaunchMode.inAppBrowserView,
            ];

      var launched = false;
      Object? lastError;
      for (final mode in modes) {
        try {
          launched = await launchUrl(
            uri,
            mode: mode,
            webOnlyWindowName: '_blank',
          );
          if (launched) break;
        } on MissingPluginException {
          rethrow;
        } catch (e) {
          lastError = e;
        }
      }

      if (!launched && mounted) {
        showAppToast(
          context,
          lastError != null
              ? tr(
                  'Gagal membuka tautan $label di browser.',
                  'Failed to open $label link in browser.',
                )
              : tr(
                  'Tidak dapat membuka tautan $label.',
                  'Unable to open $label link.',
                ),
          type: AppToastType.error,
        );
      }
    } on MissingPluginException {
      if (!mounted) return;
      showAppToast(
        context,
        tr(
          'Perlu build ulang aplikasi (stop lalu flutter run) agar browser aktif.',
          'Please rebuild the app (stop and run flutter run) to enable opening links.',
        ),
        type: AppToastType.error,
      );
    } catch (_) {
      if (!mounted) return;
      showAppToast(
        context,
        tr(
          'Gagal membuka tautan $label di browser.',
          'Failed to open $label link in browser.',
        ),
        type: AppToastType.error,
      );
    }
  }

  String _displayLinkPreview(String rawUrl) {
    final uri = parseSafeExternalUrl(rawUrl);
    if (uri == null) return rawUrl.trim();
    final path = uri.path == '/' ? '' : uri.path;
    final query = uri.hasQuery ? '?${uri.query}' : '';
    return '${uri.host}$path$query';
  }

  Future<void> _openLightbox(List<String> urls, int initialIndex) async {
    if (urls.isEmpty) return;
    await showDialog<void>(
      context: context,
      barrierColor: Colors.black87,
      builder: (_) => _LightboxDialog(urls: urls, initialIndex: initialIndex),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: Listenable.merge([
        widget.authController,
        widget.projectController,
        AppLocale.instance,
      ]),
      builder: (context, _) {
        final pc = widget.projectController;
        final user = widget.authController.user;
        final project = (pc.selectedProject != null &&
                pc.selectedProject!.id == widget.projectId)
            ? pc.selectedProject!
            : widget.previewProject;

        if (project == null) {
          return Scaffold(
            backgroundColor: AppColors.bg,
            appBar: AppBar(),
            body: Center(
              child: TifHubLoader(
                size: 56,
                label: tr('Memuat detail...', 'Loading details...'),
              ),
            ),
          );
        }

        final vis = categoryVisualFor(project.categoryName);
        final gallery = project.galleryUrls
            .map(pc.resolveMediaUrl)
            .where((u) => u.isNotEmpty)
            .toList();
        if (gallery.isNotEmpty && _galleryIndex >= gallery.length) {
          _galleryIndex = 0;
        }

        return Scaffold(
          backgroundColor: AppColors.bg,
          body: Column(
            children: [
              // Header atas TETAP (pinned) dengan bentuk konsisten saat di-scroll.
              _buildPinnedHeader(project, vis),
              Expanded(
                child: RefreshIndicator(
                  color: vis.accent,
                  onRefresh: () => pc.loadDetail(project.id, preview: project),
                  child: CustomScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    slivers: [
                      // Galeri foto utuh (tidak terpotong/tertutup) + auto-slide otomatis.
                      SliverToBoxAdapter(
                        child: _buildAutoGalleryCard(project, gallery, vis),
                      ),
                      SliverToBoxAdapter(
                        child: Container(
                          margin: const EdgeInsets.fromLTRB(16, 6, 16, 24),
                          padding: const EdgeInsets.fromLTRB(18, 18, 18, 22),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(24),
                            border: Border.all(color: AppColors.border),
                            boxShadow: AppShadows.soft,
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              if (pc.isLoadingDetail)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 12),
                                  child: ClipRRect(
                                    borderRadius: BorderRadius.circular(99),
                                    child: LinearProgressIndicator(
                                      minHeight: 2.5,
                                      color: vis.accent,
                                      backgroundColor: vis.softBg,
                                    ),
                                  ),
                                ),
                              RevealSlideFade(
                                delayMs: 30,
                                offsetY: 12,
                                child: _buildHeaderSection(project, vis),
                              ),
                              const SizedBox(height: 16),
                              RevealSlideFade(
                                delayMs: 80,
                                offsetY: 12,
                                child: _buildColorfulMetaGrid(project),
                              ),
                              const Padding(
                                padding: EdgeInsets.symmetric(vertical: 18),
                                child: Divider(height: 1),
                              ),
                              RevealSlideFade(
                                delayMs: 120,
                                offsetY: 12,
                                child: _buildDescriptionSection(project, vis),
                              ),
                              if (project.members.isNotEmpty ||
                                  project.claimInfo != null) ...[
                                const Padding(
                                  padding: EdgeInsets.symmetric(vertical: 18),
                                  child: Divider(height: 1),
                                ),
                                _buildTeamSection(project),
                              ],
                              if ((project.githubUrl ?? '').trim().isNotEmpty ||
                                  (project.demoUrl ?? '').trim().isNotEmpty) ...[
                                const Padding(
                                  padding: EdgeInsets.symmetric(vertical: 18),
                                  child: Divider(height: 1),
                                ),
                                _buildLinksSection(project, vis),
                              ],
                              if (pc.detailErrorMessage != null) ...[
                                const SizedBox(height: 16),
                                Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: AppColors.dangerBg,
                                    borderRadius: BorderRadius.circular(14),
                                  ),
                                  child: Text(
                                    pc.detailErrorMessage!,
                                    style: const TextStyle(
                                      color: AppColors.dangerDark,
                                      fontSize: 12.8,
                                      fontWeight: FontWeight.w600,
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
                ),
              ),
            ],
          ),
          bottomNavigationBar: _buildBottomBar(project, user, pc.isClaiming),
        );
      },
    );
  }

  /// Header atas Detail Project yang tetap (pinned) — menampilkan judul project penuh
  /// hingga 2 baris tanpa pil kategori/semester tambahan agar tidak terpotong.
  Widget _buildPinnedHeader(Project project, CategoryVisual vis) {
    return Container(
      width: double.infinity,
      decoration: const BoxDecoration(
        gradient: AppGradients.auroraHeader,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
        boxShadow: [
          BoxShadow(
            color: Color(0x2E011624),
            blurRadius: 20,
            offset: Offset(0, 8),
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
                width: 140,
                height: 140,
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
                width: 140,
                height: 140,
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
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 13),
              child: Row(
                children: [
                  TapScale(
                    onTap: () => Navigator.of(context).maybePop(),
                    child: Tooltip(
                      message: 'Kembali',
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
                  ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Text(
                      project.title,
                      key: const ValueKey('detail_appbar_title'),
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.25,
                        height: 1.24,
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

  /// Kartu galeri foto utuh dengan bentuk sudut melengkung tetap (digeser manual oleh user).
  Widget _buildAutoGalleryCard(
    Project project,
    List<String> gallery,
    CategoryVisual vis,
  ) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
      child: Container(
        key: const ValueKey('detail_gallery_card'),
        height: 222,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(22),
          border: Border.all(
            color: vis.accent.withValues(alpha: 0.20),
            width: 1.2,
          ),
          boxShadow: AppShadows.card,
        ),
        clipBehavior: Clip.antiAlias,
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (gallery.isEmpty)
              ThumbPlaceholder(
                categoryName: project.categoryName,
                iconSize: 44,
              )
            else
              PageView.builder(
                controller: _pageCtrl,
                itemCount: gallery.length,
                onPageChanged: (i) {
                  if (mounted) setState(() => _galleryIndex = i);
                },
                itemBuilder: (_, i) => GestureDetector(
                  onTap: () => _openLightbox(gallery, i),
                  child: Image.network(
                    gallery[i],
                    fit: BoxFit.cover,
                    loadingBuilder: (context, child, progress) {
                      if (progress == null) return child;
                      return ThumbPlaceholder(
                        categoryName: project.categoryName,
                      );
                    },
                    errorBuilder: (_, _, _) => ThumbPlaceholder(
                      categoryName: project.categoryName,
                    ),
                  ),
                ),
              ),
            if (gallery.isNotEmpty)
              Positioned(
                left: 0,
                right: 0,
                bottom: 0,
                height: 54,
                child: IgnorePointer(
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.bottomCenter,
                        end: Alignment.topCenter,
                        colors: [
                          Colors.black.withValues(alpha: 0.40),
                          Colors.transparent,
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            if (gallery.length > 1)
              Positioned(
                bottom: 13,
                left: 0,
                right: 0,
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: List.generate(
                    gallery.length,
                    (i) => GestureDetector(
                      onTap: () {
                        if (_pageCtrl.hasClients) {
                          _pageCtrl.animateToPage(
                            i,
                            duration: const Duration(milliseconds: 280),
                            curve: Curves.easeOutCubic,
                          );
                        }
                      },
                      child: Container(
                        margin: const EdgeInsets.symmetric(horizontal: 3),
                        width: _galleryIndex == i ? 20 : 6.5,
                        height: 6.5,
                        decoration: BoxDecoration(
                          color: _galleryIndex == i
                              ? Colors.white
                              : Colors.white.withValues(alpha: 0.55),
                          borderRadius: BorderRadius.circular(99),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            if (gallery.isNotEmpty)
              Positioned(
                bottom: 10,
                right: 12,
                child: IgnorePointer(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.54),
                      borderRadius: BorderRadius.circular(999),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.22),
                      ),
                    ),
                    child: Text(
                      '${_galleryIndex + 1}/${gallery.length}',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaderSection(Project project, CategoryVisual vis) {
    final taken = project.isTaken;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: [
            if (taken)
              const BadgePill(
                text: 'Sudah Diklaim',
                bg: AppColors.warnBg,
                fg: AppColors.warnText,
                icon: Icons.lock_outline_rounded,
              )
            else if (!project.isClaimable)
              const BadgePill(
                text: 'Tidak Dibuka',
                bg: AppColors.surfaceSoft,
                fg: AppColors.subtle,
              )
            else
              const BadgePill(
                text: 'Tersedia',
                bg: AppColors.successBg,
                fg: AppColors.successDark,
                pulsingDotColor: AppColors.success,
              ),
            if (project.categoryName != null)
              BadgePill(
                text: project.categoryName!,
                bg: vis.softBg,
                fg: vis.accent,
                icon: vis.icon,
              ),
            if (project.semesterName != null)
              BadgePill(
                text: project.semesterName!,
                bg: AppColors.surfaceSoft,
                fg: AppColors.body,
              ),
          ],
        ),
        const SizedBox(height: 12),
        Text(
          project.title,
          style: const TextStyle(
            fontSize: 21.5,
            fontWeight: FontWeight.w800,
            color: AppColors.ink,
            height: 1.22,
            letterSpacing: -0.45,
          ),
        ),
        if ((project.shortDesc ?? '').isNotEmpty) ...[
          const SizedBox(height: 6),
          Text(
            project.shortDesc!,
            style: const TextStyle(
              fontSize: 13.5,
              color: AppColors.muted,
              height: 1.5,
            ),
          ),
        ],
      ],
    );
  }

  /// Grid metrik 2x2 dengan label+ikon di atas & nilai penuh di bawah agar tidak terpotong.
  Widget _buildColorfulMetaGrid(Project project) {
    Widget tile({
      required IconData icon,
      required String label,
      required String val,
      required Color bg,
      required Color accent,
    }) =>
        Expanded(
          child: Container(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 11),
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: accent.withValues(alpha: 0.16)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Row(
                  children: [
                    Container(
                      width: 24,
                      height: 24,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(icon, size: 13.5, color: accent),
                    ),
                    const SizedBox(width: 7),
                    Expanded(
                      child: Text(
                        label,
                        softWrap: true,
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: AppColors.muted,
                          height: 1.2,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 7),
                Text(
                  val,
                  softWrap: true,
                  style: const TextStyle(
                    fontSize: 13.2,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                    height: 1.3,
                  ),
                ),
              ],
            ),
          ),
        );

    return Column(
      children: [
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              tile(
                icon: Icons.school_rounded,
                label: tr('Mata Kuliah', 'Course'),
                val: project.courseName ?? '-',
                bg: const Color(0xFFEAF7FB),
                accent: AppColors.primary,
              ),
              const SizedBox(width: 9),
              tile(
                icon: Icons.calendar_month_rounded,
                label: tr('Tahun Ajaran', 'Academic Year'),
                val: project.academicYear ?? '-',
                bg: AppColors.indigoBg,
                accent: AppColors.indigo,
              ),
            ],
          ),
        ),
        const SizedBox(height: 9),
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              tile(
                icon: Icons.visibility_rounded,
                label: tr('Dilihat', 'Views'),
                val: tr(
                  '${project.viewCount} kali',
                  '${project.viewCount} views',
                ),
                bg: AppColors.successBg,
                accent: AppColors.successDark,
              ),
              const SizedBox(width: 9),
              tile(
                icon: Icons.groups_rounded,
                label: tr('Anggota', 'Members'),
                val: tr(
                  '${project.memberCount} orang',
                  '${project.memberCount} people',
                ),
                bg: AppColors.warnBg,
                accent: AppColors.warnDark,
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildDescriptionSection(Project project, CategoryVisual vis) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          tr('Tentang Project', 'About Project'),
          style: const TextStyle(
            fontSize: 15.5,
            fontWeight: FontWeight.w800,
            color: AppColors.ink,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          project.description.isEmpty ? '-' : project.description,
          style: const TextStyle(
            fontSize: 13.8,
            color: AppColors.body,
            height: 1.68,
          ),
        ),
        if (project.technologies.isNotEmpty) ...[
          const SizedBox(height: 16),
          Text(
            tr('Teknologi', 'Tech Stack'),
            style: const TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w800,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 7,
            runSpacing: 7,
            children: project.technologies
                .map(
                  (t) => Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 11,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: vis.softBg,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: vis.accent.withValues(alpha: 0.22),
                      ),
                    ),
                    child: Text(
                      t,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: vis.accent,
                      ),
                    ),
                  ),
                )
                .toList(),
          ),
        ],
      ],
    );
  }

  Widget _buildTeamSection(Project project) {
    final claim = project.claimInfo;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 8,
          runSpacing: 6,
          crossAxisAlignment: WrapCrossAlignment.center,
          alignment: WrapAlignment.spaceBetween,
          children: [
            Text(
              tr('Tim & Klaim', 'Team & Claim'),
              style: const TextStyle(
                fontSize: 15.5,
                fontWeight: FontWeight.w800,
                color: AppColors.ink,
              ),
            ),
            if (claim?.groupName != null)
              BadgePill(
                text: claim!.groupName!,
                bg: AppColors.tint,
                fg: AppColors.primaryDark,
              ),
          ],
        ),
        if (claim != null && claim.isMine && claim.ticketCode.isNotEmpty) ...[
          const SizedBox(height: 10),
          DigitalTicketPass(
            ticketCode: claim.ticketCode,
            projectTitle: project.title,
            onTap: () => openClaimedProjectDetail(
              context,
              authController: widget.authController,
              projectController: widget.projectController,
            ),
          ),
        ],
        if (project.members.isNotEmpty) ...[
          const SizedBox(height: 10),
          for (var i = 0; i < project.members.length; i++) ...[
            if (i > 0) const SizedBox(height: 8),
            _MemberTile(member: project.members[i]),
          ],
        ],
      ],
    );
  }

  Widget _buildLinksSection(Project project, CategoryVisual vis) {
    final githubUrl = (project.githubUrl ?? '').trim();
    final demoUrl = (project.demoUrl ?? '').trim();

    Widget linkCard({
      required Key key,
      required IconData icon,
      required String label,
      required String url,
      required Color accent,
      required Color bg,
    }) {
      return TapScale(
        onTap: () => _openExternalLink(label, url),
        child: Container(
          key: key,
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: accent.withValues(alpha: 0.24)),
          ),
          child: Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: accent.withValues(alpha: 0.16)),
                ),
                child: Icon(icon, size: 19, color: accent),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: const TextStyle(
                        fontSize: 13.8,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 2.5),
                    Text(
                      _displayLinkPreview(url),
                      softWrap: true,
                      style: const TextStyle(
                        fontSize: 11.6,
                        fontWeight: FontWeight.w600,
                        color: AppColors.muted,
                        height: 1.3,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: accent.withValues(alpha: 0.18)),
                ),
                child: Icon(
                  Icons.open_in_new_rounded,
                  size: 16,
                  color: accent,
                ),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          tr('Tautan', 'Links'),
          style: const TextStyle(
            fontSize: 15.5,
            fontWeight: FontWeight.w800,
            color: AppColors.ink,
          ),
        ),
        const SizedBox(height: 10),
        if (githubUrl.isNotEmpty)
          linkCard(
            key: const ValueKey('detail_link_github'),
            icon: Icons.code_rounded,
            label: 'GitHub',
            url: githubUrl,
            accent: vis.accent,
            bg: vis.softBg,
          ),
        if (githubUrl.isNotEmpty && demoUrl.isNotEmpty)
          const SizedBox(height: 9),
        if (demoUrl.isNotEmpty)
          linkCard(
            key: const ValueKey('detail_link_demo'),
            icon: Icons.public_rounded,
            label: 'Demo/Hosted URL',
            url: demoUrl,
            accent: AppColors.primaryDark,
            bg: AppColors.tintSoft,
          ),
      ],
    );
  }

  Widget _buildBottomBar(Project project, UserProfile? user, bool claiming) {
    String? reason;
    if (user == null || !user.isStudent) {
      reason = tr(
        'Mode pratinjau (khusus mahasiswa)',
        'Preview mode (students only)',
      );
    } else if (project.claimInfo?.isMine == true) {
      reason = tr(
        'Project ini sudah kamu klaim',
        'You already claimed this project',
      );
    } else if (project.isTaken) {
      reason = tr(
        'Sudah diklaim mahasiswa lain',
        'Already claimed by another student',
      );
    } else if (!project.warActive) {
      reason = tr('Project War belum dibuka', 'Project War is not open yet');
    } else if (!project.isClaimable) {
      reason = tr('Belum dibuka untuk klaim', 'Not open for claiming yet');
    } else if (project.hasUserClaim) {
      reason = tr(
        'Kamu sudah punya tiket aktif',
        'You already have an active ticket',
      );
    } else if (!project.semesterMatches) {
      reason = tr('Semester tidak sesuai', 'Semester does not match');
    }

    final mine = project.claimInfo?.isMine == true;
    final isStudent = user?.isStudent == true;

    Widget wishlistActionBtn() {
      final wished = project.isWishlisted;
      return TapScale(
        onTap: () => _toggleWishlist(project),
        child: AnimatedContainer(
          key: const ValueKey('detail_wishlist_button'),
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOutCubic,
          width: double.infinity,
          height: 45,
          padding: const EdgeInsets.symmetric(horizontal: 14),
          decoration: BoxDecoration(
            gradient: wished ? AppGradients.leaderAmber : AppGradients.ocean,
            borderRadius: BorderRadius.circular(14),
            boxShadow: [
              BoxShadow(
                color: (wished ? AppColors.warn : AppColors.primary)
                    .withValues(alpha: 0.28),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                wished ? Icons.bookmark_rounded : Icons.bookmark_add_rounded,
                size: 18.5,
                color: Colors.white,
              ),
              const SizedBox(width: 7),
              Text(
                wished
                    ? tr('Tersimpan di Wishlist', 'Saved in Wishlist')
                    : tr('Tambah Wishlist', 'Add to Wishlist'),
                style: const TextStyle(
                  fontSize: 13.4,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
            ],
          ),
        ),
      );
    }

    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: AppColors.borderSoft)),
        boxShadow: [
          BoxShadow(
            color: Color(0x12022533),
            blurRadius: 14,
            offset: Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (project.canClaim)
                OceanGradientButton(
                  label: claiming
                      ? tr('Memproses…', 'Processing…')
                      : tr('Klaim Project', 'Claim Project'),
                  leadingIcon: Icons.confirmation_number_outlined,
                  height: 46,
                  compact: true,
                  loading: claiming,
                  onPressed: claiming ? null : () => _confirmClaim(project),
                )
              else if (mine)
                TapScale(
                  onTap: () => openClaimedProjectDetail(
                    context,
                    authController: widget.authController,
                    projectController: widget.projectController,
                  ),
                  child: Container(
                    key: const ValueKey('detail_war_status_banner'),
                    constraints: const BoxConstraints(minHeight: 46),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.successBg,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppColors.successBorder),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.verified_rounded,
                          size: 18,
                          color: AppColors.successDark,
                        ),
                        const SizedBox(width: 7),
                        Flexible(
                          child: Text(
                            tr(
                              'Project Terklaim · Lihat Tiket & Detail',
                              'Project Claimed · View Ticket & Details',
                            ),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 12.8,
                              fontWeight: FontWeight.w800,
                              color: AppColors.successDark,
                            ),
                          ),
                        ),
                        const SizedBox(width: 5),
                        const Icon(
                          Icons.arrow_forward_ios_rounded,
                          size: 13,
                          color: AppColors.successDark,
                        ),
                      ],
                    ),
                  ),
                )
              else
                Container(
                  key: const ValueKey('detail_war_status_banner'),
                  constraints: const BoxConstraints(minHeight: 44),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 9,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(
                        Icons.info_outline_rounded,
                        size: 17,
                        color: AppColors.muted,
                      ),
                      const SizedBox(width: 6),
                      Flexible(
                        child: Text(
                          reason ?? tr('Tidak tersedia', 'Unavailable'),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 12.6,
                            fontWeight: FontWeight.w700,
                            color: AppColors.body,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              if (isStudent && !mine) ...[
                const SizedBox(height: 8),
                wishlistActionBtn(),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _MemberTile extends StatelessWidget {
  const _MemberTile({required this.member});

  final ProjectMember member;

  @override
  Widget build(BuildContext context) {
    final leader = member.isLeader;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
      decoration: BoxDecoration(
        color: leader ? AppColors.warnBg : AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: leader ? AppColors.warnBorder : AppColors.border,
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              gradient: leader ? AppGradients.leaderAmber : AppGradients.ocean,
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(
              leader ? Icons.star_rounded : Icons.person_outline_rounded,
              size: 17,
              color: Colors.white,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  member.name,
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                if (member.nim != null)
                  Text(
                    member.nim!,
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: AppColors.muted,
                    ),
                  ),
              ],
            ),
          ),
          BadgePill(
            text: member.roleInProject,
            bg: leader ? const Color(0xFFFEF3C7) : Colors.white,
            fg: leader ? AppColors.warnText : AppColors.primaryDark,
          ),
        ],
      ),
    );
  }
}

class _LightboxDialog extends StatefulWidget {
  const _LightboxDialog({required this.urls, required this.initialIndex});

  final List<String> urls;
  final int initialIndex;

  @override
  State<_LightboxDialog> createState() => _LightboxDialogState();
}

class _LightboxDialogState extends State<_LightboxDialog> {
  late final PageController _ctrl;
  late int _index;

  @override
  void initState() {
    super.initState();
    _index = widget.initialIndex;
    _ctrl = PageController(initialPage: widget.initialIndex);
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Dialog.fullscreen(
      backgroundColor: Colors.black,
      child: Stack(
        children: [
          PageView.builder(
            controller: _ctrl,
            itemCount: widget.urls.length,
            onPageChanged: (i) => setState(() => _index = i),
            itemBuilder: (_, i) => InteractiveViewer(
              child: Center(
                child: Image.network(
                  widget.urls[i],
                  fit: BoxFit.contain,
                  errorBuilder: (_, _, _) => const Icon(
                    Icons.broken_image_outlined,
                    color: Colors.white54,
                    size: 48,
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 8, 0),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 6,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white24,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        '${_index + 1} / ${widget.urls.length}',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    const Spacer(),
                    IconButton.filled(
                      style: IconButton.styleFrom(
                        backgroundColor: Colors.white24,
                        foregroundColor: Colors.white,
                      ),
                      icon: const Icon(Icons.close_rounded),
                      onPressed: () => Navigator.of(context).pop(),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
