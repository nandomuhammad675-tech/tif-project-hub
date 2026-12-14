import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

/// Palet warna kaya & hidup untuk TIF Hub Mobile App (basis Atlantic Ocean + aksen kategori).
class AppColors {
  static const primary = Color(0xFF037992);
  static const primaryDark = Color(0xFF024C5D);
  static const primaryDeep = Color(0xFF022636);
  static const abyss = Color(0xFF011624);
  static const oceanMid = Color(0xFF149AB6);
  static const secondary = Color(0xFF299CB8);
  static const accent = Color(0xFF38BDF8);
  static const accentGlow = Color(0xFF7EE3F5);

  // Latar lembut sejuk agar kartu putih & kartu warna-warni tampil menonjol.
  static const bg = Color(0xFFEEF5F8);
  static const card = Color(0xFFFFFFFF);
  static const surfaceSoft = Color(0xFFF3F8FB);
  static const border = Color(0xFFDCE9EF);
  static const borderSoft = Color(0xFFEAF2F6);

  static const ink = Color(0xFF072230);
  static const body = Color(0xFF2B4657);
  static const muted = Color(0xFF5D7889);
  static const subtle = Color(0xFF7B93A3);

  static const tint = Color(0xFFE1F3F8);
  static const tintSoft = Color(0xFFF0F9FC);

  // Aksen warna pelengkap (statistik, kategori, badge).
  static const indigo = Color(0xFF4F46E5);
  static const indigoBg = Color(0xFFEEF2FF);
  static const violet = Color(0xFF7C3AED);
  static const violetBg = Color(0xFFF3E8FF);
  static const rose = Color(0xFFE11D48);
  static const coral = Color(0xFFF97316);
  static const coralBg = Color(0xFFFFF7ED);

  static const success = Color(0xFF10B981);
  static const successDark = Color(0xFF047857);
  static const successBg = Color(0xFFECFDF5);
  static const successBorder = Color(0xFFA7F3D0);

  static const danger = Color(0xFFDC2626);
  static const dangerDark = Color(0xFFB91C1C);
  static const dangerBg = Color(0xFFFEF2F2);
  static const dangerBorder = Color(0xFFFECACA);

  static const warn = Color(0xFFF59E0B);
  static const warnDark = Color(0xFFB45309);
  static const warnText = Color(0xFF92400E);
  static const warnBg = Color(0xFFFFFBEB);
  static const warnBorder = Color(0xFFFDE68A);
}

class AppGradients {
  /// Gradien tombol & tab aktif (teal dalam → cyan cerah).
  static const ocean = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF025A70), AppColors.primary, Color(0xFF18B2CC)],
    stops: [0.0, 0.52, 1.0],
  );

  /// Gradien header lengkung beranda / profil / login (aurora laut → biru dalam).
  static const auroraHeader = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [
      Color(0xFF021B2B),
      Color(0xFF024E63),
      Color(0xFF05829D),
      Color(0xFF1AA7C4),
    ],
    stops: [0.0, 0.36, 0.74, 1.0],
  );

  /// Gradien kartu Project War aktif (ocean cerah → biru elektrik).
  static const warActive = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF025B72), Color(0xFF0891B2), Color(0xFF2563EB)],
  );

  /// Gradien kartu Project War non-aktif / selesai (midnight ocean → indigo teal).
  static const warIdle = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF09253B), Color(0xFF0E4560), Color(0xFF17607D)],
  );

  /// Gradien hangat untuk header Wishlist / aksen emas.
  static const wishlistHeader = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF033B4E), Color(0xFF037992), Color(0xFF0EA5E9)],
  );

  /// Gradien tiket digital pass.
  static const ticketPass = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF035268), Color(0xFF0588A4), Color(0xFF14B8A6)],
  );

  /// Gradien lembut kartu panduan & highlight hangat.
  static const warmGlow = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFFFFF8EB), Color(0xFFFFF1D6)],
  );

  static const leaderAmber = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFFD97706), Color(0xFFF59E0B)],
  );
}

/// Paket warna, gradien, dan ikon unik per kategori proyek.
class CategoryVisual {
  const CategoryVisual({
    required this.icon,
    required this.gradient,
    required this.accent,
    required this.softBg,
  });

  final IconData icon;
  final LinearGradient gradient;
  final Color accent;
  final Color softBg;
}

