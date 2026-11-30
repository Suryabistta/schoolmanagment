import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/admin_screens.dart';
import 'package:school_app/screens/portal/leave_screen.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs [login] in on a phone-sized screen.
Future<(AppState, FakeApi)> _signIn(
  WidgetTester tester,
  String login,
  String secret,
) async {
  tester.view.physicalSize = const Size(1170, 2532);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return (app, api);
}

Future<void> _scrollTo(WidgetTester tester, Finder f) async {
  if (f.evaluate().isEmpty) {
    await tester.scrollUntilVisible(
      f,
      250,
      scrollable: find.byType(Scrollable).first,
    );
  }
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'an accountant gets their own leave, payslips, notices and a student lookup',
    (tester) async {
      final (_, api) = await _signIn(tester, 'acc@everest.np', 'secret');
      for (final tab in ['Fees', 'Students', 'Profile']) {
        expect(find.widgetWithText(AppTabButton, tab), findsOneWidget);
      }
      await scrollToShortcuts(tester);
      for (final label in ['Leave', 'Payslips', 'Notices', 'Calendar']) {
        expect(find.text(label), findsWidgets, reason: label);
      }
      await tester.tap(find.text('Leave').last);
      await tester.pumpAndSettle();
      expect(find.byType(LeaveScreen), findsOneWidget);
      await tester.tap(find.byType(BackButton));
      await tester.pumpAndSettle();

      await tester.tap(find.widgetWithText(AppTabButton, 'Students'));
      await tester.pumpAndSettle();
      expect(find.byType(StudentDirectory), findsOneWidget);
      expect(api.requests.last.url.path, endsWith('/portal/admin/students'));
      await tester.tap(find.byKey(const Key('student-101')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('student-fees')), findsOneWidget);
    },
  );

  testWidgets('a teacher can look up their own classes\' students', (
    tester,
  ) async {
    await _signIn(tester, 'teacher@everest.np', 'secret');
    await scrollToShortcuts(tester);
    await tester.tap(find.text('Students').last);
    await tester.pumpAndSettle();
    expect(find.byType(StudentDirectory), findsOneWidget);
    expect(find.text('Sita Sharma'), findsOneWidget);
  });

  testWidgets(
    'a parent\'s card shows the month\'s attendance, and the newest notices follow the day',
    (tester) async {
      await _signIn(tester, '9801234567', '246810');
      expect(find.byKey(const Key('child-hero')), findsOneWidget);
      expect(
        find.descendant(
          of: find.byKey(const Key('child-month-ring')),
          matching: find.text('90%'),
        ),
        findsOneWidget,
      );
      await _scrollTo(tester, find.byKey(const Key('latest-notices')));
      expect(
        find.descendant(
          of: find.byKey(const Key('latest-notices')),
          matching: find.text('Grade 10 A picnic'),
        ),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'the school\'s profile leads with its colours, one-tap contact and what is new',
    (tester) async {
      await _signIn(tester, '9801234567', '246810');
      await tester.tap(find.widgetWithText(AppTabButton, 'Profile'));
      await tester.pumpAndSettle();
      await _scrollTo(tester, find.byKey(const Key('open-school-pages')));
      await tester.tap(find.byKey(const Key('open-school-pages')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('school-hero')), findsOneWidget);
      expect(find.byKey(const Key('school-call')), findsOneWidget);
      await _scrollTo(tester, find.byKey(const Key('news-carousel')));
      expect(find.byKey(const Key('news-carousel')), findsOneWidget);
    },
  );
}
