import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/api.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'actions.dart';
import 'widgets.dart';

/// Halaman Edit Akun mobile dengan paritas fitur halaman Edit Profil web:
/// - Tab 1: Data Diri (Biodata + Hapus Foto; editable untuk Admin, read-only akademik untuk Mahasiswa)
/// - Tab 2: Keamanan (Ganti Password + meter kekuatan password & indikator kecocokan)
/// - Tab 3: Kelompok (Khusus Mahasiswa: buat/ubah nama kelompok, pilih ketua, cari & undang anggota, kelola undangan & keluarkan anggota)
class EditProfilePage extends StatefulWidget {
  const EditProfilePage({
    super.key,
    required this.authController,
    required this.projectController,
    this.initialTab = 0,
  });

  final AuthController authController;
  final ProjectController projectController;
  final int initialTab;

  @override
  State<EditProfilePage> createState() => _EditProfilePageState();
}

class _EditProfilePageState extends State<EditProfilePage> {
  int _tab = 0;
  bool _loadingOverview = false;
  bool _busyAction = false;
  String? _overviewError;

  // Data tambahan dari `/profile/overview`
  String? _entryTerm;
  String? _academicStatus;
  String _accountStatus = 'active';
  Map<String, dynamic>? _group;
  List<Map<String, dynamic>> _invitations = const [];
  List<Map<String, dynamic>> _pendingInvitations = const [];

  // Form Admin Edit Biodata
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();

  // Form Keamanan (Ganti Password)
  final _curPwCtrl = TextEditingController();
  final _newPwCtrl = TextEditingController();
  final _confirmPwCtrl = TextEditingController();
  bool _obscureCur = true;
  bool _obscureNew = true;
  bool _obscureConfirm = true;
  String? _pwError;

  // Form Kelompok
  final _createGroupCtrl = TextEditingController();
  final _renameGroupCtrl = TextEditingController();
  final _searchStudentCtrl = TextEditingController();
  Timer? _searchDebounce;
  bool _searchingStudents = false;
  String? _searchStudentNote;
  List<Map<String, dynamic>> _searchResults = const [];
  int? _selectedLeaderId;

