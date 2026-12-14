import 'dart:async';
import 'dart:math' as math;
import 'dart:ui' as ui;

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/gestures.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../controllers/auth_controller.dart';
import '../controllers/notification_controller.dart';
import '../controllers/project_controller.dart';
import '../models/project.dart';
import '../services/api.dart';
import '../services/app_locale.dart';
import '../services/app_update_service.dart';
import '../theme/app_theme.dart';
import 'claimed_project_detail_page.dart';
import 'detail_page.dart';
import 'edit_profile_page.dart';
import 'notifications_page.dart';
import 'widgets.dart';

/// Transisi halaman lembut seragam di seluruh aplikasi mobile.
PageRoute<T> buildSmoothRoute<T>(Widget page) {
  return PageRouteBuilder<T>(
    transitionDuration: const Duration(milliseconds: 260),
    reverseTransitionDuration: const Duration(milliseconds: 210),
    pageBuilder: (_, _, _) => page,
    transitionsBuilder: (_, animation, _, child) {
      final curved = CurvedAnimation(
        parent: animation,
        curve: Curves.easeOutCubic,
        reverseCurve: Curves.easeInCubic,
      );
      return FadeTransition(
        opacity: curved,
        child: SlideTransition(
          position: Tween<Offset>(
            begin: const Offset(0, 0.035),
            end: Offset.zero,
          ).animate(curved),
          child: child,
        ),
      );
    },
  );
}

/// Membuka halaman detail proyek dengan transisi native lembut.
void openProjectDetail(
  BuildContext context, {
  required Project project,
  required AuthController authController,
  required ProjectController projectController,
}) {
  Navigator.of(context).push(
    buildSmoothRoute<void>(
      DetailPage(
        projectId: project.id,
        previewProject: project,
        authController: authController,
        projectController: projectController,
        onRequirePasswordChange: () => openEditProfilePage(
          context,
          authController: authController,
          projectController: projectController,
          initialTab: 1,
        ),
      ),
    ),
  );
}

/// Membuka halaman pusat notifikasi dengan transisi lembut.
void openNotificationsPage(
  BuildContext context, {
  required AuthController authController,
  required ProjectController projectController,
  required NotificationController notificationController,
  required void Function(int tabIndex) onNavigateTab,
}) {
  Navigator.of(context).push(
    buildSmoothRoute<void>(
      NotificationsPage(
        authController: authController,
        projectController: projectController,
        notificationController: notificationController,
        onNavigateTab: onNavigateTab,
      ),
    ),
  );
}

/// Membuka halaman Edit Akun (Data Diri, Keamanan/Ganti Password, & Anggota Kelompok).
void openEditProfilePage(
  BuildContext context, {
  required AuthController authController,
  required ProjectController projectController,
  int initialTab = 0,
}) {
  Navigator.of(context).push(
    buildSmoothRoute<void>(
      EditProfilePage(
        authController: authController,
        projectController: projectController,
        initialTab: initialTab,
      ),
    ),
  );
}

/// Membuka halaman Detail Tiket & Project Terklaim milik akun/kelompok aktif.
void openClaimedProjectDetail(
  BuildContext context, {
  required AuthController authController,
  required ProjectController projectController,
}) {
  Navigator.of(context).push(
    buildSmoothRoute<void>(
      ClaimedProjectDetailPage(
        authController: authController,
        projectController: projectController,
      ),
    ),
  );
}

/// Memilih foto dari galeri/file, membuka pengatur posisi & zoom melingkar
/// (sama seperti versi web), menampilkan konfirmasi hasil potong, lalu mengunggah ke server.
Future<bool> pickAndUploadAvatar(
  BuildContext context,
  AuthController authController,
) async {
  try {
    final picker = ImagePicker();
    final picked = await picker.pickImage(
      source: ImageSource.gallery,
      maxWidth: 1600,
      maxHeight: 1600,
      imageQuality: 92,
    );
    if (picked == null || !context.mounted) return false;

    final Uint8List rawBytes = await picked.readAsBytes();
    if (!context.mounted) return false;

    if (rawBytes.isEmpty) {
      showAppToast(
        context,
        'File foto kosong. Pilih foto lain.',
        type: AppToastType.warning,
      );
      return false;
    }

    if (rawBytes.length > 10 * 1024 * 1024) {
      showAppToast(
        context,
        'Foto asli terlalu besar (maksimal 10 MB). Pilih foto yang lebih kecil.',
        type: AppToastType.warning,
      );
      return false;
    }

    final Uint8List? croppedBytes = await showAvatarCropDialog(
      context,
      imageBytes: rawBytes,
    );
    if (croppedBytes == null || !context.mounted) return false;

    if (croppedBytes.length > 2 * 1024 * 1024) {
      showAppToast(
        context,
        'Hasil foto masih melebihi 2 MB. Coba pilih foto lain.',
        type: AppToastType.warning,
      );
      return false;
    }

    final res = await authController.uploadAvatar(
      bytes: croppedBytes,
      filename: 'avatar.png',
    );
    if (context.mounted) {
      showAppToast(
        context,
        res.message,
        type: res.success ? AppToastType.success : AppToastType.error,
      );
    }
    return res.success;
  } on MissingPluginException {
    if (context.mounted) {
      showAppToast(
        context,
        'Plugin pemilih foto belum aktif. Hentikan (q) lalu jalankan ulang flutter run.',
        type: AppToastType.warning,
      );
    }
    return false;
  } catch (_) {
    if (context.mounted) {
      showAppToast(
        context,
        'Tidak bisa membuka pemilih foto. Coba lagi.',
        type: AppToastType.error,
      );
    }
    return false;
  }
}

/// Menampilkan dialog pengatur posisi & zoom foto profil melingkar (seragam dengan web)
/// beserta langkah konfirmasi hasil potong sebelum disimpan.
Future<Uint8List?> showAvatarCropDialog(
  BuildContext context, {
  required Uint8List imageBytes,
}) {
  return showDialog<Uint8List>(
    context: context,
    barrierDismissible: true,
    builder: (ctx) => AvatarCropDialog(imageBytes: imageBytes),
  );
}

class AvatarCropDialog extends StatefulWidget {
  const AvatarCropDialog({super.key, required this.imageBytes});

  final Uint8List imageBytes;

  @override
  State<AvatarCropDialog> createState() => _AvatarCropDialogState();
}

class _AvatarCropDialogState extends State<AvatarCropDialog> {
  static const double _minZoom = 1.0;
  static const double _maxZoom = 4.0;
  static const int _maxUploadBytes = 2 * 1024 * 1024;

  ui.Image? _image;
  String? _decodeError;
  bool _exporting = false;
  Uint8List? _croppedBytes;

