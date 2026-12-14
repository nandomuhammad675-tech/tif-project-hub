import 'package:flutter/foundation.dart';

import '../models/project.dart';
import '../services/api.dart';

class AuthController extends ChangeNotifier {
  AuthController(this._api);

  final ApiService _api;

  UserProfile? _user;
  WarSummary? _war;
  int? _activeClaimId;
  int? _activeClaimProjectId;
  String? _activeTicketCode;
  String? _activeClaimTitle;
  bool _isInitialized = false;
  bool _isLoading = false;
  String? _errorMessage;

  ApiService get api => _api;
  UserProfile? get user => _user;
  WarSummary? get war => _war;
  int? get activeClaimId => _activeClaimId;
  int? get activeClaimProjectId => _activeClaimProjectId;
  String? get activeTicketCode => _activeTicketCode;
  String? get activeClaimTitle => _activeClaimTitle;
  bool get isInitialized => _isInitialized;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  bool get isAuthenticated => _api.hasToken && _user != null;

  void clearError() {
    if (_errorMessage != null) {
      _errorMessage = null;
      notifyListeners();
    }
  }

  /// Dipanggil di awal aplikasi untuk memulihkan sesi Bearer token tersimpan.
  Future<void> restoreSession() async {
    await _api.init();

    if (!_api.hasToken) {
      _user = null;
      _isInitialized = true;
      notifyListeners();
      return;
    }

    if (_api.cachedUser != null) {
      _user = UserProfile.fromJson(_api.cachedUser!);
    }

    try {
      final res = await _api.get('/auth/me');
      await _applySessionSnapshot(res);
    } on ApiException catch (e) {
      if (e.isUnauthorized) {
        _resetState();
      }
      // Jika gagal jaringan saat startup tapi cached user ada, pertahankan supaya user bisa refresh.
      if (_user == null) {
        _errorMessage = e.message;
      }
    } catch (_) {
      if (_user == null) {
        await _api.clearSession();
      }
    } finally {
      _isInitialized = true;
      notifyListeners();
    }
  }

  Future<bool> login(String identifier, String password) async {
    final cleanId = identifier.trim();
    if (cleanId.isEmpty || password.isEmpty) {
      _errorMessage = 'Email atau NIM dan password wajib diisi.';
      notifyListeners();
      return false;
    }

    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final res = await _api.post('/auth/login', {
        'email': cleanId,
        'password': password,
      });

      final token = res['token'] as String?;
      final rawUser = res['user'] as Map<String, dynamic>?;
      if (token == null || token.isEmpty || rawUser == null) {
        _errorMessage = 'Data sesi login tidak lengkap dari server.';
        return false;
      }

      await _api.saveSession(token: token, user: rawUser);
      await _applySessionSnapshot(res);
      return true;
    } on ApiException catch (e) {
      _errorMessage = e.message;
      return false;
    } catch (_) {
      _errorMessage = 'Terjadi kesalahan saat memproses login.';
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> refreshProfile() async {
    if (!_api.hasToken) return false;
    try {
      final res = await _api.get('/auth/me');
      await _applySessionSnapshot(res);
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      if (e.isUnauthorized) {
        forceLoggedOut(message: e.message);
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  Future<String?> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    _isLoading = true;
    notifyListeners();

    try {
      final res = await _api.post('/auth/change-password', {
        'current_password': currentPassword,
        'new_password': newPassword,
        'new_password_confirm': confirmPassword,
      });
      final newToken = res['token'] as String?;
      final rawUser = res['user'] as Map<String, dynamic>?;
      if (newToken != null && newToken.isNotEmpty) {
        await _api.saveSession(token: newToken, user: rawUser);
      }
      await _applySessionSnapshot(res);
      return null;
    } on ApiException catch (e) {
      return e.message;
    } catch (_) {
      return 'Gagal mengubah password. Silakan coba lagi.';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    _isLoading = true;
    notifyListeners();
    try {
      if (_api.hasToken) {
        await _api.post('/auth/logout');
      }
    } catch (_) {
      // Tetap hapus sesi lokal walaupun server sedang tidak terjangkau.
    } finally {
      await _api.clearSession();
      _resetState();
      _isLoading = false;
      notifyListeners();
    }
  }

  void forceLoggedOut({String? message}) {
    _resetState();
    _errorMessage = message;
    notifyListeners();
  }

  Future<bool> updateServerUrl(String url) async {
    final ok = await _api.setBaseUrl(url);
    notifyListeners();
    return ok;
  }

  Future<void> resetServerUrl() async {
    await _api.resetBaseUrl();
    notifyListeners();
  }

  /// Unggah foto profil baru (JPG/PNG/WEBP/GIF, maks. 2 MB) dan langsung perbarui sesi.
  Future<({bool success, String message})> uploadAvatar({
    required List<int> bytes,
    required String filename,
  }) async {
    if (bytes.isEmpty) {
      return (success: false, message: 'File foto kosong.');
    }
    if (bytes.length > 2 * 1024 * 1024) {
      return (
        success: false,
        message: 'Ukuran foto maksimal 2 MB. Pilih foto yang lebih kecil.',
      );
    }

    _isLoading = true;
    notifyListeners();
    try {
      final res = await _api.uploadMultipart(
        '/profile/avatar',
        field: 'avatar',
        bytes: bytes,
        filename: filename,
      );
      final rawUser = res['user'];
      if (rawUser is Map<String, dynamic>) {
        _user = UserProfile.fromJson(rawUser);
        await _api.updateCachedUser(rawUser);
      }
      return (
        success: true,
        message: (res['message'] ?? 'Foto profil berhasil diperbarui.')
            .toString(),
      );
    } on ApiException catch (e) {
      return (success: false, message: e.message);
    } catch (_) {
      return (success: false, message: 'Gagal mengunggah foto profil.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Hapus foto profil dan kembalikan ke avatar inisial.
  Future<({bool success, String message})> removeAvatar() async {
    _isLoading = true;
    notifyListeners();
    try {
      final res = await _api.post('/profile/avatar/remove');
      final rawUser = res['user'];
      if (rawUser is Map<String, dynamic>) {
        _user = UserProfile.fromJson(rawUser);
        await _api.updateCachedUser(rawUser);
      }
      return (
        success: true,
        message: (res['message'] ?? 'Foto profil dihapus.').toString(),
      );
    } on ApiException catch (e) {
      return (success: false, message: e.message);
    } catch (_) {
      return (success: false, message: 'Gagal menghapus foto profil.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> _applySessionSnapshot(Map<String, dynamic> res) async {
    final rawUser = res['user'];
    if (rawUser is Map<String, dynamic>) {
      _user = UserProfile.fromJson(rawUser);
      await _api.updateCachedUser(rawUser);
    }
    final rawWar = res['war'];
    if (rawWar is Map<String, dynamic>) {
      _war = WarSummary.fromJson(rawWar);
    }
    final rawClaim = res['active_claim'];
    if (rawClaim is Map<String, dynamic>) {
      _activeClaimId = (rawClaim['id'] as num?)?.toInt();
      _activeClaimProjectId = (rawClaim['project_id'] as num?)?.toInt();
      _activeTicketCode = rawClaim['ticket_code']?.toString();
      _activeClaimTitle = rawClaim['project_title']?.toString();
    } else {
      _activeClaimId = null;
      _activeClaimProjectId = null;
      _activeTicketCode = null;
      _activeClaimTitle = null;
    }
  }

  void _resetState() {
    _user = null;
    _war = null;
    _activeClaimId = null;
    _activeClaimProjectId = null;
    _activeTicketCode = null;
    _activeClaimTitle = null;
  }
}
