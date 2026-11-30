import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/feature_screens.dart';
import 'package:school_app/services/deep_links.dart';
import 'package:school_app/services/home_screen_widget.dart';

import 'support/harness.dart';

const _family = HomeWidgetKind.family;
const _staff = HomeWidgetKind.staff;

Future<AppState> _signIn(
  WidgetTester tester,
  String login,
  String secret, {
  FakeHomeScreenWidget? widget,
  FakeDeviceAuth? auth,
}) async {
  final app = await schoolState(
    FakeApi(),
    homeWidget: widget,
    auth: auth,
    prefs: {'app_lock_offered': true},
  );
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return app;
}

/// Everything a widget draws, as one string.
String _text(Map<String, Object?>? drawn) => '$drawn';

void main() {
  testWidgets(
    'the family widget shows the child\'s day, hides it under the app lock, and clears on sign-out',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      final app = await _signIn(
        tester,
        '9801234567',
        '246810',
        widget: widget,
        auth: FakeDeviceAuth(supported: true),
      );

      final d = widget.last!;
      expect(d.title, 'Aarav Sharma');
      expect(d.subtitle, 'Everest Academy');
      expect(d.initials, 'AS');
      expect(d.updated, startsWith('Updated '));
      final attendance = d.rowFor('attendance')!;
      expect(attendance.line.value, 'Absent today');
      expect(attendance.line.tone, WidgetTone.bad);
      expect(attendance.link, 'schoolapp://widget/family/attendance?student=1');
      // Tomorrow, until the app refreshes it, today's mark is not shown as tomorrow's.
      expect(attendance.stale!.value, 'Open the app for today');
      expect(d.rowFor('fees')!.line.value, 'Rs. 2,500.00 overdue');
      expect(d.rowFor('fees')!.line.tone, WidgetTone.bad);
      final exam = d.rowFor('exams')!;
      expect(exam.line.value, 'Mathematics exam in 5 days');
      expect(exam.stale!.value, startsWith('Mathematics on 12 '));
      expect(widget.staff, isNull); // a parent fills only the family widget
      expect(widget.hidden, isFalse);
      expect(_text(widget.drawn()), contains('Absent today'));

      // Home screens are visible without unlocking: with the app lock on, only the school.
      await app.setAppLock(true, reason: 'x');
      expect(widget.hidden, isTrue);
      final hidden = widget.drawn()!;
      expect(_text(hidden), isNot(contains('Aarav')));
      expect(_text(hidden), isNot(contains('Absent')));
      expect(hidden['rows'], isNull);
      expect(hidden['title'], 'Everest Academy');
      expect(hidden['initials'], 'EA');
      expect(hidden['prompt'], 'Open the app to see today');
      await app.setAppLock(false, reason: 'x');
      expect(widget.hidden, isFalse);
      expect(_text(widget.drawn()), contains('Aarav'));

      await app.signOut();
      expect(widget.last, isNull);
      expect(widget.drawn(), isNull);
      expect(widget.owners, isEmpty);
    },
  );

  testWidgets(
    'the staff widget shows a teacher\'s next class, roll calls and messages; hidden under the lock; cleared on sign-out',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      final app = await _signIn(
        tester,
        'teacher@everest.np',
        'secret',
        widget: widget,
        auth: FakeDeviceAuth(supported: true),
      );

      expect(widget.last, isNull); // not the parents' widget
      final d = widget.staff!;
      expect(d.title, 'Everest Academy');
      expect(d.hiddenTitle, 'Everest Academy');

      // The next class moves on through the day by itself (10:00–10:45 Mathematics).
      final next = d.rowFor('timetable')!;
      expect(next.steps.map((s) => s.until), [600, 645]);
      expect(
        next.at(9 * 60).value,
        '10:00 AM · Grade 10 – Section A · Mathematics',
      );
      expect(next.at(9 * 60).label, 'Next class');
      expect(next.at(10 * 60 + 5).label, 'Now · until 10:45 AM');
      expect(
        next.at(10 * 60 + 5).value,
        'Now · Grade 10 – Section A · Mathematics',
      );
      expect(next.at(11 * 60).value, 'No more classes today');

      final registers = d.rowFor('registers')!;
      expect(registers.line.value, '1 class to mark');
      expect(registers.line.tone, WidgetTone.warning);
      expect(d.rowFor('messages')!.line.value, 'No new messages');

      await app.setAppLock(true, reason: 'x');
      final hidden = widget.drawn(_staff)!;
      expect(hidden['rows'], isNull);
      expect(_text(hidden), isNot(contains('Mathematics')));
      expect(_text(hidden), isNot(contains('class to mark')));
      expect(hidden['title'], 'Everest Academy');
      await app.setAppLock(false, reason: 'x');

      await app.signOut();
      expect(widget.staff, isNull);
      expect(widget.drawn(_staff), isNull);
    },
  );

  testWidgets(
    'the staff widget shows an admin\'s attendance, inbox and today\'s collection',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      await _signIn(tester, 'admin@everest.np', 'secret', widget: widget);

      final d = widget.staff!;
      expect(d.rowFor('school-attendance')!.line.value, '97.9% present');
      expect(d.rowFor('school-attendance')!.line.tone, WidgetTone.good);
      expect(d.rowFor('inbox')!.line.value, '9 waiting');
      expect(d.rowFor('inbox')!.line.tone, WidgetTone.warning);
      expect(d.rowFor('collection')!.line.value, 'रु 12,200');
      expect(widget.last, isNull);
    },
  );

  testWidgets(
    'a teacher who is also a parent keeps both widgets; signing one out clears only theirs',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      final app = await _signIn(
        tester,
        'teacher@everest.np',
        'secret',
        widget: widget,
      );
      await app.addAccount('9801234567', '246810');
      await tester.pumpAndSettle();
      expect(widget.staff, isNotNull);
      expect(widget.last, isNotNull);
      final teacher = app.accounts.firstWhere((a) => a.role == 'teacher');
      expect(widget.owners[_staff], AppState.accountKey(teacher));

      await app.removeAccount(teacher);
      expect(widget.staff, isNull);
      expect(widget.last, isNotNull);
      // Still showing the child: clearing one widget does not hide the other.
      expect(widget.hidden, isFalse);
      expect(_text(widget.drawn()), contains('Absent today'));
    },
  );

  group('widget row links', () {
    PortalAccount account(String role, String name) => PortalAccount(
      token: 't-$name',
      role: role,
      name: name,
      subtitle: '',
      schoolCode: 'everest',
      schoolName: 'Everest Academy',
      apiUrl: 'https://everest.np/api/v1',
    );
    final parent = account('guardian', 'Sita');
    final teacher = account('teacher', 'Hari');
    final accounts = [parent, teacher];
    String key(PortalAccount a) => a.name;

    DeepLinkPlan plan(String link, {String? owner, PortalAccount? current}) =>
        planWidgetLink(
          Uri.parse(link),
          accounts: accounts,
          current: current,
          owner: owner,
          keyOf: key,
        );

    test('carry the widget, the target and the child, nothing else', () {
      expect(
        widgetLink(_family, 'fees', student: 3),
        'schoolapp://widget/family/fees?student=3',
      );
      expect(widgetLink(_staff, 'inbox'), 'schoolapp://widget/staff/inbox');
      expect(
        widgetLinkKind(Uri.parse('schoolapp://widget/staff/inbox')),
        _staff,
      );
      expect(
        widgetLinkKind(Uri.parse('https://everest.np/staff/inbox')),
        isNull,
      );
      expect(widgetLinkKind(Uri.parse('schoolapp://widget/family')), isNull);
    });

    test('open as the account the widget shows, switching to it if needed', () {
      final p = plan(
        widgetLink(_family, 'attendance', student: 3),
        owner: 'Sita',
        current: teacher,
      );
      expect(p.target, DeepTarget.attendance);
      expect(p.switchTo, same(parent));
      expect(p.id, 3);

      final staying = plan(
        widgetLink(_family, 'exams', student: 3),
        owner: 'Sita',
        current: parent,
      );
      expect(staying.target, DeepTarget.exams);
      expect(staying.switchTo, isNull);

      expect(
        plan(widgetLink(_staff, 'registers'), owner: 'Hari').target,
        DeepTarget.registers,
      );
    });

    test(
      'open nothing for a role that does not fit, or an account no longer here',
      () {
        // A parent's widget never opens staff screens, and the other way round.
        expect(
          plan(widgetLink(_staff, 'registers'), owner: 'Sita').target,
          DeepTarget.none,
        );
        expect(
          plan(widgetLink(_family, 'fees', student: 3), owner: 'Hari').target,
          DeepTarget.none,
        );
        // An admin target on a teacher's widget.
        expect(
          plan(widgetLink(_staff, 'inbox'), owner: 'Hari').target,
          DeepTarget.none,
        );
        expect(
          plan(widgetLink(_family, 'fees', student: 3), owner: 'Ram').target,
          DeepTarget.none,
        );
        expect(
          plan(widgetLink(_family, 'fees', student: 3)).target,
          DeepTarget.none,
        );
      },
    );
  });

  testWidgets('tapping the fees row opens the child\'s fees', (tester) async {
    final widget = FakeHomeScreenWidget();
    final app = await _signIn(tester, '9801234567', '246810', widget: widget);
    await openFromWidget(app, Uri.parse(widget.last!.rowFor('fees')!.link!));
    await tester.pumpAndSettle();
    expect(find.byType(FeesScreen), findsOneWidget);
    expect(navigatorKey.currentState!.canPop(), isTrue);
  });

  testWidgets(
    'tapping the family widget in the teacher view opens the child\'s attendance as the parent',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      final app = await _signIn(
        tester,
        'teacher@everest.np',
        'secret',
        widget: widget,
      );
      await app.addAccount('9801234567', '246810');
      await tester.pumpAndSettle();
      final link = widget.last!.rowFor('attendance')!.link!;
      await app.useAccount(app.accounts.firstWhere((a) => a.role == 'teacher'));
      await tester.pumpAndSettle();

      await openFromWidget(app, Uri.parse(link));
      await tester.pumpAndSettle();
      expect(app.account?.role, 'guardian');
      expect(find.byType(AttendanceScreen), findsOneWidget);
    },
  );
}
