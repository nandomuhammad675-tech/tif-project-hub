import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../models/project.dart';
import '../services/app_locale.dart';
import '../theme/app_theme.dart';

/// Ikon sesuai nama kategori (memakai `categoryVisualFor` agar akurat & berwarna).
IconData categoryIconFor(String? name) => categoryVisualFor(name).icon;

/// Efek ketuk ringan tanpa animasi berat agar respons instan di Web maupun HP.
class TapScale extends StatelessWidget {
  const TapScale({
    super.key,
    required this.child,
    this.onTap,
    this.scale = 0.965,
  });

  final Widget child;
  final VoidCallback? onTap;
  final double scale;

  @override
  Widget build(BuildContext context) {
    if (onTap == null) return child;
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: child,
    );
  }
}

/// Wrapper passthrough super ringan (menghilangkan ratusan AnimationController
/// saat scroll daftar panjang agar bebas lag di browser maupun HP).
class RevealSlideFade extends StatelessWidget {
  const RevealSlideFade({
    super.key,
    required this.child,
    this.delayMs = 0,
    this.durationMs = 420,
    this.offsetY = 18,
  });

  final Widget child;
  final int delayMs;
  final int durationMs;
  final double offsetY;

  @override
  Widget build(BuildContext context) => child;
}

/// Ikon bookmark bersih tanpa animasi memantul berat.
class AnimatedBookmarkIcon extends StatelessWidget {
  const AnimatedBookmarkIcon({
    super.key,
    required this.wished,
    this.size = 20,
    this.activeColor = AppColors.warn,
    this.inactiveColor = AppColors.subtle,
  });

  final bool wished;
  final double size;
  final Color activeColor;
  final Color inactiveColor;

  @override
  Widget build(BuildContext context) {
    return Icon(
      wished ? Icons.bookmark_rounded : Icons.bookmark_border_rounded,
      size: size,
      color: wished ? activeColor : inactiveColor,
    );
  }
}

/// Clipper lengkung lembut ala aplikasi modern (menghilangkan sudut kaku).
class SmoothArcClipper extends CustomClipper<Path> {
  const SmoothArcClipper({this.arcHeight = 28});

  final double arcHeight;

  @override
  Path getClip(Size size) {
    final path = Path()
      ..lineTo(0, size.height - arcHeight)
      ..quadraticBezierTo(
        size.width * 0.5,
        size.height + arcHeight * 0.65,
        size.width,
        size.height - arcHeight,
      )
      ..lineTo(size.width, 0)
      ..close();
    return path;
  }

  @override
  bool shouldReclip(covariant SmoothArcClipper oldClipper) =>
      oldClipper.arcHeight != arcHeight;
}

/// Latar header gradien melengkung statis yang ringan (0% beban animasi CPU/GPU).
class CurvedGradientBackdrop extends StatelessWidget {
  const CurvedGradientBackdrop({
    super.key,
    required this.height,
    this.gradient = AppGradients.auroraHeader,
    this.arcHeight = 28,
  });

  final double height;
  final Gradient gradient;
  final double arcHeight;

  @override
  Widget build(BuildContext context) {
    return RepaintBoundary(
      child: ClipPath(
        clipper: SmoothArcClipper(arcHeight: arcHeight),
        child: Container(
          height: height,
          width: double.infinity,
          decoration: BoxDecoration(gradient: gradient),
          child: Stack(
            children: [
              Positioned(
                right: -50,
                top: -45,
                child: Container(
                  width: 196,
                  height: 196,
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
              Positioned(
                left: -55,
                bottom: -20,
                child: Container(
                  width: 170,
                  height: 170,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    gradient: RadialGradient(
                      colors: [
                        const Color(0xFF38BDF8).withValues(alpha: 0.25),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),
              ),
              Positioned(
                right: 72,
                bottom: 12,
                child: Container(
                  width: 92,
                  height: 92,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: Colors.white.withValues(alpha: 0.065),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Logo resmi JTI dari asset (`logo-jti.png`) dengan fallback aman.
class JtiLogoImage extends StatelessWidget {
  const JtiLogoImage({super.key, this.height = 32});

  final double height;

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      'assets/images/logo-jti.png',
      height: height,
      fit: BoxFit.contain,
      errorBuilder: (_, _, _) => Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: height,
            height: height,
            decoration: BoxDecoration(
              gradient: AppGradients.ocean,
              borderRadius: BorderRadius.circular(9),
            ),
            child: Icon(
              Icons.hub_rounded,
              color: Colors.white,
              size: height * 0.56,
            ),
          ),
          const SizedBox(width: 8),
          const Text(
            'TIF Hub',
            style: TextStyle(
              fontWeight: FontWeight.w800,
              color: AppColors.primaryDark,
            ),
          ),
        ],
      ),
    );
  }
}

/// Titik status aktif dengan halo lembut statis (tanpa loop 60fps agar super ringan).
class PulsingDot extends StatelessWidget {
  const PulsingDot({
    super.key,
    this.color = AppColors.success,
    this.size = 7.5,
  });

  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size + 6,
      height: size + 6,
      child: Center(
        child: Container(
          width: size + 4,
          height: size + 4,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: color.withValues(alpha: 0.26),
          ),
          alignment: Alignment.center,
          child: Container(
            width: size,
            height: size,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: color,
            ),
          ),
        ),
      ),
    );
  }
}

/// Tombol utama aplikasi bergradien Ocean dengan efek tekan elastis.
class OceanGradientButton extends StatelessWidget {
  const OceanGradientButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.leadingIcon,
    this.trailingIcon,
    this.loading = false,
    this.height = 50,
    this.borderRadius = 16,
    this.gradient = AppGradients.ocean,
    this.compact = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final IconData? leadingIcon;
  final IconData? trailingIcon;
  final bool loading;
  final double height;
  final double borderRadius;
  final Gradient gradient;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final disabled = onPressed == null || loading;
    return TapScale(
      onTap: disabled ? null : onPressed,
      child: Opacity(
        opacity: disabled ? 0.62 : 1,
        child: Container(
          height: height,
          padding: EdgeInsets.symmetric(horizontal: compact ? 14 : 18),
          decoration: BoxDecoration(
            gradient: gradient,
            borderRadius: BorderRadius.circular(borderRadius),
            boxShadow: disabled
                ? null
                : const [
                    BoxShadow(
                      color: Color(0x45037992),
                      blurRadius: 18,
                      offset: Offset(0, 7),
                    ),
                  ],
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              if (loading)
                const TifHubLoader(size: 26, lightRing: true)
              else ...[
                if (leadingIcon != null) ...[
                  Icon(
                    leadingIcon,
                    size: compact ? 16 : 19,
                    color: Colors.white,
                  ),
                  const SizedBox(width: 7),
                ],
                Flexible(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: compact ? 13.5 : 15,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -0.1,
                    ),
                  ),
                ),
                if (trailingIcon != null) ...[
                  const SizedBox(width: 6),
                  Icon(
                    trailingIcon,
                    size: compact ? 16 : 18,
                    color: Colors.white,
                  ),
                ],
              ],
            ],
          ),
        ),
      ),
    );
  }
}