  double _stageSize = 256.0;
  double _zoom = 1.0;
  double _cx = 128.0;
  double _cy = 128.0;
  bool _isDragging = false;

  Offset _dragStartFocal = Offset.zero;
  double _dragStartCx = 128.0;
  double _dragStartCy = 128.0;
  double _dragStartZoom = 1.0;

  @override
  void initState() {
    super.initState();
    _decodeImage();
  }

  @override
  void dispose() {
    _image?.dispose();
    super.dispose();
  }

  Future<void> _decodeImage() async {
    try {
      final codec = await ui.instantiateImageCodec(widget.imageBytes);
      ui.Image decoded;
      try {
        final frame = await codec.getNextFrame();
        decoded = frame.image;
      } finally {
        codec.dispose();
      }
      if (!mounted) {
        decoded.dispose();
        return;
      }
      setState(() {
        _image = decoded;
        _decodeError = null;
        _fitCenter(_stageSize);
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _decodeError =
            'Foto tidak dapat dibaca. Pastikan formatnya JPG, PNG, atau WEBP.';
      });
    }
  }

  double _baseScaleFor(double stageSize) {
    final img = _image;
    if (img == null || img.width <= 0 || img.height <= 0) return 1.0;
    return stageSize / math.min(img.width, img.height);
  }

  void _clampPosition(double stageSize) {
    final img = _image;
    if (img == null) return;
    final sc = _baseScaleFor(stageSize) * _zoom;
    final dw = img.width * sc;
    final dh = img.height * sc;
    final minCx = stageSize - dw / 2;
    final maxCx = dw / 2;
    final minCy = stageSize - dh / 2;
    final maxCy = dh / 2;
    _cx = minCx <= maxCx ? _cx.clamp(minCx, maxCx) : stageSize / 2;
    _cy = minCy <= maxCy ? _cy.clamp(minCy, maxCy) : stageSize / 2;
  }

  void _fitCenter(double stageSize) {
    _stageSize = stageSize;
    _zoom = 1.0;
    _cx = stageSize / 2;
    _cy = stageSize / 2;
    _clampPosition(stageSize);
  }

  void _setZoom(double targetZoom) {
    if (_image == null) return;
    final clamped = targetZoom.clamp(_minZoom, _maxZoom);
    final ratio = clamped / _zoom;
    final half = _stageSize / 2;
    setState(() {
      _zoom = clamped;
      _cx = half + (_cx - half) * ratio;
      _cy = half + (_cy - half) * ratio;
      _clampPosition(_stageSize);
    });
  }

  void _syncStageSize(double nextSize) {
    if ((nextSize - _stageSize).abs() < 0.5) return;
    final scaleFactor = nextSize / _stageSize;
    _stageSize = nextSize;
    _cx *= scaleFactor;
    _cy *= scaleFactor;
    _clampPosition(_stageSize);
  }

  Future<Uint8List?> _renderCroppedPng(int outputSize) async {
    final img = _image;
    if (img == null) return null;
    _clampPosition(_stageSize);

    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    final out = outputSize.toDouble();

    canvas.drawRect(
      Rect.fromLTWH(0, 0, out, out),
      Paint()..color = Colors.white,
    );

    final k = out / _stageSize;
    final sc = _baseScaleFor(_stageSize) * _zoom;
    final dw = img.width * sc;
    final dh = img.height * sc;
    final src = Rect.fromLTWH(
      0,
      0,
      img.width.toDouble(),
      img.height.toDouble(),
    );
    final dst = Rect.fromLTWH(
      (_cx - dw / 2) * k,
      (_cy - dh / 2) * k,
      dw * k,
      dh * k,
    );

    canvas.drawImageRect(
      img,
      src,
      dst,
      Paint()
        ..filterQuality = FilterQuality.high
        ..isAntiAlias = true,
    );

    final picture = recorder.endRecording();
    final rendered = await picture.toImage(outputSize, outputSize);
    try {
      final byteData = await rendered.toByteData(
        format: ui.ImageByteFormat.png,
      );
      return byteData?.buffer.asUint8List();
    } finally {
      rendered.dispose();
      picture.dispose();
    }
  }

  Future<void> _applyCrop() async {
    if (_image == null || _exporting) return;
    setState(() => _exporting = true);
    try {
      Uint8List? output;
      for (final dim in const [512, 384, 256]) {
        final bytes = await _renderCroppedPng(dim);
        if (bytes != null && bytes.length <= _maxUploadBytes) {
          output = bytes;
          break;
        }
      }
      if (!mounted) return;
      if (output == null) {
        setState(() {
          _exporting = false;
          _decodeError = 'Foto gagal diproses. Coba pilih foto lain.';
        });
        return;
      }
      setState(() {
        _exporting = false;
        _croppedBytes = output;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _exporting = false;
        _decodeError = 'Gagal memotong foto. Silakan coba lagi.';
      });
    }
  }

