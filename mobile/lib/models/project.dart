class CategoryItem {
  const CategoryItem({
    required this.id,
    required this.name,
    required this.slug,
    this.icon,
  });

  final int id;
  final String name;
  final String slug;
  final String? icon;

  factory CategoryItem.fromJson(Map<String, dynamic> json) {
    return CategoryItem(
      id: _toInt(json['id']),
      name: _toStr(json['name']),
      slug: _toStr(json['slug']),
      icon: _toNullableStr(json['icon']),
    );
  }
}

class SemesterItem {
  const SemesterItem({
    required this.id,
    required this.name,
    required this.code,
  });

  final int id;
  final String name;
  final String code;

  factory SemesterItem.fromJson(Map<String, dynamic> json) {
    return SemesterItem(
      id: _toInt(json['id']),
      name: _toStr(json['name']),
      code: _toStr(json['code']),
    );
  }
}

class ProjectImage {
  const ProjectImage({
    required this.id,
    required this.filename,
    required this.url,
    required this.isCover,
    required this.sortOrder,
  });

  final int id;
  final String filename;
  final String url;
  final bool isCover;
  final int sortOrder;

  factory ProjectImage.fromJson(Map<String, dynamic> json) {
    return ProjectImage(
      id: _toInt(json['id']),
      filename: _toStr(json['filename']),
      url: _toStr(json['url']),
      isCover: _toBool(json['is_cover']),
      sortOrder: _toInt(json['sort_order']),
    );
  }
}

class ProjectMember {
  const ProjectMember({
    this.id,
    required this.name,
    this.nim,
    this.className,
    required this.roleInProject,
  });

  final int? id;
  final String name;
  final String? nim;
  final String? className;
  final String roleInProject;

  bool get isLeader => roleInProject.toLowerCase() == 'ketua';

  factory ProjectMember.fromJson(Map<String, dynamic> json) {
    return ProjectMember(
      id: json['id'] == null ? null : _toInt(json['id']),
      name: _toStr(json['name']),
      nim: _toNullableStr(json['nim']),
      className: _toNullableStr(json['class']),
      roleInProject: _toStr(json['role_in_project'], fallback: 'Anggota'),
    );
  }
}

class ProjectClaimInfo {
  const ProjectClaimInfo({
    required this.id,
    required this.ticketCode,
    this.studentName,
    this.studentNim,
    this.groupName,
    this.leaderName,
    this.semesterName,
    this.claimedAt,
    required this.isMine,
  });

  final int id;
  final String ticketCode;
  final String? studentName;
  final String? studentNim;
  final String? groupName;
  final String? leaderName;
  final String? semesterName;
  final String? claimedAt;
  final bool isMine;

  factory ProjectClaimInfo.fromJson(Map<String, dynamic> json) {
    return ProjectClaimInfo(
      id: _toInt(json['id']),
      ticketCode: _toStr(json['ticket_code']),
      studentName: _toNullableStr(json['student_name']),
      studentNim: _toNullableStr(json['student_nim']),
      groupName: _toNullableStr(json['group_name']),
      leaderName: _toNullableStr(json['leader_name']),
      semesterName: _toNullableStr(json['semester_name']),
      claimedAt: _toNullableStr(json['claimed_at']),
      isMine: _toBool(json['is_mine']),
    );
  }
}

class WarSummary {
  const WarSummary({
    required this.isActive,
    required this.status,
    this.activeSemesterId,
    this.semesterName,
    this.startsAt,
    this.endsAt,
  });

  final bool isActive;
  final String status;
  final int? activeSemesterId;
  final String? semesterName;
  final String? startsAt;
  final String? endsAt;

  String get statusLabel {
    switch (status) {
      case 'active':
        return 'Sedang berlangsung';
      case 'scheduled':
        return 'Terjadwal';
      case 'ended':
        return 'Selesai';
      default:
        return 'Ditutup';
    }
  }

  factory WarSummary.fromJson(Map<String, dynamic> json) {
    return WarSummary(
      isActive: _toBool(json['is_active']),
      status: _toStr(json['status'], fallback: 'closed'),
      activeSemesterId: json['active_semester_id'] == null
          ? null
          : _toInt(json['active_semester_id']),
      semesterName: _toNullableStr(json['semester_name']),
      startsAt: _toNullableStr(json['starts_at']),
      endsAt: _toNullableStr(json['ends_at']),
    );
  }
}

class UserProfile {
  const UserProfile({
    required this.id,
    this.nim,
    required this.name,
    required this.email,
    required this.role,
    this.className,
    this.program,
    this.admissionYear,
    this.semesterNumber,
    this.semesterId,
    this.semesterLabel,
    this.semesterStatus,
    this.avatarUrl,
    this.groupId,
    this.groupName,
    required this.mustChangePassword,
  });