/// Chip filter berwarna dengan gradien aktif sesuai kategori atau ocean.
class FilterPill extends StatelessWidget {
  const FilterPill({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
    this.icon,
    this.count,
    this.activeGradient,
    this.accentColor,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final IconData? icon;
  final int? count;
  final Gradient? activeGradient;
  final Color? accentColor;

  @override
  Widget build(BuildContext context) {
    final accent = accentColor ?? AppColors.primary;
    final grad = activeGradient ?? AppGradients.ocean;

    return TapScale(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        curve: Curves.easeOutCubic,
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 7.5),
        decoration: BoxDecoration(
          gradient: selected ? grad : null,
          color: selected ? null : Colors.white,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: selected ? Colors.transparent : AppColors.border,
            width: 1.1,
          ),
          boxShadow: selected ? AppShadows.coloredGlow(accent) : AppShadows.soft,
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[
              Icon(
                icon,
                size: 14.5,
                color: selected ? Colors.white : accent,
              ),
              const SizedBox(width: 5.5),
            ],
            Text(
              label,
              style: TextStyle(
                fontSize: 12.2,
                fontWeight: FontWeight.w700,
                color: selected ? Colors.white : AppColors.ink,
              ),
            ),
            if (count != null) ...[
              const SizedBox(width: 5.5),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                decoration: BoxDecoration(
                  color: selected
                      ? Colors.white.withValues(alpha: 0.24)
                      : accent.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  '$count',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: selected ? Colors.white : accent,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class BadgePill extends StatelessWidget {
  const BadgePill({
    super.key,
    required this.text,
    required this.bg,
    required this.fg,
    this.icon,
    this.borderColor,
    this.fontSize = 11,
    this.pulsingDotColor,
  });

  final String text;
  final Color bg;
  final Color fg;
  final IconData? icon;
  final Color? borderColor;
  final double fontSize;
  final Color? pulsingDotColor;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
        border: borderColor != null ? Border.all(color: borderColor!) : null,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (pulsingDotColor != null) ...[
            PulsingDot(color: pulsingDotColor!, size: 6),
            const SizedBox(width: 3),
          ] else if (icon != null) ...[
            Icon(icon, size: fontSize + 1.5, color: fg),
            const SizedBox(width: 4),
          ],
          Flexible(
            child: Text(
              text,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: fontSize,
                fontWeight: FontWeight.w700,
                color: fg,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Header section modern dengan pil aksen kecil.
class SectionHeader extends StatelessWidget {
  const SectionHeader({
    super.key,
    required this.title,
    this.actionLabel,
    this.onAction,
    this.padding = const EdgeInsets.fromLTRB(18, 20, 14, 10),
  });

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: padding,
      child: Row(
        children: [
          Container(
            width: 4,
            height: 17,
            margin: const EdgeInsets.only(right: 9),
            decoration: BoxDecoration(
              gradient: AppGradients.ocean,
              borderRadius: BorderRadius.circular(99),
            ),
          ),
          Expanded(
            child: Text(
              title,
              style: const TextStyle(
                fontSize: 16.5,
                fontWeight: FontWeight.w800,
                color: AppColors.ink,
                letterSpacing: -0.3,
              ),
            ),
          ),
          if (actionLabel != null)
            TextButton(
              onPressed: onAction,
              style: TextButton.styleFrom(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                minimumSize: const Size(0, 30),
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    actionLabel!,
                    style: const TextStyle(
                      fontSize: 12.8,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(width: 2),
                  const Icon(Icons.chevron_right_rounded, size: 18),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

/// Avatar melingkar dengan cincin gradien cyan-teal bersinar.
class UserAvatar extends StatelessWidget {
  const UserAvatar({
    super.key,
    required this.user,
    required this.imageUrl,
    this.radius = 20,
    this.showGradientRing = false,
  });

  final UserProfile? user;
  final String imageUrl;
  final double radius;
  final bool showGradientRing;

  @override
  Widget build(BuildContext context) {
    final initials = user?.initials ?? '?';
    final diameter = radius * 2;

    Widget fallbackInitials() => Container(
          width: diameter,
          height: diameter,
          decoration: const BoxDecoration(
            shape: BoxShape.circle,
            gradient: AppGradients.ocean,
          ),
          alignment: Alignment.center,
          child: Text(
            initials,
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: radius * 0.72,
            ),
          ),
        );

    final core = SizedBox(
      width: diameter,
      height: diameter,
      child: ClipOval(
        child: imageUrl.isNotEmpty
            ? Image.network(
                imageUrl,
                key: ValueKey<String>(imageUrl),
                fit: BoxFit.cover,
                alignment: Alignment.center,
                width: diameter,
                height: diameter,
                gaplessPlayback: true,
                errorBuilder: (_, _, _) => fallbackInitials(),
              )
            : fallbackInitials(),
      ),
    );

    if (!showGradientRing) return core;
    return Container(
      padding: const EdgeInsets.all(2.2),
      decoration: const BoxDecoration(
        shape: BoxShape.circle,
        gradient: SweepGradient(
          colors: [
            AppColors.accentGlow,
            Color(0xFF38BDF8),
            Color(0xFF818CF8),
            AppColors.accentGlow,
          ],
        ),
      ),
      child: core,
    );
  }
}

/// Artwork thumbnail gradien berwarna-warni per kategori saat foto proyek belum tersedia!
class ThumbPlaceholder extends StatelessWidget {
  const ThumbPlaceholder({
    super.key,
    this.categoryName,
    this.iconSize = 26,
  });

  final String? categoryName;
  final double iconSize;

  @override
  Widget build(BuildContext context) {
    final vis = categoryVisualFor(categoryName);
    return Container(
      decoration: BoxDecoration(gradient: vis.gradient),
      clipBehavior: Clip.hardEdge,
      child: Stack(
        alignment: Alignment.center,
        children: [
          Positioned(
            right: -iconSize * 0.9,
            top: -iconSize * 0.8,
            child: Container(
              width: iconSize * 3.1,
              height: iconSize * 3.1,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.14),
              ),
            ),
          ),
          Positioned(
            left: -iconSize * 0.8,
            bottom: -iconSize * 1.0,
            child: Container(
              width: iconSize * 2.8,
              height: iconSize * 2.8,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.10),
              ),
            ),
          ),
          Container(
            padding: EdgeInsets.all(iconSize * 0.42),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.22),
              borderRadius: BorderRadius.circular(iconSize * 0.56),
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.38),
                width: 1.3,
              ),
            ),
            child: Icon(
              vis.icon,
              size: iconSize,
              color: Colors.white,
            ),
          ),
        ],
      ),
    );
  }
}

class _ThumbImage extends StatelessWidget {
  const _ThumbImage({
    required this.url,
    required this.categoryName,
    this.iconSize = 26,
  });

  final String url;
  final String? categoryName;
  final double iconSize;

  @override
  Widget build(BuildContext context) {
    if (url.isEmpty) {
      return ThumbPlaceholder(categoryName: categoryName, iconSize: iconSize);
    }
    return Image.network(
      url,
      fit: BoxFit.cover,
      loadingBuilder: (context, child, progress) {
        if (progress == null) return child;
        return ThumbPlaceholder(categoryName: categoryName, iconSize: iconSize);
      },
      errorBuilder: (_, _, _) =>
          ThumbPlaceholder(categoryName: categoryName, iconSize: iconSize),
    );
  }
}

/// Kartu tiket digital bergaya boarding pass gradien berwarna (dipakai di Beranda & Profil).
class DigitalTicketPass extends StatelessWidget {
  const DigitalTicketPass({
    super.key,
    required this.ticketCode,
    this.projectTitle,
    this.compact = false,
    this.onTap,
  });

  final String ticketCode;
  final String? projectTitle;
  final bool compact;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final card = Container(
      padding: EdgeInsets.symmetric(
        horizontal: 14,
        vertical: compact ? 11 : 14,
      ),
      decoration: BoxDecoration(
        gradient: compact ? null : AppGradients.ticketPass,
        color: compact ? Colors.white.withValues(alpha: 0.16) : null,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: compact
              ? Colors.white.withValues(alpha: 0.26)
              : Colors.white.withValues(alpha: 0.15),
        ),
        boxShadow: compact
            ? null
            : const [
                BoxShadow(
                  color: Color(0x33037992),
                  blurRadius: 18,
                  offset: Offset(0, 8),
                ),
              ],
      ),
      child: Row(
        children: [
          Container(
            width: compact ? 40 : 44,
            height: compact ? 40 : 44,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.20),
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: Colors.white.withValues(alpha: 0.26)),
            ),
            child: const Icon(
              Icons.confirmation_number_rounded,
              color: Colors.white,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        ticketCode,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 7,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFF34D399),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        tr('Aktif', 'Active'),
                        style: const TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF022C22),
                        ),
                      ),
                    ),
                  ],
                ),
                if ((projectTitle ?? '').isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    projectTitle!,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12.2,
                      fontWeight: FontWeight.w600,
                      color: Colors.white.withValues(alpha: 0.85),
                    ),
                  ),
                ],
                if (onTap != null) ...[
                  const SizedBox(height: 5),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Flexible(
                        child: Text(
                          tr(
                            'Lihat detail project & tiket',
                            'View project & ticket details',
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 11.2,
                            fontWeight: FontWeight.w800,
                            color: AppColors.accentGlow,
                          ),
                        ),
                      ),
                      const SizedBox(width: 3),
                      const Icon(
                        Icons.arrow_forward_rounded,
                        size: 13,
                        color: AppColors.accentGlow,
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          IconButton(
            tooltip: tr('Salin kode tiket', 'Copy ticket code'),
            visualDensity: VisualDensity.compact,
            icon: const Icon(
              Icons.copy_rounded,
              size: 18,
              color: Colors.white,
            ),
            onPressed: () {
              Clipboard.setData(ClipboardData(text: ticketCode));
              showAppToast(
                context,
                tr('Kode tiket disalin.', 'Ticket code copied.'),
                type: AppToastType.success,
              );
            },
          ),
        ],
      ),
    );

    if (onTap == null) return card;
    return TapScale(onTap: onTap, child: card);
  }
}

