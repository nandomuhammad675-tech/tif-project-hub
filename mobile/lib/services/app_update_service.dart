import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';

/// Metadata versi terbaru aplikasi mobile yang dikirim dari `GET /api.php/app/version`.
class AppUpdateInfo {
  const AppUpdateInfo({
    required this.latestVersion,
    required this.latestBuild,
    required this.minSupportedBuild,
    required this.forceUpdate,
    required this.downloadUrl,
    required this.releaseNotes,
  });

  final String latestVersion;
  final int latestBuild;
  final int minSupportedBuild;
  final bool forceUpdate;
  final String downloadUrl;
  final String releaseNotes;

  bool hasUpdateFor(int installedBuild) =>
      latestBuild > installedBuild && downloadUrl.trim().isNotEmpty;

  bool isForcedFor(int installedBuild) =>
      hasUpdateFor(installedBuild) &&
      (forceUpdate || installedBuild < minSupportedBuild);

  bool get hasUpdate => hasUpdateFor(AppUpdateService.currentBuild);
  bool get isForced => isForcedFor(AppUpdateService.currentBuild);

  factory AppUpdateInfo.fromJson(
    Map<String, dynamic> json, {
    ApiService? api,
  }) {
    final app = json['app'] is Map<String, dynamic>
        ? json['app'] as Map<String, dynamic>
        : json;

    final rawUrl = (app['download_url'] as String?)?.trim() ?? '';
    final resolvedUrl = rawUrl.isEmpty
        ? ''
        : (rawUrl.startsWith('/') && api != null
            ? api.resolveMediaUrl(rawUrl)
            : rawUrl);

    final rawVer = (app['latest_version'] as String?)?.trim() ?? '';

    return AppUpdateInfo(
      latestVersion:
          rawVer.isNotEmpty ? rawVer : AppUpdateService.currentVersion,
      latestBuild: _asInt(app['latest_build'], AppUpdateService.currentBuild),
      minSupportedBuild: _asInt(app['min_supported_build'], 1),
      forceUpdate: app['force_update'] == true || app['force_update'] == 1,
      downloadUrl: resolvedUrl,
      releaseNotes: (app['release_notes'] as String?)?.trim() ?? '',
    );
  }

  static int _asInt(dynamic v, int fallback) {
    if (v is int) return v;
    if (v is num) return v.toInt();
    if (v is String) return int.tryParse(v.trim()) ?? fallback;
    return fallback;
  }
}

/// Layanan pengecekan update mandiri aplikasi Android tanpa Google Play Store.
///
/// Catatan rilis: setiap kali menaikkan `version:` di `mobile/pubspec.yaml`
/// (mis. `1.0.1+2`), sesuaikan juga [currentVersion] & [currentBuild] di sini.
class AppUpdateService {
  static const String currentVersion = '1.0.0';
  static const int currentBuild = 1;
  static const String _prefDismissedBuildKey = 'tif_dismissed_update_build';

  static String get versionLabel => 'v$currentVersion';

  static Future<AppUpdateInfo> fetchLatest(ApiService api) async {
    final res = await api.get('/app/version');
    return AppUpdateInfo.fromJson(res, api: api);
  }

  static Future<bool> shouldAutoPrompt(
    AppUpdateInfo info, {
    int installedBuild = currentBuild,
  }) async {
    if (!info.hasUpdateFor(installedBuild)) return false;
    if (info.isForcedFor(installedBuild)) return true;

    final prefs = await SharedPreferences.getInstance();
    final dismissedBuild = prefs.getInt(_prefDismissedBuildKey) ?? 0;
    return dismissedBuild < info.latestBuild;
  }

  static Future<void> dismissBuild(int buildNumber) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt(_prefDismissedBuildKey, buildNumber);
  }
}
