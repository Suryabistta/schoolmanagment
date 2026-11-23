import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/services/deep_links.dart';

PortalAccount acct(String role, String api, {String school = 'Everest'}) =>
    PortalAccount(
      token: 't-$role-$api',
      role: role,
      name: 'Gita Karki',
      subtitle: '',
      schoolCode: school,
      schoolName: school,
      apiUrl: api,
    );

void main() {
  const everest = 'https://everest.test/api/v1';
  const himalaya = 'https://himalaya.test/api/v1';
  final teacher = acct('teacher', everest);
  final parent = acct('guardian', everest);
  final otherSchoolParent = acct('guardian', himalaya, school: 'Himalaya');
  final topics = {
    teacher: ['school-1-user-7-aaa'],
    parent: [
      'school-1-guardian-3-bbb',
      'school-1-student-41-ccc',
      'school-1-section-5-ddd',
    ],
    otherSchoolParent: ['school-2-student-99-eee'],
  };
  DeepLinkPlan plan(
    Map<String, String> data, {
    PortalAccount? current,
    String? api,
  }) => planDeepLink(
    data,
    accounts: [teacher, parent, otherSchoolParent],
    current: current,
    currentApiUrl: api ?? current?.apiUrl,
    topicsOf: (a) => topics[a] ?? const [],
  );

  test(
    'a notice opens when its API address belongs to the current school (was always dropped)',
    () {
      final p = plan({
        'type': 'notice',
        'slug': 'sports-day',
        'api_url': '$everest/notices/sports-day',
      }, current: parent);
      expect(p.target, DeepTarget.notice);
      expect(p.slug, 'sports-day');
      expect(p.switchTo, isNull);
    },
  );

  test(
    'a notice from another school on this phone switches to that school first',
    () {
      final p = plan({
        'type': 'news',
        'slug': 'results',
        'api_url': '$himalaya/news/results',
      }, current: parent);
      expect(p.target, DeepTarget.news);
      expect(p.switchTo, same(otherSchoolParent));
    },
  );

  test('a notice from a school not on this phone opens nothing', () {
    final p = plan({
      'type': 'event',
      'slug': 'x',
      'api_url': 'https://stranger.test/api/v1/events/x',
    }, current: parent);
    expect(p.target, DeepTarget.none);
  });

  test(
    'an absence alert in the teacher view switches to the parent account and opens attendance',
    () {
      final p = plan({
        'type': 'attendance',
        'student': '41',
        'date': '2026-11-23',
      }, current: teacher);
      expect(p.target, DeepTarget.attendance);
      expect(p.switchTo, same(parent));
      expect(p.id, 41);
    },
  );

  test('a fee reminder for a child at the other school switches school', () {
    final p = plan({'type': 'fees', 'student': '99'}, current: parent);
    expect(p.target, DeepTarget.fees);
    expect(p.switchTo, same(otherSchoolParent));
  });

  test(
    'an alert for a child already in view stays put; an unknown child opens nothing',
    () {
      expect(
        plan({'type': 'attendance', 'student': '41'}, current: parent).switchTo,
        isNull,
      );
      expect(
        plan({'type': 'attendance', 'student': '5'}, current: parent).target,
        DeepTarget.none,
      );
    },
  );

  test(
    'messages go to the teacher or the parent account they were sent to',
    () {
      final toTeacher = plan({
        'type': 'message',
        'conversation': '12',
      }, current: parent);
      expect(toTeacher.target, DeepTarget.conversation);
      expect(toTeacher.switchTo, same(teacher));

      final toParent = plan({
        'type': 'message',
        'conversation': '12',
        'student': '41',
      }, current: teacher);
      expect(toParent.switchTo, same(parent));
      expect(toParent.id, 12);
    },
  );

  test('links open as-is; announcements open the inbox', () {
    expect(
      plan({
        'type': 'announcement',
        'url': 'https://forms.test/a',
      }, current: parent).target,
      DeepTarget.url,
    );
    expect(
      plan({'type': 'announcement'}, current: parent).target,
      DeepTarget.inbox,
    );
    expect(plan({'type': 'mystery'}, current: parent).target, DeepTarget.none);
  });
}
