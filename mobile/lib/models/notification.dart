import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';

/// Model data notifikasi in-app (sinkron langsung dengan tabel `notifications` web).
class AppNotification {
  const AppNotification({
    required this.id,
    required this.type,
    required this.title,
    required this.message,
    this.referenceId,
    this.url,
    required this.isRead,
    this.createdAt,
    this.createdAtFormatted,
    this.readAt,
  });

  final int id;
  final String type;
  final String title;
  final String message;
  final String? referenceId;
  final String? url;
  final bool isRead;
  final String? createdAt;
  final String? createdAtFormatted;
  final String? readAt;

  AppNotification copyWith({
    bool? isRead,
    String? readAt,
  }) {
    return AppNotification(
      id: id,
      type: type,
      title: title,
      message: message,
      referenceId: referenceId,
      url: url,
      isRead: isRead ?? this.isRead,
      createdAt: createdAt,
      createdAtFormatted: createdAtFormatted,
      readAt: readAt ?? this.readAt,
    );
  }

  /// Teks waktu ringkas (mengutamakan `created_at_formatted` dari server).
  String get displayTime {
    final formatted = (createdAtFormatted ?? '').trim();
    if (formatted.isNotEmpty) return formatted;
    final raw = (createdAt ?? '').trim();
    if (raw.isEmpty) return 'Baru saja';
    final dt = DateTime.tryParse(raw.replaceFirst(' ', 'T'));
    if (dt == null) return raw;
    final diff = DateTime.now().difference(dt);
    if (diff.inSeconds < 60) return 'Baru saja';
    if (diff.inMinutes < 60) return '${diff.inMinutes} mnt lalu';
    if (diff.inHours < 24) return '${diff.inHours} jam lalu';
    if (diff.inDays < 7) return '${diff.inDays} hari lalu';
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    return '${dt.day} ${months[dt.month - 1]} · $hh:$mm';
  }

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    final rawRead = json['is_read'];
    final isRead = rawRead is bool
        ? rawRead
        : (rawRead is num
            ? rawRead != 0
            : rawRead?.toString().trim() == '1' ||
                rawRead?.toString().trim().toLowerCase() == 'true');

    String? nullableStr(dynamic v) {
      if (v == null) return null;
      final s = v.toString().trim();
      return s.isEmpty ? null : s;
    }

    return AppNotification(
      id: (json['id'] as num?)?.toInt() ??
          int.tryParse(json['id']?.toString() ?? '') ??
          0,
      type: (json['type'] ?? 'info').toString(),
      title: (json['title'] ?? '').toString(),
      message: (json['message'] ?? '').toString(),
      referenceId: nullableStr(json['reference_id']),
      url: nullableStr(json['url']),
      isRead: isRead,
      createdAt: nullableStr(json['created_at']),
      createdAtFormatted: nullableStr(json['created_at_formatted']),
      readAt: nullableStr(json['read_at']),
    );
  }
}

class NotificationVisual {
  const NotificationVisual({
    required this.icon,
    required this.bg,
    required this.fg,
    this.gradient,
    this.tag,
  });

  final IconData icon;
  final Color bg;
  final Color fg;
  final Gradient? gradient;
  final String? tag;
}

/// Pemetaan ikon & warna notifikasi identik dengan `app/Views/notifications/index.php` versi web.
NotificationVisual notificationVisualFor(String type) {
  switch (type) {
    case 'war_started':
      return const NotificationVisual(
        icon: Icons.bolt_rounded,
        bg: Color(0xFFFEF08A),
        fg: Color(0xFF713F12),
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFFFEF08A), Color(0xFFFACC15)],
        ),
        tag: 'Project War',
      );
    case 'war_scheduled':
      return const NotificationVisual(
        icon: Icons.calendar_month_rounded,
        bg: AppColors.tint,
        fg: AppColors.primaryDark,
        tag: 'Jadwal War',
      );
    case 'war_closed':
      return const NotificationVisual(
        icon: Icons.lock_outline_rounded,
        bg: AppColors.warnBg,
        fg: AppColors.warnText,
        tag: 'Project War',
      );
    case 'project_published':
      return const NotificationVisual(
        icon: Icons.inventory_2_rounded,
        bg: AppColors.tint,
        fg: AppColors.primaryDark,
        tag: 'Project Baru',
      );
    case 'wishlist_project_claimed':
      return const NotificationVisual(
        icon: Icons.bookmark_rounded,
        bg: AppColors.warnBg,
        fg: AppColors.warnText,
        tag: 'Wishlist',
      );
    case 'integrity_published':
      return const NotificationVisual(
        icon: Icons.verified_user_rounded,
        bg: AppColors.indigoBg,
        fg: AppColors.indigo,
        tag: 'Aturan',
      );
    case 'violation_approved':
      return const NotificationVisual(
        icon: Icons.warning_amber_rounded,
        bg: AppColors.dangerBg,
        fg: AppColors.dangerDark,
        tag: 'Pelanggaran',
      );
    case 'violation_rejected':
      return const NotificationVisual(
        icon: Icons.verified_rounded,
        bg: AppColors.successBg,
        fg: AppColors.successDark,
        tag: 'Laporan',
      );
    case 'claim_success':
    case 'group_member_added':
      return NotificationVisual(
        icon: Icons.check_circle_rounded,
        bg: AppColors.successBg,
        fg: AppColors.successDark,
        tag: type == 'claim_success' ? 'Klaim' : 'Kelompok',
      );
    case 'group_invite':
      return const NotificationVisual(
        icon: Icons.groups_rounded,
        bg: AppColors.indigoBg,
        fg: AppColors.indigo,
        tag: 'Kelompok',
      );
    case 'group_invite_rejected':
    case 'group_invite_cancelled':
      return const NotificationVisual(
        icon: Icons.info_outline_rounded,
        bg: AppColors.warnBg,
        fg: AppColors.warnText,
        tag: 'Kelompok',
      );
    case 'group_member_removed':
      return const NotificationVisual(
        icon: Icons.person_remove_rounded,
        bg: AppColors.dangerBg,
        fg: AppColors.dangerDark,
        tag: 'Kelompok',
      );
    default:
      return const NotificationVisual(
        icon: Icons.notifications_rounded,
        bg: AppColors.tint,
        fg: AppColors.primaryDark,
        tag: 'Info',
      );
  }
}
