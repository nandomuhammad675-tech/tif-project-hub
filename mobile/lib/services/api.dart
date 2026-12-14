import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiException implements Exception {
  ApiException(
    this.message, {
    this.statusCode = 0,
    this.isUnauthorized = false,
    this.data = const <String, dynamic>{},
  });

  final String message;
  final int statusCode;
  final bool isUnauthorized;
  final Map<String, dynamic> data;

  @override
  String toString() => message;
}

class ApiService {
  static const String _envBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String _prefBaseUrlKey = 'tif_api_base_url';
  static const String _prefTokenKey = 'tif_auth_token';
  static const String _prefUserKey = 'tif_auth_user';
  static const Duration _timeout = Duration(seconds: 15);

  ApiService({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;
  SharedPreferences? _prefs;

  String _baseUrl = defaultBaseUrl;
  String? _token;
  Map<String, dynamic>? _cachedUser;

  static String get defaultBaseUrl {
    if (_envBaseUrl.trim().isNotEmpty) {
      return normalizeBaseUrl(_envBaseUrl) ?? 'http://10.0.2.2:8001/api.php';
    }
    if (kIsWeb) {
      return 'http://localhost:8001/api.php';
    }
    if (defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2:8001/api.php';
    }
    return 'http://127.0.0.1:8001/api.php';
  }

  String get baseUrl => _baseUrl;
  String? get token => _token;
  bool get hasToken => _token != null && _token!.isNotEmpty;
  Map<String, dynamic>? get cachedUser => _cachedUser;

  /// Callback dipanggil saat server mengembalikan HTTP 401 (token kedaluwarsa/dicabut).
  VoidCallback? onUnauthorized;

  Future<void> init() async {
    _prefs ??= await SharedPreferences.getInstance();
    if (kReleaseMode) {
      // Di build rilis, kunci endpoint API ke konfigurasi build agar tidak bisa dibelokkan.
      _baseUrl = defaultBaseUrl;
    } else {
      final savedUrl = _prefs?.getString(_prefBaseUrlKey);
      final normalized = savedUrl != null ? normalizeBaseUrl(savedUrl) : null;
      _baseUrl = normalized ?? defaultBaseUrl;
    }

    _token = _prefs?.getString(_prefTokenKey);
    final userRaw = _prefs?.getString(_prefUserKey);
    if (userRaw != null && userRaw.isNotEmpty) {
      try {
        final decoded = jsonDecode(userRaw);
        if (decoded is Map<String, dynamic>) {
          _cachedUser = decoded;
        }
      } catch (_) {
        _cachedUser = null;
      }
    }
  }

  static bool isLocalDevHost(String host) {
    final lower = host.trim().toLowerCase();
    return lower == 'localhost' ||
        lower == '127.0.0.1' ||
        lower == '10.0.2.2' ||
        lower == '::1';
  }

  static String? normalizeBaseUrl(
    String raw, {
    bool enforceHttpsForRemote = kReleaseMode,
  }) {
    var trimmed = raw.trim();
    if (trimmed.isEmpty) return null;
    if (!trimmed.startsWith('http://') && !trimmed.startsWith('https://')) {
      trimmed = 'http://$trimmed';
    }
    final parsed = Uri.tryParse(trimmed);
    if (parsed == null || !parsed.hasScheme || parsed.host.isEmpty) {
      return null;
    }
    if (parsed.scheme != 'http' && parsed.scheme != 'https') {
      return null;
    }
    if (enforceHttpsForRemote &&
        parsed.scheme != 'https' &&
        !isLocalDevHost(parsed.host)) {
      return null;
    }
    var path = parsed.path;
    while (path.endsWith('/') && path.length > 1) {
      path = path.substring(0, path.length - 1);
    }
    if (path.endsWith('/auth/login')) {
      path = path.substring(0, path.length - '/auth/login'.length);
    }
    if (path.isEmpty || path == '/') {
      path = '/api.php';
    } else if (!path.endsWith('/api.php') && !path.endsWith('/api')) {
      path = '$path/api.php';
    }
    return parsed.replace(path: path, query: null, fragment: null).toString();
  }

  Future<bool> setBaseUrl(String rawUrl) async {
    final normalized = normalizeBaseUrl(rawUrl);
    if (normalized == null) return false;
    _baseUrl = normalized;
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.setString(_prefBaseUrlKey, normalized);
    return true;
  }

  Future<void> resetBaseUrl() async {
    _baseUrl = defaultBaseUrl;
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.remove(_prefBaseUrlKey);
  }

  Future<void> saveSession({
    required String token,
    Map<String, dynamic>? user,
  }) async {
    _token = token;
    _cachedUser = user;
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.setString(_prefTokenKey, token);
    if (user != null) {
      await _prefs?.setString(_prefUserKey, jsonEncode(user));
    }
  }

  Future<void> updateCachedUser(Map<String, dynamic>? user) async {
    _cachedUser = user;
    _prefs ??= await SharedPreferences.getInstance();
    if (user == null) {
      await _prefs?.remove(_prefUserKey);
    } else {
      await _prefs?.setString(_prefUserKey, jsonEncode(user));
    }
  }

  Future<void> clearSession() async {
    _token = null;
    _cachedUser = null;
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.remove(_prefTokenKey);
    await _prefs?.remove(_prefUserKey);
  }

  /// Ubah path relatif aset server (`/uploads/projects/foo.jpg` atau `/uploads/avatars/u123.jpg`)
  /// menjadi URL lengkap lewat endpoint `/media` agar selalu menyertakan header CORS
  /// sehingga gambar tampil lancar di Flutter Web (Edge/Chrome), Emulator, & HP nyata.
  String resolveMediaUrl(String? rawPath) {
    if (rawPath == null || rawPath.trim().isEmpty) return '';
    final path = rawPath.trim();
    if (path.startsWith('http://') || path.startsWith('https://')) {
      return path;
    }

    final normalizedPath = path.startsWith('/') ? path : '/$path';
    final pathOnly = normalizedPath.split('?').first.split('#').first;

    // Arahkan aset upload publik melalui endpoint API `/media?bucket=...&file=...`
    // agar header CORS selalu aktif di PHP built-in server maupun produksi.
    for (final bucket in const ['avatars', 'projects']) {
      final bucketPrefix = '/uploads/$bucket/';
      if (pathOnly.startsWith(bucketPrefix)) {
        final rawFilename = pathOnly.substring(bucketPrefix.length);
        if (rawFilename.isNotEmpty && !rawFilename.contains('/')) {
          var decodedFilename = rawFilename;
          try {
            decodedFilename = Uri.decodeComponent(rawFilename);
          } catch (_) {
            decodedFilename = rawFilename;
          }
          return _buildUri('/media', {
            'bucket': bucket,
            'file': decodedFilename,
          }).toString();
        }
      }
    }

    final base = Uri.parse(_baseUrl);
    var prefix = base.path;
    if (prefix.endsWith('/api.php')) {
      prefix = prefix.substring(0, prefix.length - '/api.php'.length);
    } else if (prefix.endsWith('/api')) {
      prefix = prefix.substring(0, prefix.length - '/api'.length);
    }
    return base
        .replace(
          path: '$prefix$pathOnly',
          query: null,
          fragment: null,
        )
        .toString();
  }

  Uri _buildUri(String endpoint, [Map<String, String>? query]) {
    final cleanEndpoint = endpoint.startsWith('/') ? endpoint : '/$endpoint';
    final base = Uri.parse(_baseUrl);
    final combinedPath = '${base.path}$cleanEndpoint';
    final cleanQuery = <String, String>{};
    if (query != null) {
      query.forEach((k, v) {
        if (v.trim().isNotEmpty) {
          cleanQuery[k] = v.trim();
        }
      });
    }
    return base.replace(
      path: combinedPath,
      queryParameters: cleanQuery.isEmpty ? null : cleanQuery,
    );
  }

  Map<String, String> _headers({bool hasBody = false}) {
    final headers = <String, String>{
      'Accept': 'application/json',
      'X-Requested-With': 'TIFHubMobile',
    };
    // Cegah Dart HttpClient Android memakai ulang soket keep-alive mati pada PHP built-in server (php -S).
    if (!kIsWeb) {
      headers['Connection'] = 'close';
    }
    if (hasBody) {
      headers['Content-Type'] = 'application/json; charset=UTF-8';
    }
    if (hasToken) {
      headers['Authorization'] = 'Bearer $_token';
    }
    return headers;
  }

  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? query,
  }) async {
    return _send(() => _client.get(
          _buildUri(endpoint, query),
          headers: _headers(),
        ));
  }