/// Kartu proyek HORIZONTAL RINGKAS berwarna hidup (Katalog & Wishlist).
class ProjectListTileCard extends StatelessWidget {
  const ProjectListTileCard({
    super.key,
    required this.project,
    required this.thumbnailUrl,
    required this.showWishlist,
    required this.onTap,
    this.onToggleWishlist,
    this.wishlistDeleteStyle = false,
    this.statusOverrideLabel,
    this.statusOverrideColor,
    this.statusOverrideBg,
  });

  final Project project;
  final String thumbnailUrl;
  final bool showWishlist;
  final VoidCallback onTap;
  final VoidCallback? onToggleWishlist;
  final bool wishlistDeleteStyle;
  final String? statusOverrideLabel;
  final Color? statusOverrideColor;
  final Color? statusOverrideBg;

  @override
  Widget build(BuildContext context) {
    final vis = categoryVisualFor(project.categoryName);
    final String statusLabel;
    final Color statusFg;
    final Color statusBg;

    if (statusOverrideLabel != null) {
      statusLabel = statusOverrideLabel!;
      statusFg = statusOverrideColor ?? AppColors.primaryDark;
      statusBg = statusOverrideBg ?? AppColors.tint;
    } else if (project.isTaken) {
      statusLabel = tr('Diklaim', 'Claimed');
      statusFg = AppColors.warnText;
      statusBg = AppColors.warnBg;
    } else if (!project.isClaimable) {
      statusLabel = 'Tutup';
      statusFg = AppColors.subtle;
      statusBg = AppColors.surfaceSoft;
    } else {
      statusLabel = tr('Tersedia', 'Available');
      statusFg = AppColors.successDark;
      statusBg = AppColors.successBg;
    }

    final techs = project.technologies;

    return RepaintBoundary(
      child: TapScale(
        onTap: onTap,
        child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(22),
          border: Border.all(
            color: vis.accent.withValues(alpha: 0.16),
            width: 1.2,
          ),
          boxShadow: AppShadows.card,
        ),
        clipBehavior: Clip.antiAlias,
        child: Padding(
          padding: const EdgeInsets.all(11),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(
                width: 96,
                height: 102,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      _ThumbImage(
                        url: thumbnailUrl,
                        categoryName: project.categoryName,
                        iconSize: 25,
                      ),
                      Positioned(
                        left: 6,
                        top: 6,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6.5,
                            vertical: 2.5,
                          ),
                          decoration: BoxDecoration(
                            color: statusBg.withValues(alpha: 0.96),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                width: 5.5,
                                height: 5.5,
                                decoration: BoxDecoration(
                                  color: statusFg,
                                  shape: BoxShape.circle,
                                ),
                              ),
                              const SizedBox(width: 4),
                              Text(
                                statusLabel,
                                style: TextStyle(
                                  fontSize: 9.8,
                                  fontWeight: FontWeight.w800,
                                  color: statusFg,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        Expanded(
                          child: Align(
                            alignment: Alignment.centerLeft,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 7.5,
                                vertical: 2.5,
                              ),
                              decoration: BoxDecoration(
                                color: vis.softBg,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                [
                                  if (project.categoryName != null)
                                    project.categoryName!,
                                  if (project.semesterName != null)
                                    project.semesterName!,
                                ].join(' · '),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w800,
                                  color: vis.accent,
                                ),
                              ),
                            ),
                          ),
                        ),
                        if (showWishlist && onToggleWishlist != null) ...[
                          const SizedBox(width: 6),
                          TapScale(
                            onTap: onToggleWishlist,
                            child: wishlistDeleteStyle
                                ? Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 9,
                                      vertical: 4,
                                    ),
                                    decoration: BoxDecoration(
                                      color: AppColors.dangerBg,
                                      borderRadius: BorderRadius.circular(999),
                                      border: Border.all(
                                        color: AppColors.danger
                                            .withValues(alpha: 0.34),
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        const Icon(
                                          Icons.delete_outline_rounded,
                                          size: 13.5,
                                          color: AppColors.dangerDark,
                                        ),
                                        const SizedBox(width: 3.5),
                                        Text(
                                          tr('Hapus', 'Remove'),
                                          style: const TextStyle(
                                            fontSize: 10.4,
                                            fontWeight: FontWeight.w800,
                                            color: AppColors.dangerDark,
                                          ),
                                        ),
                                      ],
                                    ),
                                  )
                                : AnimatedContainer(
                                    duration: const Duration(milliseconds: 220),
                                    curve: Curves.easeOutCubic,
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 8,
                                      vertical: 3.5,
                                    ),
                                    decoration: BoxDecoration(
                                      gradient: project.isWishlisted
                                          ? AppGradients.leaderAmber
                                          : null,
                                      color: project.isWishlisted
                                          ? null
                                          : AppColors.tintSoft,
                                      borderRadius: BorderRadius.circular(999),
                                      border: Border.all(
                                        color: project.isWishlisted
                                            ? Colors.transparent
                                            : AppColors.primary
                                                .withValues(alpha: 0.28),
                                      ),
                                      boxShadow: project.isWishlisted
                                          ? [
                                              BoxShadow(
                                                color: AppColors.warn
                                                    .withValues(alpha: 0.30),
                                                blurRadius: 8,
                                                offset: const Offset(0, 2),
                                              ),
                                            ]
                                          : null,
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          project.isWishlisted
                                              ? Icons.bookmark_rounded
                                              : Icons.bookmark_add_outlined,
                                          size: 13,
                                          color: project.isWishlisted
                                              ? Colors.white
                                              : AppColors.primaryDark,
                                        ),
                                        const SizedBox(width: 3.5),
                                        Text(
                                          project.isWishlisted
                                              ? tr('Disimpan', 'Saved')
                                              : 'Wishlist',
                                          style: TextStyle(
                                            fontSize: 10.2,
                                            fontWeight: FontWeight.w800,
                                            color: project.isWishlisted
                                                ? Colors.white
                                                : AppColors.primaryDark,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 5),
                    Text(
                      project.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                        height: 1.24,
                        letterSpacing: -0.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      project.displaySummary,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.muted,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        if (techs.isNotEmpty)
                          Expanded(
                            child: Wrap(
                              spacing: 4,
                              runSpacing: 4,
                              children: [
                                for (final t in techs.take(2))
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 7,
                                      vertical: 2.5,
                                    ),
                                    decoration: BoxDecoration(
                                      color: AppColors.surfaceSoft,
                                      borderRadius: BorderRadius.circular(7),
                                    ),
                                    child: Text(
                                      t,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.body,
                                      ),
                                    ),
                                  ),
                                if (techs.length > 2)
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 2.5,
                                    ),
                                    decoration: BoxDecoration(
                                      color: AppColors.surfaceSoft,
                                      borderRadius: BorderRadius.circular(7),
                                    ),
                                    child: Text(
                                      '+${techs.length - 2}',
                                      style: const TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.subtle,
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          )
                        else
                          const Spacer(),
                        const SizedBox(width: 6),
                        const Icon(
                          Icons.visibility_outlined,
                          size: 13,
                          color: AppColors.subtle,
                        ),
                        const SizedBox(width: 3),
                        Text(
                          '${project.viewCount}',
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: AppColors.subtle,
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
      ),
      ),
    );
  }
}

/// Kartu poster vertikal penuh warna untuk carousel Beranda.
class MiniProjectCard extends StatelessWidget {
  const MiniProjectCard({
    super.key,
    required this.project,
    required this.thumbnailUrl,
    required this.onTap,
    this.width = 216,
  });

