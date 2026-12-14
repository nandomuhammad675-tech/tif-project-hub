import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

enum AppLang { id, en }

/// Pengelola bahasa aplikasi (Bahasa Indonesia & English) yang tersimpan permanen
/// di SharedPreferences dan langsung memperbarui seluruh UI tanpa perlu restart.
class AppLocale extends ChangeNotifier {
  AppLocale._();

  static final AppLocale instance = AppLocale._();
  static const String _prefKey = 'tif_app_locale';

  AppLang _lang = AppLang.id;
  bool _loaded = false;

  AppLang get lang => _lang;
  bool get isId => _lang == AppLang.id;
  bool get isEn => _lang == AppLang.en;
  String get code => _lang == AppLang.en ? 'en' : 'id';
  String get displayName => _lang == AppLang.en ? 'English' : 'Indonesia';
  String get nativeFullName =>
      _lang == AppLang.en ? 'English' : 'Bahasa Indonesia';

  Future<void> init() async {
    if (_loaded) return;
    _loaded = true;
    try {
      final prefs = await SharedPreferences.getInstance();
      final saved = (prefs.getString(_prefKey) ?? '').trim().toLowerCase();
      final next = saved == 'en' ? AppLang.en : AppLang.id;
      if (next != _lang) {
        _lang = next;
        notifyListeners();
      }
    } catch (_) {
      // Tetap gunakan default Bahasa Indonesia bila SharedPreferences belum siap.
    }
  }

  Future<void> setLanguage(AppLang next) async {
    if (_lang == next && _loaded) return;
    _lang = next;
    _loaded = true;
    notifyListeners();
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefKey, next == AppLang.en ? 'en' : 'id');
    } catch (_) {
      // Abaikan kegagalan penyimpanan lokal; status in-memory tetap aktif.
    }
  }

  /// Reset ke Bahasa Indonesia untuk pengujian unit/widget.
  @visibleForTesting
  void resetForTest([AppLang initial = AppLang.id]) {
    _lang = initial;
    _loaded = false;
    notifyListeners();
  }
}

/// Helper ringkas pemilih teks Bahasa Indonesia atau English sesuai bahasa aktif.
String tr(String id, String en) => AppLocale.instance.isEn ? en : id;
