import 'package:flutter/foundation.dart'
    show TargetPlatform, defaultTargetPlatform, kIsWeb;
import 'package:material_ui/material_ui.dart';

/// Pembungkus tampilan berbentuk bodi HP modern saat aplikasi dijalankan di
/// laptop/desktop atau browser layar lebar, sementara tetap fullscreen penuh
/// ketika dibuka di HP Android/iOS asli.
class PhoneFrame extends StatelessWidget {
  const PhoneFrame({
    super.key,
    required this.child,
    this.enabled = true,
    this.forceDesktopForTest = false,
  });

  final Widget child;
  final bool enabled;
  final bool forceDesktopForTest;

  static const Size logicalScreenSize = Size(390, 844);
  static const double _desktopBreakpoint = 520;
  static const double _innerBezel = 11;
  static const double _outerRim = 3.5;
  static const double _buttonProtrusion = 3.5;

  @override
  Widget build(BuildContext context) {
    final bool isDesktopOrWeb =
        forceDesktopForTest ||
        kIsWeb ||
        (defaultTargetPlatform != TargetPlatform.android &&
            defaultTargetPlatform != TargetPlatform.iOS);

    if (!enabled || !isDesktopOrWeb) {
      return child;
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        if (constraints.maxWidth < _desktopBreakpoint) {
          return child;
        }

        final double chassisWidth =
            logicalScreenSize.width + (_innerBezel + _outerRim) * 2;
        final double chassisHeight =
            logicalScreenSize.height + (_innerBezel + _outerRim) * 2;
        final double totalWidth = chassisWidth + _buttonProtrusion * 2;
        final double totalHeight = chassisHeight;

        final MediaQueryData baseMedia = MediaQuery.of(context);
        final MediaQueryData phoneMedia = baseMedia.copyWith(
          size: logicalScreenSize,
          padding: const EdgeInsets.only(top: 34, bottom: 10),
          viewPadding: const EdgeInsets.only(top: 34, bottom: 10),
          viewInsets: EdgeInsets.zero,
        );

        return ColoredBox(
          color: const Color(0xFF161719),
          child: Center(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
              child: FittedBox(
                fit: BoxFit.contain,
                child: SizedBox(
                  key: const ValueKey('phone_frame_shell'),
                  width: totalWidth,
                  height: totalHeight,
                  child: Stack(
                    clipBehavior: Clip.none,
                    children: [
                      // Tombol samping kiri: mute switch, volume naik, volume turun.
                      const _SideHardwareButton(
                        isLeft: true,
                        top: 122,
                        height: 28,
                        width: _buttonProtrusion,
                      ),
                      const _SideHardwareButton(
                        isLeft: true,
                        top: 174,
                        height: 54,
                        width: _buttonProtrusion,
                      ),
                      const _SideHardwareButton(
                        isLeft: true,
                        top: 242,
                        height: 54,
                        width: _buttonProtrusion,
                      ),
                      // Tombol samping kanan: tombol power.
                      const _SideHardwareButton(
                        isLeft: false,
                        top: 196,
                        height: 80,
                        width: _buttonProtrusion,
                      ),
                      // Bodi utama HP (bingkai metalik luar + bezel hitam dalam + layar).
                      Positioned(
                        left: _buttonProtrusion,
                        top: 0,
                        width: chassisWidth,
                        height: chassisHeight,
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(50),
                            gradient: const LinearGradient(
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                              colors: [
                                Color(0xFFBCCAD6),
                                Color(0xFF8395A5),
                                Color(0xFF6B7D8D),
                                Color(0xFFA8B8C6),
                              ],
                              stops: [0.0, 0.32, 0.7, 1.0],
                            ),
                            boxShadow: const [
                              BoxShadow(
                                color: Color(0x88000000),
                                blurRadius: 42,
                                offset: Offset(0, 18),
                              ),
                            ],
                          ),
                          child: Padding(
                            padding: const EdgeInsets.all(_outerRim),
                            child: DecoratedBox(
                              decoration: BoxDecoration(
                                color: const Color(0xFF0B0C0E),
                                borderRadius: BorderRadius.circular(46.5),
                              ),
                              child: Padding(
                                padding: const EdgeInsets.all(_innerBezel),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(36),
                                  child: SizedBox(
                                    width: logicalScreenSize.width,
                                    height: logicalScreenSize.height,
                                    child: Stack(
                                      fit: StackFit.expand,
                                      children: [
                                        MediaQuery(
                                          data: phoneMedia,
                                          child: child,
                                        ),
                                        const Positioned(
                                          top: 0,
                                          left: 0,
                                          right: 0,
                                          child: IgnorePointer(
                                            child: Center(
                                              child: SizedBox(
                                                key: ValueKey(
                                                  'phone_frame_notch',
                                                ),
                                                width: 196,
                                                height: 30,
                                                child: CustomPaint(
                                                  painter: _PhoneNotchPainter(),
                                                ),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

class _SideHardwareButton extends StatelessWidget {
  const _SideHardwareButton({
    required this.isLeft,
    required this.top,
    required this.height,
    required this.width,
  });

  final bool isLeft;
  final double top;
  final double height;
  final double width;

  @override
  Widget build(BuildContext context) {
    return Positioned(
      left: isLeft ? 0 : null,
      right: isLeft ? null : 0,
      top: top,
      width: width,
      height: height,
      child: DecoratedBox(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.horizontal(
            left: isLeft ? const Radius.circular(2.5) : Radius.zero,
            right: isLeft ? Radius.zero : const Radius.circular(2.5),
          ),
          gradient: const LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              Color(0xFF9AAAB8),
              Color(0xFF6B7B8B),
            ],
          ),
        ),
      ),
    );
  }
}

class _PhoneNotchPainter extends CustomPainter {
  const _PhoneNotchPainter();

  @override
  void paint(Canvas canvas, Size size) {
    const double ear = 12;
    const double bottomR = 16;
    final double w = size.width;
    final double h = size.height;

    final Path path = Path()
      ..moveTo(0, 0)
      ..quadraticBezierTo(ear, 0, ear, ear)
      ..lineTo(ear, h - bottomR)
      ..quadraticBezierTo(ear, h, ear + bottomR, h)
      ..lineTo(w - ear - bottomR, h)
      ..quadraticBezierTo(w - ear, h, w - ear, h - bottomR)
      ..lineTo(w - ear, ear)
      ..quadraticBezierTo(w - ear, 0, w, 0)
      ..close();

    canvas.drawPath(path, Paint()..color = const Color(0xFF0B0C0E));

    // Speaker tipis di tengah atas notch.
    final RRect speakerRect = RRect.fromRectAndRadius(
      Rect.fromCenter(
        center: Offset(w / 2 + 4, 11.5),
        width: 44,
        height: 4,
      ),
      const Radius.circular(2),
    );
    canvas.drawRRect(speakerRect, Paint()..color = const Color(0xFF1F2329));

    // Lensa kamera depan di sisi kiri dalam notch.
    final Offset camCenter = Offset(ear + 22, h / 2 - 1);
    canvas.drawCircle(
      camCenter,
      6.5,
      Paint()..color = const Color(0xFF181C22),
    );
    canvas.drawCircle(
      camCenter,
      4.0,
      Paint()..color = const Color(0xFF0A1422),
    );
    canvas.drawCircle(
      camCenter.translate(-1.3, -1.3),
      1.3,
      Paint()..color = const Color(0x8038BDF8),
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