  Widget _buildZoomButton({
    required Key key,
    required IconData icon,
    required String tooltip,
    required VoidCallback? onTap,
  }) {
    final enabled = onTap != null;
    return Tooltip(
      message: tooltip,
      child: InkWell(
        key: key,
        borderRadius: BorderRadius.circular(99),
        onTap: onTap,
        child: Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: enabled ? Colors.white : AppColors.surfaceSoft,
            border: Border.all(
              color: enabled ? AppColors.border : AppColors.border.withValues(alpha: 0.6),
              width: 1.4,
            ),
          ),
          child: Icon(
            icon,
            size: 18,
            color: enabled ? AppColors.primaryDark : AppColors.subtle,
          ),
        ),
      ),
    );
  }

  Widget _buildCropStep() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const AppDialogBrandBadge(),
        const SizedBox(height: 10),
        Text(
          tr('Atur Foto Profil', 'Adjust Profile Photo'),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontWeight: FontWeight.w800,
            fontSize: 18,
            color: AppColors.ink,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          tr(
            'Geser dan zoom foto agar pas di dalam lingkaran.',
            'Drag and zoom the photo to fit inside the circle.',
          ),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontSize: 12.6,
            color: AppColors.muted,
            height: 1.35,
          ),
        ),
        const SizedBox(height: 14),
        if (_decodeError != null)
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.dangerBg,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppColors.dangerBorder),
            ),
            child: Text(
              _decodeError!,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 12.6,
                fontWeight: FontWeight.w700,
                color: AppColors.dangerDark,
              ),
            ),
          )
        else
          LayoutBuilder(
            builder: (context, constraints) {
              final stageSize = math.min(264.0, constraints.maxWidth).clamp(180.0, 264.0);
              _syncStageSize(stageSize);
              final img = _image;
              final sc = _baseScaleFor(_stageSize) * _zoom;
              final dw = img == null ? _stageSize : img.width * sc;
              final dh = img == null ? _stageSize : img.height * sc;

              return Center(
                child: Listener(
                  onPointerSignal: (event) {
                    if (event is PointerScrollEvent && _image != null) {
                      final delta = event.scrollDelta.dy < 0 ? 0.14 : -0.14;
                      _setZoom(_zoom + delta);
                    }
                  },
                  child: MouseRegion(
                    cursor: _image == null
                        ? SystemMouseCursors.basic
                        : (_isDragging
                            ? SystemMouseCursors.grabbing
                            : SystemMouseCursors.grab),
                    child: GestureDetector(
                      key: const ValueKey('avatar_crop_stage'),
                      onScaleStart: (details) {
                        if (_image == null) return;
                        _dragStartFocal = details.localFocalPoint;
                        _dragStartCx = _cx;
                        _dragStartCy = _cy;
                        _dragStartZoom = _zoom;
                        setState(() => _isDragging = true);
                      },
                      onScaleUpdate: (details) {
                        if (_image == null) return;
                        final nextZoom =
                            (_dragStartZoom * details.scale).clamp(_minZoom, _maxZoom);
                        final ratio = nextZoom / _dragStartZoom;
                        final half = _stageSize / 2;
                        final dx = details.localFocalPoint.dx - _dragStartFocal.dx;
                        final dy = details.localFocalPoint.dy - _dragStartFocal.dy;
                        setState(() {
                          _zoom = nextZoom;
                          _cx = half + (_dragStartCx - half) * ratio + dx;
                          _cy = half + (_dragStartCy - half) * ratio + dy;
                          _clampPosition(_stageSize);
                        });
                      },
                      onScaleEnd: (_) {
                        if (_isDragging) {
                          setState(() => _isDragging = false);
                        }
                      },
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(18),
                        child: SizedBox(
                          width: _stageSize,
                          height: _stageSize,
                          child: img == null
                              ? Container(
                                  color: const Color(0xFF0B1F2A),
                                  alignment: Alignment.center,
                                  child: const TifHubLoader(
                                    size: 52,
                                    lightRing: true,
                                    ringColor: AppColors.accentGlow,
                                  ),
                                )
                              : CustomPaint(
                                  painter: _AvatarCropStagePainter(
                                    image: img,
                                    cx: _cx,
                                    cy: _cy,
                                    drawWidth: dw,
                                    drawHeight: dh,
                                    showGrid: _isDragging,
                                  ),
                                ),
                        ),
                      ),
                    ),
                  ),
                ),
              );
            },
          ),
        if (_decodeError == null) ...[
          const SizedBox(height: 12),
          Row(
            children: [
              _buildZoomButton(
                key: const ValueKey('avatar_crop_zoom_out'),
                icon: Icons.remove_rounded,
                tooltip: 'Perkecil',
                onTap: _image != null && _zoom > _minZoom
                    ? () => _setZoom(_zoom - 0.2)
                    : null,
              ),
              Expanded(
                child: SliderTheme(
                  data: SliderTheme.of(context).copyWith(
                    trackHeight: 4,
                    thumbShape: const RoundSliderThumbShape(
                      enabledThumbRadius: 8,
                    ),
                    overlayShape: const RoundSliderOverlayShape(
                      overlayRadius: 15,
                    ),
                    activeTrackColor: AppColors.primary,
                    inactiveTrackColor: AppColors.border,
                    thumbColor: AppColors.primaryDark,
                  ),
                  child: Slider(
                    key: const ValueKey('avatar_crop_slider'),
                    value: _zoom,
                    min: _minZoom,
                    max: _maxZoom,
                    onChanged: _image == null ? null : _setZoom,
                  ),
                ),
              ),
              _buildZoomButton(
                key: const ValueKey('avatar_crop_zoom_in'),
                icon: Icons.add_rounded,
                tooltip: 'Perbesar',
                onTap: _image != null && _zoom < _maxZoom
                    ? () => _setZoom(_zoom + 0.2)
                    : null,
              ),
            ],
          ),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Zoom ${_zoom.toStringAsFixed(1)}×',
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.muted,
                ),
              ),
              InkWell(
                key: const ValueKey('avatar_crop_reset'),
                borderRadius: BorderRadius.circular(99),
                onTap: _image == null
                    ? null
                    : () => setState(() => _fitCenter(_stageSize)),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.refresh_rounded,
                        size: 14,
                        color: AppColors.primary,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        tr('Reset posisi', 'Reset position'),
                        style: const TextStyle(
                          fontSize: 11.8,
                          fontWeight: FontWeight.w800,
                          color: AppColors.primary,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
        const SizedBox(height: 14),
        Row(
          children: [
            Expanded(
              flex: 4,
              child: OutlinedButton(
                onPressed: _exporting
                    ? null
                    : () => Navigator.of(context).pop(null),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(0, 44),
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
            if (_decodeError == null) ...[
              const SizedBox(width: 10),
              Expanded(
                flex: 5,
                child: OceanGradientButton(
                  key: const ValueKey('avatar_crop_apply'),
                  label: _exporting
                      ? tr('Memproses...', 'Processing...')
                      : tr('Terapkan', 'Apply'),
                  height: 44,
                  compact: true,
                  loading: _exporting,
                  onPressed: _image == null || _exporting ? null : _applyCrop,
                ),
              ),
            ],
          ],
        ),
      ],
    );
  }

  Widget _buildConfirmStep(Uint8List cropped) {
    final kb = (cropped.length / 1024).toStringAsFixed(0);
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Center(
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4.5),
            decoration: BoxDecoration(
              color: AppColors.tintSoft,
              borderRadius: BorderRadius.circular(999),
              border: Border.all(
                color: AppColors.primary.withValues(alpha: 0.18),
              ),
            ),
            child: const Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                AppBrandIcon(size: 18, borderRadius: 6),
                SizedBox(width: 6),
                Text(
                  'TIF Hub',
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
        const SizedBox(height: 10),
        Text(
          tr('Perbarui Foto Profil?', 'Update Profile Photo?'),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontWeight: FontWeight.w800,
            fontSize: 18,
            color: AppColors.ink,
          ),
        ),
        const SizedBox(height: 14),
        Center(
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              Container(
                width: 124,
                height: 124,
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: AppGradients.ocean,
                  boxShadow: AppShadows.coloredGlow(AppColors.primary),
                ),
                child: Container(
                  padding: const EdgeInsets.all(3),
                  decoration: const BoxDecoration(
                    shape: BoxShape.circle,
                    color: Colors.white,
                  ),
                  child: ClipOval(
                    child: Image.memory(
                      cropped,
                      fit: BoxFit.cover,
                      width: 110,
                      height: 110,
                    ),
                  ),
                ),
              ),
              Positioned(
                right: 2,
                bottom: 4,
                child: Container(
                  width: 30,
                  height: 30,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: AppColors.success,
                    border: Border.all(color: Colors.white, width: 2.5),
                  ),
                  child: const Icon(
                    Icons.check_rounded,
                    color: Colors.white,
                    size: 16,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        Text(
          tr(
            'Foto ini ($kb KB) akan langsung tampil di aplikasi mobile & website TIF Hub.',
            'This photo ($kb KB) will immediately appear on TIF Hub mobile & website.',
          ),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontSize: 12.8,
            color: AppColors.muted,
            height: 1.45,
          ),
        ),
        const SizedBox(height: 16),
        OceanGradientButton(
          key: const ValueKey('avatar_crop_confirm_save'),
          label: tr('Ya, Simpan Foto', 'Yes, Save Photo'),
          leadingIcon: Icons.check_circle_outline_rounded,
          height: 46,
          onPressed: () => Navigator.of(context).pop(cropped),
        ),
        const SizedBox(height: 9),
        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                key: const ValueKey('avatar_crop_back'),
                onPressed: () => setState(() => _croppedBytes = null),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(0, 42),
                  padding: const EdgeInsets.symmetric(horizontal: 10),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(13),
                  ),
                ),
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Text(
                    tr('Atur Ulang', 'Readjust'),
                    maxLines: 1,
                    softWrap: false,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: OutlinedButton(
                onPressed: () => Navigator.of(context).pop(null),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(0, 42),
                  padding: const EdgeInsets.symmetric(horizontal: 10),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(13),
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
          ],
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final cropped = _croppedBytes;
    return Dialog(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      insetPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 20),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 368),
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(18, 18, 18, 18),
          child: cropped == null ? _buildCropStep() : _buildConfirmStep(cropped),
        ),
      ),
    );
  }
}

