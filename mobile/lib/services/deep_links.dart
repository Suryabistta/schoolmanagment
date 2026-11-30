import '../api/models.dart';
import 'home_screen_widget.dart';

/// Where a notification (or home-screen widget) tap should land.
enum DeepTarget {
  /// A link the school attached (form, page, video): opened as-is.
  url,
  notice,
  news,
  event,

  /// The notifications inbox (announcements, class notices).
  inbox,

  /// A parent–teacher conversation.
  conversation,

  /// A child's attendance (absence alert).
  attendance,

  /// A child's fees (due / overdue reminder).
  fees,

  /// Staff: a new admission inquiry or contact message ([DeepLinkPlan.inquiryType]).
  inquiries,

  /// School admins: a fee receipt (bank deposit) waiting for approval.
  deposits,

  /// Staff: a leave request to decide.
  leaveReview,

  // Home-screen widget rows (see planWidgetLink).

  /// A child's exam routine.
  exams,

  /// The teacher's own timetable.
  timetable,

  /// Today's roll calls of the teacher's classes.
  registers,

  /// Staff: their parent conversations.
  messages,

  /// Admin: the whole school's attendance today.
  schoolAttendance,

  /// Admin: what is waiting for a decision or a reply.
  adminInbox,

  /// Admin: today's fee collection.
  collection,

  /// Nothing to open (unknown type, or not for any account on this phone).
  none,
}

class DeepLinkPlan {
  const DeepLinkPlan(
    this.target, {
    this.switchTo,
    this.slug,
    this.url,
    this.id,
    this.inquiryType,
  });

  final DeepTarget target;

  /// [DeepTarget.inquiries]: 'admission' or 'contact'.
  final String? inquiryType;

  /// Account to switch to first (null: stay on the current one).
  final PortalAccount? switchTo;
  final String? slug, url;

  /// Conversation id, student id or the alert's item id, depending on [target].
  final int? id;

  @override
  String toString() =>
      'DeepLinkPlan($target, switchTo: ${switchTo?.role}/${switchTo?.schoolName}, slug: $slug, id: $id)';
}

String _trim(String s) => s.replaceAll(RegExp(r'/+$'), '');

/// Decides what a notification tap opens, and as which saved account.
///
/// [topicsOf] gives each saved account's private push topics (children, staff, parent),
/// which is how an alert for a child is matched to the parent account that owns it —
/// e.g. a teacher who is also a parent gets switched to the parent view for an absence alert.
DeepLinkPlan planDeepLink(
  Map<String, String> data, {
  required List<PortalAccount> accounts,
  required PortalAccount? current,
  required String? currentApiUrl,
  required List<String> Function(PortalAccount) topicsOf,
}) {
  final type = data['type'];
  final url = data['url'];
  if (url != null && url.isNotEmpty) {
    return DeepLinkPlan(DeepTarget.url, url: url);
  }

  PortalAccount? owning(
    bool Function(String topic) match, {
    bool Function(PortalAccount)? prefer,
  }) {
    final hits = accounts.where((a) => topicsOf(a).any(match)).toList();
    if (hits.isEmpty) return null;
    if (current != null && hits.any((a) => identical(a, current))) {
      return current;
    }
    return hits.firstWhere(prefer ?? (_) => true, orElse: () => hits.first);
  }

  PortalAccount? keepOrSwitch(PortalAccount? a) =>
      a == null || identical(a, current) ? null : a;

  final studentId = int.tryParse(data['student'] ?? '');
  bool family(PortalAccount a) => a.role == 'guardian' || a.role == 'student';
  bool forStudent(String t) => t.contains('-student-$studentId-');

  switch (type) {
    case 'attendance':
    case 'fees':
      if (studentId == null) return const DeepLinkPlan(DeepTarget.none);
      final a = owning(forStudent, prefer: family);
      if (a == null) return const DeepLinkPlan(DeepTarget.none);
      return DeepLinkPlan(
        type == 'fees' ? DeepTarget.fees : DeepTarget.attendance,
        switchTo: keepOrSwitch(a),
        id: studentId,
      );

    case 'message':
      final id = int.tryParse(data['conversation'] ?? '');
      if (id == null) return const DeepLinkPlan(DeepTarget.none);
      // To a parent (has the child) or to a teacher (their own user topic).
      final a = studentId != null
          ? owning(forStudent, prefer: family)
          : owning((t) => t.contains('-user-'), prefer: (a) => !family(a));
      if (a == null && current == null) {
        return const DeepLinkPlan(DeepTarget.none);
      }
      return DeepLinkPlan(
        DeepTarget.conversation,
        switchTo: keepOrSwitch(a),
        id: id,
      );

    case 'notice':
    case 'news':
    case 'event':
      final slug = data['slug'];
      if (slug == null || slug.isEmpty) {
        return const DeepLinkPlan(DeepTarget.inbox);
      }
      // `api_url` is the item's own API address; it must belong to a school on this phone.
      final api = data['api_url'];
      PortalAccount? switchTo;
      if (api != null && api.isNotEmpty) {
        bool under(String? base) =>
            base != null && _trim(api).startsWith('${_trim(base)}/');
        if (!under(currentApiUrl)) {
          final a = accounts.where((x) => under(x.apiUrl)).firstOrNull;
          if (a == null) return const DeepLinkPlan(DeepTarget.none);
          switchTo = a;
        }
      }
      return DeepLinkPlan(
        switch (type) {
          'news' => DeepTarget.news,
          'event' => DeepTarget.event,
          _ => DeepTarget.notice,
        },
        switchTo: switchTo,
        slug: slug,
      );

    case 'announcement':
    case 'announcements':
      return const DeepLinkPlan(DeepTarget.inbox);

    // Staff alerts on their own user topic. A family's leave decision carries `student`
    // instead and opens nothing here.
    case 'inquiry':
    case 'deposit':
    case 'leave':
      if (type == 'leave' && data['student'] != null) break;
      final inquiryType = data['inquiry_type'];
      if (type == 'inquiry' &&
          inquiryType != 'admission' &&
          inquiryType != 'contact') {
        break;
      }
      // The staff account at that school (`school` names it), else any staff account
      // on this phone, else the staff account in view.
      final school = data['school'];
      final a =
          owning(
            (t) => school != null && school.isNotEmpty
                ? t.startsWith('school-$school-user-')
                : t.contains('-user-'),
            prefer: (a) => !family(a),
          ) ??
          (current != null && !family(current) ? current : null);
      if (a == null) break;
      return DeepLinkPlan(
        switch (type) {
          'inquiry' => DeepTarget.inquiries,
          'deposit' => DeepTarget.deposits,
          _ => DeepTarget.leaveReview,
        },
        switchTo: keepOrSwitch(a),
        id: int.tryParse(data['id'] ?? ''),
        inquiryType: type == 'inquiry' ? inquiryType : null,
      );
  }
  return const DeepLinkPlan(DeepTarget.none);
}

