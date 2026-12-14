import 'package:flutter/foundation.dart';

import '../models/notification.dart';
import '../services/api.dart';

/// Controller notifikasi in-app mobile yang tersinkron langsung dengan tabel
/// `notifications` server (identik dengan fitur notifikasi versi web).
class NotificationController extends ChangeNotifier {
  NotificationController(this._api);

  final ApiService _api;

  List<AppNotification> _items = <AppNotification>[];
  int _unreadCount = 0;
  int _page = 1;
  int _totalPages = 1;
  int _total = 0;

  bool _isLoading = false;
  bool _isLoadingMore = false;
  bool _isMarkingAll = false;
  String? _errorMessage;

  List<AppNotification> get items => _items;
  int get unreadCount => _unreadCount;
  int get total => _total;
  bool get hasMore => _page < _totalPages;
  bool get isLoading => _isLoading;
  bool get isLoadingMore => _isLoadingMore;
  bool get isMarkingAll => _isMarkingAll;
  String? get errorMessage => _errorMessage;

  List<AppNotification> _parseItems(dynamic raw) {
    if (raw is! List) return <AppNotification>[];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(AppNotification.fromJson)
        .where((n) => n.id > 0)
        .toList();
  }

  /// Muat daftar notifikasi (halaman 1 atau halaman selanjutnya).
  Future<void> loadNotifications({
    bool refresh = true,
    bool silent = false,
  }) async {
    if (refresh) {
      if (_isLoading) return;
      _page = 1;
      if (!silent) {
        _isLoading = true;
        _errorMessage = null;
        notifyListeners();
      } else {
        _isLoading = true;
      }
    } else {
      if (_isLoading || _isLoadingMore || !hasMore) return;
      _isLoadingMore = true;
      notifyListeners();
    }

    try {
      final res = await _api.get('/notifications', query: {
        'page': _page.toString(),
        'limit': '20',
      });
      final parsed = _parseItems(res['notifications']);

      if (refresh) {
        _items = parsed;
      } else {
        final existing = _items.map((n) => n.id).toSet();
        _items = [
          ..._items,
          ...parsed.where((n) => !existing.contains(n.id)),
        ];
      }

      if (res['unread_count'] is num) {
        _unreadCount = (res['unread_count'] as num).toInt();
      } else {
        _unreadCount = _items.where((n) => !n.isRead).length;
      }

      final meta = res['meta'];
      if (meta is Map<String, dynamic>) {
        _total = (meta['total'] as num?)?.toInt() ?? _items.length;
        _totalPages = (meta['total_pages'] as num?)?.toInt() ?? 1;
        _page = (meta['page'] as num?)?.toInt() ?? _page;
      } else {
        _total = _items.length;
        _totalPages = 1;
      }
      _errorMessage = null;
    } on ApiException catch (e) {
      if (!silent) {
        _errorMessage = e.message;
      }
    } catch (_) {
      if (!silent) {
        _errorMessage = 'Gagal memuat notifikasi.';
      }
    } finally {
      _isLoading = false;
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  Future<void> loadMore() async {
    if (!hasMore || _isLoading || _isLoadingMore) return;
    _page += 1;
    await loadNotifications(refresh: false);
  }

  /// Menandai 1 notifikasi sebagai sudah dibaca (optimistic update + sinkron API).
  Future<void> markAsRead(int notificationId) async {
    final idx = _items.indexWhere((n) => n.id == notificationId);
    final wasUnread = idx >= 0 && !_items[idx].isRead;

    if (wasUnread) {
      final updated = [..._items];
      updated[idx] = updated[idx].copyWith(isRead: true);
      _items = updated;
      if (_unreadCount > 0) _unreadCount -= 1;
      notifyListeners();
    }

    try {
      final res = await _api.post('/notifications/$notificationId/read');
      if (res['unread_count'] is num) {
        _unreadCount = (res['unread_count'] as num).toInt();
        notifyListeners();
      }
    } catch (_) {
      // Abaikan error sementara agar pengalaman klik tetap mulus; akan disinkronkan ulang saat refresh.
    }
  }

  /// Menandai seluruh notifikasi sebagai sudah dibaca (sinkron dengan web).
  Future<bool> markAllAsRead() async {
    if (_isMarkingAll) return false;
    _isMarkingAll = true;
    notifyListeners();

    try {
      await _api.post('/notifications/read-all');
      _items = _items.map((n) => n.copyWith(isRead: true)).toList();
      _unreadCount = 0;
      return true;
    } catch (_) {
      return false;
    } finally {
      _isMarkingAll = false;
      notifyListeners();
    }
  }

  void clear() {
    _items = <AppNotification>[];
    _unreadCount = 0;
    _page = 1;
    _totalPages = 1;
    _total = 0;
    _isLoading = false;
    _isLoadingMore = false;
    _isMarkingAll = false;
    _errorMessage = null;
    notifyListeners();
  }
}