class _AvatarCropStagePainter extends CustomPainter {
  const _AvatarCropStagePainter({
    required this.image,
    required this.cx,
    required this.cy,
    required this.drawWidth,
    required this.drawHeight,
    required this.showGrid,
  });

  final ui.Image image;
  final double cx;
  final double cy;
  final double drawWidth;
  final double drawHeight;
  final bool showGrid;

  @override
  void paint(Canvas canvas, Size size) {
    final s = math.min(size.width, size.height);
    canvas.drawRect(
      Rect.fromLTWH(0, 0, size.width, size.height),
      Paint()..color = const Color(0xFF0B1F2A),
    );

    final src = Rect.fromLTWH(
      0,
      0,
      image.width.toDouble(),
      image.height.toDouble(),
    );
    final dst = Rect.fromLTWH(
      cx - drawWidth / 2,
      cy - drawHeight / 2,
      drawWidth,
      drawHeight,
    );
    canvas.drawImageRect(
      image,
      src,
      dst,
      Paint()..filterQuality = FilterQuality.medium,
    );

    // Mask gelap di luar lingkaran (seragam dengan .crop-mask versi web)
    final maskPath = Path()
      ..fillType = PathFillType.evenOdd
      ..addRect(Rect.fromLTWH(0, 0, size.width, size.height))
      ..addOval(Rect.fromLTWH(0, 0, s, s));
    canvas.drawPath(
      maskPath,
      Paint()..color = const Color(0x9E022533),
    );

    // Garis bantu 3x3 halus saat pengguna menggeser foto
    if (showGrid) {
      canvas.save();
      canvas.clipPath(Path()..addOval(Rect.fromLTWH(0, 0, s, s)));
      final gridPaint = Paint()
        ..color = Colors.white.withValues(alpha: 0.28)
        ..strokeWidth = 0.85;
      final third = s / 3;
      canvas.drawLine(Offset(third, 0), Offset(third, s), gridPaint);
      canvas.drawLine(Offset(third * 2, 0), Offset(third * 2, s), gridPaint);
      canvas.drawLine(Offset(0, third), Offset(s, third), gridPaint);
      canvas.drawLine(Offset(0, third * 2), Offset(s, third * 2), gridPaint);
      canvas.restore();
    }

    // Lingkaran putih tipis penanda batas crop
    canvas.drawOval(
      Rect.fromLTWH(1.1, 1.1, s - 2.2, s - 2.2),
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.2
        ..color = Colors.white.withValues(alpha: 0.94),
    );
  }

  @override
  bool shouldRepaint(covariant _AvatarCropStagePainter oldDelegate) {
    return oldDelegate.image != image ||
        oldDelegate.cx != cx ||
        oldDelegate.cy != cy ||
        oldDelegate.drawWidth != drawWidth ||
        oldDelegate.drawHeight != drawHeight ||
        oldDelegate.showGrid != showGrid;
  }
}

/// Bottom sheet aksi foto profil (Ganti Foto / Hapus Foto) agar seragam dengan versi web.
Future<void> showAvatarActionSheet(
  BuildContext context,
  AuthController authController, {
  required bool hasAvatar,
  VoidCallback? onChanged,
}) async {
  final choice = await showModalBottomSheet<String>(
    context: context,
    showDragHandle: true,
    builder: (ctx) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 2, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Foto Profil',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: AppColors.ink,
              ),
            ),
            const SizedBox(height: 3),
            const Text(
              'Format JPG, PNG, atau WEBP · Bisa atur posisi & zoom.',
              style: TextStyle(fontSize: 12.2, color: AppColors.muted),
            ),
            const SizedBox(height: 14),
            OceanGradientButton(
              label: 'Pilih Foto dari Galeri',
              leadingIcon: Icons.photo_library_rounded,
              height: 48,
              onPressed: () => Navigator.of(ctx).pop('pick'),
            ),
            if (hasAvatar) ...[
              const SizedBox(height: 10),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppColors.dangerDark,
                  backgroundColor: AppColors.dangerBg,
                  side: BorderSide(
                    color: AppColors.danger.withValues(alpha: 0.35),
                  ),
                  minimumSize: const Size(double.infinity, 46),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                icon: const Icon(Icons.delete_outline_rounded, size: 19),
                label: const Text(
                  'Hapus Foto Profil',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
                onPressed: () => Navigator.of(ctx).pop('remove'),
              ),
            ],
          ],
        ),
      ),
    ),
  );

  if (!context.mounted || choice == null) return;

  if (choice == 'pick') {
    final ok = await pickAndUploadAvatar(context, authController);
    if (ok) onChanged?.call();
  } else if (choice == 'remove') {
    final ok = await showAppConfirmDialog(
      context,
      icon: Icons.delete_outline_rounded,
      title: 'Hapus Foto Profil?',
      message:
          'Foto profil kamu akan dihapus dan diganti kembali dengan inisial nama.',
      confirmLabel: 'Ya, Hapus',
      isDanger: true,
    );
    if (!ok || !context.mounted) return;
    final res = await authController.removeAvatar();
    if (context.mounted) {
      showAppToast(
        context,
        res.message,
        type: res.success ? AppToastType.success : AppToastType.error,
      );
    }
    if (res.success) onChanged?.call();
  }
}