  Future<Map<String, dynamic>> post(
    String endpoint, [
    Map<String, dynamic>? body,
  ]) async {
    return _send(() => _client.post(
          _buildUri(endpoint),
          headers: _headers(hasBody: true),
          body: jsonEncode(body ?? const <String, dynamic>{}),
        ));
  }

  Future<Map<String, dynamic>> uploadMultipart(
    String endpoint, {
    required String field,
    required List<int> bytes,
    required String filename,
  }) async {
    return _send(() async {
      final req = http.MultipartRequest('POST', _buildUri(endpoint));
      req.headers.addAll(_headers(hasBody: false));
      req.files.add(
        http.MultipartFile.fromBytes(field, bytes, filename: filename),
      );
      final streamed = await _client.send(req);
      return http.Response.fromStream(streamed);
    });
  }

  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() requestFn,
  ) async {
    http.Response response;
    try {
      response = await requestFn().timeout(_timeout);
    } on TimeoutException {
      throw ApiException(
        kReleaseMode
            ? 'Koneksi ke server habis waktu. Periksa koneksi internet kamu lalu coba lagi.'
            : 'Koneksi ke server habis waktu. Periksa apakah server PHP berjalan di $_baseUrl.',
      );
    } on http.ClientException catch (e) {
      throw ApiException(
        kReleaseMode
            ? 'Gagal terhubung ke server. Periksa koneksi internet kamu lalu coba lagi.'
            : 'Gagal terhubung ke server ($_baseUrl): ${e.message}',
      );
    } catch (_) {
      throw ApiException(
        kReleaseMode
            ? 'Tidak dapat menjangkau server. Periksa koneksi jaringan kamu.'
            : 'Tidak dapat menjangkau server ($_baseUrl). Periksa koneksi jaringan kamu.',
      );
    }

    Map<String, dynamic> decoded;
    try {
      final raw = utf8.decode(response.bodyBytes);
      final parsed = jsonDecode(raw);
      if (parsed is Map<String, dynamic>) {
        decoded = parsed;
      } else {
        throw ApiException(
          'Respons server tidak valid (${response.statusCode}).',
          statusCode: response.statusCode,
        );
      }
    } on ApiException {
      rethrow;
    } catch (_) {
      throw ApiException(
        'Server mengirim respons bukan JSON (${response.statusCode}).',
        statusCode: response.statusCode,
      );
    }

    final ok = response.statusCode >= 200 &&
        response.statusCode < 300 &&
        decoded['success'] != false;

    if (!ok) {
      final isUnauthorized = response.statusCode == 401;
      final message = (decoded['message'] as String?)?.trim().isNotEmpty == true
          ? (decoded['message'] as String).trim()
          : 'Permintaan gagal (${response.statusCode}).';
      if (isUnauthorized) {
        await clearSession();
        onUnauthorized?.call();
      }
      throw ApiException(
        message,
        statusCode: response.statusCode,
        isUnauthorized: isUnauthorized,
        data: decoded,
      );
    }

    return decoded;
  }
}
