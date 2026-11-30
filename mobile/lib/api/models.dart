// Models mirroring app/Http/Resources/V1 and the API controllers.

Map<String, dynamic> _map(dynamic v) =>
    v is Map<String, dynamic> ? v : const {};
List<dynamic> _list(dynamic v) => v is List ? v : const [];
String? _str(dynamic v) =>
    v == null ? null : (v is String ? (v.isEmpty ? null : v) : v.toString());
bool _bool(dynamic v) => v == true || v == 1 || v == '1';

/// How dates are shown. `school` uses the server's `display` (the school's AD/BS setting).
enum DateMode { school, ad, bs, bsNe }

/// Every API date: {iso, ad, bs, bs_ne, display}. Never converted client-side.
class ApiDate {
  const ApiDate({
    required this.iso,
    required this.ad,
    required this.bs,
    required this.bsNe,
    required this.display,
  });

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

  /// [bsLabel] adds the era to a BS date in the UI language ("… BS" / "… वि.सं.").
  String format(DateMode mode, {String Function(String date)? bsLabel}) =>
      switch (mode) {
        DateMode.school => display,
        DateMode.ad => ad,
        DateMode.bs => bsLabel?.call(bs) ?? '$bs BS',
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

  static List<Category> listFrom(dynamic json) =>
      _list(json).map(Category.fromJson).whereType<Category>().toList();
}

/// A Laravel paginated resource collection: data + links + meta (+ categories).
class Paginated<T> {
  const Paginated({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
    this.categories = const [],
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;
  final List<Category> categories;

  bool get hasMore => currentPage < lastPage;

  factory Paginated.fromJson(
    Map<String, dynamic> json,
    T Function(Map<String, dynamic>) parse,
  ) {
    final meta = _map(json['meta']);
    final items = _list(
      json['data'],
    ).whereType<Map<String, dynamic>>().map(parse).toList();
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
  const Notice({
    required this.slug,
    required this.title,
    this.category,
    this.isPinned = false,
    this.isExpired = false,
    this.publishedAt,
    this.expiresAt,
    this.attachmentUrl,
    this.webUrl,
    this.contentHtml,
  });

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
  const NewsArticle({
    required this.slug,
    required this.title,
    this.excerpt,
    this.category,
    this.isFeatured = false,
    this.imageUrl,
    this.publishedAt,
    this.webUrl,
    this.contentHtml,
  });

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
  const SchoolEvent({
    required this.slug,
    required this.title,
    this.location,
    this.imageUrl,
    this.startsAt,
    this.endsAt,
    this.isCancelled = false,
    this.webUrl,
    this.contentHtml,
    this.albums = const [],
  });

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
    albums: _list(
      j['albums'],
    ).whereType<Map<String, dynamic>>().map(Album.fromJson).toList(),
  );
}

class AlbumItem {
  const AlbumItem({
    required this.type,
    this.url,
    this.thumbUrl,
    this.embedUrl,
    this.caption,
  });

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
  const Album({
    required this.slug,
    required this.title,
    this.description,
    this.category,
    this.coverUrl,
    this.albumDate,
    this.itemsCount,
    this.webUrl,
    this.items = const [],
  });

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
    items: _list(
      j['items'],
    ).whereType<Map<String, dynamic>>().map(AlbumItem.fromJson).toList(),
  );
}

class SchoolContact {
  const SchoolContact({
    this.address,
    this.phone,
    this.phoneSecondary,
    this.email,
    this.officeHours,
    this.admissionPhone,
    this.admissionEmail,
  });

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
          .map(
            (s) => SocialLink(_str(s['platform']) ?? 'link', _str(s['url'])!),
          )
          .toList(),
      websiteUrl: _str(j['website_url']),
      modules: _list(j['modules']).map((e) => e.toString()).toList(),
      pushTopics: topics,
    );
  }
}

class HomeData {
  const HomeData({
    this.notices = const [],
    this.news = const [],
    this.events = const [],
  });

  final List<Notice> notices;
  final List<NewsArticle> news;
  final List<SchoolEvent> events;

  factory HomeData.fromJson(Map<String, dynamic> j) => HomeData(
    notices: _list(
      j['notices'],
    ).whereType<Map<String, dynamic>>().map(Notice.fromJson).toList(),
    news: _list(
      j['news'],
    ).whereType<Map<String, dynamic>>().map(NewsArticle.fromJson).toList(),
    events: _list(
      j['events'],
    ).whereType<Map<String, dynamic>>().map(SchoolEvent.fromJson).toList(),
  );
}

