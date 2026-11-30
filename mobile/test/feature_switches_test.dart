import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/detail_screens.dart';
import 'package:school_app/screens/portal/leave_screen.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// The school's own switches inside a module (Settings → App & features on the web):
/// `leave`, `homework_submissions`, `staff_checkin` and `event_replies`. A school that
/// switches one off gets no entry for it; what is already there stays readable.

/// Signs [login] in on a tall phone screen (every row built), at a school that has
/// switched off the features in [off].
Future<FakeApi> _signIn(
  WidgetTester tester,
  String login,
  String secret, {
  Set<String> off = const {},
  FakeApi? api,
}) async {
  tester.view.physicalSize = const Size(1080, 8000);
  tester.view.devicePixelRatio = 2.0;
  addTearDown(tester.view.reset);
  api ??= FakeApi();
  api.featuresOff.addAll(off);
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await app.signIn(login, secret);
  await tester.pumpAndSettle();
  return api;
}

/// Labels of the home screen's shortcuts, also those behind "More".
Future<List<String>> _shortcuts(WidgetTester tester) async {
  await scrollToShortcuts(tester);
  return [
    for (final a
        in tester.widget<QuickActions>(find.byType(QuickActions).first).actions)
      a.label,
  ];
}

Future<void> _tab(WidgetTester tester, String label) async {
  await tester.tap(find.widgetWithText(AppTabButton, label));
  await tester.pumpAndSettle();
}

bool _called(FakeApi api, String path) =>
    api.requests.any((r) => r.url.path.endsWith(path));

void main() {
  group('leave requests from the app', () {
    testWidgets('switched off: parents and staff get no Leave entry', (
      tester,
    ) async {
      await _signIn(tester, '9801234567', '246810', off: {'leave'});
      expect(await _shortcuts(tester), isNot(contains('Leave')));

      for (final login in ['teacher@everest.np', 'acc@everest.np']) {
        await _signIn(tester, login, 'secret', off: {'leave'});
        expect(
          await _shortcuts(tester),
          isNot(contains('Leave')),
          reason: login,
        );
      }

      await _signIn(tester, 'admin@everest.np', 'secret', off: {'leave'});
      expect(await _shortcuts(tester), isNot(contains('Leave')));
      await _tab(tester, 'Menu');
      expect(find.byKey(const Key('menu-leave')), findsNothing);
      expect(find.byKey(const Key('menu-roll-call')), findsOneWidget);
    });

    testWidgets(
      'switched off: requests already waiting are still decided, with nothing new asked',
      (tester) async {
        final api = FakeApi()..featuresOff.add('leave');
        final app = await schoolState(api);
        await app.signIn('teacher@everest.np', 'secret');
        tallView(tester);
        await tester.pumpWidget(
          harness(const LeaveScreen(isStaff: true), app: app),
        );
        await tester.pumpAndSettle();

        expect(find.byKey(const Key('approve-3')), findsOneWidget);
        expect(
          find.text('Family wedding'),
          findsOneWidget,
        ); // their own, pending
        expect(find.byKey(const Key('withdraw-1')), findsNothing);
        expect(find.byKey(const Key('request-leave')), findsNothing);
      },
    );

    testWidgets('switched on: staff can ask for and withdraw leave', (
      tester,
    ) async {
      final api = FakeApi();
      final app = await schoolState(api);
      await app.signIn('teacher@everest.np', 'secret');
      tallView(tester);
      await tester.pumpWidget(
        harness(const LeaveScreen(isStaff: true), app: app),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('withdraw-1')), findsOneWidget);
      expect(find.byKey(const Key('request-leave')), findsOneWidget);
    });
  });

  group('homework photo submissions', () {
    testWidgets(
      'switched off: families get no Submit buttons, the status and comment stay',
      (tester) async {
        final api = await _signIn(
          tester,
          '9801234567',
          '246810',
          off: {'homework_submissions'},
        );
        expect(find.text('Optics numericals'), findsOneWidget); // home card
        expect(find.byKey(const Key('hws-open-101')), findsNothing);

        await _tab(tester, 'Homework');
        expect(find.text('Seen ✓'), findsOneWidget);
        expect(find.text('Teacher\'s comment: Good handwriting.'), findsOne);
        expect(find.byKey(const Key('hws-open-1')), findsNothing);
        expect(_called(api, '/submission'), isFalse);
      },
    );

    testWidgets(
      'switched off: teachers still open homework that already has photos',
      (tester) async {
        await _signIn(
          tester,
          'teacher@everest.np',
          'secret',
          off: {'homework_submissions'},
        );
        await _tab(tester, 'Homework');
        expect(find.text('Optics numericals'), findsOneWidget);
        expect(find.byKey(const Key('hws-open-101')), findsNothing);

        await _signIn(
          tester,
          'teacher@everest.np',
          'secret',
          off: {'homework_submissions'},
          api: FakeApi()..recentHomeworkSubmissions = 2,
        );
        await _tab(tester, 'Homework');
        expect(find.byKey(const Key('hws-open-101')), findsOneWidget);
      },
    );
  });

  group('staff check-in from the phone', () {
    testWidgets(
      'switched off: no check-in card, and the office still sees the day',
      (tester) async {
        for (final login in [
          'teacher@everest.np',
          'acc@everest.np',
          'admin@everest.np',
        ]) {
          final api = await _signIn(
            tester,
            login,
            'secret',
            off: {'staff_checkin'},
          );
          expect(find.byKey(const Key('check-in-card')), findsNothing);
          expect(_called(api, '/portal/check-in'), isFalse, reason: login);
        }

        await _tab(tester, 'Menu');
        expect(find.byKey(const Key('menu-staff-attendance')), findsOneWidget);
      },
    );
  });

  group('event replies', () {
    testWidgets('switched off: Forms & meetings has no events to reply to', (
      tester,
    ) async {
      final api = await _signIn(
        tester,
        '9801234567',
        '246810',
        off: {'event_replies'},
      );
      await scrollToShortcuts(tester);
      await tester.tap(find.text('Forms & meetings').last);
      await tester.pumpAndSettle();
      expect(find.textContaining('Permission slips'), findsWidgets);
      expect(find.text('Upcoming events'), findsNothing);
      expect(_called(api, '/portal/events'), isFalse);
    });

    testWidgets('switched off: a parent sees an event page without replies', (
      tester,
    ) async {
      final api = FakeApi()..featuresOff.add('event_replies');
      final app = await schoolState(api);
      await app.signIn('9801234567', '246810');
      tallView(tester);
      await tester.pumpWidget(
        harness(const EventDetailScreen(slug: 'sports-day'), app: app),
      );
      await tester.pumpAndSettle();

      expect(find.text('Annual sports day'), findsWidgets);
      expect(find.byKey(const Key('event-reply')), findsNothing);
    });

    testWidgets('switched off: admins get no Event replies in the Menu', (
      tester,
    ) async {
      await _signIn(tester, 'admin@everest.np', 'secret');
      await _tab(tester, 'Menu');
      expect(find.byKey(const Key('menu-event-replies')), findsOneWidget);

      await _signIn(
        tester,
        'admin@everest.np',
        'secret',
        off: {'event_replies'},
      );
      await _tab(tester, 'Menu');
      expect(find.byKey(const Key('menu-event-replies')), findsNothing);
    });
  });
}
