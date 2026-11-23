import '../api/models.dart';

/// Where a notification tap should land.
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
  });

  final DeepTarget target;

  /// Account to switch to first (null: stay on the current one).
  final PortalAccount? switchTo;
  final String? slug, url;

  /// Conversation id or student id, depending on [target].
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
  }
  return const DeepLinkPlan(DeepTarget.none);
}