/// One row of the platform school directory.
class DirectorySchool {
  const DirectorySchool({
    required this.code,
    required this.name,
    required this.apiUrl,
    this.websiteUrl,
  });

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
    return InquiryResult(
      _str(d['reference']) ?? '',
      _str(d['message']) ?? 'Thank you.',
    );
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
    this.nextExam,
    this.todayAttendance,
    this.attendanceMonth,
    this.feesDue,
    this.feesOverdue = false,
    this.role = '',
    this.features = const [],
    this.staffPushTopic,
    this.guardianPushTopic,
    this.unreadMessages = 0,
    this.canSendSms = false,
    this.children = const [],
    this.student,
  });

  /// 'guardian', 'teacher' or 'admin', as decided by the server.
  final String role;

  /// School modules the app may show (attendance, fees, exams, …), plus the school's own
  /// switches inside them: 'leave', 'homework_submissions', 'staff_checkin' and
  /// 'event_replies' (each sent only while its module is on and the school uses it).
  final List<String> features;

  /// Staff: private topic for new-message pushes on this phone.
  final String? staffPushTopic;

  /// Parents: private topic for teacher messages meant only for them.
  final String? guardianPushTopic;

  /// Unread parent/teacher messages (badge on the Messages tile).
  final int unreadMessages;

  /// Staff: the school uses SMS and this person may send it (admins, class teachers).
  final bool canSendSms;
  bool has(String feature) => features.contains(feature);

  /// Guardian only: their children and the one this data is for.
  final List<PortalChild> children;
  final PortalChild? student;

  final String academicYear;
  final String dateAd;
  final String dateBs;
  final String dayName;
  final bool isSaturday;
  final Map<String, int> stats;
  final List<PortalHomework> recentHomework;
  final List<PortalRoutineSlot> todayRoutine;

  /// Next exam paper (parents/students), for the countdown card.
  final NextExam? nextExam;

  /// Today's mark for the child ('present', 'absent', 'late', 'leave'), null if not marked.
  final String? todayAttendance;

  /// Parents and students: this BS month so far (null when attendance is off or older
  /// servers). `percent` is null before the first marked day.
  final ({String month, int days, int absent, int late, double? percent})?
  attendanceMonth;

  /// Outstanding fees, formatted (null when nothing is owed).
  final String? feesDue;
  final bool feesOverdue;

  factory PortalData.fromJson(Map<String, dynamic> j) {
    final today = _map(j['today']);
    final rawStats = _map(j['stats']);
    final stats = <String, int>{};
    rawStats.forEach((k, v) {
      if (v is num) stats[k] = v.toInt();
    });

    final homeworkList = _list(
      j['recent_homework'],
    ).whereType<Map<String, dynamic>>().map(PortalHomework.fromJson).toList();

    final routineList = _list(j['today_routine'])
        .whereType<Map<String, dynamic>>()
        .map(PortalRoutineSlot.fromJson)
        .toList();

    return PortalData(
      role: _str(j['role']) ?? '',
      features: _list(j['features']).map((e) => e.toString()).toList(),
      staffPushTopic: _str(j['staff_push_topic']),
      guardianPushTopic: _str(j['guardian_push_topic']),
      unreadMessages: (j['unread_messages'] as num?)?.toInt() ?? 0,
      canSendSms: _bool(j['can_send_sms']),
      children: _list(
        j['children'],
      ).whereType<Map<String, dynamic>>().map(PortalChild.fromJson).toList(),
      student: j['student'] is Map<String, dynamic>
          ? PortalChild.fromJson(j['student'] as Map<String, dynamic>)
          : null,
      academicYear: _str(j['academic_year']) ?? '',
      dateAd: _str(today['date_ad']) ?? '',
      dateBs: _str(today['date_bs']) ?? '',
      dayName: _str(today['day_name']) ?? '',
      isSaturday: _bool(today['is_day_off'] ?? today['is_saturday']),
      stats: stats,
      recentHomework: homeworkList,
      todayRoutine: routineList,
      todayAttendance: _str(j['today_attendance']),
      attendanceMonth: j['attendance_month'] is Map
          ? (
              month: _str(_map(j['attendance_month'])['month']) ?? '',
              days: _int(_map(j['attendance_month'])['days']),
              absent: _int(_map(j['attendance_month'])['absent']),
              late: _int(_map(j['attendance_month'])['late']),
              percent: _double(_map(j['attendance_month'])['percent']),
            )
          : null,
      feesDue: _str(_map(j['fees_due'])['amount']),
      feesOverdue: _bool(_map(j['fees_due'])['overdue']),
      nextExam: j['next_exam'] is Map<String, dynamic>
          ? NextExam.fromJson(j['next_exam'] as Map<String, dynamic>)
          : null,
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
    this.submissions = 0,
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

  /// Teachers: photo submissions already sent, so they can still be checked once the
  /// school switches submissions off (0 for families).
  final int submissions;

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
    submissions: (j['submissions'] as num?)?.toInt() ?? 0,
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

  factory PortalRoutineSlot.fromJson(Map<String, dynamic> j) =>
      PortalRoutineSlot(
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

/// One signed-in account (a person at one school), as returned by the central sign-in.
class PortalAccount {
  const PortalAccount({
    required this.token,
    required this.role,
    required this.name,
    required this.subtitle,
    required this.schoolCode,
    required this.schoolName,
    required this.apiUrl,
  });

  final String token;

  /// 'guardian', 'teacher' or 'admin'.
  final String role;
  final String name;
  final String subtitle;
  final String schoolCode;
  final String schoolName;
  final String apiUrl;

  factory PortalAccount.fromJson(Map<String, dynamic> j) {
    final school = j['school'] is Map<String, dynamic>
        ? j['school'] as Map<String, dynamic>
        : const <String, dynamic>{};
    return PortalAccount(
      token: _str(j['token']) ?? '',
      role: _str(j['role']) ?? 'guardian',
      name: _str(j['name']) ?? '',
      subtitle: _str(j['subtitle']) ?? '',
      schoolCode: _str(school['code']) ?? '',
      schoolName: _str(school['name']) ?? '',
      apiUrl: _str(school['api_url']) ?? '',
    );
  }

  Map<String, dynamic> toJson() => {
    'token': token,
    'role': role,
    'name': name,
    'subtitle': subtitle,
    'school': {'code': schoolCode, 'name': schoolName, 'api_url': apiUrl},
  };
}

/// A guardian's child as listed by the portal.
class PortalChild {
  const PortalChild({
    required this.id,
    required this.name,
    this.className,
    this.section,
    this.rollNo,
    this.pushTopic,
    this.sectionPushTopic,
  });

  /// Private FCM topic for announcements sent to this child's class or section.
  final String? sectionPushTopic;
  final int id;

  /// Private FCM topic for this child's absence alerts (null when the school has no push).
  final String? pushTopic;
  final String name;
  final String? className;
  final String? section;
  final int? rollNo;

  String get classLabel => [
    className,
    section,
  ].whereType<String>().where((s) => s.isNotEmpty).join(' – ');

  factory PortalChild.fromJson(Map<String, dynamic> j) => PortalChild(
    id: (j['id'] as num?)?.toInt() ?? 0,
    name: _str(j['name']) ?? '',
    className: _str(j['class']),
    section: _str(j['section']),
    rollNo: (j['roll_no'] as num?)?.toInt(),
    pushTopic: _str(j['push_topic']),
    sectionPushTopic: _str(j['section_push_topic']),
  );
}

// ---- Portal features ----------------------------------------------------------

int _int(dynamic v) => v is num ? v.toInt() : int.tryParse('$v') ?? 0;
double? _double(dynamic v) => v is num ? v.toDouble() : double.tryParse('$v');

/// A BS month, e.g. 2083-08 (Mangsir).
class BsMonth {
  const BsMonth(this.year, this.month, [this.name = '']);
  final int year;
  final int month;
  final String name;

  String get param => '$year-${month.toString().padLeft(2, '0')}';
  BsMonth get previous =>
      month == 1 ? BsMonth(year - 1, 12) : BsMonth(year, month - 1);
  BsMonth get next =>
      month == 12 ? BsMonth(year + 1, 1) : BsMonth(year, month + 1);

  factory BsMonth.fromJson(Map<String, dynamic> j) =>
      BsMonth(_int(j['year']), _int(j['month']), _str(j['name']) ?? '');
}

class AttendanceDay {
  const AttendanceDay({
    required this.date,
    required this.dateBs,
    required this.dayName,
    this.status,
    this.remark,
    this.holiday,
  });
  final String date;
  final String dateBs;
  final String dayName;

  /// present | absent | late | leave, or null if not marked.
  final String? status;
  final String? remark;
  final String? holiday;

  factory AttendanceDay.fromJson(Map<String, dynamic> j) => AttendanceDay(
    date: _str(j['date']) ?? '',
    dateBs: _str(j['date_bs']) ?? '',
    dayName: _str(j['day_name']) ?? '',
    status: _str(j['status']),
    remark: _str(j['remark']),
    holiday: _str(j['holiday']),
  );
}

class ChildAttendance {
  const ChildAttendance({
    required this.month,
    required this.counts,
    required this.daysMarked,
    this.percent,
    required this.days,
    this.trend = const [],
  });
  final BsMonth month;

  /// Last 6 BS months, oldest first: (month name, attendance %, or null when nothing was marked).
  final List<(String, double?)> trend;
  final Map<String, int> counts;
  final int daysMarked;
  final double? percent;
  final List<AttendanceDay> days;

  factory ChildAttendance.fromJson(Map<String, dynamic> j) {
    final s = _map(j['summary']);
    return ChildAttendance(
      month: BsMonth.fromJson(_map(j['month'])),
      counts: {
        for (final k in ['present', 'absent', 'late', 'leave']) k: _int(s[k]),
      },
      daysMarked: _int(s['days_marked']),
      percent: _double(s['percent']),
      days: _list(
        j['days'],
      ).whereType<Map<String, dynamic>>().map(AttendanceDay.fromJson).toList(),
      trend: [
        for (final t in _list(j['trend']).whereType<Map<String, dynamic>>())
          (_str(t['name']) ?? '', _double(t['percent'])),
      ],
    );
  }
}

class FeeDue {
  const FeeDue({
    required this.invoiceNo,
    required this.period,
    required this.dueFormatted,
    this.dueOnBs,
    required this.isOverdue,
    required this.fine,
  });
  final String invoiceNo;
  final String period;
  final String dueFormatted;
  final String? dueOnBs;
  final bool isOverdue;

  /// Late fine in paisa (0 if none).
  final int fine;

  factory FeeDue.fromJson(Map<String, dynamic> j) => FeeDue(
    invoiceNo: _str(j['invoice_no']) ?? '',
    period: _str(j['period']) ?? '',
    dueFormatted: _str(j['due_formatted']) ?? '',
    dueOnBs: _str(j['due_on_bs']),
    isOverdue: _bool(j['is_overdue']),
    fine: _int(j['fine']),
  );
}

class FeeReceipt {
  const FeeReceipt({
    required this.receiptNo,
    this.paidOnBs,
    required this.amountFormatted,
    required this.isPending,
    this.pdfUrl,
    this.method,
    this.isTest = false,
    this.excess = 0,
  });

  /// Short-lived signed link to the PDF receipt.
  final String? pdfUrl;
  final String receiptNo;
  final String? paidOnBs;
  final String amountFormatted;
  final bool isPending;

  /// How it was paid: `cash`, `bank`, `cheque`, `qr`, `esewa`, `khalti` (null if unknown).
  final String? method;

  /// A sandbox (test-mode) online payment: not real money.
  final bool isTest;

  /// Paisa paid above the dues, kept as the student's advance (0 if none).
  final int excess;

  factory FeeReceipt.fromJson(Map<String, dynamic> j) => FeeReceipt(
    receiptNo: _str(j['receipt_no']) ?? '',
    paidOnBs: _str(j['paid_on_bs']),
    amountFormatted: _str(j['amount_formatted']) ?? '',
    isPending: _bool(j['is_pending']),
    pdfUrl: _str(j['pdf_url']),
    method: _str(j['method']),
    isTest: _bool(j['is_test']),
    excess: _int(j['excess']),
  );
}

/// Paisa as the school writes money ("रु 1,23,456.00", lakh grouping), like
/// `App\Services\Fees\Money::format`. Only for amounts the API sends without a
/// `…_formatted` text.
String formatPaisa(int paisa) {
  final sign = paisa < 0 ? '-' : '';
  final abs = paisa.abs();
  var rupees = '${abs ~/ 100}';
  final fraction = '${abs % 100}'.padLeft(2, '0');
  if (rupees.length > 3) {
    final rest = rupees
        .substring(0, rupees.length - 3)
        .replaceAllMapped(RegExp(r'\B(?=(\d{2})+(?!\d))'), (_) => ',');
    rupees = '$rest,${rupees.substring(rupees.length - 3)}';
  }
  return 'रु $sign$rupees.$fraction';
}

class ChildFees {
  const ChildFees({
    required this.totalDue,
    required this.totalDueFormatted,
    required this.dues,
    required this.payments,
    this.payUrl,
    this.yearBilled = 0,
    this.yearPaid = 0,
    this.yearBilledFormatted = '',
    this.yearPaidFormatted = '',
    this.advance = 0,
    this.advanceFormatted,
  });

  /// Paisa held for the student from earlier over-payments (0 if none).
  final int advance;
  final String? advanceFormatted;

  /// [advanceFormatted], or [advance] written like the server would.
  String get advanceText => advanceFormatted ?? formatPaisa(advance);

  /// This academic year's bills and payments (paisa), for the progress meter.
  final int yearBilled, yearPaid;
  final String yearBilledFormatted, yearPaidFormatted;

  /// Paisa.
  final int totalDue;
  final String totalDueFormatted;
  final List<FeeDue> dues;
  final List<FeeReceipt> payments;

  /// Short-lived link to the school's eSewa/Khalti page (null when online payment is off or nothing is due).
  final String? payUrl;

  factory ChildFees.fromJson(Map<String, dynamic> j) => ChildFees(
    totalDue: _int(j['total_due']),
    totalDueFormatted: _str(j['total_due_formatted']) ?? '',
    dues: _list(
      j['dues'],
    ).whereType<Map<String, dynamic>>().map(FeeDue.fromJson).toList(),
    payments: _list(
      j['payments'],
    ).whereType<Map<String, dynamic>>().map(FeeReceipt.fromJson).toList(),
    payUrl: _str(j['pay_url']),
    yearBilled: _int(j['year_billed']),
    yearPaid: _int(j['year_paid']),
    yearBilledFormatted: _str(j['year_billed_formatted']) ?? '',
    yearPaidFormatted: _str(j['year_paid_formatted']) ?? '',
    advance: _int(j['advance']),
    advanceFormatted: _str(j['advance_formatted']),
  );
}

class SubjectResult {
  const SubjectResult({
    required this.name,
    this.theory,
    this.practical,
    required this.absent,
    required this.grade,
    required this.passed,
    this.percent,
  });
  final String name;

  /// Marks as a share of the subject's full marks (0–100), for the results chart.
  final double? percent;
  final double? theory;
  final double? practical;
  final bool absent;
  final String grade;
  final bool passed;

  factory SubjectResult.fromJson(Map<String, dynamic> j) => SubjectResult(
    name: _str(j['name']) ?? '',
    theory: _double(j['theory']),
    practical: _double(j['practical']),
    absent: _bool(j['absent']),
    grade: _str(j['grade']) ?? '',
    passed: _bool(j['passed']),
    percent: _double(j['percent']),
  );
}

class TermResult {
  const TermResult({
    this.pdfUrl,
    required this.term,
    this.gpa,
    required this.grade,
    this.remark,
    required this.percent,
    this.rank,
    required this.passed,
    required this.subjects,
    this.withheld = false,
    this.missingElectives = const [],
  });
  final String term;

  /// No GPA, grade or rank yet: the student has not been given a required elective.
  final bool withheld;

  /// The elective groups still to choose (when [withheld]).
  final List<String> missingElectives;

  /// Short-lived signed link to the PDF report card.
  final String? pdfUrl;
  final double? gpa;
  final String grade;
  final String? remark;
  final double percent;
  final int? rank;
  final bool passed;
  final List<SubjectResult> subjects;

  factory TermResult.fromJson(Map<String, dynamic> j) => TermResult(
    term: _str(j['term']) ?? '',
    pdfUrl: _str(j['pdf_url']),
    gpa: _double(j['gpa']),
    grade: _str(j['grade']) ?? '',
    remark: _str(j['remark']),
    percent: _double(j['percent']) ?? 0,
    rank: j['rank'] == null ? null : _int(j['rank']),
    passed: _bool(j['passed']),
    subjects: _list(
      j['subjects'],
    ).whereType<Map<String, dynamic>>().map(SubjectResult.fromJson).toList(),
    withheld: _bool(j['withheld']),
    missingElectives: [
      for (final g in _list(j['missing_electives']))
        if ('$g'.trim().isNotEmpty) '$g',
    ],
  );
}

class CalendarEntry {
  const CalendarEntry({
    required this.date,
    required this.dateBs,
    required this.title,
    required this.kind,
    this.location,
    this.slug,
    this.cancelled = false,
    this.myReply,
  });
  final String date;
  final String dateBs;
  final String title;

  /// weekly_off | holiday | event
  final String kind;
  final String? location;
  final String? slug;
  final bool cancelled;

  /// A parent's reply to the event: going | maybe | not_going (null: none).
  final String? myReply;
}

class SchoolCalendar {
  const SchoolCalendar({required this.month, required this.entries});
  final BsMonth month;

  /// Holidays (not weekly days off) and events, by date.
  final List<CalendarEntry> entries;

  factory SchoolCalendar.fromJson(Map<String, dynamic> j) {
    final entries = <CalendarEntry>[
      for (final h in _list(j['holidays']).whereType<Map<String, dynamic>>())
        if (h['type'] != 'weekly_off')
          CalendarEntry(
            date: _str(h['date']) ?? '',
            dateBs: _str(h['date_bs']) ?? '',
            title: _str(h['title']) ?? '',
            kind: 'holiday',
          ),
      for (final e in _list(j['events']).whereType<Map<String, dynamic>>())
        CalendarEntry(
          date: (_str(e['starts_at']) ?? '').split('T').first,
          dateBs: _str(e['date_bs']) ?? '',
          title: _str(e['title']) ?? '',
          kind: 'event',
          location: _str(e['location']),
          slug: _str(e['slug']),
          cancelled: _bool(e['is_cancelled']),
          myReply: _str(e['my_reply']),
        ),
    ]..sort((a, b) => a.date.compareTo(b.date));
    return SchoolCalendar(
      month: BsMonth.fromJson(_map(j['month'])),
      entries: entries,
    );
  }
}

class PortalNotice {
  const PortalNotice({
    required this.slug,
    required this.title,
    required this.isPinned,
    this.audience,
    this.publishedBs,
    this.contentHtml,
    this.attachmentUrl,
  });
  final String slug;
  final String title;
  final bool isPinned;

  /// Class/section the notice is for; null = everyone.
  final String? audience;
  final String? publishedBs;
  final String? contentHtml;
  final String? attachmentUrl;

  factory PortalNotice.fromJson(Map<String, dynamic> j) => PortalNotice(
    slug: _str(j['slug']) ?? '',
    title: _str(j['title']) ?? '',
    isPinned: _bool(j['is_pinned']),
    audience: _str(j['audience']),
    publishedBs: _str(j['published_bs']),
    contentHtml: _str(j['content_html']),
    attachmentUrl: _str(j['attachment_url']),
  );
}

class RollCallSection {
  const RollCallSection({
    required this.id,
    required this.name,
    required this.students,
    required this.marked,
  });
  final int id;
  final String name;
  final int students;
  final int marked;

  factory RollCallSection.fromJson(Map<String, dynamic> j) => RollCallSection(
    id: _int(j['id']),
    name: _str(j['name']) ?? '',
    students: _int(j['students']),
    marked: _int(j['marked']),
  );
}

class RollCallSections {
  const RollCallSections({
    required this.dateBs,
    this.holiday,
    required this.sections,
  });
  final String dateBs;
  final String? holiday;
  final List<RollCallSection> sections;

  factory RollCallSections.fromJson(Map<String, dynamic> j) => RollCallSections(
    dateBs: _str(j['date_bs']) ?? '',
    holiday: _str(j['holiday']),
    sections: _list(
      j['sections'],
    ).whereType<Map<String, dynamic>>().map(RollCallSection.fromJson).toList(),
  );
}

class RollCallStudent {
  RollCallStudent({
    required this.enrollmentId,
    this.rollNo,
    required this.name,
    this.status,
  });
  final int enrollmentId;
  final int? rollNo;
  final String name;
  String? status;

  factory RollCallStudent.fromJson(Map<String, dynamic> j) => RollCallStudent(
    enrollmentId: _int(j['enrollment_id']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
    name: _str(j['name']) ?? '',
    status: _str(j['status']),
  );
}

class RollCall {
  const RollCall({
    required this.sectionName,
    required this.date,
    required this.dateBs,
    this.holiday,
    required this.locked,
    required this.students,
  });
  final String sectionName;
  final String date;
  final String dateBs;
  final String? holiday;
  final bool locked;
  final List<RollCallStudent> students;

  factory RollCall.fromJson(Map<String, dynamic> j) => RollCall(
    sectionName: _str(_map(j['section'])['name']) ?? '',
    date: _str(j['date']) ?? '',
    dateBs: _str(j['date_bs']) ?? '',
    holiday: _str(j['holiday']),
    locked: _bool(j['locked']),
    students: _list(
      j['students'],
    ).whereType<Map<String, dynamic>>().map(RollCallStudent.fromJson).toList(),
  );
}

/// One sent notification in the app's inbox.
class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    required this.type,
    this.slug,
    this.linkUrl,
    this.imageUrl,
    this.audience,
    this.sentBs,
  });
  final int id;
  final String title;
  final String body;

  /// announcement | notices | news | events
  final String type;
  final String? slug;
  final String? linkUrl;
  final String? imageUrl;

  /// Class/section it was sent to; null = everyone.
  final String? audience;
  final String? sentBs;

  factory AppNotification.fromJson(Map<String, dynamic> j) => AppNotification(
    id: _int(j['id']),
    title: _str(j['title']) ?? '',
    body: _str(j['body']) ?? '',
    type: _str(j['type']) ?? 'announcement',
    slug: _str(j['slug']),
    linkUrl: _str(j['link_url']),
    imageUrl: _str(j['image_url']),
    audience: _str(j['audience']),
    sentBs: _str(j['sent_bs']),
  );
}

/// A leave request (child's or the staff member's own).
class LeaveItem {
  const LeaveItem({
    required this.id,
    required this.type,
    required this.name,
    required this.fromBs,
    required this.toBs,
    required this.days,
    required this.reason,
    required this.status,
    this.reviewNote,
    this.reviewedBy,
  });
  final int id;

  /// student | staff
  final String type;
  final String name;
  final String fromBs;
  final String toBs;
  final int days;
  final String reason;

  /// pending | approved | rejected | cancelled
  final String status;
  final String? reviewNote;
  final String? reviewedBy;

  bool get isPending => status == 'pending';

  factory LeaveItem.fromJson(Map<String, dynamic> j) => LeaveItem(
    id: _int(j['id']),
    type: _str(j['type']) ?? 'student',
    name: _str(j['name']) ?? '',
    fromBs: _str(j['from_bs']) ?? '',
    toBs: _str(j['to_bs']) ?? '',
    days: _int(j['days']),
    reason: _str(j['reason']) ?? '',
    status: _str(j['status']) ?? 'pending',
    reviewNote: _str(j['review_note']),
    reviewedBy: _str(j['reviewed_by']),
  );
}

class LeaveOverview {
  const LeaveOverview({
    required this.mine,
    required this.toReview,
    this.canRequest = false,
  });
  final List<LeaveItem> mine;
  final List<LeaveItem> toReview;

  /// This account may ask for (and withdraw) leave here: false for students and when the
  /// school has switched leave requests from the app off (waiting ones can still be decided).
  final bool canRequest;

  factory LeaveOverview.fromJson(Map<String, dynamic> j) => LeaveOverview(
    canRequest: _bool(j['can_request']),
    mine: _list(
      j['mine'],
    ).whereType<Map<String, dynamic>>().map(LeaveItem.fromJson).toList(),
    toReview: _list(
      j['to_review'],
    ).whereType<Map<String, dynamic>>().map(LeaveItem.fromJson).toList(),
  );
}

class ChildTransport {
  const ChildTransport({
    required this.assigned,
    this.routeName,
    this.routeFrom,
    this.routeTo,
    this.busNo,
    this.driverName,
    this.driverPhone,
    this.helperName,
    this.helperPhone,
    this.stopName,
    this.pickupTime,
    this.dropTime,
    this.fare,
  });
  final bool assigned;
  final String? routeName,
      routeFrom,
      routeTo,
      busNo,
      driverName,
      driverPhone,
      helperName,
      helperPhone,
      stopName,
      pickupTime,
      dropTime,
      fare;

  factory ChildTransport.fromJson(Map<String, dynamic> j) {
    final r = _map(j['route']), v = _map(j['vehicle']), s = _map(j['stop']);
    return ChildTransport(
      assigned: _bool(j['assigned']),
      routeName: _str(r['name']),
      routeFrom: _str(r['from']),
      routeTo: _str(r['to']),
      busNo: _str(v['bus_no']),
      driverName: _str(v['driver_name']),
      driverPhone: _str(v['driver_phone']),
      helperName: _str(v['helper_name']),
      helperPhone: _str(v['helper_phone']),
      stopName: _str(s['name']),
      pickupTime: _str(s['pickup_time']),
      dropTime: _str(s['drop_time']),
      fare: _str(s['monthly_fare_formatted']),
    );
  }
}

class LibraryLoan {
  const LibraryLoan({
    required this.title,
    this.author,
    this.issuedBs,
    this.dueBs,
    this.returnedBs,
    required this.overdueDays,
    this.fine,
    required this.finePaid,
  });
  final String title;
  final String? author, issuedBs, dueBs, returnedBs, fine;
  final int overdueDays;
  final bool finePaid;

  factory LibraryLoan.fromJson(Map<String, dynamic> j) => LibraryLoan(
    title: _str(j['title']) ?? '',
    author: _str(j['author']),
    issuedBs: _str(j['issued_bs']),
    dueBs: _str(j['due_bs']),
    returnedBs: _str(j['returned_bs']),
    overdueDays: _int(j['overdue_days']),
    fine: _str(j['fine_formatted']),
    finePaid: _bool(j['fine_paid']),
  );
}

class ChildLibrary {
  const ChildLibrary({required this.borrowed, required this.returned});
  final List<LibraryLoan> borrowed;
  final List<LibraryLoan> returned;

  factory ChildLibrary.fromJson(Map<String, dynamic> j) => ChildLibrary(
    borrowed: _list(
      j['borrowed'],
    ).whereType<Map<String, dynamic>>().map(LibraryLoan.fromJson).toList(),
    returned: _list(
      j['returned'],
    ).whereType<Map<String, dynamic>>().map(LibraryLoan.fromJson).toList(),
  );
}

/// One stored line of a payslip, as on its PDF (basic salary, an allowance, PF, TDS …).
class PayslipLine {
  const PayslipLine({
    required this.key,
    required this.label,
    required this.isDeduction,
    required this.formatted,
  });
  final String key, label, formatted;
  final bool isDeduction;

  factory PayslipLine.fromJson(Map<String, dynamic> j) => PayslipLine(
    key: _str(j['key']) ?? '',
    label: _str(j['label']) ?? '',
    isDeduction: j['type'] == 'deduction',
    formatted:
        _str(j['amount_formatted']) ??
        _str(j['formatted']) ??
        formatPaisa(_int(j['amount'])),
  );
}

class Payslip {
  const Payslip({
    required this.month,
    required this.basic,
    required this.allowances,
    required this.deductions,
    required this.net,
    required this.paid,
    this.paidBs,
    this.pdfUrl,
    this.gross,
    this.breakdown = const {},
    this.lines = const [],
    this.schoolSsf,
    this.tdsAdjusted = false,
  });
  final String month, basic, allowances, deductions, net;
  final bool paid;
  final String? paidBs, pdfUrl;

  /// Basic salary plus allowances (null from older servers).
  final String? gross;

  /// This payslip's own allowance and deduction lines, label → amount ("- …" for a
  /// deduction). Older servers send only the top-level [MyPayslips.breakdown].
  final Map<String, String> breakdown;

  /// The same lines with their type, basic salary first (empty from older servers).
  final List<PayslipLine> lines;

  /// The school's own SSF contribution, when the staff member is enrolled.
  final String? schoolSsf;

  /// The income tax (TDS) of this month was set by hand at the school.
  final bool tdsAdjusted;

  factory Payslip.fromJson(Map<String, dynamic> j) => Payslip(
    month: _str(j['month']) ?? '',
    basic: _str(j['basic']) ?? '',
    allowances: _str(j['allowances']) ?? '',
    deductions: _str(j['deductions']) ?? '',
    net: _str(j['net']) ?? '',
    paid: j['status'] == 'paid',
    paidBs: _str(j['paid_bs']),
    pdfUrl: _str(j['pdf_url']),
    gross: _str(j['gross']),
    breakdown: {
      for (final e in _map(j['breakdown']).entries) e.key: '${e.value}',
    },
    lines: _list(
      j['lines'],
    ).whereType<Map<String, dynamic>>().map(PayslipLine.fromJson).toList(),
    schoolSsf: _str(j['school_ssf']),
    tdsAdjusted: _bool(j['tds_adjusted']),
  );
}

class MyPayslips {
  const MyPayslips({
    required this.linked,
    required this.breakdown,
    required this.payslips,
  });
  final bool linked;

  /// Older servers: the salary structure, shown under every payslip. Newer ones: the
  /// latest payslip's lines (each payslip carries its own, see [Payslip.breakdown]).
  final Map<String, String> breakdown;
  final List<Payslip> payslips;

  factory MyPayslips.fromJson(Map<String, dynamic> j) => MyPayslips(
    linked: _bool(j['linked']),
    breakdown: {
      for (final e in _map(j['breakdown']).entries) e.key: '${e.value}',
    },
    payslips: _list(
      j['payslips'],
    ).whereType<Map<String, dynamic>>().map(Payslip.fromJson).toList(),
  );
}

class HomeworkSectionOption {
  const HomeworkSectionOption({
    required this.id,
    required this.name,
    required this.subjects,
  });
  final int id;
  final String name;

  /// subject id → name
  final Map<int, String> subjects;

  factory HomeworkSectionOption.fromJson(Map<String, dynamic> j) =>
      HomeworkSectionOption(
        id: _int(j['id']),
        name: _str(j['name']) ?? '',
        subjects: {
          for (final s in _list(
            j['subjects'],
          ).whereType<Map<String, dynamic>>())
            _int(s['id']): _str(s['name']) ?? '',
        },
      );
}

// ---- Marks entry --------------------------------------------------------------

class MarksSubject {
  const MarksSubject({
    required this.sectionId,
    required this.subjectId,
    required this.name,
  });
  final int sectionId, subjectId;
  final String name;
}

class MarksOptions {
  const MarksOptions({required this.terms, required this.subjects});

  /// id → (name, published)
  final List<(int, String, bool)> terms;
  final List<MarksSubject> subjects;

  factory MarksOptions.fromJson(Map<String, dynamic> j) => MarksOptions(
    terms: [
      for (final t in _list(j['terms']).whereType<Map<String, dynamic>>())
        (_int(t['id']), _str(t['name']) ?? '', _bool(t['published'])),
    ],
    subjects: [
      for (final s in _list(j['subjects']).whereType<Map<String, dynamic>>())
        MarksSubject(
          sectionId: _int(s['section_id']),
          subjectId: _int(s['subject_id']),
          name: _str(s['name']) ?? '',
        ),
    ],
  );
}

class MarkRow {
  MarkRow({
    required this.enrollmentId,
    this.rollNo,
    required this.name,
    this.theory,
    this.practical,
    required this.absent,
  });
  final int enrollmentId;
  final int? rollNo;
  final String name;
  double? theory, practical;
  bool absent;

  factory MarkRow.fromJson(Map<String, dynamic> j) => MarkRow(
    enrollmentId: _int(j['enrollment_id']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
    name: _str(j['name']) ?? '',
    theory: _double(j['theory']),
    practical: _double(j['practical']),
    absent: _bool(j['absent']),
  );
}

class MarkSheet {
  const MarkSheet({
    required this.locked,
    required this.theoryFull,
    this.practicalFull,
    required this.rows,
  });
  final bool locked;
  final double theoryFull;
  final double? practicalFull;
  final List<MarkRow> rows;

  factory MarkSheet.fromJson(Map<String, dynamic> j) => MarkSheet(
    locked: _bool(j['locked']),
    theoryFull: _double(j['theory_full']) ?? 0,
    practicalFull: _double(j['practical_full']),
    rows: _list(
      j['students'],
    ).whereType<Map<String, dynamic>>().map(MarkRow.fromJson).toList(),
  );
}

// ---- Accountant ---------------------------------------------------------------

class AccountsOverview {
  const AccountsOverview({
    required this.month,
    required this.today,
    required this.thisMonth,
    required this.outstanding,
    required this.studentsWithDues,
    required this.pendingApproval,
    required this.byClass,
    required this.recent,
    this.daily = const [],
  });
  final String month, today, thisMonth, outstanding;
  final int studentsWithDues, pendingApproval;

  /// (class name, amount due, students, class id for the defaulters list)
  final List<(String, String, int, int?)> byClass;
  final List<Map<String, dynamic>> recent;

  /// Last 14 days, oldest first: (BS date, paisa, formatted amount).
  final List<(String, int, String)> daily;

  factory AccountsOverview.fromJson(Map<String, dynamic> j) => AccountsOverview(
    month: _str(j['month']) ?? '',
    today: _str(j['today']) ?? '',
    thisMonth: _str(j['this_month']) ?? '',
    outstanding: _str(j['outstanding']) ?? '',
    studentsWithDues: _int(j['students_with_dues']),
    pendingApproval: _int(j['pending_approval']),
    byClass: [
      for (final r in _list(j['by_class']).whereType<Map<String, dynamic>>())
        (
          _str(r['class']) ?? '',
          _str(r['due']) ?? '',
          _int(r['students']),
          r['class_id'] == null ? null : _int(r['class_id']),
        ),
    ],
    recent: _list(j['recent']).whereType<Map<String, dynamic>>().toList(),
    daily: [
      for (final d in _list(j['daily']).whereType<Map<String, dynamic>>())
        (
          _str(d['date_bs']) ?? '',
          _int(d['amount']),
          _str(d['amount_formatted']) ?? '',
        ),
    ],
  );
}

// ---- Hostel & gate passes -------------------------------------------------------

class ChildHostel {
  const ChildHostel({
    required this.allocated,
    this.building,
    this.room,
    this.bed,
    this.wardenName,
    this.wardenPhone,
    this.fee,
  });
  final bool allocated;
  final String? building, room, bed, wardenName, wardenPhone, fee;

  factory ChildHostel.fromJson(Map<String, dynamic> j) => ChildHostel(
    allocated: _bool(j['allocated']),
    building: _str(j['building']),
    room: _str(j['room']),
    bed: _str(j['bed']),
    wardenName: _str(j['warden_name']),
    wardenPhone: _str(j['warden_phone']),
    fee: _str(j['monthly_fee']),
  );
}

class GatePass {
  const GatePass({
    required this.type,
    required this.reason,
    required this.status,
    this.departure,
    this.expectedReturn,
    this.returned,
  });
  final String type, reason, status;
  final String? departure, expectedReturn, returned;

  factory GatePass.fromJson(Map<String, dynamic> j) => GatePass(
    type: _str(j['type']) ?? '',
    reason: _str(j['reason']) ?? '',
    status: _str(j['status']) ?? '',
    departure: _str(j['departure']),
    expectedReturn: _str(j['expected_return']),
    returned: _str(j['returned']),
  );
}

// ---- Messages -----------------------------------------------------------------

class ConversationSummary {
  const ConversationSummary({
    required this.id,
    required this.student,
    required this.withName,
    required this.unread,
    this.lastBs,
    this.preview,
  });
  final int id;
  final String student, withName;
  final int unread;
  final String? lastBs, preview;

  factory ConversationSummary.fromJson(Map<String, dynamic> j) =>
      ConversationSummary(
        id: _int(j['id']),
        student: _str(j['student']) ?? '',
        withName: _str(j['with']) ?? '',
        unread: _int(j['unread']),
        lastBs: _str(j['last_bs']),
        preview: _str(j['preview']),
      );
}

class MessageInbox {
  const MessageInbox({
    required this.conversations,
    required this.canStart,
    this.teachers = const {},
    this.quietFrom,
    this.quietTo,
  });
  final List<ConversationSummary> conversations;

  /// Parents: (student id, student name, class teacher name or null)
  final List<(int, String, String?)> canStart;

  /// Parents: student id → teachers they can write to (user id, name, role).
  final Map<int, List<(int, String, String)>> teachers;

  /// Teachers' phones are not buzzed between these times.
  final String? quietFrom, quietTo;

  factory MessageInbox.fromJson(Map<String, dynamic> j) {
    final starts = _list(
      j['can_start'],
    ).whereType<Map<String, dynamic>>().toList();
    final quiet = _map(j['quiet_hours']);
    return MessageInbox(
      conversations: _list(j['conversations'])
          .whereType<Map<String, dynamic>>()
          .map(ConversationSummary.fromJson)
          .toList(),
      canStart: [
        for (final c in starts)
          (_int(c['student_id']), _str(c['student']) ?? '', _str(c['teacher'])),
      ],
      teachers: {
        for (final c in starts)
          _int(c['student_id']): [
            for (final t in _list(
              c['teachers'],
            ).whereType<Map<String, dynamic>>())
              (_int(t['id']), _str(t['name']) ?? '', _str(t['role']) ?? ''),
          ],
      },
      quietFrom: _str(quiet['from']),
      quietTo: _str(quiet['to']),
    );
  }
}

class ChatMessage {
  const ChatMessage({
    required this.mine,
    required this.from,
    required this.body,
    required this.sentBs,
    this.photoUrl,
  });
  final bool mine;
  final String from, body, sentBs;
  final String? photoUrl;

  factory ChatMessage.fromJson(Map<String, dynamic> j) => ChatMessage(
    mine: _bool(j['mine']),
    from: _str(j['from']) ?? '',
    body: _str(j['body']) ?? '',
    sentBs: _str(j['sent_bs']) ?? '',
    photoUrl: _str(j['photo_url']),
  );
}

class BroadcastOptions {
  const BroadcastOptions({required this.remaining, required this.sections});
  final int remaining;
  final List<(int, String)> sections;

  factory BroadcastOptions.fromJson(Map<String, dynamic> j) => BroadcastOptions(
    remaining: _int(j['remaining_today']),
    sections: [
      for (final s in _list(j['sections']).whereType<Map<String, dynamic>>())
        (_int(s['id']), _str(s['name']) ?? ''),
    ],
  );
}

class ChatThread {
  const ChatThread({
    required this.withName,
    required this.student,
    required this.canReply,
    required this.messages,
    this.closed = false,
  });
  final String withName, student;
  final bool canReply;

  /// Student, parent or teacher changed: the thread is kept for reading only.
  final bool closed;
  final List<ChatMessage> messages;

  factory ChatThread.fromJson(Map<String, dynamic> j) => ChatThread(
    withName: _str(j['with']) ?? '',
    student: _str(j['student']) ?? '',
    canReply: _bool(j['can_reply']),
    closed: _bool(j['closed']),
    messages: _list(
      j['messages'],
    ).whereType<Map<String, dynamic>>().map(ChatMessage.fromJson).toList(),
  );
}

/// A teacher's student with their parents (for starting a conversation).
class MessageContact {
  const MessageContact({
    required this.studentId,
    required this.student,
    required this.className,
    required this.guardians,
  });
  final int studentId;
  final String student, className;

  /// (guardian id, name, relation)
  final List<(int, String, String)> guardians;

  factory MessageContact.fromJson(Map<String, dynamic> j) => MessageContact(
    studentId: _int(j['student_id']),
    student: _str(j['student']) ?? '',
    className: _str(j['class']) ?? '',
    guardians: [
      for (final g in _list(j['guardians']).whereType<Map<String, dynamic>>())
        (_int(g['id']), _str(g['name']) ?? '', _str(g['relation']) ?? ''),
    ],
  );
}

/// One homework assignment for a class section.
class HomeworkItem {
  const HomeworkItem({
    required this.id,
    required this.subject,
    required this.title,
    this.description,
    this.teacher,
    this.classLabel,
    this.dueOn,
    this.dueBs,
    this.attachmentUrl,
    this.submissionStatus,
    this.teacherComment,
  });
  final int id;
  final String subject, title;
  final String? description, teacher, classLabel, dueBs, attachmentUrl;
  final DateTime? dueOn;

  /// Parents and students: their photo submission, `not_submitted`, `submitted` or `seen`
  /// (null for staff and older servers).
  final String? submissionStatus;
  final String? teacherComment;

  factory HomeworkItem.fromJson(Map<String, dynamic> j) => HomeworkItem(
    submissionStatus: _str(j['submission_status']),
    teacherComment: _str(j['teacher_comment']),
    id: _int(j['id']),
    subject: _str(j['subject']) ?? '',
    title: _str(j['title']) ?? '',
    description: _str(j['description']),
    teacher: _str(j['teacher']),
    classLabel: [
      _str(j['class']),
      _str(j['section']),
    ].whereType<String>().join(' – '),
    dueOn: DateTime.tryParse(_str(j['due_on']) ?? ''),
    dueBs: _str(j['due_on_bs']),
    attachmentUrl: _str(j['attachment_url']),
  );
}

// ---- Homework photo submissions ---------------------------------------------

/// A student's photos of finished homework (1–3 signed links), as the family or a
/// teacher sees it. [studentName] and [rollNo] are only in a teacher's list.
class HomeworkSubmission {
  const HomeworkSubmission({
    required this.id,
    this.photos = const [],
    this.note,
    this.submittedBs,
    this.submittedBy = 'guardian',
    this.submittedByName,
    this.isLate = false,
    this.seen = false,
    this.seenBs,
    this.seenBy,
    this.teacherComment,
    this.studentId,
    this.studentName,
    this.rollNo,
  });
  final int id;
  final List<String> photos;
  final String? note, submittedBs, submittedByName, seenBs, seenBy;
  final String? teacherComment, studentName;

  /// `guardian` or `student`.
  final String submittedBy;
  final bool isLate, seen;
  final int? studentId, rollNo;

  factory HomeworkSubmission.fromJson(Map<String, dynamic> j) {
    final student = _map(j['student']);
    return HomeworkSubmission(
      id: _int(j['id']),
      photos: _list(j['photos']).map(_str).whereType<String>().toList(),
      note: _str(j['note']),
      submittedBs: _str(j['submitted_bs']),
      submittedBy: _str(j['submitted_by']) ?? 'guardian',
      submittedByName: _str(j['submitted_by_name']),
      isLate: _bool(j['is_late']),
      seen: _bool(j['seen']),
      seenBs: _str(j['seen_bs']),
      seenBy: _str(j['seen_by']),
      teacherComment: _str(j['teacher_comment']),
      studentId: student['id'] == null ? null : _int(student['id']),
      studentName: _str(student['name']),
      rollNo: student['roll_no'] == null ? null : _int(student['roll_no']),
    );
  }
}

/// The homework a submission belongs to (title, subject, class, due date).
class HomeworkSummary {
  const HomeworkSummary({
    required this.id,
    required this.title,
    this.subject,
    this.classLabel,
    this.dueBs,
  });
  final int id;
  final String title;
  final String? subject, classLabel, dueBs;

  factory HomeworkSummary.fromJson(Map<String, dynamic> j) => HomeworkSummary(
    id: _int(j['id']),
    title: _str(j['title']) ?? '',
    subject: _str(j['subject']),
    classLabel: _str(j['class']),
    dueBs: _str(j['due_on_bs']),
  );
}

/// A parent's or student's submission page for one homework.
class HomeworkSubmissionStatus {
  const HomeworkSubmissionStatus({
    required this.homework,
    this.status = 'not_submitted',
    this.canSubmit = true,
    this.maxPhotos = 3,
    this.submission,
  });
  final HomeworkSummary homework;

  /// `not_submitted`, `submitted` or `seen`.
  final String status;
  final bool canSubmit;
  final int maxPhotos;
  final HomeworkSubmission? submission;

  factory HomeworkSubmissionStatus.fromJson(Map<String, dynamic> j) {
    final s = _map(j['submission']);
    return HomeworkSubmissionStatus(
      homework: HomeworkSummary.fromJson(_map(j['homework'])),
      status: _str(j['status']) ?? 'not_submitted',
      canSubmit: j['can_submit'] == null || _bool(j['can_submit']),
      maxPhotos: j['max_photos'] == null ? 3 : _int(j['max_photos']),
      submission: s.isEmpty ? null : HomeworkSubmission.fromJson(s),
    );
  }
}

/// A teacher's view of one homework: who sent photos and who has not.
class HomeworkSubmissionList {
  const HomeworkSubmissionList({
    required this.homework,
    this.classSize = 0,
    this.submitted = 0,
    this.seen = 0,
    this.submissions = const [],
    this.notSubmitted = const [],
  });
  final HomeworkSummary homework;
  final int classSize, submitted, seen;
  final List<HomeworkSubmission> submissions;

  /// (student id, name, roll number).
  final List<(int, String, int?)> notSubmitted;

  factory HomeworkSubmissionList.fromJson(Map<String, dynamic> j) {
    final counts = _map(j['counts']);
    return HomeworkSubmissionList(
      homework: HomeworkSummary.fromJson(_map(j['homework'])),
      classSize: _int(counts['class_size']),
      submitted: _int(counts['submitted']),
      seen: _int(counts['seen']),
      submissions: _list(j['submissions'])
          .whereType<Map<String, dynamic>>()
          .map(HomeworkSubmission.fromJson)
          .toList(),
      notSubmitted: [
        for (final s in _list(
          j['not_submitted'],
        ).whereType<Map<String, dynamic>>())
          (
            _int(s['id']),
            _str(s['name']) ?? '',
            s['roll_no'] == null ? null : _int(s['roll_no']),
          ),
      ],
    );
  }
}

// ---- Staff check-in ---------------------------------------------------------

/// The signed-in staff member's day: checked in or not, and what they may do now.
/// Times are "HH:mm" by the school's (server's) clock.
class StaffCheckInState {
  const StaffCheckInState({
    this.linked = false,
    this.dateBs,
    this.holiday,
    this.status,
    this.checkIn,
    this.checkOut,
    this.byOffice = false,
    this.canCheckIn = false,
    this.canCheckOut = false,
    this.lateAfter,
  });

  /// The account has a staff record (otherwise there is nothing to show).
  final bool linked;
  final String? dateBs, holiday;

  /// `present`, `late`, `absent` or `leave`; null before checking in.
  final String? status;
  final String? checkIn, checkOut, lateAfter;

  /// The office marked the day on the web (its mark wins).
  final bool byOffice;
  final bool canCheckIn, canCheckOut;

  factory StaffCheckInState.fromJson(Map<String, dynamic> j) =>
      StaffCheckInState(
        linked: _bool(j['linked']),
        dateBs: _str(j['date_bs']),
        holiday: _str(j['holiday']),
        status: _str(j['status']),
        checkIn: _str(j['check_in']),
        checkOut: _str(j['check_out']),
        byOffice: _bool(j['by_office']),
        canCheckIn: _bool(j['can_check_in']),
        canCheckOut: _bool(j['can_check_out']),
        lateAfter: _str(j['late_after']),
      );
}

/// One staff member on the office's day list.
class StaffDayRow {
  const StaffDayRow({
    required this.id,
    required this.name,
    this.designation,
    this.state = 'not_yet',
    this.checkIn,
    this.checkOut,
    this.source,
    this.remark,
  });
  final int id;
  final String name;
  final String? designation, checkIn, checkOut, source, remark;

  /// `present`, `late`, `absent`, `leave` or `not_yet`.
  final String state;

  factory StaffDayRow.fromJson(Map<String, dynamic> j) => StaffDayRow(
    id: _int(j['id']),
    name: _str(j['name']) ?? '',
    designation: _str(j['designation']),
    state: _str(j['state']) ?? 'not_yet',
    checkIn: _str(j['check_in']),
    checkOut: _str(j['check_out']),
    source: _str(j['source']),
    remark: _str(j['remark']),
  );
}

/// School admins: every staff member's day (checked in, late, on leave, absent, not yet).
class StaffDay {
  const StaffDay({
    this.dateBs,
    this.holiday,
    this.lateAfter,
    this.total = 0,
    this.checkedIn = 0,
    this.late = 0,
    this.onLeave = 0,
    this.absent = 0,
    this.notYet = 0,
    this.staff = const [],
  });
  final String? dateBs, holiday, lateAfter;
  final int total, checkedIn, late, onLeave, absent, notYet;
  final List<StaffDayRow> staff;

  factory StaffDay.fromJson(Map<String, dynamic> j) {
    final t = _map(j['totals']);
    return StaffDay(
      dateBs: _str(j['date_bs']),
      holiday: _str(j['holiday']),
      lateAfter: _str(j['late_after']),
      total: _int(t['staff']),
      checkedIn: _int(t['checked_in']),
      late: _int(t['late']),
      onLeave: _int(t['on_leave']),
      absent: _int(t['absent']),
      notYet: _int(t['not_yet']),
      staff: _list(
        j['staff'],
      ).whereType<Map<String, dynamic>>().map(StaffDayRow.fromJson).toList(),
    );
  }
}

/// One period in a section's weekly timetable. [day] is 1 = Sunday … 6 = Friday.
class TimetableSlot {
  const TimetableSlot({
    required this.day,
    required this.period,
    this.subject,
    this.teacher,
    this.room,
    this.startsAt,
    this.endsAt,
    this.type = 'class',
    this.className,
    this.section,
  });
  final int day, period;
  final String? subject, teacher, room, startsAt, endsAt, className, section;

  String get classLabel => [
    className,
    section,
  ].whereType<String>().where((s) => s.isNotEmpty).join(' – ');
  final String type;

  bool get isBreak => type == 'break';

  factory TimetableSlot.fromJson(Map<String, dynamic> j) => TimetableSlot(
    day: _int(j['day_of_week']),
    period: _int(j['period_number']),
    subject: _str(j['subject']),
    teacher: _str(j['teacher']),
    room: _str(j['room_no']),
    startsAt: _str(j['starts_at']),
    endsAt: _str(j['ends_at']),
    type: _str(j['type']) ?? 'class',
    className: _str(j['class']),
    section: _str(j['section']),
  );
}

/// A student's digital ID card. [qrUrl] is a signed link the school's verify page checks.
class StudentIdCard {
  const StudentIdCard({
    required this.name,
    required this.qrUrl,
    this.nameNp,
    this.photoUrl,
    this.admissionNo,
    this.className,
    this.section,
    this.rollNo,
    this.bloodGroup,
    this.year,
    this.school,
    this.schoolPhone,
    this.guardianPhone,
  });
  final String name, qrUrl;
  final String? nameNp, photoUrl, admissionNo, className, section, bloodGroup;
  final String? year, school, schoolPhone, guardianPhone;
  final int? rollNo;

  String get classLabel => [
    className,
    section,
  ].whereType<String>().where((s) => s.isNotEmpty).join(' – ');

  factory StudentIdCard.fromJson(Map<String, dynamic> j) => StudentIdCard(
    name: _str(j['name']) ?? '',
    qrUrl: _str(j['qr_url']) ?? '',
    nameNp: _str(j['name_np']),
    photoUrl: _str(j['photo_url']),
    admissionNo: _str(j['admission_no']),
    className: _str(j['class']),
    section: _str(j['section']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
    bloodGroup: _str(j['blood_group']),
    year: _str(j['year']),
    school: _str(j['school']),
    schoolPhone: _str(j['school_phone']),
    guardianPhone: _str(j['guardian_phone']),
  );
}

/// One paper in an exam routine.
class ExamPaper {
  const ExamPaper({
    required this.date,
    required this.subject,
    this.dateBs,
    this.day,
    this.startsAt,
    this.endsAt,
    this.room,
  });
  final DateTime? date;
  final String subject;
  final String? dateBs, day, startsAt, endsAt, room;

  factory ExamPaper.fromJson(Map<String, dynamic> j) => ExamPaper(
    date: DateTime.tryParse(_str(j['date']) ?? ''),
    subject: _str(j['subject']) ?? '',
    dateBs: _str(j['date_bs']),
    day: _str(j['day']),
    startsAt: _str(j['starts_at']),
    endsAt: _str(j['ends_at']),
    room: _str(j['room']),
  );
}

/// A published exam (term) with its papers and a signed admit card link.
class ExamRoutineTerm {
  const ExamRoutineTerm({
    required this.name,
    required this.papers,
    required this.finished,
    this.nameNp,
    this.admitCardUrl,
  });
  final String name;
  final String? nameNp, admitCardUrl;
  final bool finished;
  final List<ExamPaper> papers;

  factory ExamRoutineTerm.fromJson(Map<String, dynamic> j) => ExamRoutineTerm(
    name: _str(j['name']) ?? '',
    nameNp: _str(j['name_np']),
    finished: _bool(j['finished']),
    admitCardUrl: _str(j['admit_card_url']),
    papers: _list(
      j['papers'],
    ).whereType<Map<String, dynamic>>().map(ExamPaper.fromJson).toList(),
  );
}

/// The next paper, for "exams in N days".
class NextExam {
  const NextExam({
    required this.term,
    required this.paper,
    required this.daysLeft,
    this.termNp,
  });
  final String term;
  final String? termNp;
  final ExamPaper paper;
  final int daysLeft;

  factory NextExam.fromJson(Map<String, dynamic> j) => NextExam(
    term: _str(j['term']) ?? '',
    termNp: _str(j['term_np']),
    paper: ExamPaper.fromJson(j),
    daysLeft: _int(j['days_left']),
  );
}

/// A student with overdue fees, for the accountant's call list.
class Defaulter {
  const Defaulter({
    required this.studentId,
    required this.name,
    required this.due,
    required this.daysOverdue,
    required this.invoices,
    this.className,
    this.rollNo,
    this.oldestDueBs,
    this.guardian,
    this.guardianPhone,
  });
  final int studentId, daysOverdue, invoices;
  final String name, due;
  final String? className, oldestDueBs, guardian, guardianPhone;
  final int? rollNo;

  factory Defaulter.fromJson(Map<String, dynamic> j) => Defaulter(
    studentId: _int(j['student_id']),
    name: _str(j['name']) ?? '',
    due: _str(j['due']) ?? '',
    daysOverdue: _int(j['days_overdue']),
    invoices: _int(j['invoices']),
    className: _str(j['class']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
    oldestDueBs: _str(j['oldest_due_bs']),
    guardian: _str(j['guardian']),
    guardianPhone: _str(j['guardian_phone']),
  );
}

/// One page of the defaulters list. [total] and [count] cover every match of the search,
/// [students] only this page.
class DefaultersList {
  const DefaultersList({
    required this.total,
    required this.count,
    required this.students,
    this.page = 1,
    this.lastPage = 1,
    this.paged = false,
  });
  final String total;
  final int count;
  final List<Defaulter> students;
  final int page, lastPage;

  /// The server searched and paged (it sent `page`). Older servers send every student at
  /// once and ignore the search, so the app filters those itself ([matching]).
  final bool paged;

  bool get hasMore => paged && page < lastPage;

  /// Students whose name or class contains [q] (older servers only).
  List<Defaulter> matching(String q) {
    final needle = q.trim().toLowerCase();
    if (needle.isEmpty) return students;
    return students
        .where(
          (d) =>
              d.name.toLowerCase().contains(needle) ||
              (d.className ?? '').toLowerCase().contains(needle),
        )
        .toList();
  }

  factory DefaultersList.fromJson(Map<String, dynamic> j) => DefaultersList(
    total: _str(j['total']) ?? '',
    count: _int(j['count']),
    students: _list(
      j['students'],
    ).whereType<Map<String, dynamic>>().map(Defaulter.fromJson).toList(),
    page: j['page'] == null ? 1 : _int(j['page']),
    lastPage: j['last_page'] == null ? 1 : _int(j['last_page']),
    paged: j['page'] != null,
  );
}

class CollectedPayment {
  const CollectedPayment({
    required this.id,
    required this.amount,
    required this.approval,
    this.receiptNo,
    this.student,
    this.method,
    this.reference,
    this.paidBs,
  });
  final int id;
  final String amount, approval;
  final String? receiptNo, student, method, reference, paidBs;

  bool get pending => approval == 'pending';

  factory CollectedPayment.fromJson(Map<String, dynamic> j) => CollectedPayment(
    id: _int(j['id']),
    amount: _str(j['amount']) ?? '',
    approval: _str(j['approval']) ?? 'approved',
    receiptNo: _str(j['receipt_no']),
    student: _str(j['student']),
    method: _str(j['method']),
    reference: _str(j['reference']),
    paidBs: _str(j['paid_bs']),
  );
}

/// One day's fee collection.
class DayCollection {
  const DayCollection({
    required this.date,
    required this.dateBs,
    required this.total,
    required this.receipts,
    required this.byMethod,
    required this.payments,
    required this.pending,
    required this.canApprove,
  });
  final DateTime date;
  final String dateBs, total;
  final int receipts;
  final List<(String, String, int)> byMethod;
  final List<CollectedPayment> payments, pending;
  final bool canApprove;

  factory DayCollection.fromJson(Map<String, dynamic> j) {
    List<CollectedPayment> list(dynamic v) => _list(
      v,
    ).whereType<Map<String, dynamic>>().map(CollectedPayment.fromJson).toList();
    return DayCollection(
      date: DateTime.tryParse(_str(j['date']) ?? '') ?? DateTime.now(),
      dateBs: _str(j['date_bs']) ?? '',
      total: _str(j['total']) ?? '',
      receipts: _int(j['receipts']),
      byMethod: [
        for (final r in _list(j['by_method']).whereType<Map<String, dynamic>>())
          (_str(r['method']) ?? '', _str(r['amount']) ?? '', _int(r['count'])),
      ],
      payments: list(j['payments']),
      pending: list(j['pending']),
      canApprove: _bool(j['can_approve']),
    );
  }
}

/// One invoice at the counter: what it costs if paid today (late fine included).
class FeeCollectDue {
  const FeeCollectDue({
    required this.id,
    required this.period,
    required this.due,
    required this.dueFormatted,
    this.invoiceNo,
    this.dueOnBs,
    this.fine = 0,
    this.fineFormatted,
    this.isOverdue = false,
    this.isLibraryFine = false,
  });
  final int id;
  final String period, dueFormatted;
  final String? invoiceNo, dueOnBs, fineFormatted;

  /// Paisa.
  final int due, fine;
  final bool isOverdue, isLibraryFine;

  factory FeeCollectDue.fromJson(Map<String, dynamic> j) => FeeCollectDue(
    id: _int(j['id']),
    period: _str(j['period']) ?? '',
    due: _int(j['due']),
    dueFormatted: _str(j['due_formatted']) ?? formatPaisa(_int(j['due'])),
    invoiceNo: _str(j['invoice_no']),
    dueOnBs: _str(j['due_on_bs']),
    fine: _int(j['fine']),
    fineFormatted: _str(j['fine_formatted']),
    isOverdue: _bool(j['is_overdue']),
    isLibraryFine: _bool(j['is_library_fine']),
  );
}

/// A way to pay at the counter (cash, QR, bank deposit, cheque), as allowed for this user.
class FeeCollectMethod {
  const FeeCollectMethod({
    required this.value,
    required this.label,
    this.shortLabel,
    this.needsReference = false,
    this.needsApproval = false,
  });
  final String value, label;
  final String? shortLabel;
  final bool needsReference;

  /// Recorded by this user, it counts only once a school admin approves it.
  final bool needsApproval;

  bool get isCash => value == 'cash';

  factory FeeCollectMethod.fromJson(Map<String, dynamic> j) => FeeCollectMethod(
    value: _str(j['value']) ?? '',
    label: _str(j['label']) ?? '',
    shortLabel: _str(j['short_label']),
    needsReference: _bool(j['needs_reference']),
    needsApproval: _bool(j['needs_approval']),
  );
}

/// What a student owes today, for an accountant or admin collecting it.
class FeeCollectDues {
  const FeeCollectDues({
    required this.studentId,
    required this.studentName,
    this.admissionNo,
    this.className,
    this.rollNo,
    this.dateBs,
    this.totalDue = 0,
    this.totalDueFormatted = '',
    this.fines = 0,
    this.finesFormatted = '',
    this.advance = 0,
    this.advanceFormatted = '',
    this.dues = const [],
    this.pending = const [],
    this.methods = const [],
    this.cashHandedOver = false,
    this.canWaiveFine = false,
  });
  final int studentId;
  final String studentName;
  final String? admissionNo, className, dateBs;
  final int? rollNo;

  /// Paisa; [fines] are the late fines inside [totalDue].
  final int totalDue, fines, advance;
  final String totalDueFormatted, finesFormatted, advanceFormatted;
  final List<FeeCollectDue> dues;

  /// Receipts already handed in and waiting for an admin's approval.
  final List<CollectedPayment> pending;
  final List<FeeCollectMethod> methods;

  /// This user's cash for today is handed over: they cannot add cash.
  final bool cashHandedOver;
  final bool canWaiveFine;

  factory FeeCollectDues.fromJson(Map<String, dynamic> j) {
    final s = _map(j['student']);
    return FeeCollectDues(
      studentId: _int(s['id']),
      studentName: _str(s['name']) ?? '',
      admissionNo: _str(s['admission_no']),
      className: _str(s['class']),
      rollNo: s['roll_no'] == null ? null : _int(s['roll_no']),
      dateBs: _str(j['date_bs']),
      totalDue: _int(j['total_due']),
      totalDueFormatted:
          _str(j['total_due_formatted']) ?? formatPaisa(_int(j['total_due'])),
      fines: _int(j['fines']),
      finesFormatted:
          _str(j['fines_formatted']) ?? formatPaisa(_int(j['fines'])),
      advance: _int(j['advance']),
      advanceFormatted:
          _str(j['advance_formatted']) ?? formatPaisa(_int(j['advance'])),
      dues: _list(
        j['dues'],
      ).whereType<Map<String, dynamic>>().map(FeeCollectDue.fromJson).toList(),
      pending: [
        for (final p in _list(j['pending']).whereType<Map<String, dynamic>>())
          CollectedPayment.fromJson({...p, 'approval': 'pending'}),
      ],
      methods: _list(j['methods'])
          .whereType<Map<String, dynamic>>()
          .map(FeeCollectMethod.fromJson)
          .where((m) => m.value.isNotEmpty)
          .toList(),
      cashHandedOver: _bool(j['cash_handed_over']),
      canWaiveFine: _bool(j['can_waive_fine']),
    );
  }
}

/// The receipt for money just collected from the phone.
class FeeCollectReceipt {
  const FeeCollectReceipt({
    required this.id,
    required this.receiptNo,
    required this.amount,
    required this.approval,
    this.method,
    this.methodLabel,
    this.reference,
    this.paidBs,
    this.fine,
    this.change,
    this.advanceKept,
    this.studentName = '',
    this.className,
    this.pdfUrl,
    this.replayed = false,
  });
  final int id;
  final String receiptNo, amount, approval, studentName;
  final String? method, methodLabel, reference, paidBs, className, pdfUrl;

  /// Formatted rupees, null when there is none.
  final String? fine, change, advanceKept;

  /// The server had already saved this collection (a retry): nothing was taken again.
  final bool replayed;

  bool get pending => approval == 'pending';

  factory FeeCollectReceipt.fromJson(Map<String, dynamic> j) {
    final s = _map(j['student']);
    return FeeCollectReceipt(
      id: _int(j['id']),
      receiptNo: _str(j['receipt_no']) ?? '',
      amount: _str(j['amount']) ?? '',
      approval: _str(j['approval']) ?? 'approved',
      method: _str(j['method']),
      methodLabel: _str(j['method_label']),
      reference: _str(j['reference']),
      paidBs: _str(j['paid_bs']),
      fine: _str(j['fine']),
      change: _str(j['change']),
      advanceKept: _str(j['advance_kept']),
      studentName: _str(s['name']) ?? '',
      className: _str(s['class']),
      pdfUrl: _str(j['pdf_url']),
      replayed: _bool(j['replayed']),
    );
  }
}

/// A gate pass as staff see it at the gate.
class GateItem {
  const GateItem({
    required this.id,
    required this.student,
    required this.status,
    required this.overdue,
    this.className,
    this.type,
    this.reason,
    this.departure,
    this.expectedReturn,
    this.pickedUpBy,
    this.guardianPhone,
  });
  final int id;
  final String student, status;
  final bool overdue;
  final String? className, type, reason, departure, expectedReturn;
  final String? pickedUpBy, guardianPhone;

  /// Still to leave (approved) vs out now (departed).
  bool get isOut => status == 'departed';

  factory GateItem.fromJson(Map<String, dynamic> j) => GateItem(
    id: _int(j['id']),
    student: _str(j['student']) ?? '',
    status: _str(j['status']) ?? '',
    overdue: _bool(j['overdue']),
    className: _str(j['class']),
    type: _str(j['type']),
    reason: _str(j['reason']),
    departure: _str(j['departure']),
    expectedReturn: _str(j['expected_return']),
    pickedUpBy: _str(j['picked_up_by']),
    guardianPhone: _str(j['guardian_phone']),
  );
}

// ---- School admin (portal/admin/*) ---------------------------------------

/// One thing waiting on the admin (deposits to approve, leave to decide …), by [key].
class AttentionItem {
  const AttentionItem(this.key, this.label, this.count);
  final String key;
  final String label;
  final int count;
}

/// A short series for a chart: [labels] (BS day) and [values], oldest first.
class AdminTrend {
  const AdminTrend({required this.labels, required this.values, this.total});
  final List<String> labels;
  final List<double> values;

  /// The period's total, formatted (fee trend only).
  final String? total;

  static AdminTrend? fromJson(dynamic json) {
    if (json is! Map<String, dynamic>) return null;
    return AdminTrend(
      labels: _list(json['labels']).map((e) => '$e').toList(),
      values: _list(json['values']).map((e) => _double(e) ?? 0).toList(),
      total: _str(json['total']),
    );
  }
}

/// The admin's home: headline figures (null when the module is off or not theirs),
/// the two trends and what is waiting.
class AdminHome {
  const AdminHome({
    this.studentsActive,
    this.admittedThisYear,
    this.girls = 0,
    this.boys = 0,
    this.attendance,
    this.feesToday,
    this.feeReceipts = 0,
    this.feesMonth,
    this.feesMonthLabel = '',
    this.dues,
    this.attendanceTrend,
    this.feeTrend,
    this.attention = const [],
    this.modules,
  });

  final int? studentsActive;
  final int? admittedThisYear;
  final int girls, boys;
  final AdminAttendanceFigure? attendance;
  final String? feesToday;
  final int feeReceipts;
  final String? feesMonth;
  final String feesMonthLabel;
  final AdminDues? dues;
  final AdminTrend? attendanceTrend;
  final AdminTrend? feeTrend;
  final List<AttentionItem> attention;

  /// Admin areas the school uses beyond the portal features ('staff', 'admissions');
  /// null from a server that doesn't say (then everything is shown).
  final Set<String>? modules;

  bool uses(String module) => modules?.contains(module) ?? true;

  int countOf(String key) =>
      attention.where((a) => a.key == key).fold(0, (n, a) => n + a.count);

  /// Everything waiting, for the inbox badge.
  int get waiting => attention.fold(0, (n, a) => n + a.count);

  factory AdminHome.fromJson(Map<String, dynamic> j) {
    final students = j['students'] is Map ? _map(j['students']) : null;
    final fees = j['fees'] is Map ? _map(j['fees']) : null;
    final att = j['attendance'] is Map ? _map(j['attendance']) : null;
    final dues = j['dues'] is Map ? _map(j['dues']) : null;
    return AdminHome(
      studentsActive: students == null ? null : _int(students['active']),
      admittedThisYear: students?['admitted_this_year'] == null
          ? null
          : _int(students!['admitted_this_year']),
      girls: _int(students?['girls']),
      boys: _int(students?['boys']),
      attendance: att == null
          ? null
          : AdminAttendanceFigure(
              holiday: _str(att['holiday']),
              percent: _double(att['percent']),
              present: _int(att['present']),
              marked: _int(att['marked']),
              sections: _int(att['sections']),
              sectionsMarked: _int(att['sections_marked']),
              change: _double(att['change']),
              trend: _list(att['trend']).map((e) => _double(e) ?? 0).toList(),
            ),
      feesToday: fees == null ? null : _str(fees['today']) ?? '',
      feeReceipts: _int(fees?['receipts']),
      feesMonth: fees == null ? null : _str(fees['month']) ?? '',
      feesMonthLabel: _str(fees?['month_label']) ?? '',
      dues: dues == null
          ? null
          : AdminDues(
              outstanding: _str(dues['outstanding']) ?? '',
              overdue: _str(dues['overdue']) ?? '',
              studentsOwing: _int(dues['students_owing']),
              collectedPercent: _double(dues['collected_percent']),
            ),
      attendanceTrend: AdminTrend.fromJson(j['attendance_trend']),
      feeTrend: AdminTrend.fromJson(j['fee_trend']),
      attention: _list(j['attention'])
          .whereType<Map<String, dynamic>>()
          .map(
            (a) => AttentionItem(
              _str(a['key']) ?? '',
              _str(a['label']) ?? '',
              _int(a['count']),
            ),
          )
          .where((a) => a.key.isNotEmpty)
          .toList(),
      modules: j['modules'] is List
          ? _list(j['modules']).map((e) => '$e').toSet()
          : null,
    );
  }
}

class AdminAttendanceFigure {
  const AdminAttendanceFigure({
    this.holiday,
    this.percent,
    this.present = 0,
    this.marked = 0,
    this.sections = 0,
    this.sectionsMarked = 0,
    this.change,
    this.trend = const [],
  });
  final String? holiday;
  final double? percent;
  final int present, marked, sections, sectionsMarked;
  final double? change;
  final List<double> trend;
}

class AdminDues {
  const AdminDues({
    required this.outstanding,
    required this.overdue,
    required this.studentsOwing,
    this.collectedPercent,
  });
  final String outstanding, overdue;
  final int studentsOwing;
  final double? collectedPercent;
}

/// A row of the student directory.
class AdminStudentRow {
  const AdminStudentRow({
    required this.id,
    required this.name,
    this.admissionNo,
    this.className,
    this.rollNo,
    this.photoUrl,
  });
  final int id;
  final String name;
  final String? admissionNo, className, photoUrl;
  final int? rollNo;

  factory AdminStudentRow.fromJson(Map<String, dynamic> j) => AdminStudentRow(
    id: _int(j['id']),
    name: _str(j['name']) ?? '',
    admissionNo: _str(j['admission_no']),
    className: _str(j['class']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
    photoUrl: _str(j['photo_url']),
  );
}

/// One page (30) of the student directory, with the sections for the filter.
class AdminStudentPage {
  const AdminStudentPage({
    required this.students,
    this.page = 1,
    this.lastPage = 1,
    this.total = 0,
    this.sections = const [],
  });
  final List<AdminStudentRow> students;
  final int page, lastPage, total;
  final List<(int, String)> sections;

  bool get hasMore => page < lastPage;

  factory AdminStudentPage.fromJson(Map<String, dynamic> j) => AdminStudentPage(
    students: _list(
      j['students'],
    ).whereType<Map<String, dynamic>>().map(AdminStudentRow.fromJson).toList(),
    page: j['page'] == null ? 1 : _int(j['page']),
    lastPage: j['last_page'] == null ? 1 : _int(j['last_page']),
    total: _int(j['total']),
    sections: [
      for (final s in _list(j['sections']).whereType<Map<String, dynamic>>())
        (_int(s['id']), _str(s['name']) ?? ''),
    ],
  );
}

class AdminGuardian {
  const AdminGuardian({
    required this.name,
    this.relation,
    this.phone,
    this.email,
    this.isPrimary = false,
  });
  final String name;
  final String? relation, phone, email;
  final bool isPrimary;
}

/// A student's profile as the admin sees it.
class AdminStudent {
  const AdminStudent({
    required this.id,
    required this.name,
    this.nameNp,
    this.admissionNo,
    this.status = 'active',
    this.statusLabel = '',
    this.className,
    this.sectionId,
    this.rollNo,
    this.gender,
    this.dateOfBirthBs,
    this.bloodGroup,
    this.address,
    this.admittedOnBs,
    this.photoUrl,
    this.guardians = const [],
    this.attendance,
    this.feesDue,
    this.feesOverdue = false,
    this.feeInvoices = 0,
  });
  final int id;
  final String name;
  final String? nameNp, admissionNo, className, gender, dateOfBirthBs;
  final String? bloodGroup, address, admittedOnBs, photoUrl;
  final String status, statusLabel;
  final int? sectionId, rollNo;
  final List<AdminGuardian> guardians;

  /// This year: (days, present, absent, late, leave, percent).
  final ({
    int days,
    int present,
    int absent,
    int late,
    int leave,
    double? percent,
  })?
  attendance;

  /// null when fees are off for this school or not the admin's to see.
  final String? feesDue;
  final bool feesOverdue;
  final int feeInvoices;

  factory AdminStudent.fromJson(Map<String, dynamic> j) {
    final a = j['attendance'] is Map ? _map(j['attendance']) : null;
    final f = j['fees'] is Map ? _map(j['fees']) : null;
    return AdminStudent(
      id: _int(j['id']),
      name: _str(j['name']) ?? '',
      nameNp: _str(j['name_np']),
      admissionNo: _str(j['admission_no']),
      status: _str(j['status']) ?? 'active',
      statusLabel: _str(j['status_label']) ?? '',
      className: _str(j['class']),
      sectionId: j['section_id'] == null ? null : _int(j['section_id']),
      rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
      gender: _str(j['gender']),
      dateOfBirthBs: _str(j['date_of_birth_bs']),
      bloodGroup: _str(j['blood_group']),
      address: _str(j['address']),
      admittedOnBs: _str(j['admitted_on_bs']),
      photoUrl: _str(j['photo_url']),
      guardians: [
        for (final g in _list(j['guardians']).whereType<Map<String, dynamic>>())
          AdminGuardian(
            name: _str(g['name']) ?? '',
            relation: _str(g['relation']),
            phone: _str(g['phone']),
            email: _str(g['email']),
            isPrimary: _bool(g['is_primary']),
          ),
      ],
      attendance: a == null
          ? null
          : (
              days: _int(a['days']),
              present: _int(a['present']),
              absent: _int(a['absent']),
              late: _int(a['late']),
              leave: _int(a['leave']),
              percent: _double(a['percent']),
            ),
      feesDue: f == null ? null : _str(f['due']),
      feesOverdue: _bool(f?['overdue']),
      feeInvoices: _int(f?['invoices']),
    );
  }
}

/// A member of staff in the admin's directory.
class AdminStaff {
  const AdminStaff({
    required this.id,
    required this.name,
    this.designation,
    this.department,
    this.phone,
    this.email,
    this.status = 'active',
    this.statusLabel = '',
  });
  final int id;
  final String name;
  final String? designation, department, phone, email;
  final String status, statusLabel;

  factory AdminStaff.fromJson(Map<String, dynamic> j) => AdminStaff(
    id: _int(j['id']),
    name: _str(j['name']) ?? '',
    designation: _str(j['designation']),
    department: _str(j['department']),
    phone: _str(j['phone']),
    email: _str(j['email']),
    status: _str(j['status']) ?? 'active',
    statusLabel: _str(j['status_label']) ?? '',
  );
}

/// One section's (or the whole school's) attendance on a day.
class SectionAttendance {
  const SectionAttendance({
    this.id = 0,
    this.name = '',
    this.students = 0,
    this.marked = 0,
    this.present = 0,
    this.absent = 0,
    this.late = 0,
    this.leave = 0,
    this.percent,
  });
  final int id;
  final String name;
  final int students, marked, present, absent, late, leave;
  final double? percent;

  bool get isMarked => students > 0 && marked >= students;

  /// Present or late, as a share of those marked (0–1); null before any mark.
  double? get share => percent != null
      ? percent! / 100
      : (marked == 0 ? null : (present + late) / marked);

  factory SectionAttendance.fromJson(Map<String, dynamic> j) =>
      SectionAttendance(
        id: _int(j['id']),
        name: _str(j['name']) ?? '',
        students: _int(j['students']),
        marked: _int(j['marked']),
        present: _int(j['present']),
        absent: _int(j['absent']),
        late: _int(j['late']),
        leave: _int(j['leave']),
        percent: _double(j['percent']),
      );
}

/// The whole school's attendance on one day, by section.
class SchoolAttendance {
  const SchoolAttendance({
    required this.date,
    required this.dateBs,
    this.holiday,
    required this.totals,
    this.sections = const [],
  });
  final String date, dateBs;
  final String? holiday;
  final SectionAttendance totals;
  final List<SectionAttendance> sections;

  factory SchoolAttendance.fromJson(Map<String, dynamic> j) => SchoolAttendance(
    date: _str(j['date']) ?? '',
    dateBs: _str(j['date_bs']) ?? '',
    holiday: _str(j['holiday']),
    totals: SectionAttendance.fromJson(_map(j['totals'])),
    sections: _list(j['sections'])
        .whereType<Map<String, dynamic>>()
        .map(SectionAttendance.fromJson)
        .toList(),
  );
}

/// An admission inquiry or a contact-form message from the school website.
class Inquiry {
  const Inquiry({
    required this.id,
    required this.type,
    required this.name,
    this.reference,
    this.studentName,
    this.applyingGrade,
    this.subject,
    this.phone,
    this.email,
    this.message,
    this.status = 'new',
    this.statusLabel = '',
    this.adminNotes,
    this.createdBs,
  });
  final int id;

  /// 'admission' or 'contact'.
  final String type;
  final String name;
  final String? reference, studentName, applyingGrade, subject;
  final String? phone, email, message, adminNotes, createdBs;
  final String status, statusLabel;

  factory Inquiry.fromJson(Map<String, dynamic> j) => Inquiry(
    id: _int(j['id']),
    type: _str(j['type']) ?? 'contact',
    name: _str(j['name']) ?? '',
    reference: _str(j['reference']),
    studentName: _str(j['student_name']),
    applyingGrade: _str(j['applying_grade']),
    subject: _str(j['subject']),
    phone: _str(j['phone']),
    email: _str(j['email']),
    message: _str(j['message']),
    status: _str(j['status']) ?? 'new',
    statusLabel: _str(j['status_label']) ?? '',
    adminNotes: _str(j['admin_notes']),
    createdBs: _str(j['created_bs']),
  );
}

class InquiryPage {
  const InquiryPage({
    required this.items,
    this.page = 1,
    this.lastPage = 1,
    this.counts = const {},
  });
  final List<Inquiry> items;
  final int page, lastPage;

  /// How many in each status (new, contacted, under_review, closed).
  final Map<String, int> counts;

  bool get hasMore => page < lastPage;

  factory InquiryPage.fromJson(Map<String, dynamic> j) => InquiryPage(
    items: _list(
      j['items'],
    ).whereType<Map<String, dynamic>>().map(Inquiry.fromJson).toList(),
    page: j['page'] == null ? 1 : _int(j['page']),
    lastPage: j['last_page'] == null ? 1 : _int(j['last_page']),
    counts: {for (final e in _map(j['counts']).entries) e.key: _int(e.value)},
  );
}

/// What a new notice can be filed under and who it can be for.
class NoticeOptions {
  const NoticeOptions({this.categories = const [], this.audiences = const []});
  final List<(int, String)> categories;

  /// (value, label): "class:3" / "section:5".
  final List<(String, String)> audiences;

  factory NoticeOptions.fromJson(Map<String, dynamic> j) => NoticeOptions(
    categories: [
      for (final c in _list(j['categories']).whereType<Map<String, dynamic>>())
        (_int(c['id']), _str(c['name']) ?? ''),
    ],
    audiences: [
      for (final a in _list(j['audiences']).whereType<Map<String, dynamic>>())
        if (_str(a['value']) != null)
          (_str(a['value'])!, _str(a['label']) ?? ''),
    ],
  );
}

// ---- Parent engagement: meetings, event replies, permission slips --------------

/// A child's booked time at a parent–teacher meeting.
class PtmBooking {
  const PtmBooking({
    required this.id,
    required this.time,
    required this.ends,
    this.canCancel = false,
  });
  final int id;

  /// "10:20" – "10:30" (school time).
  final String time, ends;

  /// Still more than the cut-off (2 hours) before the time.
  final bool canCancel;

  static PtmBooking? fromJson(dynamic json) {
    final j = _map(json);
    if (j.isEmpty) return null;
    return PtmBooking(
      id: _int(j['id']),
      time: _str(j['time']) ?? '',
      ends: _str(j['ends']) ?? '',
      canCancel: _bool(j['can_cancel']),
    );
  }
}

/// One of the parent's children at a meeting, with their booking (if any).
class PtmChild {
  const PtmChild({required this.studentId, required this.name, this.booking});
  final int studentId;
  final String name;
  final PtmBooking? booking;

  factory PtmChild.fromJson(Map<String, dynamic> j) => PtmChild(
    studentId: _int(j['student_id']),
    name: _str(j['name']) ?? '',
    booking: PtmBooking.fromJson(j['booking']),
  );
}

/// Who booked a slot, as the teacher sees it ([phone] only for admins).
class PtmSlotBooking {
  const PtmSlotBooking({
    required this.id,
    required this.student,
    this.className,
    this.rollNo,
    this.guardian,
    this.phone,
  });
  final int id;
  final String student;
  final String? className, guardian, phone;
  final int? rollNo;

  static PtmSlotBooking? fromJson(dynamic json) {
    final j = _map(json);
    if (j.isEmpty) return null;
    return PtmSlotBooking(
      id: _int(j['id']),
      student: _str(j['student']) ?? '',
      className: _str(j['class']),
      rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
      guardian: _str(j['guardian']),
      phone: _str(j['phone']),
    );
  }
}

/// One time at a meeting. Parents get [free]/[past]/[mineStudentId]; staff get [booking].
class PtmSlot {
  const PtmSlot({
    required this.time,
    required this.ends,
    this.free = false,
    this.past = false,
    this.mineStudentId,
    this.booking,
  });
  final String time, ends;
  final bool free, past;

  /// One of this parent's children has this time.
  final int? mineStudentId;
  final PtmSlotBooking? booking;

  factory PtmSlot.fromJson(Map<String, dynamic> j) => PtmSlot(
    time: _str(j['time']) ?? '',
    ends: _str(j['ends']) ?? '',
    free: _bool(j['free']),
    past: _bool(j['past']),
    mineStudentId: j['mine'] == null ? null : _int(j['mine']),
    booking: PtmSlotBooking.fromJson(j['booking']),
  );
}

/// A parent–teacher meeting day (list item, or with [slots] when opened).
class PtmMeeting {
  const PtmMeeting({
    required this.id,
    required this.title,
    required this.dateBs,
    required this.startsAt,
    required this.endsAt,
    this.teacher,
    this.location,
    this.slotMinutes = 0,
    this.sections = const [],
    this.totalSlots = 0,
    this.booked = 0,
    this.freeSlots = 0,
    this.isOver = false,
    this.children = const [],
    this.slots = const [],
  });
  final int id;
  final String title;

  /// "2083-08-09" (BS); [startsAt]/[endsAt] "10:00".
  final String dateBs, startsAt, endsAt;
  final String? teacher, location;
  final int slotMinutes, totalSlots, booked, freeSlots;
  final List<String> sections;
  final bool isOver;
  final List<PtmChild> children;
  final List<PtmSlot> slots;

  factory PtmMeeting.fromJson(Map<String, dynamic> j) => PtmMeeting(
    id: _int(j['id']),
    title: _str(j['title']) ?? '',
    dateBs: _str(j['date_bs']) ?? _str(j['date']) ?? '',
    startsAt: _str(j['starts_at']) ?? '',
    endsAt: _str(j['ends_at']) ?? '',
    teacher: _str(j['teacher']),
    location: _str(j['location']),
    slotMinutes: _int(j['slot_minutes']),
    sections: [for (final s in _list(j['sections'])) ?_str(s)],
    totalSlots: _int(j['total_slots']),
    booked: _int(j['booked']),
    freeSlots: _int(j['free_slots']),
    isOver: _bool(j['is_over']),
    children: _list(
      j['children'],
    ).whereType<Map<String, dynamic>>().map(PtmChild.fromJson).toList(),
    slots: _list(
      j['slots'],
    ).whereType<Map<String, dynamic>>().map(PtmSlot.fromJson).toList(),
  );
}

class PtmList {
  const PtmList({this.meetings = const [], this.cancelHours = 2});
  final List<PtmMeeting> meetings;
  final int cancelHours;

  factory PtmList.fromJson(Map<String, dynamic> j) => PtmList(
    meetings: _list(
      j['meetings'],
    ).whereType<Map<String, dynamic>>().map(PtmMeeting.fromJson).toList(),
    cancelHours: j['cancel_hours'] == null ? 2 : _int(j['cancel_hours']),
  );
}

/// What the new-meeting form offers: sections, hosts (admins only) and slot lengths.
class PtmOptions {
  const PtmOptions({
    this.sections = const [],
    this.teachers = const [],
    this.slotMinutes = const [10],
  });
  final List<(int, String)> sections, teachers;
  final List<int> slotMinutes;

  factory PtmOptions.fromJson(Map<String, dynamic> j) {
    List<(int, String)> pairs(dynamic v) => [
      for (final m in _list(v).whereType<Map<String, dynamic>>())
        (_int(m['id']), _str(m['name']) ?? ''),
    ];
    final lengths = [for (final m in _list(j['slot_minutes'])) _int(m)];
    return PtmOptions(
      sections: pairs(j['sections']),
      teachers: pairs(j['teachers']),
      slotMinutes: lengths.isEmpty ? const [10] : lengths,
    );
  }
}

/// A parent's reply to an event: going | maybe | not_going, and how many come.
class RsvpReply {
  const RsvpReply(this.response, {this.attending});
  final String response;
  final int? attending;

  static RsvpReply? fromJson(dynamic json) {
    final j = _map(json);
    final r = _str(j['response']);
    return r == null
        ? null
        : RsvpReply(
            r,
            attending: j['attending'] == null ? null : _int(j['attending']),
          );
  }
}

class RsvpCounts {
  const RsvpCounts({
    this.going = 0,
    this.maybe = 0,
    this.notGoing = 0,
    this.attending = 0,
    this.replies = 0,
  });
  final int going, maybe, notGoing, attending, replies;

  static RsvpCounts? fromJson(dynamic json) {
    final j = _map(json);
    if (j.isEmpty) return null;
    return RsvpCounts(
      going: _int(j['going']),
      maybe: _int(j['maybe']),
      notGoing: _int(j['not_going']),
      attending: _int(j['attending']),
      replies: _int(j['replies']),
    );
  }
}

/// Who answered an event (admins).
class RsvpReplyRow {
  const RsvpReplyRow({
    required this.guardian,
    required this.response,
    this.children,
    this.attending,
    this.repliedBs,
  });
  final String guardian, response;
  final String? children, repliedBs;
  final int? attending;

  factory RsvpReplyRow.fromJson(Map<String, dynamic> j) => RsvpReplyRow(
    guardian: _str(j['guardian']) ?? '',
    response: _str(j['response']) ?? '',
    children: _str(j['children']),
    attending: j['attending'] == null ? null : _int(j['attending']),
    repliedBs: _str(j['replied_bs']),
  );
}

/// A published event with the parent's reply (parents) or the counts (admins).
class RsvpEvent {
  const RsvpEvent({
    required this.slug,
    required this.title,
    required this.dateBs,
    this.time,
    this.location,
    this.isCancelled = false,
    this.canReply = false,
    this.myReply,
    this.counts,
    this.replies = const [],
  });
  final String slug, title, dateBs;

  /// "10:00"; null for an all-day event (midnight).
  final String? time;
  final String? location;
  final bool isCancelled, canReply;
  final RsvpReply? myReply;
  final RsvpCounts? counts;
  final List<RsvpReplyRow> replies;

  factory RsvpEvent.fromJson(Map<String, dynamic> j) {
    final time = _str(j['time']);
    return RsvpEvent(
      slug: _str(j['slug']) ?? '',
      title: _str(j['title']) ?? '',
      dateBs: _str(j['date_bs']) ?? '',
      time: time == '00:00' ? null : time,
      location: _str(j['location']),
      isCancelled: _bool(j['is_cancelled']),
      canReply: _bool(j['can_reply']),
      myReply: RsvpReply.fromJson(j['my_reply']),
      counts: RsvpCounts.fromJson(j['counts']),
      replies: _list(
        j['replies'],
      ).whereType<Map<String, dynamic>>().map(RsvpReplyRow.fromJson).toList(),
    );
  }

  RsvpEvent withReply(RsvpReply reply) => RsvpEvent(
    slug: slug,
    title: title,
    dateBs: dateBs,
    time: time,
    location: location,
    isCancelled: isCancelled,
    canReply: canReply,
    myReply: reply,
    counts: counts,
    replies: replies,
  );
}

/// One child's answer to a permission slip (decision null = not answered yet).
class SlipAnswer {
  const SlipAnswer({
    required this.studentId,
    required this.name,
    this.decision,
    this.note,
    this.answeredBy,
    this.answeredBs,
    this.rollNo,
  });
  final int studentId;
  final String name;

  /// allow | decline | null
  final String? decision;
  final String? note, answeredBy, answeredBs;
  final int? rollNo;

  factory SlipAnswer.fromJson(Map<String, dynamic> j) => SlipAnswer(
    studentId: _int(j['student_id']),
    name: _str(j['name']) ?? '',
    decision: _str(j['decision']),
    note: _str(j['note']),
    answeredBy: _str(j['answered_by']),
    answeredBs: _str(j['answered_bs']),
    rollNo: j['roll_no'] == null ? null : _int(j['roll_no']),
  );
}

class SlipCounts {
  const SlipCounts({
    this.students = 0,
    this.allowed = 0,
    this.declined = 0,
    this.waiting = 0,
  });
  final int students, allowed, declined, waiting;

  static SlipCounts? fromJson(dynamic json) {
    final j = _map(json);
    if (j.isEmpty) return null;
    return SlipCounts(
      students: _int(j['students']),
      allowed: _int(j['allowed']),
      declined: _int(j['declined']),
      waiting: _int(j['waiting']),
    );
  }
}

/// One section of a slip's audience with its students' answers (admins).
class SlipSection {
  const SlipSection({
    required this.id,
    required this.name,
    required this.counts,
    this.students = const [],
  });
  final int id;
  final String name;
  final SlipCounts counts;
  final List<SlipAnswer> students;

  factory SlipSection.fromJson(Map<String, dynamic> j) => SlipSection(
    id: _int(j['id']),
    name: _str(j['name']) ?? '',
    counts: SlipCounts.fromJson(j['counts']) ?? const SlipCounts(),
    students: _list(
      j['students'],
    ).whereType<Map<String, dynamic>>().map(SlipAnswer.fromJson).toList(),
  );
}

/// A permission slip: parents get their [children]'s answers, admins [counts] and [sections].
class PermissionSlip {
  const PermissionSlip({
    required this.id,
    required this.title,
    required this.dueBs,
    this.details,
    this.audience,
    this.requiresResponse = true,
    this.isOpen = true,
    this.children = const [],
    this.counts,
    this.sections = const [],
  });
  final int id;
  final String title, dueBs;
  final String? details;

  /// "Grade 5 – A", or null for everyone.
  final String? audience;
  final bool requiresResponse, isOpen;
  final List<SlipAnswer> children;
  final SlipCounts? counts;
  final List<SlipSection> sections;

  /// Children whose answer is still needed (open slips that ask for one).
  int get waiting => requiresResponse && isOpen
      ? children.where((c) => c.decision == null).length
      : 0;

  factory PermissionSlip.fromJson(Map<String, dynamic> j) => PermissionSlip(
    id: _int(j['id']),
    title: _str(j['title']) ?? '',
    dueBs: _str(j['due_bs']) ?? _str(j['due_on']) ?? '',
    details: _str(j['details']),
    audience: _str(j['audience']),
    requiresResponse: j['requires_response'] == null
        ? true
        : _bool(j['requires_response']),
    isOpen: j['is_open'] == null ? true : _bool(j['is_open']),
    children: _list(
      j['children'],
    ).whereType<Map<String, dynamic>>().map(SlipAnswer.fromJson).toList(),
    counts: SlipCounts.fromJson(j['counts']),
    sections: _list(
      j['sections'],
    ).whereType<Map<String, dynamic>>().map(SlipSection.fromJson).toList(),
  );
}

// ---- SMS (school admins, class teachers) -------------------------------------

/// How many SMS parts a message takes, the way Nepali gateways bill it (the server's
/// SmsSegments): plain English text (GSM-7) fits 160 characters in one SMS and 153 per
/// part after that. Any other character, such as Nepali (Devanagari) text, makes the whole
/// message Unicode: 70 characters in one SMS, 67 per part. GSM-7 extension characters
/// (^ { } \ [ ~ ] | €) and emoji take two places.
class SmsParts {
  const SmsParts({
    this.gsm7Single = 160,
    this.gsm7Part = 153,
    this.unicodeSingle = 70,
    this.unicodePart = 67,
    this.gsm7Basic = defaultGsm7Basic,
    this.gsm7Extended = defaultGsm7Extended,
  });

  /// GSM 03.38 basic characters (the server sends the same tables in the options).
  static const defaultGsm7Basic =
      '@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡'
      'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
  static const defaultGsm7Extended = '^{}\\[~]|€\f';

  final int gsm7Single, gsm7Part, unicodeSingle, unicodePart;
  final String gsm7Basic, gsm7Extended;

  factory SmsParts.fromJson(Map<String, dynamic> j) {
    int number(String key, int fallback) =>
        j[key] == null ? fallback : _int(j[key]);
    String table(String key, String fallback) =>
        j[key] is String && (j[key] as String).isNotEmpty
        ? j[key] as String
        : fallback;
    return SmsParts(
      gsm7Single: number('gsm7_single', 160),
      gsm7Part: number('gsm7_part', 153),
      unicodeSingle: number('unicode_single', 70),
      unicodePart: number('unicode_part', 67),
      gsm7Basic: table('gsm7_basic', defaultGsm7Basic),
      gsm7Extended: table('gsm7_extended', defaultGsm7Extended),
    );
  }

  /// Whether [text] goes as Unicode, the length the gateway counts and its SMS parts
  /// (0 for an empty message). [perPart] is what fits in each part.
  ({bool unicode, int length, int parts, int perPart}) analyse(String text) {
    var septets = 0;
    for (final rune in text.runes) {
      final c = String.fromCharCode(rune);
      if (gsm7Basic.contains(c)) {
        septets++;
      } else if (gsm7Extended.contains(c)) {
        septets += 2;
      } else {
        // UTF-16 code units, as the gateway counts them (an emoji is two).
        return _result(true, text.length, unicodeSingle, unicodePart);
      }
    }
    return _result(false, septets, gsm7Single, gsm7Part);
  }

  static ({bool unicode, int length, int parts, int perPart}) _result(
    bool unicode,
    int length,
    int single,
    int part,
  ) {
    final parts = length == 0
        ? 0
        : (length <= single ? 1 : (length + part - 1) ~/ part);
    return (
      unicode: unicode,
      length: length,
      parts: parts,
      perPart: parts > 1 ? part : single,
    );
  }
}

/// A group the sender may text: `all_guardians`, `class`, `sections` or `all_staff`, with
/// how many numbers it reaches (null when that depends on the class or sections chosen).
class SmsTarget {
  const SmsTarget(this.value, this.recipients);
  final String value;
  final int? recipients;
}

class SmsSection {
  const SmsSection({
    required this.id,
    required this.name,
    required this.label,
    this.recipients = 0,
  });
  final int id;

  /// "A", and "Grade 5 – A" with the class.
  final String name, label;
  final int recipients;
}

class SmsClass {
  const SmsClass({
    required this.id,
    required this.name,
    this.recipients,
    this.sections = const [],
  });
  final int id;
  final String name;

  /// Numbers the whole class reaches (null for class teachers, who pick sections).
  final int? recipients;
  final List<SmsSection> sections;
}

/// What `GET /portal/sms/options` offers this sender.
class SmsOptions {
  const SmsOptions({
    this.fullAccess = false,
    this.targets = const [],
    this.classes = const [],
    this.purposes = const ['announcement'],
    this.maxLength = 500,
    this.gatewayReady = false,
    this.testMode = false,
    this.left = 0,
    this.limit = 0,
    this.balance,
    this.parts = const SmsParts(),
  });

  /// School admins (every group); class teachers have their own sections only.
  final bool fullAccess;
  final List<SmsTarget> targets;
  final List<SmsClass> classes;
  final List<String> purposes;
  final int maxLength;

  /// A real gateway is set up; [testMode]: messages are logged, not sent (not in production).
  final bool gatewayReady, testMode;

  /// SMS this person may still send today, out of [limit].
  final int left, limit;

  /// The gateway's credit balance, when it reports one.
  final int? balance;
  final SmsParts parts;

  List<SmsSection> get sections => [for (final c in classes) ...c.sections];

  factory SmsOptions.fromJson(Map<String, dynamic> j) {
    final allowance = _map(j['allowance']);
    final purposes = _list(j['purposes']).map((e) => '$e').toList();
    return SmsOptions(
      fullAccess: _bool(j['full_access']),
      targets: _list(j['targets'])
          .whereType<Map<String, dynamic>>()
          .map(
            (t) => SmsTarget(
              _str(t['value']) ?? '',
              t['recipients'] == null ? null : _int(t['recipients']),
            ),
          )
          .where((t) => t.value.isNotEmpty)
          .toList(),
      classes: _list(j['classes'])
          .whereType<Map<String, dynamic>>()
          .map(
            (c) => SmsClass(
              id: _int(c['id']),
              name: _str(c['name']) ?? '',
              recipients: c['recipients'] == null
                  ? null
                  : _int(c['recipients']),
              sections: _list(c['sections'])
                  .whereType<Map<String, dynamic>>()
                  .map(
                    (s) => SmsSection(
                      id: _int(s['id']),
                      name: _str(s['name']) ?? '',
                      label: _str(s['label']) ?? _str(s['name']) ?? '',
                      recipients: _int(s['recipients']),
                    ),
                  )
                  .toList(),
            ),
          )
          .toList(),
      purposes: purposes.isEmpty ? const ['announcement'] : purposes,
      maxLength: j['max_length'] == null ? 500 : _int(j['max_length']),
      gatewayReady: _bool(j['gateway_ready']),
      testMode: _bool(j['test_mode']),
      left: _int(allowance['left']),
      limit: _int(allowance['limit']),
      balance: j['balance'] == null ? null : _int(j['balance']),
      parts: SmsParts.fromJson(_map(j['parts'])),
    );
  }
}

/// The review step: who would get the message and what it costs (nothing is sent yet).
class SmsEstimate {
  const SmsEstimate({
    required this.recipients,
    this.duplicates = 0,
    this.invalid = 0,
    this.unicode = false,
    this.length = 0,
    required this.segments,
    required this.credits,
    this.left = 0,
    this.canSend = false,
  });

  /// Distinct valid mobile numbers; repeated and invalid numbers are dropped.
  final int recipients, duplicates, invalid;
  final bool unicode;
  final int length, segments, credits, left;

  /// A gateway is set up and today's allowance covers it.
  final bool canSend;

  factory SmsEstimate.fromJson(Map<String, dynamic> j) => SmsEstimate(
    recipients: _int(j['recipients']),
    duplicates: _int(j['duplicates']),
    invalid: _int(j['invalid']),
    unicode: _str(j['encoding']) == 'unicode',
    length: _int(j['length']),
    segments: _int(j['segments']),
    credits: _int(j['credits']),
    left: _int(_map(j['allowance'])['left']),
    canSend: _bool(j['can_send']),
  );
}

/// One SMS broadcast in the history, with its delivery so far.
class SmsBatch {
  const SmsBatch({
    required this.batchId,
    required this.message,
    this.purpose = 'announcement',
    this.sentBy,
    this.createdBs = '',
    this.recipients = 0,
    this.sent = 0,
    this.pending = 0,
    this.failed = 0,
    this.invalid = 0,
    this.credits = 0,
  });
  final String batchId, message, purpose, createdBs;

  /// Who sent it (school admins see everyone's broadcasts).
  final String? sentBy;
  final int recipients, sent, pending, failed, invalid, credits;

  factory SmsBatch.fromJson(Map<String, dynamic> j) => SmsBatch(
    batchId: _str(j['batch_id']) ?? '',
    message: _str(j['message']) ?? '',
    purpose: _str(j['purpose']) ?? 'announcement',
    sentBy: _str(j['sent_by']),
    createdBs: _str(j['created_bs']) ?? '',
    recipients: _int(j['recipients']),
    sent: _int(j['sent']),
    pending: _int(j['pending']),
    failed: _int(j['failed']),
    invalid: _int(j['invalid']),
    credits: _int(j['credits']),
  );
}
