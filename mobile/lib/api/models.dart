// Models mirroring app/Http/Resources/V1 and the API controllers.

Map<String, dynamic> _map(dynamic v) => v is Map<String, dynamic> ? v : const {};
List<dynamic> _list(dynamic v) => v is List ? v : const [];
String? _str(dynamic v) => v == null ? null : (v is String ? (v.isEmpty ? null : v) : v.toString());
bool _bool(dynamic v) => v == true || v == 1 || v == '1';

/// How dates are shown. `school` uses the server's `display` (the school's AD/BS setting).
enum DateMode { school, ad, bs, bsNe }

/// Every API date: {iso, ad, bs, bs_ne, display}. Never converted client-side.
class ApiDate {
  const ApiDate({required this.iso, required this.ad, required this.bs, required this.bsNe, required this.display});

  final String iso;
  final String ad;
  final String bs;
  final String bsNe;
  final String display;

  static ApiDate? fromJson(dynamic json) {
    if (json is! Map<String, dynamic>) return null;
    final display = _str(json['display']) ?? _str(json['ad']) ?? '';
    return ApiDate(
      iso: _str(json['iso']) ?? '',
      ad: _str(json['ad']) ?? display,
      bs: _str(json['bs']) ?? display,
      bsNe: _str(json['bs_ne']) ?? display,
      display: display,
    );
  }

  DateTime? get dateTime => DateTime.tryParse(iso);

  String format(DateMode mode) => switch (mode) {
        DateMode.school => display,
        DateMode.ad => ad,
        DateMode.bs => '$bs BS',
        DateMode.bsNe => bsNe,
      };
}

class Category {
  const Category(this.slug, this.name);
  final String slug;
  final String name;

  static Category? fromJson(dynamic json) {
    final m = _map(json);
    final slug = _str(m['slug']);
    return slug == null ? null : Category(slug, _str(m['name']) ?? slug);
  }

  static List<Category> listFrom(dynamic json) => _list(json).map(Category.fromJson).whereType<Category>().toList();
}

/// A Laravel paginated resource collection: data + links + meta (+ categories).
class Paginated<T> {
  const Paginated({required this.items, required this.currentPage, required this.lastPage, required this.total, this.categories = const []});

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;
  final List<Category> categories;

  bool get hasMore => currentPage < lastPage;