  @override
  void initState() {
    super.initState();
    final isStudent = widget.authController.user?.isStudent == true;
    final maxTab = isStudent ? 2 : 1;
    _tab = widget.initialTab.clamp(0, maxTab);
    _syncUserFields();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadOverview();
    });
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _curPwCtrl.dispose();
    _newPwCtrl.dispose();
    _confirmPwCtrl.dispose();
    _createGroupCtrl.dispose();
    _renameGroupCtrl.dispose();
    _searchStudentCtrl.dispose();
    super.dispose();
  }

  void _syncUserFields() {
    final user = widget.authController.user;
    if (user == null) return;
    _nameCtrl.text = user.name;
    _emailCtrl.text = user.email;
  }

  Future<void> _loadOverview() async {
    if (_loadingOverview) return;
    setState(() {
      _loadingOverview = true;
      _overviewError = null;
    });

    try {
      final res = await widget.authController.api.get('/profile/overview');
      if (!mounted) return;
      final userMap = res['user'] as Map<String, dynamic>?;
      final groupMap = res['group'] as Map<String, dynamic>?;
      final rawInv = res['invitations'];
      final rawPend = res['pending_invitations'];

      setState(() {
        _entryTerm = userMap?['entry_term']?.toString();
        _academicStatus = userMap?['academic_status']?.toString();
        _accountStatus = (userMap?['status'] ?? 'active').toString();
        if (userMap != null) {
          _nameCtrl.text = (userMap['name'] ?? _nameCtrl.text).toString();
          _emailCtrl.text = (userMap['email'] ?? _emailCtrl.text).toString();
        }
        _group = groupMap;
        if (groupMap != null) {
          _renameGroupCtrl.text = (groupMap['name'] ?? '').toString();
          _selectedLeaderId = (groupMap['leader_id'] as num?)?.toInt();
        } else {
          _selectedLeaderId = null;
        }
        _invitations = rawInv is List
            ? rawInv.whereType<Map<String, dynamic>>().toList()
            : const [];
        _pendingInvitations = rawPend is List
            ? rawPend.whereType<Map<String, dynamic>>().toList()
            : const [];
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _overviewError = e.message);
    } catch (_) {
      if (mounted) {
        setState(() => _overviewError = 'Gagal memuat detail akun.');
      }
    } finally {
      if (mounted) setState(() => _loadingOverview = false);
    }
  }

  void _snack(String message) {
    if (!mounted) return;
    showAppToast(context, message);
  }

  Future<void> _runProfileAction(
    Future<Map<String, dynamic>> Function() request, {
    bool refreshAuth = true,
  }) async {
    if (_busyAction) return;
    setState(() => _busyAction = true);
    try {
      final res = await request();
      final msg = (res['message'] ?? 'Perubahan berhasil disimpan.').toString();
      if (refreshAuth) {
        await widget.authController.refreshProfile();
      }
      await _loadOverview();
      _snack(msg);
    } on ApiException catch (e) {
      _snack(e.message);
    } catch (_) {
      _snack('Terjadi kesalahan saat memproses permintaan.');
    } finally {
      if (mounted) setState(() => _busyAction = false);
    }
  }

  Future<void> _handleRemoveAvatar() async {
    final ok = await showAppConfirmDialog(
      context,
      icon: Icons.delete_outline_rounded,
      title: 'Hapus Foto Profil?',
      message:
          'Foto profil kamu akan dihapus dan diganti kembali dengan inisial nama.',
      confirmLabel: 'Ya, Hapus',
      isDanger: true,
    );
    if (!ok || !mounted) return;
    await _runProfileAction(
      () => widget.authController.api.post('/profile/avatar/remove'),
    );
  }

  Future<void> _handleSaveAdminProfile() async {
    final name = _nameCtrl.text.trim();
    final email = _emailCtrl.text.trim();
    if (name.length < 3) {
      _snack('Nama lengkap minimal 3 karakter.');
      return;
    }
    if (!email.contains('@')) {
      _snack('Format email tidak valid.');
      return;
    }

    final ok = await showAppConfirmDialog(
      context,
      icon: Icons.save_rounded,
      title: 'Simpan Perubahan Akun?',
      message: 'Biodata nama dan email akun kamu akan diperbarui sekarang.',
      confirmLabel: 'Ya, Simpan',
    );
    if (!ok || !mounted) return;

    await _runProfileAction(
      () => widget.authController.api.post('/profile/update', {
        'name': name,
        'email': email,
      }),
    );
  }

  int _passwordStrength(String value) {
    if (value.isEmpty) return 0;
    var score = 0;
    if (value.length >= 8) score++;
    if (RegExp(r'[A-Z]').hasMatch(value) && RegExp(r'[a-z]').hasMatch(value)) {
      score++;
    }
    if (RegExp(r'\d').hasMatch(value)) score++;
    if (RegExp(r'[^A-Za-z0-9]').hasMatch(value) || value.length >= 12) score++;
    return score.clamp(1, 4);
  }

  (String label, Color color) _strengthMeta(int score) {
    return switch (score) {
      1 => ('Lemah', AppColors.danger),
      2 => ('Cukup', AppColors.warn),
      3 => ('Kuat', const Color(0xFF16A34A)),
      4 => ('Sangat Kuat', AppColors.successDark),
      _ => ('-', AppColors.subtle),
    };
  }

  Future<void> _handleChangePassword() async {
    final cur = _curPwCtrl.text;
    final next = _newPwCtrl.text;
    final confirm = _confirmPwCtrl.text;

    if (cur.isEmpty || next.isEmpty || confirm.isEmpty) {
      setState(() => _pwError = 'Semua kolom password wajib diisi.');
      return;
    }
    if (next.length < 8) {
      setState(() => _pwError = 'Password baru minimal 8 karakter.');
      return;
    }
    if (next != confirm) {
      setState(() => _pwError = 'Konfirmasi password baru tidak cocok.');
      return;
    }
    setState(() => _pwError = null);

    final ok = await showAppConfirmDialog(
      context,
      icon: Icons.shield_rounded,
      title: 'Ganti Password Sekarang?',
      message:
          'Pastikan kamu mengingat password baru ini. Sesi login di perangkat ini akan tetap aktif.',
      confirmLabel: 'Ya, Ganti',
    );
    if (!ok || !mounted) return;

    setState(() => _busyAction = true);
    final err = await widget.authController.changePassword(
      currentPassword: cur,
      newPassword: next,
      confirmPassword: confirm,
    );
    if (!mounted) return;
    setState(() => _busyAction = false);

    if (err != null) {
      setState(() => _pwError = err);
      return;
    }
    _curPwCtrl.clear();
    _newPwCtrl.clear();
    _confirmPwCtrl.clear();
    _snack('Password berhasil diganti.');
  }

  void _onSearchStudentsChanged(String raw) {
    _searchDebounce?.cancel();
    final q = raw.trim();
    if (q.length < 2) {
      setState(() {
        _searchResults = const [];
        _searchStudentNote = null;
        _searchingStudents = false;
      });
      return;
    }
    setState(() => _searchingStudents = true);
    _searchDebounce = Timer(const Duration(milliseconds: 350), () async {
      try {
        final res = await widget.authController.api.get(
          '/profile/students/search',
          query: {'q': q},
        );
        if (!mounted) return;
        final rawList = res['results'];
        final list = rawList is List
            ? rawList.whereType<Map<String, dynamic>>().toList()
            : <Map<String, dynamic>>[];
        setState(() {
          _searchResults = list;
          _searchStudentNote = list.isEmpty
              ? (res['message']?.toString() ??
                  'Mahasiswa tidak ditemukan atau sudah tergabung kelompok lain.')
              : null;
        });
      } on ApiException catch (e) {
        if (mounted) {
          setState(() {
            _searchResults = const [];
            _searchStudentNote = e.message;
          });
        }
      } catch (_) {
        if (mounted) {
          setState(() {
            _searchResults = const [];
            _searchStudentNote = 'Gagal mencari mahasiswa.';
          });
        }
      } finally {
        if (mounted) setState(() => _searchingStudents = false);
      }
    });
  }

  String _academicStatusLabel(String? raw) {
    return switch ((raw ?? '').trim().toLowerCase()) {
      'aktif' => 'Aktif',
      'tidak_aktif' => 'Tidak Aktif',
      'mengundurkan_diri' => 'Mengundurkan Diri',
      'belum_membayar_ukt' => 'Belum Membayar UKT',
      _ => 'Belum dilengkapi Admin',
    };
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      body: ListenableBuilder(
        listenable: Listenable.merge([widget.authController, AppLocale.instance]),
        builder: (context, _) {
          final user = widget.authController.user;
          final isStudent = user?.isStudent == true;

          return Column(
            children: [
              _buildPinnedHeader(context, user),
              Expanded(
                child: RefreshIndicator(
                  color: AppColors.primary,
                  onRefresh: () async {
                    await widget.authController.refreshProfile();
                    await _loadOverview();
                  },
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        _buildTabBar(isStudent),
                        const SizedBox(height: 12),
                        if (_loadingOverview)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(99),
                              child: const LinearProgressIndicator(
                                minHeight: 2.5,
                                color: AppColors.primary,
                                backgroundColor: AppColors.tint,
                              ),
                            ),
                          ),
                        if (_overviewError != null)
                          Container(
                            margin: const EdgeInsets.only(bottom: 12),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: AppColors.dangerBg,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: AppColors.dangerBorder),
                            ),
                            child: Text(
                              _overviewError!,
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: AppColors.dangerDark,
                              ),
                            ),
                          ),
                        if (_tab == 0)
                          _buildDataDiriTab(user)
                        else if (_tab == 1)
                          _buildSecurityTab()
                        else if (isStudent)
                          _buildGroupTab(user),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildPinnedHeader(BuildContext context, UserProfile? user) {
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
                          tr('Edit Akun', 'Edit Account'),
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
                        const SizedBox(height: 3.5),
                        Text(
                          user?.isStudent == true
                              ? tr(
                                  'Data diri, keamanan password & kelompok',
                                  'Profile info, password security & group',
                                )
                              : tr(
                                  'Biodata akun & keamanan password',
                                  'Account info & password security',
                                ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 11.4,
                            fontWeight: FontWeight.w600,
                            color: Colors.white.withValues(alpha: 0.82),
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
        ],
      ),
    );
  }

  Widget _buildTabBar(bool isStudent) {
    final tabs = <(IconData, String)>[
      (Icons.person_outline_rounded, tr('Data Diri', 'Profile')),
      (Icons.shield_outlined, tr('Keamanan', 'Security')),
      if (isStudent) (Icons.groups_outlined, tr('Kelompok', 'Group')),
    ];

    return Row(
      children: [
        for (var i = 0; i < tabs.length; i++) ...[
          if (i > 0) const SizedBox(width: 8),
          Expanded(
            child: TapScale(
              onTap: () => setState(() => _tab = i),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                height: 40,
                padding: const EdgeInsets.symmetric(horizontal: 6),
                decoration: BoxDecoration(
                  gradient: _tab == i ? AppGradients.ocean : null,
                  color: _tab == i ? null : Colors.white,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(
                    color: _tab == i ? Colors.transparent : AppColors.border,
                  ),
                  boxShadow: _tab == i
                      ? AppShadows.coloredGlow(AppColors.primary)
                      : AppShadows.soft,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      tabs[i].$1,
                      size: 15.5,
                      color: _tab == i ? Colors.white : AppColors.primary,
                    ),
                    const SizedBox(width: 5),
                    Flexible(
                      child: Text(
                        tabs[i].$2,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11.8,
                          fontWeight: FontWeight.w800,
                          color: _tab == i ? Colors.white : AppColors.body,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildDataDiriTab(UserProfile? user) {
    final isAdmin = user?.isAdmin == true;
    final hasAvatar = (user?.avatarUrl ?? '').isNotEmpty;

    Widget readOnlyField(IconData icon, String label, String value) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: const TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w700,
                color: AppColors.muted,
              ),
            ),
            const SizedBox(height: 4),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
              decoration: BoxDecoration(
                color: AppColors.surfaceSoft,
                borderRadius: BorderRadius.circular(13),
                border: Border.all(color: AppColors.border),
              ),
              child: Row(
                children: [
                  Icon(icon, size: 17, color: AppColors.subtle),
                  const SizedBox(width: 9),
                  Expanded(
                    child: Text(
                      value,
                      style: const TextStyle(
                        fontSize: 13.2,
                        fontWeight: FontWeight.w700,
                        color: AppColors.body,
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

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Kartu Foto & Identitas Ringkas (dengan tombol Ganti Foto & Hapus Foto seperti web)
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppColors.border),
            boxShadow: AppShadows.soft,
          ),
          child: Row(
            children: [
              TapScale(
                onTap: _busyAction
                    ? null
                    : () => showAvatarActionSheet(
                          context,
                          widget.authController,
                          hasAvatar: hasAvatar,
                          onChanged: _loadOverview,
                        ),
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    UserAvatar(
                      user: user,
                      imageUrl: widget.projectController
                          .resolveMediaUrl(user?.avatarUrl),
                      radius: 32,
                      showGradientRing: true,
                    ),
                    Positioned(
                      right: -2,
                      bottom: -2,
                      child: Container(
                        width: 24,
                        height: 24,
                        decoration: BoxDecoration(
                          gradient: AppGradients.ocean,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 2),
                        ),
                        child: const Icon(
                          Icons.camera_alt_rounded,
                          size: 12,
                          color: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.name ?? 'Pengguna',
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 15.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user?.email ?? '-',
                      softWrap: true,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.muted,
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 9),
                    Wrap(
                      spacing: 7,
                      runSpacing: 7,
                      children: [
                        TapScale(
                          onTap: _busyAction
                              ? null
                              : () async {
                                  final ok = await pickAndUploadAvatar(
                                    context,
                                    widget.authController,
                                  );
                                  if (ok) await _loadOverview();
                                },
                          child: Container(
                            key: const ValueKey('edit_profile_change_photo'),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 5.5,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.tintSoft,
                              borderRadius: BorderRadius.circular(999),
                              border: Border.all(
                                color:
                                    AppColors.primary.withValues(alpha: 0.28),
                              ),
                            ),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.camera_alt_outlined,
                                  size: 13.5,
                                  color: AppColors.primaryDark,
                                ),
                                SizedBox(width: 4.5),
                                Text(
                                  'Ganti Foto',
                                  style: TextStyle(
                                    fontSize: 11.2,
                                    fontWeight: FontWeight.w800,
                                    color: AppColors.primaryDark,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (hasAvatar)
                          TapScale(
                            onTap: _busyAction ? null : _handleRemoveAvatar,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5.5,
                              ),
                              decoration: BoxDecoration(
                                color: AppColors.dangerBg,
                                borderRadius: BorderRadius.circular(999),
                                border: Border.all(
                                  color:
                                      AppColors.danger.withValues(alpha: 0.3),
                                ),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.delete_outline_rounded,
                                    size: 13.5,
                                    color: AppColors.dangerDark,
                                  ),
                                  SizedBox(width: 4),
                                  Text(
                                    'Hapus Foto',
                                    style: TextStyle(
                                      fontSize: 11.2,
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
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // Kartu Informasi Akun
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppColors.border),
            boxShadow: AppShadows.soft,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Informasi Akun',
                style: TextStyle(
                  fontSize: 15.5,
                  fontWeight: FontWeight.w800,
                  color: AppColors.ink,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                isAdmin
                    ? 'Perbarui nama lengkap dan email akun administrator.'
                    : 'Data identitas akademik kamu yang tampil di profil & web.',
                style: const TextStyle(fontSize: 12.2, color: AppColors.muted),
              ),
              const SizedBox(height: 14),
              if (isAdmin) ...[
                TextField(
                  controller: _nameCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Nama Lengkap',
                    prefixIcon: Icon(Icons.person_outline_rounded, size: 19),
                  ),
                ),
                const SizedBox(height: 11),
                TextField(
                  controller: _emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(
                    labelText: 'Email',
                    prefixIcon: Icon(Icons.mail_outline_rounded, size: 19),
                  ),
                ),
                const SizedBox(height: 16),
                OceanGradientButton(
                  label: 'Simpan Perubahan',
                  leadingIcon: Icons.save_rounded,
                  loading: _busyAction,
                  onPressed: _busyAction ? null : _handleSaveAdminProfile,
                ),
              ] else ...[
                readOnlyField(
                  Icons.person_outline_rounded,
                  'Nama Lengkap',
                  user?.name ?? '-',
                ),
                readOnlyField(
                  Icons.mail_outline_rounded,
                  'Email',
                  user?.email ?? '-',
                ),
                readOnlyField(
                  Icons.badge_outlined,
                  'NIM',
                  user?.nim ?? 'Belum dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.class_outlined,
                  'Kelas',
                  user?.className ?? 'Belum dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.school_outlined,
                  'Program Studi',
                  user?.program ?? 'Belum dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.calendar_today_outlined,
                  'Angkatan',
                  user?.admissionYear?.toString() ?? 'Belum dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.event_note_outlined,
                  'Semester Awal Masuk',
                  (_entryTerm ?? '').isNotEmpty
                      ? _entryTerm!
                      : 'Belum dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.auto_awesome_outlined,
                  'Semester Aktif',
                  user?.semesterLabel ?? 'Perlu dilengkapi Admin',
                ),
                readOnlyField(
                  Icons.verified_user_outlined,
                  'Status Mahasiswa',
                  _academicStatusLabel(_academicStatus),
                ),
                readOnlyField(
                  Icons.lock_open_rounded,
                  'Status Akun Login',
                  _accountStatus == 'active' ? 'Aktif' : 'Nonaktif',
                ),
                const SizedBox(height: 4),
                Container(
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: AppColors.tintSoft,
                    borderRadius: BorderRadius.circular(13),
                    border: Border.all(
                      color: AppColors.primary.withValues(alpha: 0.22),
                    ),
                  ),
                  child: const Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.info_outline_rounded,
                        size: 16,
                        color: AppColors.primaryDark,
                      ),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Data akademik diatur oleh Admin. Ada yang keliru? Hubungi Admin untuk memperbaikinya.',
                          style: TextStyle(
                            fontSize: 11.8,
                            color: AppColors.primaryDark,
                            fontWeight: FontWeight.w600,
                            height: 1.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildSecurityTab() {
    final strength = _passwordStrength(_newPwCtrl.text);
    final strengthInfo = _strengthMeta(strength);
    final hasConfirm = _confirmPwCtrl.text.isNotEmpty;
    final matches =
        hasConfirm && _newPwCtrl.text == _confirmPwCtrl.text && _newPwCtrl.text.length >= 8;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: AppColors.border),
        boxShadow: AppShadows.soft,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text(
            'Ganti Password',
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.w800,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 3),
          const Text(
            'Masukkan password lamamu dulu supaya kami yakin ini benar-benar kamu.',
            style: TextStyle(fontSize: 12.2, color: AppColors.muted),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(11),
            decoration: BoxDecoration(
              color: AppColors.tintSoft,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(
                color: AppColors.primary.withValues(alpha: 0.2),
              ),
            ),
            child: const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '• Minimal 8 karakter, makin panjang makin aman.',
                  style: TextStyle(
                    fontSize: 11.8,
                    color: AppColors.body,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                SizedBox(height: 3),
                Text(
                  '• Kombinasikan huruf besar, huruf kecil, angka, dan simbol.',
                  style: TextStyle(
                    fontSize: 11.8,
                    color: AppColors.body,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
          if (_pwError != null) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.dangerBg,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.dangerBorder),
              ),
              child: Text(
                _pwError!,
                style: const TextStyle(
                  fontSize: 12.2,
                  color: AppColors.dangerDark,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),
          Text(
            tr('Password Saat Ini', 'Current Password'),
            style: const TextStyle(
              fontSize: 12.6,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: _curPwCtrl,
            obscureText: _obscureCur,
            decoration: InputDecoration(
              hintText: tr('Ketik di sini', 'Type here'),
              prefixIcon: const Icon(Icons.lock_outline_rounded, size: 19),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscureCur
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 19,
                ),
                onPressed: () => setState(() => _obscureCur = !_obscureCur),
              ),
            ),
          ),
          const SizedBox(height: 13),
          Wrap(
            spacing: 6,
            runSpacing: 2,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(
                tr('Password Baru', 'New Password'),
                style: const TextStyle(
                  fontSize: 12.6,
                  fontWeight: FontWeight.w700,
                  color: AppColors.ink,
                ),
              ),
              Text(
                tr('(min. 8 karakter)', '(min. 8 characters)'),
                style: const TextStyle(
                  fontSize: 11.4,
                  fontWeight: FontWeight.w600,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          TextField(
            controller: _newPwCtrl,
            obscureText: _obscureNew,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              hintText: tr('Ketik di sini', 'Type here'),
              prefixIcon: const Icon(Icons.lock_reset_rounded, size: 19),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscureNew
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 19,
                ),
                onPressed: () => setState(() => _obscureNew = !_obscureNew),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              for (var i = 1; i <= 4; i++) ...[
                if (i > 1) const SizedBox(width: 5),
                Expanded(
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    height: 5,
                    decoration: BoxDecoration(
                      color: strength >= i
                          ? strengthInfo.$2
                          : AppColors.borderSoft,
                      borderRadius: BorderRadius.circular(99),
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 4),
          Row(
            children: [
              Expanded(
                child: Text(
                  tr('Kekuatan password', 'Password strength'),
                  style: const TextStyle(
                    fontSize: 11.2,
                    color: AppColors.muted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                strengthInfo.$1,
                style: TextStyle(
                  fontSize: 11.5,
                  color: strengthInfo.$2,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 13),
          Text(
            tr('Ulangi Password Baru', 'Confirm New Password'),
            style: const TextStyle(
              fontSize: 12.6,
              fontWeight: FontWeight.w700,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: _confirmPwCtrl,
            obscureText: _obscureConfirm,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              hintText: tr('Ketik di sini', 'Type here'),
              prefixIcon: const Icon(Icons.verified_outlined, size: 19),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscureConfirm
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 19,
                ),
                onPressed: () =>
                    setState(() => _obscureConfirm = !_obscureConfirm),
              ),
            ),
          ),
          if (hasConfirm) ...[
            const SizedBox(height: 5),
            Text(
              matches
                  ? 'Konfirmasi password cocok.'
                  : 'Konfirmasi password belum cocok.',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w700,
                color: matches ? AppColors.successDark : AppColors.dangerDark,
              ),
            ),
          ],
          const SizedBox(height: 18),
          OceanGradientButton(
            label: 'Simpan Password Baru',
            leadingIcon: Icons.shield_rounded,
            loading: _busyAction,
            onPressed: _busyAction ? null : _handleChangePassword,
          ),
        ],
      ),
    );
  }

  Widget _buildGroupTab(UserProfile? user) {
    final group = _group;
    final isManager = group?['is_manager'] == true;
    final role = (group?['role'] ?? 'Anggota').toString();
    final isLead = role == 'Ketua';
    final members = (group?['members'] is List)
        ? (group!['members'] as List).whereType<Map<String, dynamic>>().toList()
        : <Map<String, dynamic>>[];
    final leaderCandidates = members
        .where((m) => m['is_active_user'] == true && m['student_user_id'] != null)
        .toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Undangan Masuk
        if (_invitations.isNotEmpty) ...[
          Container(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: AppColors.primary.withValues(alpha: 0.28),
              ),
              boxShadow: AppShadows.soft,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Undangan Masuk',
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 10),
                for (final inv in _invitations)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Container(
                      padding: const EdgeInsets.all(11),
                      decoration: BoxDecoration(
                        color: AppColors.tintSoft,
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            (inv['group_name'] ?? 'Kelompok').toString(),
                            style: const TextStyle(
                              fontSize: 13.8,
                              fontWeight: FontWeight.w800,
                              color: AppColors.ink,
                            ),
                          ),
                          Text(
                            'Diundang oleh ${inv['inviter_name'] ?? '-'}',
                            style: const TextStyle(
                              fontSize: 11.8,
                              color: AppColors.muted,
                            ),
                          ),
                          const SizedBox(height: 9),
                          Row(
                            children: [
                              Expanded(
                                child: OutlinedButton(
                                  onPressed: _busyAction
                                      ? null
                                      : () async {
                                          final ok = await showAppConfirmDialog(
                                            context,
                                            icon: Icons.close_rounded,
                                            title: 'Tolak Undangan?',
                                            message:
                                                'Tolak undangan bergabung ke kelompok "${inv['group_name']}"?',
                                            confirmLabel: 'Ya, Tolak',
                                            isDanger: true,
                                          );
                                          if (!ok) return;
                                          await _runProfileAction(
                                            () => widget.authController.api.post(
                                              '/profile/invitations/${inv['id']}/reject',
                                            ),
                                          );
                                        },
                                  child: const Text('Tolak'),
                                ),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: OceanGradientButton(
                                  label: 'Terima',
                                  height: 40,
                                  compact: true,
                                  onPressed: _busyAction
                                      ? null
                                      : () async {
                                          final ok = await showAppConfirmDialog(
                                            context,
                                            icon: Icons.group_add_rounded,
                                            title: 'Terima Undangan?',
                                            message:
                                                'Kamu akan bergabung ke kelompok "${inv['group_name']}".',
                                            confirmLabel: 'Ya, Bergabung',
                                          );
                                          if (!ok) return;
                                          await _runProfileAction(
                                            () => widget.authController.api.post(
                                              '/profile/invitations/${inv['id']}/accept',
                                            ),
                                          );
                                        },
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],

        // Undangan Pending (yang dikirim oleh kelompok kita)
        if (_pendingInvitations.isNotEmpty) ...[
          Container(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: AppColors.border),
              boxShadow: AppShadows.soft,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Undangan Menunggu Konfirmasi',
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 8),
                for (final inv in _pendingInvitations)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                (inv['name'] ?? '-').toString(),
                                style: const TextStyle(
                                  fontSize: 13.2,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.ink,
                                ),
                              ),
                              Text(
                                [
                                  if (inv['nim'] != null) inv['nim'].toString(),
                                  if (inv['class'] != null)
                                    inv['class'].toString(),
                                ].join(' · '),
                                style: const TextStyle(
                                  fontSize: 11.5,
                                  color: AppColors.muted,
                                ),
                              ),
                            ],
                          ),
                        ),
                        OutlinedButton(
                          onPressed: _busyAction
                              ? null
                              : () async {
                                  final ok = await showAppConfirmDialog(
                                    context,
                                    icon: Icons.cancel_outlined,
                                    title: 'Batalkan Undangan?',
                                    message:
                                        'Undangan untuk "${inv['name']}" akan dibatalkan.',
                                    confirmLabel: 'Ya, Batalkan',
                                    isDanger: true,
                                  );
                                  if (!ok) return;
                                  await _runProfileAction(
                                    () => widget.authController.api.post(
                                      '/profile/invitations/${inv['id']}/cancel',
                                    ),
                                  );
                                },
                          child: const Text('Batalkan'),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],

        // Jika belum punya kelompok -> form buat kelompok
        if (group == null)
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: AppColors.border),
              boxShadow: AppShadows.soft,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(
                  Icons.groups_rounded,
                  size: 42,
                  color: AppColors.primary,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Belum Ada Kelompok Project',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Buat kelompok baru atau terima undangan yang masuk untuk mulai bekerja bersama tim.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12.5, color: AppColors.muted),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: _createGroupCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Nama Kelompok Baru',
                    hintText: 'Contoh: Kelompok Project War',
                    prefixIcon: Icon(Icons.group_add_rounded, size: 19),
                  ),
                ),
                const SizedBox(height: 12),
                OceanGradientButton(
                  label: 'Buat Kelompok',
                  leadingIcon: Icons.add_rounded,
                  loading: _busyAction,
                  onPressed: _busyAction
                      ? null
                      : () async {
                          final name = _createGroupCtrl.text.trim();
                          if (name.length < 3) {
                            _snack('Nama kelompok minimal 3 karakter.');
                            return;
                          }
                          final ok = await showAppConfirmDialog(
                            context,
                            icon: Icons.group_add_rounded,
                            title: 'Buat Kelompok Baru?',
                            message:
                                'Buat kelompok dengan nama "$name" untuk akunmu?',
                            confirmLabel: 'Ya, Buat',
                          );
                          if (!ok) return;
                          await _runProfileAction(
                            () => widget.authController.api.post(
                              '/profile/group/create',
                              {'name': name},
                            ),
                          );
                          _createGroupCtrl.clear();
                        },
                ),
              ],
            ),
          )
        else ...[
          // Kartu Kelompok Aktif
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: AppColors.border),
              boxShadow: AppShadows.soft,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    BadgePill(
                      text: isLead ? 'Kamu adalah Ketua' : 'Kamu adalah Anggota',
                      bg: isLead ? AppColors.warnBg : AppColors.tint,
                      fg: isLead ? AppColors.warnText : AppColors.primaryDark,
                      icon: isLead ? Icons.star_rounded : Icons.person_rounded,
                    ),
                    const Spacer(),
                    BadgePill(
                      text: '${members.length} anggota',
                      bg: AppColors.surfaceSoft,
                      fg: AppColors.body,
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  (group['name'] ?? 'Kelompok').toString(),
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                if (isManager) ...[
                  const SizedBox(height: 14),
                  const Text(
                    'Ubah Nama Kelompok',
                    style: TextStyle(
                      fontSize: 11.8,
                      fontWeight: FontWeight.w700,
                      color: AppColors.muted,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _renameGroupCtrl,
                          decoration: const InputDecoration(
                            hintText: 'Nama kelompok',
                            isDense: true,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      SizedBox(
                        width: 96,
                        child: OceanGradientButton(
                          label: 'Simpan',
                          height: 44,
                          compact: true,
                          onPressed: _busyAction
                              ? null
                              : () async {
                                  final name = _renameGroupCtrl.text.trim();
                                  if (name.length < 3) {
                                    _snack('Nama kelompok minimal 3 karakter.');
                                    return;
                                  }
                                  final ok = await showAppConfirmDialog(
                                    context,
                                    icon: Icons.edit_rounded,
                                    title: 'Simpan Nama Kelompok?',
                                    message:
                                        'Ubah nama kelompok menjadi "$name"?',
                                    confirmLabel: 'Ya, Simpan',
                                  );
                                  if (!ok) return;
                                  await _runProfileAction(
                                    () => widget.authController.api.post(
                                      '/profile/group/name',
                                      {'name': name},
                                    ),
                                  );
                                },
                        ),
                      ),
                    ],
                  ),
                  if (leaderCandidates.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    const Text(
                      'Ketua Kelompok',
                      style: TextStyle(
                        fontSize: 11.8,
                        fontWeight: FontWeight.w700,
                        color: AppColors.muted,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        Expanded(
                          child: DropdownButtonFormField<int?>(
                            initialValue: leaderCandidates.any(
                              (m) =>
                                  (m['student_user_id'] as num?)?.toInt() ==
                                  _selectedLeaderId,
                            )
                                ? _selectedLeaderId
                                : null,
                            isExpanded: true,
                            decoration: const InputDecoration(isDense: true),
                            items: [
                              const DropdownMenuItem<int?>(
                                value: null,
                                child: Text('Belum ditentukan'),
                              ),
                              for (final m in leaderCandidates)
                                DropdownMenuItem<int?>(
                                  value: (m['student_user_id'] as num).toInt(),
                                  child: Text(
                                    '${m['name']}${m['nim'] != null ? ' · ${m['nim']}' : ''}',
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                            ],
                            onChanged: (v) =>
                                setState(() => _selectedLeaderId = v),
                          ),
                        ),
                        const SizedBox(width: 8),
                        SizedBox(
                          width: 96,
                          child: OceanGradientButton(
                            label: 'Simpan',
                            height: 44,
                            compact: true,
                            onPressed: _busyAction
                                ? null
                                : () async {
                                    final ok = await showAppConfirmDialog(
                                      context,
                                      icon: Icons.star_rounded,
                                      title: 'Perbarui Ketua Kelompok?',
                                      message:
                                          'Simpan pilihan ketua kelompok saat ini?',
                                      confirmLabel: 'Ya, Simpan',
                                    );
                                    if (!ok) return;
                                    await _runProfileAction(
                                      () => widget.authController.api.post(
                                        '/profile/group/leader',
                                        {
                                          'leader_user_id':
                                              _selectedLeaderId?.toString() ??
                                                  '',
                                        },
                                      ),
                                    );
                                  },
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 14),
                  child: Divider(height: 1),
                ),
                const Text(
                  'Daftar Anggota',
                  style: TextStyle(
                    fontSize: 13.8,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 10),
                for (final m in members) ...[
                  _buildMemberRow(m, isManager),
                  const SizedBox(height: 8),
                ],
                if (isManager) ...[
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 10),
                    child: Divider(height: 1),
                  ),
                  const Text(
                    'Undang Anggota Baru',
                    style: TextStyle(
                      fontSize: 13.8,
                      fontWeight: FontWeight.w800,
                      color: AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Cari mahasiswa aktif lewat nama atau NIM (min. 2 karakter).',
                    style: TextStyle(fontSize: 11.8, color: AppColors.muted),
                  ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _searchStudentCtrl,
                    onChanged: _onSearchStudentsChanged,
                    decoration: InputDecoration(
                      hintText: 'Ketik nama atau NIM mahasiswa…',
                      prefixIcon: const Icon(Icons.search_rounded, size: 19),
                      suffixIcon: _searchingStudents
                          ? const Padding(
                              padding: EdgeInsets.all(10),
                              child: TifHubLoader(size: 22),
                            )
                          : null,
                    ),
                  ),
                  if (_searchStudentNote != null) ...[
                    const SizedBox(height: 8),
                    Text(
                      _searchStudentNote!,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                  if (_searchResults.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    for (final s in _searchResults)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 7),
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 11,
                            vertical: 9,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.surfaceSoft,
                            borderRadius: BorderRadius.circular(13),
                            border: Border.all(color: AppColors.border),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      (s['name'] ?? '-').toString(),
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w800,
                                        color: AppColors.ink,
                                      ),
                                    ),
                                    if (s['nim'] != null)
                                      Text(
                                        '${s['nim']}${s['class'] != null ? ' · ${s['class']}' : ''}',
                                        style: const TextStyle(
                                          fontSize: 11.4,
                                          color: AppColors.muted,
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                              TapScale(
                                onTap: _busyAction
                                    ? null
                                    : () async {
                                        final ok = await showAppConfirmDialog(
                                          context,
                                          icon: Icons.person_add_alt_1_rounded,
                                          title: 'Kirim Undangan?',
                                          message:
                                              'Undang "${s['name']}" bergabung ke kelompokmu?',
                                          confirmLabel: 'Ya, Undang',
                                        );
                                        if (!ok) return;
                                        await _runProfileAction(
                                          () => widget.authController.api.post(
                                            '/profile/invitations/send',
                                            {'user_id': s['id']},
                                          ),
                                        );
                                        _searchStudentCtrl.clear();
                                        setState(() => _searchResults = const []);
                                      },
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 11,
                                    vertical: 7,
                                  ),
                                  decoration: BoxDecoration(
                                    gradient: AppGradients.ocean,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: const Text(
                                    'Undang',
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w800,
                                      color: Colors.white,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ],
              ],
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildMemberRow(Map<String, dynamic> m, bool isManager) {
    final name = (m['name'] ?? '-').toString();
    final isLeader = (m['role_in_project'] ?? '') == 'Ketua';
    final isMe = m['is_me'] == true;
    final meta = [
      if (m['nim'] != null) m['nim'].toString(),
      if (m['class'] != null) m['class'].toString(),
    ].join(' · ');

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
              gradient:
                  isLeader ? AppGradients.leaderAmber : AppGradients.ocean,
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
                  isMe ? '$name (Kamu)' : name,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 13.2,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                  ),
                ),
                Text(
                  meta.isEmpty ? 'NIM belum diisi' : meta,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11.4,
                    color: AppColors.muted,
                  ),
                ),
              ],
            ),
          ),
          BadgePill(
            text: isLeader ? 'Ketua' : 'Anggota',
            bg: isLeader ? const Color(0xFFFEF3C7) : Colors.white,
            fg: isLeader ? AppColors.warnText : AppColors.primaryDark,
            fontSize: 10.2,
          ),
          if (isManager && !isLeader) ...[
            const SizedBox(width: 6),
            TapScale(
              onTap: _busyAction
                  ? null
                  : () async {
                      final ok = await showAppConfirmDialog(
                        context,
                        icon: Icons.person_remove_rounded,
                        title: 'Keluarkan Anggota?',
                        message:
                            '"$name" akan dikeluarkan dari kelompok dan bisa bergabung ke kelompok lain.',
                        confirmLabel: 'Ya, Keluarkan',
                        isDanger: true,
                      );
                      if (!ok) return;
                      await _runProfileAction(
                        () => widget.authController.api.post(
                          '/profile/members/remove',
                          {'membership_id': m['membership_id']},
                        ),
                      );
                    },
              child: Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: AppColors.dangerBg,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: AppColors.danger.withValues(alpha: 0.3),
                  ),
                ),
                child: const Icon(
                  Icons.delete_outline_rounded,
                  size: 16,
                  color: AppColors.dangerDark,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