  final Project project;
  final String thumbnailUrl;
  final VoidCallback onTap;
  final double width;

  @override
  Widget build(BuildContext context) {
    final vis = categoryVisualFor(project.categoryName);
    final taken = project.isTaken;

    return TapScale(
      onTap: onTap,
      child: SizedBox(
        width: width,
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(
              color: vis.accent.withValues(alpha: 0.18),
              width: 1.2,
            ),
            boxShadow: AppShadows.card,
          ),
          clipBehavior: Clip.antiAlias,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SizedBox(
                height: 118,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    _ThumbImage(
                      url: thumbnailUrl,
                      categoryName: project.categoryName,
                      iconSize: 28,
                    ),
                    Positioned(
                      top: 9,
                      left: 9,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8.5,
                          vertical: 3.5,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.94),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 6,
                              height: 6,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: taken
                                    ? AppColors.warn
                                    : AppColors.success,
                              ),
                            ),
                            const SizedBox(width: 4.5),
                            Text(
                              taken
                                ? tr('Diklaim', 'Claimed')
                                : tr('Tersedia', 'Available'),
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.w800,
                                color: taken
                                    ? AppColors.warnText
                                    : AppColors.successDark,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    Positioned(
                      bottom: 8,
                      right: 9,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 7.5,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.36),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(
                              Icons.visibility_outlined,
                              size: 12,
                              color: Colors.white,
                            ),
                            const SizedBox(width: 3.5),
                            Text(
                              '${project.viewCount}',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 10, 12, 11),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (project.categoryName != null)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7.5,
                            vertical: 2.5,
                          ),
                          decoration: BoxDecoration(
                            color: vis.softBg,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            project.categoryName!,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w800,
                              color: vis.accent,
                            ),
                          ),
                        ),
                      const SizedBox(height: 6),
                      Text(
                        project.title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                          height: 1.24,
                          letterSpacing: -0.2,
                        ),
                      ),
                      const Spacer(),
                      Row(
                        children: [
                          Icon(
                            Icons.school_outlined,
                            size: 13,
                            color: vis.accent,
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              project.semesterName ?? '-',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11.2,
                                fontWeight: FontWeight.w700,
                                color: AppColors.muted,
                              ),
                            ),
                          ),
                          Icon(
                            Icons.arrow_forward_rounded,
                            size: 15,
                            color: vis.accent,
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
      ),
    );
  }
}

