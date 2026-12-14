import 'dart:async';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../controllers/auth_controller.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';
import 'widgets.dart';

enum _LoginInputType { nim, email }

/// Halaman Login mobile native modern dengan latar aurora ocean lembut,
/// logo resmi TIF Hub, deteksi NIM/Email otomatis, dan notifikasi error berdurasi.
class LoginPage extends StatefulWidget {
  const LoginPage({super.key, required this.authController});

  final AuthController authController;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  static const Duration _errorDuration = Duration(seconds: 5);

  final _emailCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _obscurePassword = true;
  _LoginInputType? _inputType;

  Timer? _errorTimer;
  String? _visibleError;
  int _errorRevision = 0;
  String? _lastHandledAuthError;

  @override
  void initState() {
    super.initState();
    _emailCtrl.addListener(_onIdentifierChanged);
    _passwordCtrl.addListener(_onPasswordChanged);
    widget.authController.addListener(_syncAuthError);

    final initialError = widget.authController.errorMessage;
    if (initialError != null && initialError.trim().isNotEmpty) {
      _lastHandledAuthError = initialError;
      _triggerTimedError(initialError);
    }
  }

  @override
  void dispose() {
    _errorTimer?.cancel();
    widget.authController.removeListener(_syncAuthError);
    _emailCtrl.removeListener(_onIdentifierChanged);
    _passwordCtrl.removeListener(_onPasswordChanged);
    _emailCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  void _syncAuthError() {
    final err = widget.authController.errorMessage;
    if (err != null && err.trim().isNotEmpty && err != _lastHandledAuthError) {
      _lastHandledAuthError = err;
      _triggerTimedError(err);
    } else if (err == null) {
      _lastHandledAuthError = null;
    }
  }

  void _triggerTimedError(String message) {
    _errorTimer?.cancel();
    if (!mounted) return;
    setState(() {
      _visibleError = message;
      _errorRevision += 1;
    });
    _errorTimer = Timer(_errorDuration, () {
      if (!mounted) return;
      _dismissError();
    });
  }

  void _dismissError() {
    _errorTimer?.cancel();
    _errorTimer = null;
    _lastHandledAuthError = null;
    widget.authController.clearError();
    if (mounted && _visibleError != null) {
      setState(() => _visibleError = null);
    }
  }

  void _onIdentifierChanged() {
    final v = _emailCtrl.text.trim();
    _LoginInputType? next;
    if (v.isEmpty) {
      next = null;
    } else if (v.contains('@')) {
      next = _LoginInputType.email;
    } else if (RegExp(r'^[A-Za-z]?\d{3,}$').hasMatch(v)) {
      next = _LoginInputType.nim;
    }
    if (next != _inputType) {
      setState(() => _inputType = next);
    }
    if (_visibleError != null) {
      _dismissError();
    }
  }

  void _onPasswordChanged() {
    if (_visibleError != null) {
      _dismissError();
    }
  }

  Future<void> _submit() async {
    _dismissError();
    final identifier = _emailCtrl.text.trim();
    final password = _passwordCtrl.text;

    if (identifier.isEmpty) {
      _triggerTimedError(
        tr('Email atau NIM wajib diisi.', 'Email or Student ID is required.'),
      );
      return;
    }
    if (password.isEmpty) {
      _triggerTimedError(
        tr('Password wajib diisi.', 'Password is required.'),
      );
      return;
    }

    FocusScope.of(context).unfocus();
    final ok = await widget.authController.login(identifier, password);
    if (!ok && mounted) {
      final msg = widget.authController.errorMessage ??
          tr(
            'Email/NIM atau password tidak valid.',
            'Invalid Email/NIM or password.',
          );
      _lastHandledAuthError = msg;
      _triggerTimedError(msg);
    }
  }

  Widget _buildHeroChip(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10.5, vertical: 5.5),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.11),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: AppColors.accentGlow),
          const SizedBox(width: 5),
          Text(
            label,
            style: const TextStyle(
              fontSize: 11.2,
              fontWeight: FontWeight.w700,
              color: Colors.white,
              letterSpacing: 0.1,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTopHero() {
    return SafeArea(
      bottom: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(22, 20, 22, 24),
        child: RevealSlideFade(
          delayMs: 20,
          offsetY: 12,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Logo resmi TIF Hub dengan bingkai kaca bercahaya lembut
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(28),
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [
                      Colors.white.withValues(alpha: 0.26),
                      AppColors.accentGlow.withValues(alpha: 0.18),
                    ],
                  ),
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.32),
                    width: 1.2,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: const Color(0xFF000C14).withValues(alpha: 0.30),
                      blurRadius: 24,
                      offset: const Offset(0, 10),
                    ),
                  ],
                ),
                child: const AppBrandIcon(
                  key: ValueKey('login_brand_logo'),
                  size: 76,
                  borderRadius: 22,
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'TIF Hub',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 30,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.9,
                  height: 1.05,
                ),
              ),
              const SizedBox(height: 10),
              // Banner logo resmi JTI Polije pada kapsul putih bersih agar tulisan JTI tetap tajam
              Container(
                constraints: const BoxConstraints(maxWidth: 286),
                padding: const EdgeInsets.symmetric(
                  horizontal: 13,
                  vertical: 7.5,
                ),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.96),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.8),
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: const Color(0xFF000C14).withValues(alpha: 0.24),
                      blurRadius: 16,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: const FittedBox(
                  fit: BoxFit.scaleDown,
                  child: JtiLogoImage(
                    key: ValueKey('login_jti_logo'),
                    height: 30,
                  ),
                ),
              ),
              const SizedBox(height: 11),
              Text(
                tr(
                  'Jelajahi project keren & ikuti Project War Polije.',
                  'Explore great projects & join Polije Project War.',
                ),
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.85),
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  height: 1.38,
                ),
              ),
              const SizedBox(height: 14),
              Wrap(
                alignment: WrapAlignment.center,
                spacing: 7,
                runSpacing: 7,
                children: [
                  _buildHeroChip(Icons.grid_view_rounded, 'Project'),
                  _buildHeroChip(Icons.bolt_rounded, 'Project War'),
                  _buildHeroChip(Icons.bookmark_rounded, 'Wishlist'),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTimedErrorBanner() {
    final msg = _visibleError;
    return AnimatedSize(
      duration: const Duration(milliseconds: 220),
      curve: Curves.easeOutCubic,
      alignment: Alignment.topCenter,
      child: msg == null
          ? const SizedBox.shrink()
          : Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: Container(
                key: const ValueKey('login_error_banner'),
                clipBehavior: Clip.antiAlias,
                decoration: BoxDecoration(
                  color: AppColors.dangerBg,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.dangerBorder),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.danger.withValues(alpha: 0.10),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(12, 10, 6, 10),
                      child: Row(
                        children: [
                          Container(
                            width: 28,
                            height: 28,
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.78),
                              borderRadius: BorderRadius.circular(9),
                            ),
                            child: const Icon(
                              Icons.error_outline_rounded,
                              size: 17,
                              color: AppColors.danger,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              msg,
                              style: const TextStyle(
                                fontSize: 12.4,
                                fontWeight: FontWeight.w700,
                                color: AppColors.dangerDark,
                                height: 1.36,
                              ),
                            ),
                          ),
                          IconButton(
                            visualDensity: VisualDensity.compact,
                            icon: const Icon(
                              Icons.close_rounded,
                              size: 16,
                              color: AppColors.dangerDark,
                            ),
                            onPressed: _dismissError,
                          ),
                        ],
                      ),
                    ),
                    // Indikator tipis durasi otomatis menghilang (4 detik)
                    TweenAnimationBuilder<double>(
                      key: ValueKey('login_error_progress_$_errorRevision'),
                      tween: Tween<double>(begin: 1.0, end: 0.0),
                      duration: _errorDuration,
                      builder: (_, value, _) => Align(
                        alignment: Alignment.centerLeft,
                        child: FractionallySizedBox(
                          widthFactor: value.clamp(0.0, 1.0),
                          child: Container(
                            height: 3,
                            color: AppColors.danger.withValues(alpha: 0.65),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _buildPrefixBadge(IconData icon) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(10, 8, 8, 8),
      child: Container(
        width: 34,
        height: 34,
        decoration: BoxDecoration(
          color: AppColors.tintSoft,
          borderRadius: BorderRadius.circular(11),
        ),
        child: Icon(icon, size: 17.5, color: AppColors.primary),
      ),
    );
  }

  Widget _buildFormSheet(AuthController auth, {required bool isWide}) {
    final isNim = _inputType == _LoginInputType.nim;
    final inputBadgeLabel = switch (_inputType) {
      _LoginInputType.nim => tr('Masuk dengan NIM', 'Sign in with NIM'),
      _LoginInputType.email => tr('Masuk dengan Email', 'Sign in with Email'),
      null => null,
    };

    final inputBorder = OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: const BorderSide(color: Color(0xFFDCE8F0)),
    );
    final focusedBorder = OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: const BorderSide(color: AppColors.primary, width: 1.65),
    );

    final sheetCard = Container(
      width: double.infinity,
      margin: isWide
          ? const EdgeInsets.fromLTRB(18, 0, 18, 28)
          : EdgeInsets.zero,
      padding: EdgeInsets.fromLTRB(22, 14, 22, isWide ? 24 : 20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: isWide
            ? BorderRadius.circular(30)
            : const BorderRadius.vertical(top: Radius.circular(34)),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF011624).withValues(alpha: 0.26),
            blurRadius: 32,
            offset: const Offset(0, -8),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: RevealSlideFade(
              delayMs: 80,
              offsetY: 14,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Handle kapsul halus di bagian atas kartu login
                  Center(
                    child: Container(
                      width: 44,
                      height: 4.5,
                      decoration: BoxDecoration(
                        gradient: AppGradients.ocean,
                        borderRadius: BorderRadius.circular(999),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(2.5),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(15),
                          gradient: LinearGradient(
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                            colors: [
                              AppColors.accentGlow.withValues(alpha: 0.45),
                              AppColors.primary.withValues(alpha: 0.22),
                            ],
                          ),
                        ),
                        child: const AppBrandIcon(
                          size: 40,
                          borderRadius: 12.5,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              tr('Masuk ke TIF Hub', 'Sign in to TIF Hub'),
                              style: const TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.w800,
                                color: AppColors.ink,
                                letterSpacing: -0.45,
                                height: 1.15,
                              ),
                            ),
                            const SizedBox(height: 2.5),
                            Text(
                              tr(
                                'Gunakan Email kampus atau NIM akunmu.',
                                'Use your campus Email or Student ID.',
                              ),
                              style: const TextStyle(
                                fontSize: 12.4,
                                color: AppColors.muted,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  _buildTimedErrorBanner(),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Flexible(
                        child: Text(
                          tr('Email atau NIM', 'Email or Student ID'),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 12.8,
                            fontWeight: FontWeight.w700,
                            color: AppColors.ink,
                          ),
                        ),
                      ),
                      if (inputBadgeLabel != null) ...[
                        const SizedBox(width: 8),
                        Flexible(
                          child: AnimatedSwitcher(
                            duration: const Duration(milliseconds: 180),
                            child: Container(
                              key: ValueKey(inputBadgeLabel),
                              padding: const EdgeInsets.symmetric(
                                horizontal: 9.5,
                                vertical: 3.5,
                              ),
                              decoration: BoxDecoration(
                                gradient: AppGradients.ocean,
                                borderRadius: BorderRadius.circular(999),
                                boxShadow: [
                                  BoxShadow(
                                    color: AppColors.primary
                                        .withValues(alpha: 0.22),
                                    blurRadius: 8,
                                    offset: const Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    isNim
                                        ? Icons.badge_outlined
                                        : Icons.alternate_email_rounded,
                                    size: 12,
                                    color: Colors.white,
                                  ),
                                  const SizedBox(width: 4.5),
                                  Flexible(
                                    child: Text(
                                      inputBadgeLabel,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w800,
                                        color: Colors.white,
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
                  ),
                  const SizedBox(height: 7),
                  TextFormField(
                    key: const ValueKey('login_identifier_field'),
                    controller: _emailCtrl,
                    keyboardType: TextInputType.emailAddress,
                    textInputAction: TextInputAction.next,
                    autocorrect: false,
                    autofillHints: const [AutofillHints.username],
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppColors.ink,
                    ),
                    decoration: InputDecoration(
                      hintText: tr('Ketik di sini', 'Type here'),
                      hintStyle: const TextStyle(
                        fontSize: 13.5,
                        color: AppColors.subtle,
                        fontWeight: FontWeight.w500,
                      ),
                      filled: true,
                      fillColor: const Color(0xFFF5F9FC),
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 15,
                      ),
                      prefixIcon: _buildPrefixBadge(
                        isNim
                            ? Icons.badge_outlined
                            : Icons.alternate_email_rounded,
                      ),
                      prefixIconConstraints: const BoxConstraints(
                        minWidth: 52,
                        minHeight: 48,
                      ),
                      border: inputBorder,
                      enabledBorder: inputBorder,
                      focusedBorder: focusedBorder,
                    ),
                  ),
                  const SizedBox(height: 15),
                  const Text(
                    'Password',
                    style: TextStyle(
                      fontSize: 12.8,
                      fontWeight: FontWeight.w700,
                      color: AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 7),
                  TextFormField(
                    key: const ValueKey('login_password_field'),
                    controller: _passwordCtrl,
                    obscureText: _obscurePassword,
                    textInputAction: TextInputAction.done,
                    autofillHints: const [AutofillHints.password],
                    onFieldSubmitted: (_) => _submit(),
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppColors.ink,
                    ),
                    decoration: InputDecoration(
                      hintText: tr('Ketik di sini', 'Type here'),
                      hintStyle: const TextStyle(
                        fontSize: 13.5,
                        color: AppColors.subtle,
                        fontWeight: FontWeight.w500,
                      ),
                      filled: true,
                      fillColor: const Color(0xFFF5F9FC),
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 15,
                      ),
                      prefixIcon: _buildPrefixBadge(Icons.lock_outline_rounded),
                      prefixIconConstraints: const BoxConstraints(
                        minWidth: 52,
                        minHeight: 48,
                      ),
                      suffixIcon: IconButton(
                        tooltip: _obscurePassword
                            ? tr('Tampilkan password', 'Show password')
                            : tr('Sembunyikan password', 'Hide password'),
                        icon: Icon(
                          _obscurePassword
                              ? Icons.visibility_outlined
                              : Icons.visibility_off_outlined,
                          size: 19,
                          color: AppColors.muted,
                        ),
                        onPressed: () {
                          setState(() {
                            _obscurePassword = !_obscurePassword;
                          });
                        },
                      ),
                      border: inputBorder,
                      enabledBorder: inputBorder,
                      focusedBorder: focusedBorder,
                    ),
                  ),
                  const SizedBox(height: 22),
                  OceanGradientButton(
                    key: const ValueKey('login_submit_button'),
                    label: tr('Masuk', 'Sign In'),
                    trailingIcon: Icons.arrow_forward_rounded,
                    height: 52,
                    loading: auth.isLoading,
                    onPressed: auth.isLoading ? null : _submit,
                  ),
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 13,
                      vertical: 10.5,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.tintSoft,
                      borderRadius: BorderRadius.circular(15),
                      border: Border.all(
                        color: AppColors.primary.withValues(alpha: 0.14),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 28,
                          height: 28,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(9),
                          ),
                          child: const Icon(
                            Icons.verified_user_outlined,
                            size: 16,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            tr(
                              'Gunakan akun resmi mahasiswa JTI Politeknik Negeri Jember.',
                              'Use your official JTI Politeknik Negeri Jember student account.',
                            ),
                            style: const TextStyle(
                              fontSize: 11.6,
                              fontWeight: FontWeight.w600,
                              color: AppColors.primaryDark,
                              height: 1.35,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    'TIF Hub · Jurusan Teknologi Informasi Polije',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: AppColors.subtle,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    if (!isWide) return sheetCard;
    return Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 460),
        child: sheetCard,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: ListenableBuilder(
        listenable: Listenable.merge([
          widget.authController,
          AppLocale.instance,
        ]),
        builder: (context, _) {
          final auth = widget.authController;

          return Scaffold(
            backgroundColor: AppColors.primaryDeep,
            body: Stack(
              fit: StackFit.expand,
              children: [
                // Latar aurora ocean penuh yang ringan dan halus
                Positioned.fill(
                  child: DecoratedBox(
                    decoration: const BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: [
                          Color(0xFF011624),
                          Color(0xFF023447),
                          Color(0xFF036A82),
                          Color(0xFF0D96B2),
                        ],
                        stops: [0.0, 0.30, 0.68, 1.0],
                      ),
                    ),
                    child: Stack(
                      children: [
                        Positioned(
                          top: -75,
                          right: -55,
                          child: IgnorePointer(
                            child: Container(
                              width: 250,
                              height: 250,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                gradient: RadialGradient(
                                  colors: [
                                    AppColors.accentGlow.withValues(
                                      alpha: 0.30,
                                    ),
                                    Colors.transparent,
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                        Positioned(
                          top: 88,
                          left: -85,
                          child: IgnorePointer(
                            child: Container(
                              width: 230,
                              height: 230,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                gradient: RadialGradient(
                                  colors: [
                                    const Color(
                                      0xFF38BDF8,
                                    ).withValues(alpha: 0.22),
                                    Colors.transparent,
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                        Positioned(
                          top: 190,
                          right: 20,
                          child: IgnorePointer(
                            child: Container(
                              width: 110,
                              height: 110,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white.withValues(alpha: 0.04),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                LayoutBuilder(
                  builder: (context, constraints) {
                    final isWide = constraints.maxWidth >= 520;
                    return SingleChildScrollView(
                      physics: const ClampingScrollPhysics(),
                      child: ConstrainedBox(
                        constraints: BoxConstraints(
                          minHeight: constraints.maxHeight,
                        ),
                        child: IntrinsicHeight(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            mainAxisAlignment: isWide
                                ? MainAxisAlignment.center
                                : MainAxisAlignment.end,
                            children: [
                              if (isWide) ...[
                                _buildTopHero(),
                                _buildFormSheet(auth, isWide: true),
                              ] else ...[
                                Expanded(
                                  child: Center(child: _buildTopHero()),
                                ),
                                _buildFormSheet(auth, isWide: false),
                              ],
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