/// Pop-up dialog konfirmasi modern seragam di seluruh aplikasi mobile.
Future<bool> showAppConfirmDialog(
  BuildContext context, {
  required IconData icon,
  required String title,
  required String message,
  required String confirmLabel,
  String cancelLabel = 'Batal',
  bool isDanger = false,
  Color? accentColor,
}) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
      icon: const AppDialogBrandBadge(),
      title: Text(
        title,
        textAlign: TextAlign.center,
        style: const TextStyle(
          fontWeight: FontWeight.w800,
          fontSize: 18,
          color: AppColors.ink,
          letterSpacing: -0.3,
        ),
      ),
      content: Text(
        message,
        textAlign: TextAlign.center,
        style: const TextStyle(
          color: AppColors.muted,
          fontSize: 13.5,
          height: 1.48,
        ),
      ),
      actionsAlignment: MainAxisAlignment.center,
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
                    cancelLabel,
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
              child: isDanger
                  ? FilledButton(
                      onPressed: () => Navigator.of(ctx).pop(true),
                      style: FilledButton.styleFrom(
                        backgroundColor: AppColors.danger,
                        foregroundColor: Colors.white,
                        minimumSize: const Size(0, 46),
                        padding: const EdgeInsets.symmetric(horizontal: 10),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                      child: FittedBox(
                        fit: BoxFit.scaleDown,
                        child: Text(
                          confirmLabel,
                          maxLines: 1,
                          softWrap: false,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                    )
                  : OceanGradientButton(
                      label: confirmLabel,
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
  return result == true;
}

/// Bottom sheet Panduan & Aturan Project War (ringkas, mudah dibaca 1 ketuk dari Beranda & Profil).
Future<void> showWarGuideSheet(BuildContext context) async {
  var tab = 0; // 0 = Langkah, 1 = Aturan

  final steps = <(String, String, String)>[
    (
      '01',
      tr('Pantau Jadwal War', 'Watch War Schedule'),
      tr(
        'Cek status dan countdown Project War di Beranda. Tombol klaim aktif sesuai periode yang dibuka admin.',
        'Check Project War status and countdown on Home. Claim button activates during the admin-scheduled window.',
      ),
    ),
    (
      '02',
      tr('Pilih & Klaim Project', 'Pick & Claim Project'),
      tr(
        'Cari project sesuai semestermu di tab Project, baca detailnya, lalu tekan Klaim sebelum keduluan.',
        'Find a project matching your semester in the Projects tab, read the details, then tap Claim quickly.',
      ),
    ),
    (
      '03',
      tr('Simpan Kode Tiket', 'Save Your Ticket Code'),
      tr(
        'Kode tiketmu otomatis tersimpan di Beranda & Profil sebagai bukti klaim resmi semester berjalan.',
        'Your ticket code is automatically saved on Home & Profile as official claim proof for the semester.',
      ),
    ),
  ];

  final rules = <(IconData, String, String, bool)>[
    (
      Icons.bolt_rounded,
      tr('Satu project, satu pemilik', 'One project, one owner'),
      tr(
        'Setiap project hanya bisa diklaim oleh satu mahasiswa atau kelompok per semester.',
        'Each project can only be claimed by one student or group per semester.',
      ),
      false,
    ),
    (
      Icons.confirmation_number_outlined,
      tr('Satu jatah per semester', 'One slot per semester'),
      tr(
        'Setiap mahasiswa/kelompok hanya berhak mengamankan satu project aktif setiap semester.',
        'Each student or group may secure only one active project per semester.',
      ),
      false,
    ),
    (
      Icons.block_rounded,
      tr('Klaim kedua ditolak otomatis', 'Second claim auto-rejected'),
      tr(
        'Percobaan klaim ganda pada semester yang sama ditolak dan dicatat oleh sistem.',
        'Duplicate claim attempts in the same semester are rejected and logged by the system.',
      ),
      true,
    ),
    (
      Icons.verified_user_outlined,
      tr('Validasi otomatis server', 'Server-side validation'),
      tr(
        'Periode war, kesesuaian semester, dan ketersediaan project diverifikasi langsung di server.',
        'War period, semester match, and project availability are verified directly on the server.',
      ),
      false,
    ),
  ];

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setSheetState) {
        return SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 22),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Align(
                  alignment: Alignment.centerLeft,
                  child: BadgePill(
                    text: 'WAJIB DIBACA SEBELUM KLAIM',
                    bg: Color(0xFFFEF3C7),
                    fg: AppColors.warnText,
                    borderColor: AppColors.warnBorder,
                    pulsingDotColor: AppColors.warn,
                    fontSize: 10.5,
                  ),
                ),
                const SizedBox(height: 10),
                const Text(
                  'Panduan & Aturan Project War',
                  style: TextStyle(
                    fontSize: 18.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.ink,
                    letterSpacing: -0.3,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Penting! Wajib dipahami mahasiswa sebelum mengunci pilihan project.',
                  style: TextStyle(fontSize: 12.8, color: AppColors.muted),
                ),
                const SizedBox(height: 14),
                // Segmented switcher ringkas.
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Row(
                    children: [
                      for (final entry in [(0, '3 Langkah'), (1, 'Aturan Main')])
                        Expanded(
                          child: GestureDetector(
                            onTap: () => setSheetState(() => tab = entry.$1),
                            child: AnimatedContainer(
                              duration: const Duration(milliseconds: 170),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              decoration: BoxDecoration(
                                color: tab == entry.$1
                                    ? Colors.white
                                    : Colors.transparent,
                                borderRadius: BorderRadius.circular(10),
                                boxShadow: tab == entry.$1
                                    ? AppShadows.soft
                                    : null,
                              ),
                              alignment: Alignment.center,
                              child: Text(
                                entry.$2,
                                style: TextStyle(
                                  fontSize: 12.8,
                                  fontWeight: tab == entry.$1
                                      ? FontWeight.w800
                                      : FontWeight.w600,
                                  color: tab == entry.$1
                                      ? AppColors.primaryDark
                                      : AppColors.muted,
                                ),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                AnimatedSwitcher(
                  duration: const Duration(milliseconds: 240),
                  switchInCurve: Curves.easeOutCubic,
                  switchOutCurve: Curves.easeInCubic,
                  child: tab == 0
                      ? Column(
                          key: const ValueKey('steps'),
                          children: [
                            for (var i = 0; i < steps.length; i++) ...[
                              if (i > 0) const SizedBox(height: 10),
                              Container(
                                padding: const EdgeInsets.all(13),
                                decoration: BoxDecoration(
                                  color: AppColors.surfaceSoft,
                                  borderRadius: BorderRadius.circular(16),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Container(
                                      width: 34,
                                      height: 34,
                                      decoration: BoxDecoration(
                                        gradient: AppGradients.ocean,
                                        borderRadius: BorderRadius.circular(11),
                                      ),
                                      alignment: Alignment.center,
                                      child: Text(
                                        steps[i].$1,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 12,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            steps[i].$2,
                                            style: const TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w800,
                                              color: AppColors.ink,
                                            ),
                                          ),
                                          const SizedBox(height: 3),
                                          Text(
                                            steps[i].$3,
                                            style: const TextStyle(
                                              fontSize: 12.5,
                                              color: AppColors.muted,
                                              height: 1.45,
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
                        )
                      : Column(
                          key: const ValueKey('rules'),
                          children: [
                            for (var i = 0; i < rules.length; i++) ...[
                              if (i > 0) const SizedBox(height: 10),
                              Container(
                                padding: const EdgeInsets.all(13),
                                decoration: BoxDecoration(
                                  color: rules[i].$4
                                      ? AppColors.warnBg
                                      : AppColors.surfaceSoft,
                                  borderRadius: BorderRadius.circular(16),
                                  border: rules[i].$4
                                      ? Border.all(color: AppColors.warnBorder)
                                      : null,
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Container(
                                      width: 34,
                                      height: 34,
                                      decoration: BoxDecoration(
                                        color: rules[i].$4
                                            ? const Color(0xFFFEF3C7)
                                            : AppColors.tint,
                                        borderRadius: BorderRadius.circular(11),
                                      ),
                                      child: Icon(
                                        rules[i].$1,
                                        size: 18,
                                        color: rules[i].$4
                                            ? AppColors.warnDark
                                            : AppColors.primary,
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            rules[i].$2,
                                            style: TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w800,
                                              color: rules[i].$4
                                                  ? AppColors.warnText
                                                  : AppColors.ink,
                                            ),
                                          ),
                                          const SizedBox(height: 3),
                                          Text(
                                            rules[i].$3,
                                            style: TextStyle(
                                              fontSize: 12.5,
                                              color: rules[i].$4
                                                  ? AppColors.warnText
                                                      .withValues(alpha: 0.85)
                                                  : AppColors.muted,
                                              height: 1.45,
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
                ),
                const SizedBox(height: 18),
                OceanGradientButton(
                  label: 'Mengerti',
                  height: 46,
                  compact: true,
                  onPressed: () => Navigator.of(ctx).pop(),
                ),
              ],
            ),
          ),
        );
      },
    ),
  );
}

/// Bottom sheet pengaturan URL Server API (dipakai di Login & Profil).
Future<void> showServerSettingsSheet(
  BuildContext context,
  AuthController authController,
) async {
  final urlCtrl = TextEditingController(text: authController.api.baseUrl);
  String? inlineError;

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) {
      return StatefulBuilder(
        builder: (ctx, setSheetState) {
          final inset = MediaQuery.of(ctx).viewInsets.bottom;
          return SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(20, 0, 20, inset + 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'Pengaturan Server API',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 5),
                  const Text(
                    'Pilih preset sesuai perangkat: Localhost untuk Web, 10.0.2.2 untuk Android Emulator, atau IP Wi-Fi laptop untuk HP langsung.',
                    style: TextStyle(
                      fontSize: 12.5,
                      color: AppColors.muted,
                      height: 1.45,
                    ),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: urlCtrl,
                    keyboardType: TextInputType.url,
                    autocorrect: false,
                    decoration: InputDecoration(
                      labelText: 'URL API',
                      hintText: 'http://localhost:8001/api.php',
                      errorText: inlineError,
                      prefixIcon: const Icon(Icons.dns_outlined),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilterPill(
                        label: 'Web / Localhost',
                        selected: urlCtrl.text.trim() ==
                            'http://localhost:8001/api.php',
                        icon: Icons.public_rounded,
                        onTap: () {
                          urlCtrl.text = 'http://localhost:8001/api.php';
                          setSheetState(() => inlineError = null);
                        },
                      ),
                      FilterPill(
                        label: 'Emulator (10.0.2.2)',
                        selected:
                            urlCtrl.text.trim() == 'http://10.0.2.2:8001/api.php',
                        icon: Icons.phone_android_rounded,
                        onTap: () {
                          urlCtrl.text = 'http://10.0.2.2:8001/api.php';
                          setSheetState(() => inlineError = null);
                        },
                      ),
                      FilterPill(
                        label: 'USB ADB (127.0.0.1)',
                        selected: urlCtrl.text.trim() ==
                            'http://127.0.0.1:8001/api.php',
                        icon: Icons.usb_rounded,
                        onTap: () {
                          urlCtrl.text = 'http://127.0.0.1:8001/api.php';
                          setSheetState(() => inlineError = null);
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () async {
                            await authController.resetServerUrl();
                            if (ctx.mounted) {
                              Navigator.of(ctx).pop();
                              if (context.mounted) {
                                showAppToast(
                                  context,
                                  'URL server direset ke default.',
                                  type: AppToastType.info,
                                );
                              }
                            }
                          },
                          child: const Text('Reset'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        flex: 2,
                        child: OceanGradientButton(
                          label: 'Simpan URL',
                          height: 46,
                          compact: true,
                          onPressed: () async {
                            final valid =
                                ApiService.normalizeBaseUrl(urlCtrl.text);
                            if (valid == null) {
                              setSheetState(() {
                                inlineError =
                                    'Masukkan URL http/https yang valid.';
                              });
                              return;
                            }
                            await authController.updateServerUrl(valid);
                            if (ctx.mounted) {
                              Navigator.of(ctx).pop();
                              if (context.mounted) {
                                showAppToast(
                                  context,
                                  'Server API: $valid',
                                  type: AppToastType.success,
                                );
                              }
                            }
                          },
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      );
    },
  );
  urlCtrl.dispose();
}

/// Bottom sheet ganti password.
Future<void> showChangePasswordSheet(
  BuildContext context,
  AuthController authController,
) async {
  final formKey = GlobalKey<FormState>();
  final curCtrl = TextEditingController();
  final newCtrl = TextEditingController();
  final confCtrl = TextEditingController();
  String? err;
  var submitting = false;
  var showCur = false;
  var showNew = false;

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) {
      return StatefulBuilder(
        builder: (ctx, setSheetState) {
          final inset = MediaQuery.of(ctx).viewInsets.bottom;

          InputDecoration deco(
            String label,
            bool visible,
            VoidCallback toggle,
          ) {
            return InputDecoration(
              labelText: label,
              prefixIcon: const Icon(Icons.lock_outline_rounded),
              suffixIcon: IconButton(
                icon: Icon(
                  visible
                      ? Icons.visibility_off_outlined
                      : Icons.visibility_outlined,
                ),
                onPressed: toggle,
              ),
            );
          }

          return SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(20, 0, 20, inset + 20),
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'Ganti Password',
                      style: TextStyle(
                        fontSize: 18.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Gunakan minimal 8 karakter agar akunmu tetap aman.',
                      style: TextStyle(fontSize: 12.8, color: AppColors.muted),
                    ),
                    const SizedBox(height: 16),
                    if (err != null) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppColors.dangerBg,
                          borderRadius: BorderRadius.circular(13),
                          border: Border.all(color: AppColors.dangerBorder),
                        ),
                        child: Text(
                          err!,
                          style: const TextStyle(
                            fontSize: 12.5,
                            color: AppColors.dangerDark,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],
                    TextFormField(
                      controller: curCtrl,
                      obscureText: !showCur,
                      decoration: deco(
                        'Password saat ini',
                        showCur,
                        () => setSheetState(() => showCur = !showCur),
                      ),
                      validator: (v) =>
                          (v == null || v.isEmpty) ? 'Wajib diisi' : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: newCtrl,
                      obscureText: !showNew,
                      decoration: deco(
                        'Password baru (min. 8 karakter)',
                        showNew,
                        () => setSheetState(() => showNew = !showNew),
                      ),
                      validator: (v) => (v == null || v.length < 8)
                          ? 'Minimal 8 karakter'
                          : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: confCtrl,
                      obscureText: !showNew,
                      decoration: deco(
                        'Konfirmasi password baru',
                        showNew,
                        () => setSheetState(() => showNew = !showNew),
                      ),
                      validator: (v) =>
                          v != newCtrl.text ? 'Konfirmasi tidak cocok' : null,
                    ),
                    const SizedBox(height: 20),
                    OceanGradientButton(
                      label: 'Simpan Password',
                      loading: submitting,
                      onPressed: submitting
                          ? null
                          : () async {
                              if (!(formKey.currentState?.validate() ??
                                  false)) {
                                return;
                              }
                              setSheetState(() {
                                submitting = true;
                                err = null;
                              });
                              final msg = await authController.changePassword(
                                currentPassword: curCtrl.text,
                                newPassword: newCtrl.text,
                                confirmPassword: confCtrl.text,
                              );
                              if (!ctx.mounted) return;
                              if (msg == null) {
                                Navigator.of(ctx).pop();
                                if (context.mounted) {
                                  showAppToast(
                                    context,
                                    'Password berhasil diperbarui.',
                                    type: AppToastType.success,
                                  );
                                }
                              } else {
                                setSheetState(() {
                                  submitting = false;
                                  err = msg;
                                });
                              }
                            },
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      );
    },
  );

  curCtrl.dispose();
  newCtrl.dispose();
  confCtrl.dispose();
}

/// Dialog konfirmasi keluar akun.
Future<void> confirmLogout(
  BuildContext context,
  AuthController authController,
  ProjectController projectController, {
  NotificationController? notificationController,
}) async {
  final yes = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      backgroundColor: Colors.white,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
      icon: const AppDialogBrandBadge(),
      title: Text(
        tr('Keluar dari TIF Hub?', 'Sign out of TIF Hub?'),
        textAlign: TextAlign.center,
        style: const TextStyle(
          fontWeight: FontWeight.w800,
          fontSize: 18,
          color: AppColors.ink,
        ),
      ),
      content: Text(
        tr(
          'Sesi login kamu di perangkat ini akan diakhiri.',
          'Your login session on this device will be ended.',
        ),
        textAlign: TextAlign.center,
        style: const TextStyle(color: AppColors.muted, height: 1.45),
      ),
      actionsAlignment: MainAxisAlignment.center,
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
              child: FilledButton(
                onPressed: () => Navigator.of(ctx).pop(true),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.danger,
                  foregroundColor: Colors.white,
                  minimumSize: const Size(0, 46),
                  padding: const EdgeInsets.symmetric(horizontal: 10),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Text(
                    tr('Keluar', 'Sign Out'),
                    maxLines: 1,
                    softWrap: false,
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            ),
          ],
        ),
      ],
    ),
  );
  if (yes == true) {
    await authController.logout();
    projectController.clear();
    notificationController?.clear();
  }
}

/// Bottom sheet pemilih bahasa aplikasi (Bahasa Indonesia & English) di menu Profil -> Pengaturan.
Future<void> showLanguagePickerSheet(BuildContext context) async {
  final selected = await showModalBottomSheet<AppLang>(
    context: context,
    showDragHandle: true,
    builder: (ctx) {
      final current = AppLocale.instance.lang;

      Widget optionCard({
        required Key key,
        required AppLang lang,
        required String code,
        required String title,
        required String subtitle,
      }) {
        final active = current == lang;
        return TapScale(
          onTap: () => Navigator.of(ctx).pop(lang),
          child: Container(
            key: key,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
            decoration: BoxDecoration(
              color: active ? AppColors.tintSoft : Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(
                color: active ? AppColors.primary : AppColors.border,
                width: active ? 1.6 : 1.1,
              ),
              boxShadow: active ? AppShadows.soft : null,
            ),
            child: Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    gradient: active ? AppGradients.ocean : null,
                    color: active ? null : AppColors.surfaceSoft,
                    borderRadius: BorderRadius.circular(13),
                  ),
                  alignment: Alignment.center,
                  child: Text(
                    code,
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w800,
                      color: active ? Colors.white : AppColors.primaryDark,
                      letterSpacing: 0.4,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: const TextStyle(
                          fontSize: 14.2,
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        subtitle,
                        style: const TextStyle(
                          fontSize: 11.8,
                          fontWeight: FontWeight.w600,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    gradient: active ? AppGradients.ocean : null,
                    border: active
                        ? null
                        : Border.all(color: AppColors.border, width: 1.6),
                  ),
                  child: active
                      ? const Icon(
                          Icons.check_rounded,
                          size: 15,
                          color: Colors.white,
                        )
                      : null,
                ),
              ],
            ),
          ),
        );
      }

      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 2, 20, 22),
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
                    ),
                    child: const Icon(
                      Icons.translate_rounded,
                      size: 20,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          tr('Pilih Bahasa', 'Choose Language'),
                          style: const TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: AppColors.ink,
                            letterSpacing: -0.3,
                          ),
                        ),
                        Text(
                          tr(
                            'Ubah bahasa tampilan seluruh aplikasi.',
                            'Switch display language across the entire app.',
                          ),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppColors.muted,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              optionCard(
                key: const ValueKey('lang_option_id'),
                lang: AppLang.id,
                code: 'ID',
                title: 'Bahasa Indonesia',
                subtitle: tr(
                  'Bahasa utama aplikasi TIF Hub',
                  'Primary language for TIF Hub',
                ),
              ),
              const SizedBox(height: 10),
              optionCard(
                key: const ValueKey('lang_option_en'),
                lang: AppLang.en,
                code: 'EN',
                title: 'English',
                subtitle: tr(
                  'Tampilan internasional (Bahasa Inggris)',
                  'International English interface',
                ),
              ),
            ],
          ),
        ),
      );
    },
  );

  if (selected == null || selected == AppLocale.instance.lang) return;
  await AppLocale.instance.setLanguage(selected);
  if (context.mounted) {
    showAppToast(
      context,
      selected == AppLang.en
          ? 'Language switched to English.'
          : 'Bahasa diubah ke Bahasa Indonesia.',
      type: AppToastType.success,
    );
  }
}

/// Membuka tautan unduhan APK update secara aman di browser perangkat.
Future<void> _openUpdateDownloadUrl(
  BuildContext context,
  String rawUrl,
) async {
  final uri = parseSafeExternalUrl(rawUrl);
  if (uri == null) {
    if (context.mounted) {
      showAppToast(
        context,
        tr(
          'Tautan unduhan update tidak valid.',
          'Update download link is invalid.',
        ),
        type: AppToastType.error,
      );
    }
    return;
  }

  try {
    final modes = kIsWeb
        ? const <LaunchMode>[LaunchMode.platformDefault]
        : const <LaunchMode>[
            LaunchMode.externalApplication,
            LaunchMode.platformDefault,
          ];
    var launched = false;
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
      } catch (_) {}
    }
    if (!launched && context.mounted) {
      showAppToast(
        context,
        tr(
          'Tidak dapat membuka tautan update di browser.',
          'Unable to open update link in browser.',
        ),
        type: AppToastType.error,
      );
    }
  } on MissingPluginException {
    if (context.mounted) {
      showAppToast(
        context,
        tr(
          'Perlu build ulang aplikasi untuk membuka tautan browser.',
          'Please rebuild the app to open browser links.',
        ),
        type: AppToastType.error,
      );
    }
  } catch (_) {
    if (context.mounted) {
      showAppToast(
        context,
        tr('Gagal membuka tautan update.', 'Failed to open update link.'),
        type: AppToastType.error,
      );
    }
  }
}

/// Pop-up pemberitahuan update aplikasi TIF Hub (tanpa Google Play Store).
Future<void> showAppUpdateDialog(
  BuildContext context,
  AppUpdateInfo info,
) async {
  final forced = info.isForced;

  await showDialog<void>(
    context: context,
    barrierDismissible: !forced,
    builder: (ctx) => PopScope(
      canPop: !forced,
      child: AlertDialog(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        icon: const AppDialogBrandBadge(),
        title: Text(
          forced
              ? tr('Update Wajib Tersedia', 'Required Update Available')
              : tr('Update Aplikasi Tersedia', 'App Update Available'),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontWeight: FontWeight.w800,
            fontSize: 18,
            color: AppColors.ink,
            letterSpacing: -0.3,
          ),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                key: const ValueKey('update_version_pill'),
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 5,
                ),
                decoration: BoxDecoration(
                  color: AppColors.tintSoft,
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(
                    color: AppColors.primary.withValues(alpha: 0.24),
                  ),
                ),
                child: Text(
                  '${AppUpdateService.versionLabel}  →  v${info.latestVersion}',
                  style: const TextStyle(
                    fontSize: 12.2,
                    fontWeight: FontWeight.w800,
                    color: AppColors.primaryDark,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              info.releaseNotes.isNotEmpty
                  ? info.releaseNotes
                  : tr(
                      'Versi baru TIF Hub sudah tersedia dengan perbaikan dan peningkatan performa. Unduh APK terbaru untuk memperbarui aplikasi tanpa menghapus akunmu.',
                      'A new version of TIF Hub is available with fixes and improvements. Download the latest APK to update without losing your account.',
                    ),
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: AppColors.muted,
                fontSize: 13.2,
                height: 1.48,
              ),
            ),
          ],
        ),
        actionsAlignment: MainAxisAlignment.center,
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
        actions: [
          if (forced)
            OceanGradientButton(
              key: const ValueKey('update_download_button'),
              label: tr('Unduh Update', 'Download Update'),
              leadingIcon: Icons.download_rounded,
              height: 46,
              compact: true,
              onPressed: () => _openUpdateDownloadUrl(ctx, info.downloadUrl),
            )
          else
            Row(
              children: [
                Expanded(
                  flex: 4,
                  child: OutlinedButton(
                    key: const ValueKey('update_later_button'),
                    onPressed: () async {
                      await AppUpdateService.dismissBuild(info.latestBuild);
                      if (ctx.mounted) Navigator.of(ctx).pop();
                    },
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
                        tr('Nanti', 'Later'),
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
                    key: const ValueKey('update_download_button'),
                    label: tr('Unduh Update', 'Download Update'),
                    height: 46,
                    compact: true,
                    onPressed: () async {
                      await _openUpdateDownloadUrl(ctx, info.downloadUrl);
                      if (ctx.mounted) Navigator.of(ctx).pop();
                    },
                  ),
                ),
              ],
            ),
        ],
      ),
    ),
  );
}

/// Pengecekan update manual yang dipanggil dari menu Profil -> Pengaturan.
Future<void> checkAppUpdateManually(
  BuildContext context,
  ApiService api,
) async {
  try {
    final info = await AppUpdateService.fetchLatest(api);
    if (!context.mounted) return;
    if (info.hasUpdate) {
      await showAppUpdateDialog(context, info);
      return;
    }
    showAppToast(
      context,
      tr(
        'Aplikasi sudah versi terbaru (${AppUpdateService.versionLabel}).',
        'App is already up to date (${AppUpdateService.versionLabel}).',
      ),
      type: AppToastType.success,
    );
  } catch (_) {
    if (!context.mounted) return;
    showAppToast(
      context,
      tr(
        'Gagal mengecek update. Periksa koneksi jaringan kamu.',
        'Failed to check for updates. Check your network connection.',
      ),
      type: AppToastType.warning,
    );
  }
}