  factory Paginated.fromJson(Map<String, dynamic> json, T Function(Map<String, dynamic>) parse) {
    final meta = _map(json['meta']);
    final items = _list(json['data']).whereType<Map<String, dynamic>>().map(parse).toList();
    return Paginated(
      items: items,
      currentPage: (meta['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (meta['last_page'] as num?)?.toInt() ?? 1,
      total: (meta['total'] as num?)?.toInt() ?? items.length,
      categories: Category.listFrom(json['categories']),
    );
  }
}

class Notice {
  const Notice({required this.slug, required this.title, this.category, this.isPinned = false, this.isExpired = false, this.publishedAt, this.expiresAt, this.attachmentUrl, this.webUrl, this.contentHtml});

  final String slug;
  final String title;
  final Category? category;
  final bool isPinned;
  final bool isExpired;
  final ApiDate? publishedAt;
  final ApiDate? expiresAt;
  final String? attachmentUrl;
  final String? webUrl;
  final String? contentHtml;

  factory Notice.fromJson(Map<String, dynamic> j) => Notice(
        slug: _str(j['slug']) ?? '',
        title: _str(j['title']) ?? '',
        category: Category.fromJson(j['category']),
        isPinned: _bool(j['is_pinned']),
        isExpired: _bool(j['is_expired']),
        publishedAt: ApiDate.fromJson(j['published_at']),
        expiresAt: ApiDate.fromJson(j['expires_at']),
        attachmentUrl: _str(j['attachment_url']),
        webUrl: _str(j['web_url']),
        contentHtml: _str(j['content_html']),
      );
}

class NewsArticle {
  const NewsArticle({required this.slug, required this.title, this.excerpt, this.category, this.isFeatured = false, this.imageUrl, this.publishedAt, this.webUrl, this.contentHtml});

  final String slug;
  final String title;
  final String? excerpt;
  final Category? category;
  final bool isFeatured;
  final String? imageUrl;
  final ApiDate? publishedAt;
  final String? webUrl;
  final String? contentHtml;

  factory NewsArticle.fromJson(Map<String, dynamic> j) => NewsArticle(
        slug: _str(j['slug']) ?? '',
        title: _str(j['title']) ?? '',
        excerpt: _str(j['excerpt']),
        category: Category.fromJson(j['category']),
        isFeatured: _bool(j['is_featured']),
        imageUrl: _str(j['image_url']),
        publishedAt: ApiDate.fromJson(j['published_at']),
        webUrl: _str(j['web_url']),
        contentHtml: _str(j['content_html']),
      );
}

class SchoolEvent {
  const SchoolEvent({required this.slug, required this.title, this.location, this.imageUrl, this.startsAt, this.endsAt, this.isCancelled = false, this.webUrl, this.contentHtml, this.albums = const []});

  final String slug;
  final String title;
  final String? location;
  final String? imageUrl;
  final ApiDate? startsAt;
  final ApiDate? endsAt;
  final bool isCancelled;
  final String? webUrl;
  final String? contentHtml;
  final List<Album> albums;

  factory SchoolEvent.fromJson(Map<String, dynamic> j) => SchoolEvent(
        slug: _str(j['slug']) ?? '',
        title: _str(j['title']) ?? '',
        location: _str(j['location']),
        imageUrl: _str(j['image_url']),
        startsAt: ApiDate.fromJson(j['starts_at']),
        endsAt: ApiDate.fromJson(j['ends_at']),
        isCancelled: _bool(j['is_cancelled']),
        webUrl: _str(j['web_url']),
        contentHtml: _str(j['content_html']),
        albums: _list(j['albums']).whereType<Map<String, dynamic>>().map(Album.fromJson).toList(),
      );
}

class AlbumItem {
  const AlbumItem({required this.type, this.url, this.thumbUrl, this.embedUrl, this.caption});

  final String type;
  final String? url;
  final String? thumbUrl;
  final String? embedUrl;
  final String? caption;

  bool get isVideo => type == 'video';

  factory AlbumItem.fromJson(Map<String, dynamic> j) => AlbumItem(
        type: _str(j['type']) ?? 'image',
        url: _str(j['url']),
        thumbUrl: _str(j['thumb_url']),
        embedUrl: _str(j['embed_url']),
        caption: _str(j['caption']),
      );
}

class Album {
  const Album({required this.slug, required this.title, this.description, this.category, this.coverUrl, this.albumDate, this.itemsCount, this.webUrl, this.items = const []});

  final String slug;
  final String title;
  final String? description;
  final Category? category;
  final String? coverUrl;
  final ApiDate? albumDate;
  final int? itemsCount;
  final String? webUrl;
  final List<AlbumItem> items;

  factory Album.fromJson(Map<String, dynamic> j) => Album(
        slug: _str(j['slug']) ?? '',
        title: _str(j['title']) ?? '',
        description: _str(j['description']),
        category: Category.fromJson(j['category']),
        coverUrl: _str(j['cover_url']),
        albumDate: ApiDate.fromJson(j['album_date']),
        itemsCount: (j['items_count'] as num?)?.toInt(),
        webUrl: _str(j['web_url']),
        items: _list(j['items']).whereType<Map<String, dynamic>>().map(AlbumItem.fromJson).toList(),
      );
}

class SchoolContact {
  const SchoolContact({this.address, this.phone, this.phoneSecondary, this.email, this.officeHours, this.admissionPhone, this.admissionEmail});

  final String? address;
  final String? phone;
  final String? phoneSecondary;
  final String? email;
  final String? officeHours;
  final String? admissionPhone;
  final String? admissionEmail;

  factory SchoolContact.fromJson(Map<String, dynamic> j) => SchoolContact(
        address: _str(j['address']),
        phone: _str(j['phone']),
        phoneSecondary: _str(j['phone_secondary']),
        email: _str(j['email']),
        officeHours: _str(j['office_hours']),
        admissionPhone: _str(j['admission_phone']),
        admissionEmail: _str(j['admission_email']),
      );
}

class SocialLink {
  const SocialLink(this.platform, this.url);
  final String platform;
  final String url;
}

class School {
  const School({
    required this.name,
    this.nameNe,
    this.tagline,
    this.description,
    this.establishedYear,
    this.logoUrl,
    this.iconUrl,
    this.primaryColor,
    this.secondaryColor,
    this.accentColor,
    this.dateDisplay,
    this.contact = const SchoolContact(),
    this.social = const [],
    this.websiteUrl,
    this.modules = const [],
    this.pushTopics = const {},
  });

  final String name;
  final String? nameNe;
  final String? tagline;
  final String? description;
  final int? establishedYear;
  final String? logoUrl;
  final String? iconUrl;
  final String? primaryColor;
  final String? secondaryColor;
  final String? accentColor;
  final String? dateDisplay;
  final SchoolContact contact;
  final List<SocialLink> social;
  final String? websiteUrl;
  final List<String> modules;

  /// channel => FCM topic; empty when the push module is off.
  final Map<String, String> pushTopics;

  bool has(String module) => modules.contains(module);

  factory School.fromJson(Map<String, dynamic> j) {
    final colors = _map(j['colors']);
    final push = _map(j['push']);
    final topics = <String, String>{};
    _map(push['topics']).forEach((k, v) {
      final t = _str(v);
      if (t != null) topics[k] = t;
    });
    return School(
      name: _str(j['name']) ?? 'School',
      nameNe: _str(j['name_ne']),
      tagline: _str(j['tagline']),
      description: _str(j['description']),
      establishedYear: (j['established_year'] as num?)?.toInt(),
      logoUrl: _str(j['logo_url']),
      iconUrl: _str(j['icon_url']),
      primaryColor: _str(colors['primary']),
      secondaryColor: _str(colors['secondary']),
      accentColor: _str(colors['accent']),
      dateDisplay: _str(j['date_display']),
      contact: SchoolContact.fromJson(_map(j['contact'])),
      social: _list(j['social'])
          .whereType<Map<String, dynamic>>()
          .where((s) => _str(s['url']) != null)
          .map((s) => SocialLink(_str(s['platform']) ?? 'link', _str(s['url'])!))
          .toList(),
      websiteUrl: _str(j['website_url']),
      modules: _list(j['modules']).map((e) => e.toString()).toList(),
      pushTopics: topics,
    );
  }
}

class HomeData {
  const HomeData({this.notices = const [], this.news = const [], this.events = const []});

  final List<Notice> notices;
  final List<NewsArticle> news;
  final List<SchoolEvent> events;

  factory HomeData.fromJson(Map<String, dynamic> j) => HomeData(
        notices: _list(j['notices']).whereType<Map<String, dynamic>>().map(Notice.fromJson).toList(),
        news: _list(j['news']).whereType<Map<String, dynamic>>().map(NewsArticle.fromJson).toList(),
        events: _list(j['events']).whereType<Map<String, dynamic>>().map(SchoolEvent.fromJson).toList(),
      );
}

/// One row of the platform school directory.
class DirectorySchool {
  const DirectorySchool({required this.code, required this.name, required this.apiUrl, this.websiteUrl});

  final String code;
  final String name;
  final String apiUrl;
  final String? websiteUrl;

  factory DirectorySchool.fromJson(Map<String, dynamic> j) => DirectorySchool(
        code: _str(j['code']) ?? '',
        name: _str(j['name']) ?? '',
        apiUrl: _str(j['api_url']) ?? '',
        websiteUrl: _str(j['website_url']),
      );
}

/// 201 response of the two forms.
class InquiryResult {
  const InquiryResult(this.reference, this.message);
  final String reference;
  final String message;

  factory InquiryResult.fromJson(Map<String, dynamic> j) {
    final d = _map(j['data']);
    return InquiryResult(_str(d['reference']) ?? '', _str(d['message']) ?? 'Thank you.');
  }
}

class PortalData {
  const PortalData({
    required this.academicYear,
    required this.dateAd,
    required this.dateBs,
    required this.dayName,
    required this.isSaturday,
    required this.stats,
    required this.recentHomework,
    required this.todayRoutine,
  });

  final String academicYear;
  final String dateAd;
  final String dateBs;
  final String dayName;
  final bool isSaturday;
  final Map<String, int> stats;
  final List<PortalHomework> recentHomework;
  final List<PortalRoutineSlot> todayRoutine;

  factory PortalData.fromJson(Map<String, dynamic> j) {
    final today = _map(j['today']);
    final rawStats = _map(j['stats']);
    final stats = <String, int>{};
    rawStats.forEach((k, v) {
      if (v is num) stats[k] = v.toInt();
    });

    final homeworkList = _list(j['recent_homework'])
        .whereType<Map<String, dynamic>>()
        .map(PortalHomework.fromJson)
        .toList();

    final routineList = _list(j['today_routine'])
        .whereType<Map<String, dynamic>>()
        .map(PortalRoutineSlot.fromJson)
        .toList();

    return PortalData(
      academicYear: _str(j['academic_year']) ?? '',
      dateAd: _str(today['date_ad']) ?? '',
      dateBs: _str(today['date_bs']) ?? '',
      dayName: _str(today['day_name']) ?? '',
      isSaturday: _bool(today['is_saturday']),
      stats: stats,
      recentHomework: homeworkList,
      todayRoutine: routineList,
    );
  }
}

class PortalHomework {
  const PortalHomework({
    required this.id,
    required this.className,
    required this.sectionName,
    required this.subject,
    required this.teacher,
    required this.title,
    required this.description,
    required this.dueOnBs,
    required this.status,
  });

  final int id;
  final String className;
  final String sectionName;
  final String subject;
  final String teacher;
  final String title;
  final String? description;
  final String dueOnBs;
  final String status;

  factory PortalHomework.fromJson(Map<String, dynamic> j) => PortalHomework(
        id: (j['id'] as num?)?.toInt() ?? 0,
        className: _str(j['class']) ?? '',
        sectionName: _str(j['section']) ?? '',
        subject: _str(j['subject']) ?? '',
        teacher: _str(j['teacher']) ?? '',
        title: _str(j['title']) ?? '',
        description: _str(j['description']),
        dueOnBs: _str(j['due_on_bs']) ?? '',
        status: _str(j['status']) ?? 'assigned',
      );
}

class PortalRoutineSlot {
  const PortalRoutineSlot({
    required this.period,
    required this.className,
    required this.sectionName,
    required this.subject,
    required this.teacher,
    required this.roomNo,
    required this.startsAt,
    required this.endsAt,
  });

  final int period;
  final String className;
  final String sectionName;
  final String subject;
  final String teacher;
  final String? roomNo;
  final String startsAt;
  final String endsAt;

  factory PortalRoutineSlot.fromJson(Map<String, dynamic> j) => PortalRoutineSlot(
        period: (j['period'] as num?)?.toInt() ?? 1,
        className: _str(j['class']) ?? '',
        sectionName: _str(j['section']) ?? '',
        subject: _str(j['subject']) ?? '',
        teacher: _str(j['teacher']) ?? '',
        roomNo: _str(j['room_no']),
        startsAt: _str(j['starts_at']) ?? '',
        endsAt: _str(j['ends_at']) ?? '',
      );
}

class PortalUser {
  const PortalUser({
    required this.name,
    required this.identifier,
    required this.role,
    required this.subtitle,
    required this.token,
  });

  final String name;
  final String identifier;
  final String role; // 'student', 'teacher', 'admin'
  final String subtitle;
  final String token;

  factory PortalUser.fromJson(Map<String, dynamic> j) => PortalUser(
        name: _str(j['name']) ?? 'User',
        identifier: _str(j['identifier']) ?? '',
        role: _str(j['role']) ?? 'student',
        subtitle: _str(j['subtitle']) ?? '',
        token: _str(j['token']) ?? '',
      );
}