CategoryVisual categoryVisualFor(String? name) {
  final lower = (name ?? '').trim().toLowerCase();

  if (lower.contains('web')) {
    return const CategoryVisual(
      icon: Icons.language_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF0284C7), Color(0xFF06B6D4)],
      ),
      accent: Color(0xFF0284C7),
      softBg: Color(0xFFE0F2FE),
    );
  }
  if (lower.contains('mobile') || lower.contains('android')) {
    return const CategoryVisual(
      icon: Icons.smartphone_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF4F46E5), Color(0xFF8B5CF6)],
      ),
      accent: Color(0xFF4F46E5),
      softBg: Color(0xFFEEF2FF),
    );
  }
  if (lower.contains('desktop')) {
    return const CategoryVisual(
      icon: Icons.desktop_windows_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF1D4ED8), Color(0xFF38BDF8)],
      ),
      accent: Color(0xFF1D4ED8),
      softBg: Color(0xFFDBEAFE),
    );
  }
  if (lower.contains('iot') || lower.contains('sensor') || lower.contains('robot')) {
    return const CategoryVisual(
      icon: Icons.sensors_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF059669), Color(0xFF14B8A6)],
      ),
      accent: Color(0xFF059669),
      softBg: Color(0xFFD1FAE5),
    );
  }
  // Gunakan word-boundary agar "lainnya" tidak cocok dengan "ai"!
  if (RegExp(r'\bai\b').hasMatch(lower) ||
      lower.contains('kecerdasan') ||
      lower.contains('machine') ||
      lower.contains('data')) {
    return const CategoryVisual(
      icon: Icons.psychology_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF9333EA), Color(0xFFEC4899)],
      ),
      accent: Color(0xFF9333EA),
      softBg: Color(0xFFF3E8FF),
    );
  }
  if (lower.contains('game')) {
    return const CategoryVisual(
      icon: Icons.sports_esports_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFFEA580C), Color(0xFFF43F5E)],
      ),
      accent: Color(0xFFEA580C),
      softBg: Color(0xFFFFEDD5),
    );
  }
  if (lower.contains('sistem') || lower.contains('informasi')) {
    return const CategoryVisual(
      icon: Icons.storage_rounded,
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF037992), Color(0xFF2DD4BF)],
      ),
      accent: Color(0xFF037992),
      softBg: Color(0xFFCCFBF1),
    );
  }
  // Lainnya / default: hangat keemasan.
  return const CategoryVisual(
    icon: Icons.widgets_rounded,
    gradient: LinearGradient(
      begin: Alignment.topLeft,
      end: Alignment.bottomRight,
      colors: [Color(0xFFD97706), Color(0xFFF59E0B)],
    ),
    accent: Color(0xFFD97706),
    softBg: Color(0xFFFEF3C7),
  );
}

class AppShadows {
  static const card = <BoxShadow>[
    BoxShadow(
      color: Color(0x12022533),
      blurRadius: 18,
      offset: Offset(0, 6),
    ),
  ];

  static const soft = <BoxShadow>[
    BoxShadow(
      color: Color(0x0D022533),
      blurRadius: 10,
      offset: Offset(0, 3),
    ),
  ];

  static const floatingNav = <BoxShadow>[
    BoxShadow(
      color: Color(0x30021A26),
      blurRadius: 26,
      offset: Offset(0, 10),
    ),
  ];

  static List<BoxShadow> coloredGlow(Color color) => [
        BoxShadow(
          color: color.withValues(alpha: 0.30),
          blurRadius: 14,
          offset: const Offset(0, 5),
        ),
      ];
}

class AppTheme {
  /// Disamakan dengan font website admin & mahasiswa (`Plus Jakarta Sans`).
  static const String fontFamily = 'PlusJakartaSans';

  static ThemeData light() {
    final scheme = ColorScheme.fromSeed(
      seedColor: AppColors.primary,
      primary: AppColors.primary,
      secondary: AppColors.secondary,
      surface: AppColors.card,
    );

    OutlineInputBorder inputBorder(Color color, [double width = 1.2]) {
      return OutlineInputBorder(
        borderRadius: BorderRadius.circular(15),
        borderSide: BorderSide(color: color, width: width),
      );
    }

    return ThemeData(
      useMaterial3: true,
      fontFamily: fontFamily,
      colorScheme: scheme,
      scaffoldBackgroundColor: AppColors.bg,
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.transparent,
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        systemOverlayStyle: SystemUiOverlayStyle.light,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.surfaceSoft,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 14,
        ),
        hintStyle: const TextStyle(
          color: Color(0xFF8CA4B3),
          fontSize: 13.8,
          fontWeight: FontWeight.w400,
        ),
        border: inputBorder(Colors.transparent),
        enabledBorder: inputBorder(AppColors.border, 1.0),
        focusedBorder: inputBorder(AppColors.primary, 1.6),
        errorBorder: inputBorder(AppColors.danger, 1.2),
        focusedErrorBorder: inputBorder(AppColors.danger, 1.6),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: Colors.white,
          minimumSize: const Size(0, 48),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(15),
          ),
          textStyle: const TextStyle(
            fontSize: 14.5,
            fontWeight: FontWeight.w800,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.primaryDark,
          backgroundColor: Colors.white,
          minimumSize: const Size(0, 46),
          side: const BorderSide(color: AppColors.border, width: 1.2),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
          textStyle: const TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: AppColors.primary,
          textStyle: const TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: const Color(0xFF062332),
        contentTextStyle: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w600,
          fontSize: 13,
        ),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
        ),
      ),
      dividerColor: AppColors.borderSoft,
    );
  }
}