  final int id;
  final String? nim;
  final String name;
  final String email;
  final String role;
  final String? className;
  final String? program;
  final int? admissionYear;
  final int? semesterNumber;
  final int? semesterId;
  final String? semesterLabel;
  final String? semesterStatus;
  final String? avatarUrl;
  final int? groupId;
  final String? groupName;
  final bool mustChangePassword;

  bool get isStudent => role == 'mahasiswa';
  bool get isAdmin => role == 'admin';

  String get initials {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty)
        .toList();
    if (parts.isEmpty) return '?';
    if (parts.length == 1) {
      final first = parts.first;
      return first.substring(0, first.length >= 2 ? 2 : 1).toUpperCase();
    }
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    return UserProfile(
      id: _toInt(json['id']),
      nim: _toNullableStr(json['nim']),
      name: _toStr(json['name']),
      email: _toStr(json['email']),
      role: _toStr(json['role'], fallback: 'mahasiswa'),
      className: _toNullableStr(json['class']),
      program: _toNullableStr(json['program']),
      admissionYear: json['admission_year'] == null
          ? null
          : _toInt(json['admission_year']),
      semesterNumber: json['semester_number'] == null
          ? null
          : _toInt(json['semester_number']),
      semesterId:
          json['semester_id'] == null ? null : _toInt(json['semester_id']),
      semesterLabel: _toNullableStr(json['semester_label']),
      semesterStatus: _toNullableStr(json['semester_status']),
      avatarUrl: _toNullableStr(json['avatar_url']),
      groupId: json['group_id'] == null ? null : _toInt(json['group_id']),
      groupName: _toNullableStr(json['group_name']),
      mustChangePassword: _toBool(json['must_change_password']),
    );
  }
}

class Project {
  const Project({
    required this.id,
    required this.title,
    required this.slug,
    this.shortDesc,
    required this.description,
    this.thumbnail,
    this.thumbnailUrl,
    this.categoryId,
    this.categoryName,
    this.categoryIcon,
    this.semesterId,
    this.semesterName,
    this.semesterCode,
    required this.isAllSemesters,
    this.courseName,
    this.academicYear,
    required this.technologies,
    this.githubUrl,
    this.demoUrl,
    required this.isPublished,
    required this.isClaimable,
    required this.viewCount,
    required this.memberCount,
    required this.isTaken,
    required this.semesterMatches,
    required this.canClaim,
    required this.isWishlisted,
    required this.warActive,
    required this.hasUserClaim,
    this.userTicketCode,
    required this.images,
    required this.members,
    this.claimInfo,
  });

  final int id;
  final String title;
  final String slug;
  final String? shortDesc;
  final String description;
  final String? thumbnail;
  final String? thumbnailUrl;
  final int? categoryId;
  final String? categoryName;
  final String? categoryIcon;
  final int? semesterId;
  final String? semesterName;
  final String? semesterCode;
  final bool isAllSemesters;
  final String? courseName;
  final String? academicYear;
  final List<String> technologies;
  final String? githubUrl;
  final String? demoUrl;
  final bool isPublished;
  final bool isClaimable;
  final int viewCount;
  final int memberCount;
  final bool isTaken;
  final bool semesterMatches;
  final bool canClaim;
  final bool isWishlisted;
  final bool warActive;
  final bool hasUserClaim;
  final String? userTicketCode;
  final List<ProjectImage> images;
  final List<ProjectMember> members;
  final ProjectClaimInfo? claimInfo;

  String get displaySummary {
    final s = shortDesc?.trim() ?? '';
    if (s.isNotEmpty) return s;
    final clean = description.trim();
    if (clean.length <= 130) return clean;
    return '${clean.substring(0, 129)}…';
  }

  List<String> get galleryUrls {
    final list = <String>[];
    for (final img in images) {
      if (img.url.isNotEmpty) list.add(img.url);
    }
    if (list.isEmpty && thumbnailUrl != null && thumbnailUrl!.isNotEmpty) {
      list.add(thumbnailUrl!);
    }
    return list;
  }

