import 'dart:async';
import 'dart:ui' show PointerDeviceKind;

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import 'controllers/auth_controller.dart';
import 'controllers/notification_controller.dart';
import 'controllers/project_controller.dart';
import 'services/api.dart';
import 'services/app_locale.dart';
import 'services/app_update_service.dart';
import 'theme/app_theme.dart';
import 'views/actions.dart';
import 'views/login_page.dart';
import 'views/main_shell.dart';
import 'views/phone_frame.dart';
import 'views/widgets.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.light,
      statusBarBrightness: Brightness.dark,
    ),
  );
  runApp(const TifHubApp());
}

class TifHubApp extends StatefulWidget {
  const TifHubApp({
    super.key,
    this.apiService,
    this.autoRestore = true,
    this.splashDuration = const Duration(milliseconds: 1650),
    this.enableDesktopFrame = true,
    this.forceDesktopFrameForTest = false,
  });

  final ApiService? apiService;
  final bool autoRestore;
  final Duration splashDuration;
  final bool enableDesktopFrame;
  final bool forceDesktopFrameForTest;

  @override
  State<TifHubApp> createState() => _TifHubAppState();
}

class _TifHubAppState extends State<TifHubApp> {
  late final ApiService _api;
  late final AuthController _authController;
  late final ProjectController _projectController;
  late final NotificationController _notificationController;
  final GlobalKey<NavigatorState> _navigatorKey = GlobalKey<NavigatorState>();
  Timer? _splashTimer;
  bool _splashDone = false;
  bool _updateChecked = false;

  @override
  void initState() {
    super.initState();
    _api = widget.apiService ?? ApiService();
    _authController = AuthController(_api);
    _projectController = ProjectController(_api);
    _notificationController = NotificationController(_api);

    _api.onUnauthorized = () {
      _projectController.clear();
      _notificationController.clear();
      _authController.forceLoggedOut(
        message: 'Sesi login berakhir atau telah dicabut. Silakan masuk lagi.',
      );
    };

    if (widget.autoRestore) {
      AppLocale.instance.init();
      _authController.restoreSession();
      if (widget.splashDuration > Duration.zero) {
        _splashTimer = Timer(widget.splashDuration, () {
          if (mounted) {
            setState(() => _splashDone = true);
            _scheduleAutoUpdateCheck();
          }
        });
      } else {
        _splashDone = true;
        _scheduleAutoUpdateCheck();
      }
    } else {
      _splashDone = true;
    }
  }

  void _scheduleAutoUpdateCheck() {
    if (_updateChecked || kIsWeb || !widget.autoRestore) return;
    _updateChecked = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkUpdateSilently();
    });
  }

  Future<void> _checkUpdateSilently() async {
    try {
      final info = await AppUpdateService.fetchLatest(_api);
      if (!mounted) return;
      final shouldPrompt = await AppUpdateService.shouldAutoPrompt(info);
      if (!mounted || !shouldPrompt) return;
      final navCtx = _navigatorKey.currentContext;
      if (navCtx == null || !navCtx.mounted) return;
      await showAppUpdateDialog(navCtx, info);
    } catch (_) {
      // Abaikan diam-diam jika perangkat offline saat cek update otomatis.
    }
  }

  @override
  void dispose() {
    _splashTimer?.cancel();
    _authController.dispose();
    _projectController.dispose();
    _notificationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: _navigatorKey,
      title: 'TIF Hub',
      debugShowCheckedModeBanner: false,
      scrollBehavior: const _AppScrollBehavior(),
      theme: AppTheme.light(),
      builder: (context, child) {
        if (child == null) return const SizedBox.shrink();
        return PhoneFrame(
          enabled: widget.enableDesktopFrame,
          forceDesktopForTest: widget.forceDesktopFrameForTest,
          child: child,
        );
      },
      home: ListenableBuilder(
        listenable: Listenable.merge([_authController, AppLocale.instance]),
        builder: (context, _) {
          final showSplash =
              widget.autoRestore && (!_authController.isInitialized || !_splashDone);

          final Widget screen;
          if (showSplash) {
            screen = _SplashScreen(
              key: const ValueKey('splash'),
              duration: widget.splashDuration,
            );
          } else if (_authController.isAuthenticated) {
            screen = MainShell(
              key: const ValueKey('shell'),
              authController: _authController,
              projectController: _projectController,
              notificationController: _notificationController,
            );
          } else {
            screen = LoginPage(
              key: const ValueKey('login'),
              authController: _authController,
            );
          }

          return AnimatedSwitcher(
            duration: const Duration(milliseconds: 420),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            child: screen,
          );
        },
      ),
    );
  }
}

class _AppScrollBehavior extends MaterialScrollBehavior {
  const _AppScrollBehavior();

  @override
  Set<PointerDeviceKind> get dragDevices => {
        PointerDeviceKind.touch,
        PointerDeviceKind.mouse,
        PointerDeviceKind.trackpad,
        PointerDeviceKind.stylus,
        PointerDeviceKind.unknown,
      };
}

class _SplashScreen extends StatefulWidget {
  const _SplashScreen({super.key, required this.duration});

  final Duration duration;

  @override
  State<_SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<_SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;
  late final Animation<double> _fadeIn;
  late final Animation<double> _scaleIn;
  late final Animation<Offset> _slideIn;
  late final Animation<double> _progress;