/// A staff alert (new inquiry or contact message, receipt to approve, leave to decide):
/// the in-app banner offers to open it, like a new message.
bool isStaffAlert(Map<String, String> data) => switch (data['type']) {
  'inquiry' || 'deposit' => true,
  'leave' => data['student'] == null,
  _ => false,
};

/// Decides what a home-screen widget row opens ([widgetLink]), as [owner]: the account whose
/// day that widget shows ([keyOf] gives a saved account's key). Nothing opens once that
/// account has left this phone, or for a row that does not suit its role.
DeepLinkPlan planWidgetLink(
  Uri link, {
  required List<PortalAccount> accounts,
  required PortalAccount? current,
  required String? owner,
  required String Function(PortalAccount) keyOf,
}) {
  final kind = widgetLinkKind(link);
  if (kind == null || owner == null) return const DeepLinkPlan(DeepTarget.none);
  final a = accounts.where((x) => keyOf(x) == owner).firstOrNull;
  if (a == null) return const DeepLinkPlan(DeepTarget.none);
  final family = a.role == 'guardian' || a.role == 'student';
  if (family != (kind == HomeWidgetKind.family)) {
    return const DeepLinkPlan(DeepTarget.none);
  }
  final target = switch (link.pathSegments[1]) {
    'attendance' when family => DeepTarget.attendance,
    'fees' when family => DeepTarget.fees,
    'exams' when family => DeepTarget.exams,
    'timetable' when a.role == 'teacher' => DeepTarget.timetable,
    'registers' when a.role == 'teacher' => DeepTarget.registers,
    'messages' when !family => DeepTarget.messages,
    'school-attendance' when a.role == 'admin' => DeepTarget.schoolAttendance,
    'inbox' when a.role == 'admin' => DeepTarget.adminInbox,
    'collection' when a.role == 'admin' => DeepTarget.collection,
    _ => DeepTarget.none,
  };
  if (target == DeepTarget.none) return const DeepLinkPlan(DeepTarget.none);
  return DeepLinkPlan(
    target,
    switchTo: current != null && keyOf(current) == owner ? null : a,
    id: int.tryParse(link.queryParameters['student'] ?? ''),
  );
}