/// Skeleton ringkas berkedip halus.
class ProjectCardSkeleton extends StatefulWidget {
  const ProjectCardSkeleton({super.key, this.horizontal = true});

  final bool horizontal;

  @override
  State<ProjectCardSkeleton> createState() => _ProjectCardSkeletonState();
}

class _ProjectCardSkeletonState extends State<ProjectCardSkeleton>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1050),
    );
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final reduced = MediaQuery.maybeDisableAnimationsOf(context) ?? false;
    if (reduced) {
      _ctrl.stop();
    } else if (!_ctrl.isAnimating) {
      _ctrl.repeat(reverse: true);
    }
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _ctrl,
      builder: (context, _) {
        final tone = Color.lerp(
          const Color(0xFFE5EFF4),
          const Color(0xFFD5E6EE),
          _ctrl.value,
        )!;
        Widget bar(double w, double h) => Container(
              width: w,
              height: h,
              decoration: BoxDecoration(
                color: tone,
                borderRadius: BorderRadius.circular(8),
              ),
            );

        if (!widget.horizontal) {
          return Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: AppColors.border),
            ),
            clipBehavior: Clip.antiAlias,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(height: 118, color: tone),
                Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      bar(64, 14),
                      const SizedBox(height: 8),
                      bar(150, 14),
                      const SizedBox(height: 6),
                      bar(110, 12),
                    ],
                  ),
                ),
              ],
            ),
          );
        }

        return Container(
          padding: const EdgeInsets.all(11),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: AppColors.border),
          ),
          child: Row(
            children: [
              Container(
                width: 96,
                height: 100,
                decoration: BoxDecoration(
                  color: tone,
                  borderRadius: BorderRadius.circular(16),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    bar(92, 14),
                    const SizedBox(height: 8),
                    bar(double.infinity, 14),
                    const SizedBox(height: 6),
                    bar(140, 12),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        bar(52, 18),
                        const SizedBox(width: 6),
                        bar(46, 18),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

/// Tampilan kosong / error yang lembut dan ramah.
class StateMessage extends StatelessWidget {
  const StateMessage({
    super.key,
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
    this.iconColor = AppColors.primary,
  });

  final IconData icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;
  final Color iconColor;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    iconColor.withValues(alpha: 0.16),
                    iconColor.withValues(alpha: 0.06),
                  ],
                ),
                borderRadius: BorderRadius.circular(24),
              ),
              child: Icon(icon, size: 34, color: iconColor),
            ),
            const SizedBox(height: 14),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 16.5,
                fontWeight: FontWeight.w800,
                color: AppColors.ink,
              ),
            ),
            const SizedBox(height: 5),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.muted,
                height: 1.48,
              ),
            ),
            if (actionLabel != null) ...[
              const SizedBox(height: 18),
              SizedBox(
                width: 190,
                child: OceanGradientButton(
                  label: actionLabel!,
                  height: 44,
                  compact: true,
                  onPressed: onAction,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Tombol lonceng notifikasi bergaya kaca buram dengan badge angka belum dibaca,
/// dipakai seragam di pojok kanan atas seluruh tab utama (Beranda, Proyek, Wishlist, Profil).
class HeaderNotificationBell extends StatelessWidget {
  const HeaderNotificationBell({
    super.key,
    required this.unreadCount,
    required this.onTap,
    this.buttonKey,
  });

  final int unreadCount;
  final VoidCallback onTap;
  final Key? buttonKey;

  @override
  Widget build(BuildContext context) {
    return TapScale(
      onTap: onTap,
      child: Tooltip(
        message: 'Notifikasi',
        child: Stack(
          clipBehavior: Clip.none,
          children: [
            Container(
              key: buttonKey,
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    Colors.white.withValues(alpha: 0.22),
                    Colors.white.withValues(alpha: 0.10),
                  ],
                ),
                borderRadius: BorderRadius.circular(13),
                border: Border.all(
                  color: Colors.white.withValues(alpha: 0.28),
                ),
              ),
              child: const Icon(
                Icons.notifications_rounded,
                size: 19,
                color: Colors.white,
              ),
            ),
            Positioned(
              right: -4,
              top: -4,
              child: AnimatedScale(
                scale: unreadCount > 0 ? 1.0 : 0.0,
                duration: const Duration(milliseconds: 220),
                curve: Curves.easeOutBack,
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 5,
                    vertical: 1.5,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFDE047),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: const Color(0xFF042636),
                      width: 1.5,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: const Color(0xFFFDE047).withValues(alpha: 0.45),
                        blurRadius: 8,
                      ),
                    ],
                  ),
                  child: Text(
                    unreadCount > 9 ? '9+' : '$unreadCount',
                    style: const TextStyle(
                      fontSize: 9.2,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF3B2F00),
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
}

enum AppToastType { info, success, warning, error }

OverlayEntry? _activeAppToastEntry;

AppToastType _inferToastType(String message) {
  final m = message.toLowerCase();
  if (m.contains('gagal') ||
      m.contains('tidak bisa') ||
      m.contains('tidak valid') ||
      m.contains('salah') ||
      m.contains('melebihi') ||
      m.contains('ditolak') ||
      m.contains('kesalahan') ||
      m.contains('kosong')) {
    return AppToastType.error;
  }
  if (m.contains('berhasil') ||
      m.contains('disalin') ||
      m.contains('disimpan') ||
      m.contains('ditambahkan') ||
      m.contains('dibaca') ||
      m.contains('diperbarui')) {
    return AppToastType.success;
  }
  if (m.contains('dihapus') ||
      m.contains('dibatalkan') ||
      m.contains('dikeluarkan') ||
      m.contains('belum') ||
      m.contains('minimal') ||
      m.contains('wajib')) {
    return AppToastType.warning;
  }
  return AppToastType.info;
}

/// Ikon aplikasi resmi TIF Hub (Konsep 2) untuk Splash Screen & pop-up notifikasi.
class AppBrandIcon extends StatelessWidget {
  const AppBrandIcon({
    super.key,
    this.size = 40,
    this.borderRadius = 12,
  });

  final double size;
  final double borderRadius;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(borderRadius),
      child: Image.asset(
        'assets/images/app-icon.png',
        width: size,
        height: size,
        fit: BoxFit.cover,
        errorBuilder: (_, _, _) => Container(
          width: size,
          height: size,
          decoration: const BoxDecoration(gradient: AppGradients.ocean),
          alignment: Alignment.center,
          child: Icon(
            Icons.hub_rounded,
            size: size * 0.52,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}

/// Lencana logo resmi TIF Hub murni untuk bagian atas seluruh pop-up dialog
/// (tanpa ikon tambahan lain agar tampil bersih dan seragam).
class AppDialogBrandBadge extends StatelessWidget {
  const AppDialogBrandBadge({
    super.key,
    this.size = 58,
  });

  final double size;

  @override
  Widget build(BuildContext context) {
    final radius = size * 0.31;
    return Center(
      child: Container(
        padding: const EdgeInsets.all(3),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(radius + 3),
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              AppColors.accentGlow.withValues(alpha: 0.45),
              AppColors.primary.withValues(alpha: 0.28),
            ],
          ),
          boxShadow: const [
            BoxShadow(
              color: Color(0x26022533),
              blurRadius: 14,
              offset: Offset(0, 6),
            ),
          ],
        ),
        child: AppBrandIcon(
          key: const ValueKey('dialog_brand_icon'),
          size: size,
          borderRadius: radius,
        ),
      ),
    );
  }
}

/// Indikator loading bermerek TIF Hub: logo aplikasi di tengah cincin putar halus
/// (pengganti CircularProgressIndicator polos di seluruh aplikasi).
class TifHubLoader extends StatefulWidget {
  const TifHubLoader({
    super.key,
    this.size = 48,
    this.ringColor,
    this.label,
    this.lightRing = false,
  });

  final double size;
  final Color? ringColor;
  final String? label;
  final bool lightRing;

  @override
  State<TifHubLoader> createState() => _TifHubLoaderState();
}

class _TifHubLoaderState extends State<TifHubLoader>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1050),
    )..repeat();
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.size;
    final logoSize = (s * 0.62).clamp(13.0, 56.0);
    final stroke = (s * 0.072).clamp(2.0, 3.6);
    final arcColor = widget.ringColor ??
        (widget.lightRing ? Colors.white : AppColors.primary);
    final trackColor = widget.lightRing
        ? Colors.white.withValues(alpha: 0.24)
        : AppColors.primary.withValues(alpha: 0.16);

    final spinner = RepaintBoundary(
      key: const ValueKey('tif_hub_loader'),
      child: SizedBox(
        width: s,
        height: s,
        child: Stack(
          alignment: Alignment.center,
          children: [
            RotationTransition(
              turns: _ctrl,
              child: CustomPaint(
                size: Size.square(s),
                painter: _TifHubLoaderRingPainter(
                  arcColor: arcColor,
                  trackColor: trackColor,
                  strokeWidth: stroke,
                ),
              ),
            ),
            AppBrandIcon(
              size: logoSize,
              borderRadius: logoSize * 0.28,
            ),
          ],
        ),
      ),
    );

    if (widget.label == null || widget.label!.isEmpty) return spinner;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        spinner,
        const SizedBox(height: 10),
        Text(
          widget.label!,
          style: TextStyle(
            fontSize: 12.2,
            fontWeight: FontWeight.w700,
            color: widget.lightRing
                ? Colors.white.withValues(alpha: 0.88)
                : AppColors.muted,
          ),
        ),
      ],
    );
  }
}

