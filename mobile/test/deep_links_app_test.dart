import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

Future<void> _tap(WidgetTester tester, Finder f) async {
  await Scrollable.ensureVisible(tester.element(f.last), alignment: 0.5);
  await tester.pumpAndSettle();
  await tester.tap(f.last);
  await tester.pumpAndSettle();
}

Future<void> _fill(WidgetTester tester, String login, String secret) async {
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await _tap(tester, find.byKey(const Key('sign-in-submit')));
}

void main() {
  testWidgets('tapping a notice notification opens that notice', (
    tester,
  ) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await _fill(tester, '9801234567', '246810');

    await openFromPush(app, {
      'type': 'notice',
      'slug': 'exam-routine',
      'api_url': '$apiUrl/notices/exam-routine',
    });
    await tester.pumpAndSettle();
    expect(find.byType(BackButton), findsOneWidget); // a detail screen is open
    expect(navigatorKey.currentState!.canPop(), isTrue);
  });

  testWidgets(
    'an absence alert tapped in the teacher view opens the child\'s attendance as the parent',
    (tester) async {
      final app = await schoolState(FakeApi());
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await _fill(tester, 'teacher@everest.np', 'secret');
      await _tap(tester, find.text('Profile'));
      await _tap(tester, find.byKey(const Key('open-accounts')));
      await _tap(tester, find.byKey(const Key('add-account')));
      await _fill(
        tester,
        '9801234567',
        '246810',
      ); // now in the parent view; children's topics known
      await app.useAccount(app.accounts.firstWhere((a) => a.role == 'teacher'));
      await tester.pumpAndSettle();
      expect(app.account?.role, 'teacher');

      await openFromPush(app, {
        'type': 'attendance',
        'student': '1',
        'date': '2026-11-23',
      });
      await tester.pumpAndSettle();
      expect(app.account?.role, 'guardian');
      expect(find.text('Attendance'), findsWidgets);
      expect(navigatorKey.currentState!.canPop(), isTrue);
    },
  );
}
