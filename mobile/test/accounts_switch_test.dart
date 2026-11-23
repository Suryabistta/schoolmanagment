import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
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

Future<AppState> _teacherWhoIsAlsoAParent(WidgetTester tester) async {
  final app = await schoolState(FakeApi());
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await _fill(tester, 'teacher@everest.np', 'secret');
  expect(app.account?.role, 'teacher');

  await _tap(tester, find.text('Profile'));
  await _tap(tester, find.byKey(const Key('open-accounts')));
  await _tap(tester, find.byKey(const Key('add-account')));
  expect(find.text('Add another account'), findsOneWidget);
  await _fill(tester, '9801234567', '246810');
  return app;
}

void main() {
  testWidgets(
    'a teacher adds their parent login and switches both ways in one tap',
    (tester) async {
      final app = await _teacherWhoIsAlsoAParent(tester);

      // Now in the parent portal, with the teacher account still saved.
      expect(app.account?.role, 'guardian');
      expect(
        app.accounts.map((a) => a.role),
        containsAll(['teacher', 'guardian']),
      );
      expect(find.text('Aarav Sharma · Grade 10 – A'), findsOneWidget);
      final childAlerts = app.childTopics;
      expect(childAlerts, contains('school-1-student-1-abc'));

      await _tap(tester, find.byKey(const Key('greeting-switch')));
      await _tap(
        tester,
        find.byKey(
          Key('account-${app.accounts.indexWhere((a) => a.role == 'teacher')}'),
        ),
      );
      expect(app.account?.role, 'teacher');
      // The children's absence alerts keep coming while in the teacher view.
      expect(app.childTopics, containsAll(childAlerts));

      await _tap(tester, find.byKey(const Key('greeting-switch')));
      await _tap(
        tester,
        find.byKey(
          Key(
            'account-${app.accounts.indexWhere((a) => a.role == 'guardian')}',
          ),
        ),
      );
      expect(app.account?.role, 'guardian');
    },
  );

  testWidgets(
    'adding the same login again does not duplicate it; one account can be signed out',
    (tester) async {
      final app = await _teacherWhoIsAlsoAParent(tester);
      expect(app.accounts, hasLength(2));

      await app.addAccount('9801234567', '246810');
      expect(app.accounts, hasLength(2));

      await _tap(tester, find.byKey(const Key('greeting-switch')));
      final teacherIndex = app.accounts.indexWhere((a) => a.role == 'teacher');
      await _tap(tester, find.byKey(Key('account-menu-$teacherIndex')));
      await _tap(tester, find.text('Sign out this account'));
      await _tap(tester, find.byKey(const Key('confirm-action')));

      expect(app.accounts.map((a) => a.role), ['guardian']);
      expect(app.account?.role, 'guardian');
      expect(app.signedIn, isTrue);
    },
  );

  testWidgets('a wrong second login keeps the first account signed in', (
    tester,
  ) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await _fill(tester, 'teacher@everest.np', 'secret');
    await _tap(tester, find.text('Profile'));
    await _tap(tester, find.byKey(const Key('open-accounts')));
    await _tap(tester, find.byKey(const Key('add-account')));
    await _fill(tester, '9801234567', 'wrong');

    expect(find.byKey(const Key('sign-in-error')), findsOneWidget);
    expect(app.account?.role, 'teacher');
    expect(app.accounts, hasLength(1));
  });
}