class _TifHubLoaderRingPainter extends CustomPainter {
  const _TifHubLoaderRingPainter({
    required this.arcColor,
    required this.trackColor,
    required this.strokeWidth,
  });

  final Color arcColor;
  final Color trackColor;
  final double strokeWidth;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = (math.min(size.width, size.height) - strokeWidth) / 2;

    canvas.drawCircle(
      center,
      radius,
      Paint()
        ..color = trackColor
        ..style = PaintingStyle.stroke
        ..strokeWidth = strokeWidth,
    );

    canvas.drawArc(
      Rect.fromCircle(center: center, radius: radius),
      -math.pi / 2,
      math.pi * 0.72,
      false,
      Paint()
        ..color = arcColor
        ..style = PaintingStyle.stroke
        ..strokeWidth = strokeWidth
        ..strokeCap = StrokeCap.round,
    );
  }

  @override
  bool shouldRepaint(covariant _TifHubLoaderRingPainter oldDelegate) {
    return oldDelegate.arcColor != arcColor ||
        oldDelegate.trackColor != trackColor ||
        oldDelegate.strokeWidth != strokeWidth;
  }
}

/// Pop-up notifikasi modern yang muncul halus dari bagian ATAS layar.
/// Menggantikan SnackBar hitam kaku di bagian bawah agar terasa selayaknya
/// notifikasi aplikasi mobile modern (bisa digeser ke atas atau ditutup langsung).
void showAppToast(
  BuildContext context,
  String message, {
  AppToastType? type,
  String? title,
  Duration duration = const Duration(milliseconds: 4800),
}) {
  final trimmed = message.trim();
  if (trimmed.isEmpty) return;

  final overlay = Overlay.maybeOf(context, rootOverlay: true);
  if (overlay == null) return;

  final resolvedType = type ?? _inferToastType(trimmed);

  try {
    _activeAppToastEntry?.remove();
  } catch (_) {}
  _activeAppToastEntry = null;

  late OverlayEntry entry;
  void removeEntry() {
    if (_activeAppToastEntry == entry) {
      _activeAppToastEntry = null;
    }
    try {
      entry.remove();
    } catch (_) {}
  }

  entry = OverlayEntry(
    builder: (ctx) => _TopFloatingToast(
      title: title,
      message: trimmed,
      type: resolvedType,
      duration: duration,
      onDismissed: removeEntry,
    ),
  );

  _activeAppToastEntry = entry;
  overlay.insert(entry);
}