  Project copyWith({
    bool? isWishlisted,
    bool? isTaken,
    bool? canClaim,
    int? viewCount,
    int? memberCount,
    bool? hasUserClaim,
    String? userTicketCode,
    ProjectClaimInfo? claimInfo,
  }) {
    return Project(
      id: id,
      title: title,
      slug: slug,
      shortDesc: shortDesc,
      description: description,
      thumbnail: thumbnail,
      thumbnailUrl: thumbnailUrl,
      categoryId: categoryId,
      categoryName: categoryName,
      categoryIcon: categoryIcon,
      semesterId: semesterId,
      semesterName: semesterName,
      semesterCode: semesterCode,
      isAllSemesters: isAllSemesters,
      courseName: courseName,
      academicYear: academicYear,
      technologies: technologies,
      githubUrl: githubUrl,
      demoUrl: demoUrl,
      isPublished: isPublished,
      isClaimable: isClaimable,
      viewCount: viewCount ?? this.viewCount,
      memberCount: memberCount ?? this.memberCount,
      isTaken: isTaken ?? this.isTaken,
      semesterMatches: semesterMatches,
      canClaim: canClaim ?? this.canClaim,
      isWishlisted: isWishlisted ?? this.isWishlisted,
      warActive: warActive,
      hasUserClaim: hasUserClaim ?? this.hasUserClaim,
      userTicketCode: userTicketCode ?? this.userTicketCode,
      images: images,
      members: members,
      claimInfo: claimInfo ?? this.claimInfo,
    );
  }

  factory Project.fromJson(Map<String, dynamic> json) {
    final rawTech = json['technologies'];
    final techs = <String>[];
    if (rawTech is List) {
      for (final item in rawTech) {
        final text = item.toString().trim();
        if (text.isNotEmpty) techs.add(text);
      }
    } else if (rawTech is String && rawTech.trim().isNotEmpty) {
      for (final part in rawTech.split(',')) {
        final text = part.trim();
        if (text.isNotEmpty) techs.add(text);
      }
    }

    final rawImages = json['images'];
    final imageList = rawImages is List
        ? rawImages
            .whereType<Map<String, dynamic>>()
            .map(ProjectImage.fromJson)
            .toList()
        : <ProjectImage>[];

    final rawMembers = json['members'];
    final memberList = rawMembers is List
        ? rawMembers
            .whereType<Map<String, dynamic>>()
            .map(ProjectMember.fromJson)
            .toList()
        : <ProjectMember>[];

    final rawClaim = json['claim_info'];
    final claim = rawClaim is Map<String, dynamic>
        ? ProjectClaimInfo.fromJson(rawClaim)
        : null;

    return Project(
      id: _toInt(json['id']),
      title: _toStr(json['title']),
      slug: _toStr(json['slug']),
      shortDesc: _toNullableStr(json['short_desc']),
      description: _toStr(json['description']),
      thumbnail: _toNullableStr(json['thumbnail']),
      thumbnailUrl: _toNullableStr(json['thumbnail_url']),
      categoryId:
          json['category_id'] == null ? null : _toInt(json['category_id']),
      categoryName: _toNullableStr(json['category_name']),
      categoryIcon: _toNullableStr(json['category_icon']),
      semesterId:
          json['semester_id'] == null ? null : _toInt(json['semester_id']),
      semesterName: _toNullableStr(json['semester_name']),
      semesterCode: _toNullableStr(json['semester_code']),
      isAllSemesters: _toBool(json['is_all_semesters']),
      courseName: _toNullableStr(json['course_name']),
      academicYear: _toNullableStr(json['academic_year']),
      technologies: techs,
      githubUrl: _toNullableStr(json['github_url']),
      demoUrl: _toNullableStr(json['demo_url']),
      isPublished: json.containsKey('is_published')
          ? _toBool(json['is_published'])
          : true,
      isClaimable: json.containsKey('is_claimable')
          ? _toBool(json['is_claimable'])
          : true,
      viewCount: _toInt(json['view_count']),
      memberCount: _toInt(json['member_count']),
      isTaken: _toBool(json['is_taken']),
      semesterMatches: _toBool(json['semester_matches']),
      canClaim: _toBool(json['can_claim']),
      isWishlisted: _toBool(json['is_wishlisted']),
      warActive: _toBool(json['war_active']),
      hasUserClaim: _toBool(json['has_user_claim']),
      userTicketCode: _toNullableStr(json['user_ticket_code']),
      images: imageList,
      members: memberList,
      claimInfo: claim,
    );
  }
}

int _toInt(dynamic value, {int fallback = 0}) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value.trim()) ?? fallback;
  return fallback;
}

bool _toBool(dynamic value) {
  if (value is bool) return value;
  if (value is num) return value != 0;
  if (value is String) {
    final lower = value.trim().toLowerCase();
    return lower == '1' || lower == 'true' || lower == 'yes';
  }
  return false;
}

String _toStr(dynamic value, {String fallback = ''}) {
  if (value == null) return fallback;
  return value.toString();
}

String? _toNullableStr(dynamic value) {
  if (value == null) return null;
  final s = value.toString().trim();
  return s.isEmpty ? null : s;
}
