import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/project.dart';
import '../services/api.dart';

class ClaimResult {
  const ClaimResult({
    required this.success,
    required this.message,
    this.claimId,
    this.ticketCode,
    this.requiresPasswordChange = false,
  });

  final bool success;
  final String message;
  final int? claimId;
  final String? ticketCode;
  final bool requiresPasswordChange;
}

class ProjectController extends ChangeNotifier {
  ProjectController(this._api);

  final ApiService _api;

  List<Project> _projects = <Project>[];
  List<Project> _homeProjects = <Project>[];
  List<Project> _wishlistProjects = <Project>[];
  List<CategoryItem> _categories = <CategoryItem>[];
  List<SemesterItem> _semesters = <SemesterItem>[];
  WarSummary? _war;

  int? _activeClaimId;
  String? _activeTicketCode;
  int? _studentSemesterId;

  String _searchQuery = '';
  int? _selectedCategoryId;
  int? _selectedSemesterId;
  String _availability = '';
  String _sort = 'newest';

  int _page = 1;
  int _totalPages = 1;
  int _total = 0;
  int _catalogTotal = 0;

  static const String _seenWishlistPrefPrefix = 'tif_hub_seen_wishlist_ids_';

  bool _isLoading = false;
  bool _isLoadingMore = false;
  bool _isLoadingDetail = false;
  bool _isClaiming = false;
  bool _isLoadingHome = false;
  bool _isLoadingWishlist = false;
  String _wishlistOwnerKey = 'default';
  bool _seenIdsLoaded = false;
  bool _isWishlistTabActive = false;
  bool _pendingMarkSeenOnLoad = false;
  final Set<int> _seenWishlistIds = <int>{};
  int _unseenWishlistCount = 0;

  String? _errorMessage;
  String? _detailErrorMessage;
  String? _homeErrorMessage;
  String? _wishlistErrorMessage;
  Project? _selectedProject;

  List<Project> get projects => _projects;
  List<Project> get homeProjects => _homeProjects;
  List<Project> get wishlistProjects => _wishlistProjects;
  List<CategoryItem> get categories => _categories;
  List<SemesterItem> get semesters => _semesters;
  WarSummary? get war => _war;
  int? get activeClaimId => _activeClaimId;
  String? get activeTicketCode => _activeTicketCode;
  int? get studentSemesterId => _studentSemesterId;
  bool get hasUserClaim => _activeClaimId != null;

  String get searchQuery => _searchQuery;
  int? get selectedCategoryId => _selectedCategoryId;
  int? get selectedSemesterId => _selectedSemesterId;
  String get availability => _availability;
  String get sort => _sort;

  int get page => _page;
  int get totalPages => _totalPages;
  int get total => _total;
  int get catalogTotal => _catalogTotal;
  bool get hasMore => _page < _totalPages;

  bool get isLoading => _isLoading;
  bool get isLoadingMore => _isLoadingMore;
  bool get isLoadingDetail => _isLoadingDetail;
  bool get isClaiming => _isClaiming;
  bool get isLoadingHome => _isLoadingHome;
  bool get isLoadingWishlist => _isLoadingWishlist;
  int get unseenWishlistCount => _unseenWishlistCount;

  String get _seenPrefKey => '$_seenWishlistPrefPrefix$_wishlistOwnerKey';

  /// Menetapkan pemilik akun aktif agar status "sudah dibaca" wishlist tersimpan per akun.
  void setWishlistOwner(int? userId) {
    final nextKey = userId != null && userId > 0 ? userId.toString() : 'default';
    if (_wishlistOwnerKey == nextKey) return;
    _wishlistOwnerKey = nextKey;
    _seenIdsLoaded = false;
    _seenWishlistIds.clear();
  }

  /// Menandai apakah pengguna sedang berada di tab Wishlist.
  void setWishlistTabActive(bool active) {
    _isWishlistTabActive = active;
  }

  Future<void> _ensureSeenIdsLoaded() async {
    if (_seenIdsLoaded) return;
    try {
      final prefs = await SharedPreferences.getInstance();
      final saved = prefs.getStringList(_seenPrefKey) ?? const <String>[];
      for (final raw in saved) {
        final id = int.tryParse(raw);
        if (id != null) _seenWishlistIds.add(id);
      }
    } catch (_) {
      // Abaikan jika penyimpanan lokal belum siap (mis. di test tanpa mock).
    } finally {
      _seenIdsLoaded = true;
    }
  }