class _TopFloatingToast extends StatefulWidget {
  const _TopFloatingToast({
    this.title,
    required this.message,
    required this.type,
    required this.duration,
    required this.onDismissed,
  });

  final String? title;
  final String message;
  final AppToastType type;
  final Duration duration;
  final VoidCallback onDismissed;

  @override
  State<_TopFloatingToast> createState() => _TopFloatingToastState();
}

class _TopFloatingToastState extends State<_TopFloatingToast>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;
  late final Animation<double> _fade;
  late final Animation<Offset> _slide;
  Timer? _hideTimer;
  bool _dismissing = false;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 220),
      reverseDuration: const Duration(milliseconds: 170),
    );
    final curved = CurvedAnimation(
      parent: _ctrl,
      curve: Curves.easeOutCubic,
      reverseCurve: Curves.easeInCubic,
    );
    _fade = curved;
    _slide = Tween<Offset>(
      begin: const Offset(0, -0.35),
      end: Offset.zero,
    ).animate(curved);

    _ctrl.forward();
    _hideTimer = Timer(widget.duration, _dismiss);
  }

  Future<void> _dismiss() async {
    if (_dismissing || !mounted) return;
    _dismissing = true;
    _hideTimer?.cancel();
    try {
      await _ctrl.reverse();
    } catch (_) {}
    widget.onDismissed();
  }

  @override
  void dispose() {
    _hideTimer?.cancel();
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final (IconData icon, Color accent, Color bg, String defaultTitle) =
        switch (widget.type) {
      AppToastType.success => (
          Icons.check_circle_rounded,
          AppColors.successDark,
          AppColors.successBg,
          tr('Berhasil', 'Success'),
        ),
      AppToastType.error => (
          Icons.error_outline_rounded,
          AppColors.dangerDark,
          AppColors.dangerBg,
          tr('Gagal', 'Failed'),
        ),
      AppToastType.warning => (
          Icons.warning_amber_rounded,
          AppColors.warnDark,
          AppColors.warnBg,
          tr('Perhatian', 'Warning'),
        ),
      AppToastType.info => (
          Icons.notifications_active_rounded,
          AppColors.primaryDark,
          AppColors.tint,
          tr('Pemberitahuan', 'Notification'),
        ),
    };

    return Positioned(
      top: 0,
      left: 0,
      right: 0,
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 0),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: SlideTransition(
                position: _slide,
                child: FadeTransition(
                  opacity: _fade,
                  child: Dismissible(
                    key: const ValueKey('app_top_floating_toast'),
                    direction: DismissDirection.up,
                    onDismissed: (_) {
                      _hideTimer?.cancel();
                      widget.onDismissed();
                    },
                    child: Material(
                      color: Colors.transparent,
                      child: Container(
                        padding: const EdgeInsets.fromLTRB(12, 11, 10, 11),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(18),
                          border: Border.all(
                            color: accent.withValues(alpha: 0.28),
                            width: 1.2,
                          ),
                          boxShadow: const [
                            BoxShadow(
                              color: Color(0x28022533),
                              blurRadius: 22,
                              offset: Offset(0, 8),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            // Ikon aplikasi TIF Hub + lencana status kecil (seperti push notif native)
                            SizedBox(
                              width: 42,
                              height: 42,
                              child: Stack(
                                clipBehavior: Clip.none,
                                children: [
                                  Container(
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(13),
                                      boxShadow: [
                                        BoxShadow(
                                          color: AppColors.primaryDeep
                                              .withValues(alpha: 0.22),
                                          blurRadius: 8,
                                          offset: const Offset(0, 3),
                                        ),
                                      ],
                                    ),
                                    child: const AppBrandIcon(
                                      key: ValueKey('toast_brand_icon'),
                                      size: 38,
                                      borderRadius: 12,
                                    ),
                                  ),
                                  Positioned(
                                    right: -2,
                                    bottom: -1,
                                    child: Container(
                                      width: 19,
                                      height: 19,
                                      decoration: BoxDecoration(
                                        color: bg,
                                        shape: BoxShape.circle,
                                        border: Border.all(
                                          color: Colors.white,
                                          width: 1.8,
                                        ),
                                      ),
                                      child: Icon(
                                        icon,
                                        size: 11.5,
                                        color: accent,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 11),
                            Expanded(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      const Text(
                                        'TIF Hub',
                                        style: TextStyle(
                                          fontSize: 10.8,
                                          fontWeight: FontWeight.w800,
                                          color: AppColors.ink,
                                          letterSpacing: 0.1,
                                        ),
                                      ),
                                      const Text(
                                        ' · ',
                                        style: TextStyle(
                                          fontSize: 10.8,
                                          fontWeight: FontWeight.w800,
                                          color: AppColors.subtle,
                                        ),
                                      ),
                                      Flexible(
                                        child: Text(
                                          widget.title ?? defaultTitle,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: 10.6,
                                            fontWeight: FontWeight.w800,
                                            color: accent,
                                            letterSpacing: 0.2,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    widget.message,
                                    maxLines: 3,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 12.6,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.ink,
                                      height: 1.32,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 6),
                            GestureDetector(
                              behavior: HitTestBehavior.opaque,
                              onTap: _dismiss,
                              child: Container(
                                width: 26,
                                height: 26,
                                decoration: const BoxDecoration(
                                  color: AppColors.surfaceSoft,
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(
                                  Icons.close_rounded,
                                  size: 15,
                                  color: AppColors.muted,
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
        ),
      ),
    );
  }
}
