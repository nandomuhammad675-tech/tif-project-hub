import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/api.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Halaman Detail Project & Tiket Digital Terklaim milik akun/kelompok aktif.
/// Menampilkan tiket resmi Project War, ringkasan project, anggota tim, serta
/// panduan langkah selanjutnya yang ringkas dan mudah dipahami mahasiswa.
class ClaimedProjectDetailPage extends StatefulWidget {
  const ClaimedProjectDetailPage({
    super.key,
    required this.authController,
    required this.projectController,
  });

  final AuthController authController;
  final ProjectController projectController;

  @override
  State<ClaimedProjectDetailPage> createState() =>
      _ClaimedProjectDetailPageState();
}

class _ClaimedProjectDetailPageState extends State<ClaimedProjectDetailPage> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _claim;
  Project? _project;

  @override
  void initState() {
    super.initState();
    _loadClaim();
  }

  Future<void> _loadClaim() async {
    if (mounted) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final res = await widget.authController.api.get('/claims/mine');
      if (!mounted) return;
      final rawClaim = res['claim'];
      final rawProject = res['project'];
      setState(() {
        _claim = rawClaim is Map<String, dynamic> ? rawClaim : null;
        _project = rawProject is Map<String, dynamic>
            ? Project.fromJson(rawProject)
            : null;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = tr(
          'Gagal memuat detail klaim project. Tarik ke bawah untuk coba lagi.',
          'Failed to load claimed project details. Pull down to retry.',
        );
        _loading = false;
      });
    }
  }

  String _formatClaimDate(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '-';
    final dt = DateTime.tryParse(raw.trim().replaceFirst(' ', 'T'));
    if (dt == null) return raw.trim();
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
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hh:$mm WIB';
  }

  void _copyTicket(String code) {
    if (code.trim().isEmpty) return;
    Clipboard.setData(ClipboardData(text: code.trim()));
    showAppToast(
      context,
      tr('Kode tiket $code berhasil disalin.', 'Ticket code $code copied.'),
      type: AppToastType.success,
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
        final user = widget.authController.user;
        final fallbackCode = widget.projectController.activeTicketCode ??
            widget.authController.activeTicketCode ??
            '';
        final fallbackTitle = widget.authController.activeClaimTitle ?? '';

        final ticketCode = (_claim?['ticket_code']?.toString().trim().isNotEmpty ==
                true)
            ? _claim!['ticket_code'].toString().trim()
            : fallbackCode;
        final projectTitle =
            (_claim?['project_title']?.toString().trim().isNotEmpty == true)
                ? _claim!['project_title'].toString().trim()
                : (_project?.title ?? fallbackTitle);
        final hasClaimData = _claim != null || ticketCode.isNotEmpty;

        return Scaffold(
          backgroundColor: AppColors.bg,
          body: Column(
            children: [
              _buildPinnedHeader(context),
              Expanded(
                child: RefreshIndicator(
                  color: AppColors.primary,
                  onRefresh: _loadClaim,
                  child: _loading && !hasClaimData
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: [
                            SizedBox(
                              height: 340,
                              child: Center(
                                child: TifHubLoader(
                                  size: 56,
                                  label: tr(
                                    'Memuat tiket & detail project...',
                                    'Loading ticket & project details...',
                                  ),
                                ),
                              ),
                            ),
                          ],
                        )
                      : !hasClaimData
                          ? _buildEmptyState(context)
                          : ListView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.fromLTRB(
                                16,
                                14,
                                16,
                                28,
                              ),
                              children: [
                                if (_loading)
                                  Padding(
                                    padding: const EdgeInsets.only(bottom: 10),
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(99),
                                      child: const LinearProgressIndicator(
                                        minHeight: 2.5,
                                        color: AppColors.primary,
                                        backgroundColor: AppColors.tintSoft,
                                      ),
                                    ),
                                  ),
                                if (_error != null) ...[
                                  Container(
                                    margin: const EdgeInsets.only(bottom: 12),
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: AppColors.warnBg,
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(
                                        color: AppColors.warnBorder,
                                      ),
                                    ),
                                    child: Text(
                                      _error!,
                                      style: const TextStyle(
                                        fontSize: 12.2,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.warnText,
                                      ),
                                    ),
                                  ),
                                ],
                                RevealSlideFade(
                                  delayMs: 20,
                                  offsetY: 12,
                                  child: _buildTicketHeroCard(
                                    ticketCode: ticketCode,
                                    projectTitle: projectTitle,
                                  ),
                                ),
                                const SizedBox(height: 14),
                                RevealSlideFade(
                                  delayMs: 70,
                                  offsetY: 12,
                                  child: _buildProjectSummaryCard(
                                    context,
                                    projectTitle: projectTitle,
                                  ),
                                ),
                                const SizedBox(height: 14),
                                RevealSlideFade(
                                  delayMs: 110,
                                  offsetY: 12,
                                  child: _buildTeamCard(context, user),
                                ),
                                const SizedBox(height: 14),
                                RevealSlideFade(
                                  delayMs: 150,
                                  offsetY: 12,
                                  child: _buildNextStepsCard(),
                                ),
                              ],
                            ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildPinnedHeader(BuildContext context) {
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
      child: SafeArea(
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
                      tr('Project Terklaim', 'Claimed Project'),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.3,
                        height: 1.15,
                      ),
                    ),
                    const SizedBox(height: 2.5),
                    Text(
                      tr(
                        'Tiket digital resmi & ringkasan project aktifmu',
                        'Your official digital ticket & active project summary',
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.82),
                        fontSize: 11.4,
                        fontWeight: FontWeight.w600,
                        height: 1.25,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(24),
      children: [
        const SizedBox(height: 36),
        Container(
          padding: const EdgeInsets.all(22),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(24),
            border: Border.all(color: AppColors.border),
            boxShadow: AppShadows.soft,
          ),
          child: Column(
            children: [
              const AppDialogBrandBadge(size: 54),
              const SizedBox(height: 14),
              Text(
                tr('Belum Ada Project Terklaim', 'No Claimed Project Yet'),
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 16.5,
                  fontWeight: FontWeight.w800,
                  color: AppColors.ink,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                tr(
                  'Klaim satu project saat Project War dibuka untuk mendapatkan tiket digital resmi di sini.',
                  'Claim a project when Project War opens to receive your official digital ticket here.',
                ),
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 12.8,
                  color: AppColors.muted,
                  height: 1.45,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildTicketHeroCard({
    required String ticketCode,
    required String projectTitle,
  }) {
    final statusRaw = (_claim?['status']?.toString() ?? 'claimed').toLowerCase();
    final isClaimed = statusRaw == 'claimed';
    final claimedAt = _formatClaimDate(_claim?['claimed_at']?.toString());
    final semParts = <String>[
      if ((_claim?['semester_name']?.toString() ?? '').trim().isNotEmpty)
        _claim!['semester_name'].toString().trim(),
      if ((_claim?['academic_year']?.toString() ?? '').trim().isNotEmpty)
        _claim!['academic_year'].toString().trim(),
      if ((_claim?['claimed_term']?.toString() ?? '').trim().isNotEmpty)
        _claim!['claimed_term'].toString().trim(),
    ];
    final periodLabel = semParts.isEmpty ? '-' : semParts.join(' · ');

    Widget metaBox(String label, String val) => Expanded(
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
            decoration: BoxDecoration(
              color: Colors.black.withValues(alpha: 0.20),
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 10.2,
                    fontWeight: FontWeight.w700,
                    color: Colors.white.withValues(alpha: 0.72),
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  val,
                  softWrap: true,
                  style: const TextStyle(
                    fontSize: 11.8,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                    height: 1.32,
                  ),
                ),
              ],
            ),
          ),
        );

    return Container(
      key: const ValueKey('claimed_ticket_hero_card'),
      decoration: BoxDecoration(
        gradient: AppGradients.ticketPass,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: AppColors.accentGlow.withValues(alpha: 0.28)),
        boxShadow: const [
          BoxShadow(
            color: Color(0x2E022533),
            blurRadius: 20,
            offset: Offset(0, 8),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned(
            right: -32,
            top: -36,
            child: IgnorePointer(
              child: Container(
                width: 132,
                height: 132,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      AppColors.accentGlow.withValues(alpha: 0.30),
                      Colors.transparent,
                    ],
                  ),
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 15, 16, 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    const AppBrandIcon(size: 32, borderRadius: 10),
                    const SizedBox(width: 9),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            tr('Tiket Digital Project', 'Digital Project Ticket'),
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 13.5,
                              fontWeight: FontWeight.w800,
                              height: 1.15,
                            ),
                          ),
                          Text(
                            'TIF Hub · Project War',
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.78),
                              fontSize: 10.8,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4.5,
                      ),
                      decoration: BoxDecoration(
                        color: isClaimed
                            ? const Color(0xFF34D399)
                            : Colors.white.withValues(alpha: 0.22),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            isClaimed
                                ? Icons.verified_rounded
                                : Icons.info_outline_rounded,
                            size: 13,
                            color: isClaimed
                                ? const Color(0xFF022C22)
                                : Colors.white,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            isClaimed
                                ? tr('Terklaim', 'Claimed')
                                : statusRaw,
                            style: TextStyle(
                              fontSize: 10.8,
                              fontWeight: FontWeight.w800,
                              color: isClaimed
                                  ? const Color(0xFF022C22)
                                  : Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (projectTitle.trim().isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Text(
                    projectTitle.trim(),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 15.2,
                      fontWeight: FontWeight.w800,
                      height: 1.25,
                      letterSpacing: -0.2,
                    ),
                  ),
                ],
                const SizedBox(height: 11),
                // Kotak kode tiket utama + tombol salin cepat
                Container(
                  padding: const EdgeInsets.fromLTRB(14, 12, 12, 12),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.26),
                    ),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              tr('KODE TIKET RESMI', 'OFFICIAL TICKET CODE'),
                              style: TextStyle(
                                fontSize: 9.8,
                                letterSpacing: 0.8,
                                fontWeight: FontWeight.w800,
                                color: Colors.white.withValues(alpha: 0.78),
                              ),
                            ),
                            const SizedBox(height: 3),
                            SelectableText(
                              ticketCode.isEmpty ? '-' : ticketCode,
                              key: const ValueKey('claimed_ticket_code'),
                              style: const TextStyle(
                                fontSize: 19,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                                letterSpacing: 0.6,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      TapScale(
                        onTap: () => _copyTicket(ticketCode),
                        child: Container(
                          key: const ValueKey('claimed_copy_ticket_btn'),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 11,
                            vertical: 8,
                          ),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(
                                Icons.copy_rounded,
                                size: 15,
                                color: AppColors.primaryDark,
                              ),
                              const SizedBox(width: 5),
                              Text(
                                tr('Salin', 'Copy'),
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.primaryDark,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                IntrinsicHeight(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      metaBox(
                        tr('Waktu Klaim', 'Claimed At'),
                        claimedAt,
                      ),
                      const SizedBox(width: 9),
                      metaBox(
                        tr('Periode Aktif', 'Active Period'),
                        periodLabel,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProjectSummaryCard(
    BuildContext context, {
    required String projectTitle,
  }) {
    final project = _project;
    final categoryName = _claim?['category_name']?.toString() ??
        project?.categoryName;
    final courseName = _claim?['course_name']?.toString() ??
        project?.courseName;
    final semesterName = _claim?['semester_name']?.toString() ??
        project?.semesterName;
    final vis = categoryVisualFor(categoryName);
    final thumbUrl = project != null
        ? widget.projectController.resolveMediaUrl(project.thumbnailUrl)
        : '';
    final projectId = project?.id ??
        (_claim?['project_id'] as num?)?.toInt() ??
        widget.authController.activeClaimProjectId;

    return Container(
      key: const ValueKey('claimed_project_summary_card'),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header gambar / artwork kategori
          SizedBox(
            height: 148,
            child: thumbUrl.isNotEmpty
                ? Image.network(
                    thumbUrl,
                    fit: BoxFit.cover,
                    errorBuilder: (_, _, _) => ThumbPlaceholder(
                      categoryName: categoryName,
                      iconSize: 38,
                    ),
                  )
                : ThumbPlaceholder(
                    categoryName: categoryName,
                    iconSize: 38,
                  ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    if (categoryName != null && categoryName.isNotEmpty)
                      BadgePill(
                        text: categoryName,
                        bg: vis.softBg,
                        fg: vis.accent,
                        icon: vis.icon,
                      ),
                    if (semesterName != null && semesterName.isNotEmpty)
                      BadgePill(
                        text: semesterName,
                        bg: AppColors.surfaceSoft,
                        fg: AppColors.body,
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  projectTitle.isEmpty ? '-' : projectTitle,
                  style: const TextStyle(
                    fontSize: 17.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                    height: 1.25,
                    letterSpacing: -0.3,
                  ),
                ),
                if ((project?.shortDesc ?? '').trim().isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    project!.shortDesc!.trim(),
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppColors.muted,
                      height: 1.48,
                    ),
                  ),
                ],
                if (courseName != null && courseName.trim().isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 9,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEAF7FB),
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(
                        color: AppColors.primary.withValues(alpha: 0.16),
                      ),
                    ),
                    child: Row(
                      children: [
                        const Icon(
                          Icons.school_rounded,
                          size: 17,
                          color: AppColors.primary,
                        ),
                        const SizedBox(width: 9),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                tr('Mata Kuliah', 'Course'),
                                style: const TextStyle(
                                  fontSize: 10.6,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.muted,
                                ),
                              ),
                              Text(
                                courseName.trim(),
                                softWrap: true,
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.ink,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                if (project != null && project.technologies.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: project.technologies
                        .map(
                          (t) => Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: vis.softBg,
                              borderRadius: BorderRadius.circular(9),
                              border: Border.all(
                                color: vis.accent.withValues(alpha: 0.20),
                              ),
                            ),
                            child: Text(
                              t,
                              style: TextStyle(
                                fontSize: 11.4,
                                fontWeight: FontWeight.w800,
                                color: vis.accent,
                              ),
                            ),
                          ),
                        )
                        .toList(),
                  ),
                ],
                if (projectId != null && projectId > 0) ...[
                  const SizedBox(height: 16),
                  OceanGradientButton(
                    key: const ValueKey('claimed_open_full_project_btn'),
                    label: tr(
                      'Buka Detail Project Lengkap',
                      'Open Full Project Details',
                    ),
                    trailingIcon: Icons.arrow_forward_rounded,
                    height: 46,
                    compact: true,
                    onPressed: () {
                      final target = project ??
                          Project.fromJson({
                            'id': projectId,
                            'title': projectTitle,
                            'slug': '',
                            'category_name': categoryName,
                            'semester_name': semesterName,
                          });
                      openProjectDetail(
                        context,
                        project: target,
                        authController: widget.authController,
                        projectController: widget.projectController,
                      );
                    },
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTeamCard(BuildContext context, UserProfile? user) {
    final groupName = _claim?['group_name']?.toString().trim();
    final studentName =
        _claim?['student_name']?.toString().trim() ?? user?.name ?? '-';
    final studentNim = _claim?['student_nim']?.toString().trim() ?? user?.nim;
    final rawMembers = _claim?['members'];
    final members = rawMembers is List
        ? rawMembers.whereType<Map<String, dynamic>>().toList()
        : <Map<String, dynamic>>[];

    return Container(
      key: const ValueKey('claimed_team_card'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: AppColors.tintSoft,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: const Icon(
                  Icons.groups_rounded,
                  size: 18,
                  color: AppColors.primaryDark,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      (groupName != null && groupName.isNotEmpty)
                          ? tr('Kelompok Pemilik Klaim', 'Claiming Group')
                          : tr('Pemilik Klaim', 'Claim Owner'),
                      style: const TextStyle(
                        fontSize: 11.2,
                        fontWeight: FontWeight.w700,
                        color: AppColors.muted,
                      ),
                    ),
                    Text(
                      (groupName != null && groupName.isNotEmpty)
                          ? groupName
                          : studentName,
                      softWrap: true,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                      ),
                    ),
                  ],
                ),
              ),
              if (user?.isStudent == true)
                TextButton(
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 10),
                    minimumSize: const Size(0, 34),
                  ),
                  onPressed: () => openEditProfilePage(
                    context,
                    authController: widget.authController,
                    projectController: widget.projectController,
                    initialTab: 2,
                  ),
                  child: Text(
                    tr('Kelola', 'Manage'),
                    style: const TextStyle(
                      fontSize: 12.2,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 12),
          if (members.isNotEmpty) ...[
            for (var i = 0; i < members.length; i++) ...[
              if (i > 0) const SizedBox(height: 8),
              _buildMemberRow(members[i]),
            ],
          ] else
            _buildMemberRow({
              'name': studentName,
              'nim': studentNim,
              'role_in_project': tr('Pemilik', 'Owner'),
            }),
        ],
      ),
    );
  }

  Widget _buildMemberRow(Map<String, dynamic> m) {
    final name = (m['name']?.toString().trim().isNotEmpty == true)
        ? m['name'].toString().trim()
        : '-';
    final nim = m['nim']?.toString().trim();
    final role = (m['role_in_project']?.toString().trim().isNotEmpty == true)
        ? m['role_in_project'].toString().trim()
        : 'Anggota';
    final isLeader = role.toLowerCase() == 'ketua' ||
        role.toLowerCase() == 'leader';

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
      decoration: BoxDecoration(
        color: isLeader ? AppColors.warnBg : AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isLeader ? AppColors.warnBorder : AppColors.border,
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              gradient: isLeader ? AppGradients.leaderAmber : AppGradients.ocean,
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(
              isLeader ? Icons.star_rounded : Icons.person_outline_rounded,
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
                  name,
                  softWrap: true,
                  style: const TextStyle(
                    fontSize: 13.2,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                if (nim != null && nim.isNotEmpty)
                  Text(
                    nim,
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
          BadgePill(
            text: role,
            bg: isLeader ? const Color(0xFFFEF3C7) : Colors.white,
            fg: isLeader ? AppColors.warnText : AppColors.primaryDark,
            fontSize: 10.4,
          ),
        ],
      ),
    );
  }

  Widget _buildNextStepsCard() {
    final steps = <(String, String, String)>[
      (
        '01',
        tr('Simpan Kode Tiket Resmi', 'Keep Your Ticket Code'),
        tr(
          'Gunakan kode tiket di atas sebagai bukti klaim sah saat verifikasi dengan dosen atau admin.',
          'Use the ticket code above as official proof during lecturer or admin verification.',
        ),
      ),
      (
        '02',
        tr('Pastikan Anggota Kelompok Lengkap', 'Verify Group Members'),
        tr(
          'Cek daftar anggota di atas atau buka menu Kelola Kelompok jika ada anggota yang belum masuk.',
          'Review your member list above or open Manage Group if any teammate has not joined yet.',
        ),
      ),
      (
        '03',
        tr('Mulai Pengerjaan & Dokumentasi', 'Start Building & Documenting'),
        tr(
          'Pelajari deskripsi, teknologi, dan tautan referensi pada halaman detail project lengkap.',
          'Review the full description, tech stack, and reference links on the full project page.',
        ),
      ),
    ];

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: AppColors.successBg,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(
                  Icons.checklist_rounded,
                  size: 17,
                  color: AppColors.successDark,
                ),
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Text(
                  tr('Langkah Selanjutnya', 'Next Steps'),
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          for (var i = 0; i < steps.length; i++) ...[
            if (i > 0) const SizedBox(height: 9),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 26,
                  height: 26,
                  decoration: BoxDecoration(
                    gradient: AppGradients.ocean,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  alignment: Alignment.center,
                  child: Text(
                    steps[i].$1,
                    style: const TextStyle(
                      fontSize: 10.6,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        steps[i].$2,
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        steps[i].$3,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.muted,
                          height: 1.4,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