  Future<void> _persistSeenWishlistIds() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(
        _seenPrefKey,
        _seenWishlistIds.map((id) => id.toString()).toList(),
      );
    } catch (_) {
      // Abaikan jika penyimpanan lokal tidak tersedia.
    }
  }

  void _recalculateUnseenWishlist() {
    _unseenWishlistCount = _wishlistProjects
        .where((p) => !_seenWishlistIds.contains(p.id))
        .length;
  }

  /// Menandai tab Wishlist sudah dibuka/dibaca dan menyimpannya secara permanen
  /// sehingga badge angka langsung hilang dan tidak muncul lagi saat hot restart.
  Future<void> markWishlistSeen() async {
    _pendingMarkSeenOnLoad = _wishlistProjects.isEmpty || _isLoadingWishlist;
    for (final p in _wishlistProjects) {
      _seenWishlistIds.add(p.id);
    }
    if (_unseenWishlistCount != 0) {
      _unseenWishlistCount = 0;
      notifyListeners();
    }
    await _ensureSeenIdsLoaded();
    for (final p in _wishlistProjects) {
      _seenWishlistIds.add(p.id);
    }
    await _persistSeenWishlistIds();
  }

  String? get errorMessage => _errorMessage;
  String? get detailErrorMessage => _detailErrorMessage;
  String? get homeErrorMessage => _homeErrorMessage;
  String? get wishlistErrorMessage => _wishlistErrorMessage;
  Project? get selectedProject => _selectedProject;

  bool get hasActiveFilters =>
      _searchQuery.isNotEmpty ||
      _selectedCategoryId != null ||
      _selectedSemesterId != null ||
      _availability.isNotEmpty ||
      _sort != 'newest';

  String resolveMediaUrl(String? rawPath) => _api.resolveMediaUrl(rawPath);

  List<Project> _parseProjects(dynamic rawItems) {
    if (rawItems is! List) return <Project>[];
    return rawItems
        .whereType<Map<String, dynamic>>()
        .map(Project.fromJson)
        .toList();
  }

  /// Menerapkan data meta dari respons `/projects` (war, kategori, semester, tiket).
  void _applyMeta(Map<String, dynamic> meta) {
    _activeClaimId = (meta['active_claim_id'] as num?)?.toInt();
    _activeTicketCode = meta['active_ticket_code']?.toString();
    _studentSemesterId = (meta['student_semester_id'] as num?)?.toInt();

    if (meta['war'] is Map<String, dynamic>) {
      _war = WarSummary.fromJson(meta['war'] as Map<String, dynamic>);
    }
    if (meta['categories'] is List) {
      _categories = (meta['categories'] as List)
          .whereType<Map<String, dynamic>>()
          .map(CategoryItem.fromJson)
          .where((c) {
            final name = c.name.trim().toLowerCase();
            final slug = c.slug.trim().toLowerCase();
            return name != 'lainnya' && slug != 'lainnya';
          })
          .toList();
    }
    if (meta['semesters'] is List) {
      _semesters = (meta['semesters'] as List)
          .whereType<Map<String, dynamic>>()
          .map(SemesterItem.fromJson)
          .toList();
    }
  }

  /// Memuat data Beranda (proyek terbaru tanpa filter) + info war & kategori.
  Future<void> loadHome() async {
    if (_isLoadingHome) return;
    _isLoadingHome = true;
    _homeErrorMessage = null;
    notifyListeners();

    try {
      final res = await _api.get('/projects', query: {
        'sort': 'newest',
        'page': '1',
        'limit': '8',
      });
      _homeProjects = _parseProjects(res['projects']);
      final meta = res['meta'];
      if (meta is Map<String, dynamic>) {
        _catalogTotal = (meta['total'] as num?)?.toInt() ?? _homeProjects.length;
        _applyMeta(meta);
      }
    } on ApiException catch (e) {
      _homeErrorMessage = e.message;
    } catch (_) {
      _homeErrorMessage = 'Gagal memuat beranda.';
    } finally {
      _isLoadingHome = false;
      notifyListeners();
    }
  }

  /// Memuat semua proyek yang ada di wishlist (API belum punya endpoint khusus,
  /// jadi daftar proyek dibaca per halaman lalu disaring yang `is_wishlisted`).
  Future<void> loadWishlist({bool markAsSeen = false}) async {
    if (_isLoadingWishlist) {
      if (markAsSeen) _pendingMarkSeenOnLoad = true;
      return;
    }
    _isLoadingWishlist = true;
    _wishlistErrorMessage = null;
    notifyListeners();

    try {
      await _ensureSeenIdsLoaded();
      final found = <Project>[];
      var page = 1;
      var totalPages = 1;
      do {
        final res = await _api.get('/projects', query: {
          'sort': 'newest',
          'page': page.toString(),
          'limit': '30',
        });
        found.addAll(_parseProjects(res['projects']).where((p) => p.isWishlisted));
        final meta = res['meta'];
        if (meta is Map<String, dynamic>) {
          totalPages = (meta['total_pages'] as num?)?.toInt() ?? 1;
        }
        page += 1;
      } while (page <= totalPages && page <= 15);
      _wishlistProjects = found;

      final currentIds = found.map((p) => p.id).toSet();
      final prevLen = _seenWishlistIds.length;
      _seenWishlistIds.retainWhere(currentIds.contains);
      var shouldPersist = _seenWishlistIds.length != prevLen;

      if (markAsSeen || _isWishlistTabActive || _pendingMarkSeenOnLoad) {
        _pendingMarkSeenOnLoad = false;
        _seenWishlistIds.addAll(currentIds);
        shouldPersist = true;
        _unseenWishlistCount = 0;
      } else {
        _recalculateUnseenWishlist();
      }

      if (shouldPersist) {
        await _persistSeenWishlistIds();
      }
    } on ApiException catch (e) {
      _wishlistErrorMessage = e.message;
    } catch (_) {
      _wishlistErrorMessage = 'Gagal memuat wishlist.';
    } finally {
      _isLoadingWishlist = false;
      notifyListeners();
    }
  }

  Future<void> loadProjects({bool refresh = true}) async {
    if (refresh) {
      _page = 1;
      _isLoading = true;
      _errorMessage = null;
    } else {
      if (_isLoading || _isLoadingMore || !hasMore) return;
      _isLoadingMore = true;
    }
    notifyListeners();

    try {
      final res = await _api.get('/projects', query: {
        'q': _searchQuery,
        'category_id': _selectedCategoryId?.toString() ?? '',
        'semester_id': _selectedSemesterId?.toString() ?? '',
        'availability': _availability,
        'sort': _sort,
        'page': _page.toString(),
        'limit': '12',
      });

      final parsed = _parseProjects(res['projects']);

      if (refresh) {
        _projects = parsed;
      } else {
        final existingIds = _projects.map((p) => p.id).toSet();
        _projects = [
          ..._projects,
          ...parsed.where((p) => !existingIds.contains(p.id)),
        ];
      }

      final meta = res['meta'];
      if (meta is Map<String, dynamic>) {
        _total = (meta['total'] as num?)?.toInt() ?? _projects.length;
        _totalPages = (meta['total_pages'] as num?)?.toInt() ?? 1;
        _page = (meta['page'] as num?)?.toInt() ?? _page;
        _applyMeta(meta);
      }
      _errorMessage = null;
    } on ApiException catch (e) {
      _errorMessage = e.message;
    } catch (_) {
      _errorMessage = 'Gagal memuat daftar project.';
    } finally {
      _isLoading = false;
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  Future<void> loadMore() async {
    if (!hasMore || _isLoading || _isLoadingMore) return;
    _page += 1;
    await loadProjects(refresh: false);
  }

  Future<void> setSearch(String query) async {
    final trimmed = query.trim();
    if (_searchQuery == trimmed) return;
    _searchQuery = trimmed;
    await loadProjects(refresh: true);
  }

  Future<void> setCategory(int? categoryId) async {
    if (_selectedCategoryId == categoryId) return;
    _selectedCategoryId = categoryId;
    await loadProjects(refresh: true);
  }

  Future<void> applyFilters({
    int? semesterId,
    String? availability,
    String? sort,
  }) async {
    _selectedSemesterId = semesterId;
    if (availability != null) _availability = availability;
    if (sort != null) _sort = sort;
    await loadProjects(refresh: true);
  }

  Future<void> resetFilters() async {
    _searchQuery = '';
    _selectedCategoryId = null;
    _selectedSemesterId = null;
    _availability = '';
    _sort = 'newest';
    await loadProjects(refresh: true);
  }

  /// Menyalin perubahan status proyek (hasil detail/klaim/wishlist) ke semua daftar.
  List<Project> _patchList(
    List<Project> source,
    int id,
    Project Function(Project) patch,
  ) {
    final idx = source.indexWhere((p) => p.id == id);
    if (idx < 0) return source;
    final updated = [...source];
    updated[idx] = patch(updated[idx]);
    return updated;
  }

  Future<Project?> loadDetail(int projectId, {Project? preview}) async {
    if (preview != null) {
      _selectedProject = preview;
    }
    _isLoadingDetail = true;
    _detailErrorMessage = null;
    notifyListeners();

    try {
      final res = await _api.get('/projects/$projectId');
      final raw = res['project'];
      if (raw is Map<String, dynamic>) {
        final detail = Project.fromJson(raw);
        _selectedProject = detail;

        Project patch(Project p) => p.copyWith(
              isTaken: detail.isTaken,
              canClaim: detail.canClaim,
              viewCount: detail.viewCount,
              memberCount: detail.memberCount,
              isWishlisted: detail.isWishlisted,
            );
        _projects = _patchList(_projects, detail.id, patch);
        _homeProjects = _patchList(_homeProjects, detail.id, patch);
        _wishlistProjects = _patchList(_wishlistProjects, detail.id, patch);
        return detail;
      }
      _detailErrorMessage = 'Data detail project tidak ditemukan.';
      return _selectedProject;
    } on ApiException catch (e) {
      _detailErrorMessage = e.message;
      return _selectedProject;
    } catch (_) {
      _detailErrorMessage = 'Gagal memuat detail project.';
      return _selectedProject;
    } finally {
      _isLoadingDetail = false;
      notifyListeners();
    }
  }

  Future<ClaimResult> claimProject(int projectId) async {
    _isClaiming = true;
    notifyListeners();

    try {
      final res = await _api.post('/projects/$projectId/claim');
      final claimId = (res['claim_id'] as num?)?.toInt();
      final ticketCode = res['ticket_code']?.toString();
      final message = (res['message'] as String?) ?? 'Project berhasil diklaim!';

      _activeClaimId = claimId ?? _activeClaimId;
      _activeTicketCode = ticketCode ?? _activeTicketCode;

      await Future.wait([
        loadDetail(projectId, preview: _selectedProject),
        loadProjects(refresh: true),
        loadHome(),
      ]);

      return ClaimResult(
        success: true,
        message: message,
        claimId: claimId,
        ticketCode: ticketCode,
      );
    } on ApiException catch (e) {
      return ClaimResult(
        success: false,
        message: e.message,
        requiresPasswordChange: e.data['must_change_password'] == true,
      );
    } catch (_) {
      return const ClaimResult(
        success: false,
        message: 'Terjadi kesalahan saat mengklaim project.',
      );
    } finally {
      _isClaiming = false;
      notifyListeners();
    }
  }

  Future<String?> toggleWishlist(int projectId) async {
    try {
      final res = await _api.post('/wishlists/$projectId/toggle');
      final wished = res['is_wishlisted'] == true;
      final message = res['message']?.toString() ?? 'Wishlist diperbarui.';

      Project? source;
      for (final list in [_projects, _homeProjects, _wishlistProjects]) {
        final idx = list.indexWhere((p) => p.id == projectId);
        if (idx >= 0) {
          source = list[idx];
          break;
        }
      }
      if (source == null &&
          _selectedProject != null &&
          _selectedProject!.id == projectId) {
        source = _selectedProject;
      }

      Project patch(Project p) => p.copyWith(isWishlisted: wished);
      _projects = _patchList(_projects, projectId, patch);
      _homeProjects = _patchList(_homeProjects, projectId, patch);

      await _ensureSeenIdsLoaded();
      if (wished) {
        if (source != null &&
            !_wishlistProjects.any((p) => p.id == projectId)) {
          _wishlistProjects = [patch(source), ..._wishlistProjects];
        } else {
          _wishlistProjects = _patchList(_wishlistProjects, projectId, patch);
        }
        if (_isWishlistTabActive) {
          _seenWishlistIds.add(projectId);
        } else {
          _seenWishlistIds.remove(projectId);
        }
      } else {
        _wishlistProjects =
            _wishlistProjects.where((p) => p.id != projectId).toList();
        _seenWishlistIds.remove(projectId);
      }
      _recalculateUnseenWishlist();
      await _persistSeenWishlistIds();

      if (_selectedProject != null && _selectedProject!.id == projectId) {
        _selectedProject = _selectedProject!.copyWith(isWishlisted: wished);
      }
      notifyListeners();
      return message;
    } on ApiException catch (e) {
      return e.message;
    } catch (_) {
      return 'Gagal memperbarui wishlist.';
    }
  }

  void clear() {
    _projects = <Project>[];
    _homeProjects = <Project>[];
    _wishlistProjects = <Project>[];
    _categories = <CategoryItem>[];
    _semesters = <SemesterItem>[];
    _war = null;
    _activeClaimId = null;
    _activeTicketCode = null;
    _studentSemesterId = null;
    _searchQuery = '';
    _selectedCategoryId = null;
    _selectedSemesterId = null;
    _availability = '';
    _sort = 'newest';
    _page = 1;
    _totalPages = 1;
    _total = 0;
    _catalogTotal = 0;
    _selectedProject = null;
    _errorMessage = null;
    _detailErrorMessage = null;
    _homeErrorMessage = null;
    _wishlistErrorMessage = null;
    _wishlistOwnerKey = 'default';
    _seenIdsLoaded = false;
    _isWishlistTabActive = false;
    _pendingMarkSeenOnLoad = false;
    _seenWishlistIds.clear();
    _unseenWishlistCount = 0;
    notifyListeners();
  }
}