  @override
  void initState() {
    super.initState();
    final totalMs = widget.duration.inMilliseconds.clamp(600, 3000);
    _ctrl = AnimationController(
      vsync: this,
      duration: Duration(milliseconds: totalMs),
    );

    _fadeIn = CurvedAnimation(
      parent: _ctrl,
      curve: const Interval(0.0, 0.42, curve: Curves.easeOutCubic),
    );
    _scaleIn = Tween<double>(begin: 0.92, end: 1.0).animate(
      CurvedAnimation(
        parent: _ctrl,
        curve: const Interval(0.0, 0.48, curve: Curves.easeOutBack),
      ),
    );
    _slideIn = Tween<Offset>(
      begin: const Offset(0, 0.045),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _ctrl,
        curve: const Interval(0.0, 0.44, curve: Curves.easeOutCubic),
      ),
    );
    _progress = CurvedAnimation(
      parent: _ctrl,
      curve: const Interval(0.08, 0.96, curve: Curves.easeInOutCubic),
    );

    _ctrl.forward();
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: AppColors.abyss,
        body: Stack(
          fit: StackFit.expand,
          children: [
            // Latar aurora ocean penuh yang halus & ringan
            Positioned.fill(
              child: DecoratedBox(
                decoration: const BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [
                      Color(0xFF011320),
                      Color(0xFF023246),
                      Color(0xFF036A82),
                      Color(0xFF0E9BB7),
                    ],
                    stops: [0.0, 0.34, 0.72, 1.0],
                  ),
                ),
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    Positioned(
                      top: -75,
                      right: -65,
                      child: IgnorePointer(
                        child: Container(
                          width: 260,
                          height: 260,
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
                      bottom: -90,
                      left: -70,
                      child: IgnorePointer(
                        child: Container(
                          width: 270,
                          height: 270,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            gradient: RadialGradient(
                              colors: [
                                const Color(0xFF38BDF8).withValues(alpha: 0.22),
                                Colors.transparent,
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            SafeArea(
              child: SizedBox.expand(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 24),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                    const Spacer(),
                    FadeTransition(
                      opacity: _fadeIn,
                      child: SlideTransition(
                        position: _slideIn,
                        child: ScaleTransition(
                          scale: _scaleIn,
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              // Bingkai kaca luar + ikon aplikasi resmi TIF Hub
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(30),
                                  color: Colors.white.withValues(alpha: 0.12),
                                  border: Border.all(
                                    color: Colors.white.withValues(alpha: 0.26),
                                    width: 1.2,
                                  ),
                                  boxShadow: const [
                                    BoxShadow(
                                      color: Color(0x4501121D),
                                      blurRadius: 30,
                                      offset: Offset(0, 14),
                                    ),
                                  ],
                                ),
                                child: const AppBrandIcon(
                                  key: ValueKey('splash_brand_icon'),
                                  size: 92,
                                  borderRadius: 22,
                                ),
                              ),
                              const SizedBox(height: 24),
                              const Text(
                                'TIF Hub',
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 33,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -0.9,
                                  height: 1.05,
                                ),
                              ),
                              const SizedBox(height: 9),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 12,
                                  vertical: 5,
                                ),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(999),
                                  border: Border.all(
                                    color: Colors.white.withValues(alpha: 0.20),
                                  ),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const DecoratedBox(
                                      decoration: BoxDecoration(
                                        color: AppColors.accentGlow,
                                        shape: BoxShape.circle,
                                      ),
                                      child: SizedBox(width: 6, height: 6),
                                    ),
                                    const SizedBox(width: 7),
                                    Text(
                                      tr(
                                        'PORTAL PROJECT MAHASISWA',
                                        'STUDENT PROJECT PORTAL',
                                      ),
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 10.2,
                                        fontWeight: FontWeight.w800,
                                        letterSpacing: 0.9,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 30),
                              // Progress bar tipis modern yang bergerak halus sekali jalan
                              SizedBox(
                                width: 156,
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(999),
                                  child: Container(
                                    height: 4.5,
                                    color: Colors.white.withValues(alpha: 0.18),
                                    alignment: Alignment.centerLeft,
                                    child: AnimatedBuilder(
                                      animation: _progress,
                                      builder: (context, _) {
                                        return FractionallySizedBox(
                                          widthFactor:
                                              _progress.value.clamp(0.06, 1.0),
                                          child: Container(
                                            decoration: const BoxDecoration(
                                              gradient: LinearGradient(
                                                colors: [
                                                  Color(0xFF38BDF8),
                                                  AppColors.accentGlow,
                                                ],
                                              ),
                                            ),
                                          ),
                                        );
                                      },
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(height: 11),
                              Text(
                                tr(
                                  'Menyiapkan ruang kerja...',
                                  'Preparing workspace...',
                                ),
                                style: TextStyle(
                                  color: Colors.white.withValues(alpha: 0.74),
                                  fontSize: 11.8,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    const Spacer(),
                    Padding(
                      padding: const EdgeInsets.only(bottom: 18),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            'Jurusan Teknologi Informasi',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.86),
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Politeknik Negeri Jember',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.62),
                              fontSize: 11,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ],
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
}
