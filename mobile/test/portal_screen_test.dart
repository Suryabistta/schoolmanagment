import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

Future<(AppState, FakeApi)> _pumpApp(WidgetTester tester) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  return (app, api);
}

Future<void> _signIn(WidgetTester tester, String login, String secret) async {
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.pumpAndSettle();
  await pickSchoolIfAsked(tester); // admission numbers need the school
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
}

Future<void> _signOut(WidgetTester tester) async {
  await tester.tap(find.text('Profile').last);
  await tester.pumpAndSettle();
  await tester.dragUntilVisible(
    find.byIcon(Icons.logout),
    find.byType(ListView),
    const Offset(0, -200),
  );
  await tester.pumpAndSettle();
  await tester.tap(find.byIcon(Icons.logout));
  await tester.pumpAndSettle();
  await tester.tap(find.widgetWithText(FilledButton, 'Sign out'));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'app opens on central sign-in; wrong details show one generic error',
    (tester) async {
      await _pumpApp(tester);
      expect(find.text('Sign in'), findsWidgets);
      expect(find.text('Phone, admission no. or email'), findsOneWidget);
      expect(find.textContaining('Default PIN'), findsNothing);
      // No school has to be chosen first.
      expect(find.text('Find a school'), findsNothing);

      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();
      expect(
        find.text('Enter your phone number, admission number or email.'),
        findsOneWidget,
      );

      await _signIn(tester, '9801234567', '000000');
      expect(
        find.text('Those details did not match. Check them and try again.'),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'a parent sees their children, can switch child, and signs out everywhere',
    (tester) async {
      final (app, api) = await _pumpApp(tester);
      await _signIn(tester, '9801234567', '246810');

      expect(app.account?.role, 'guardian');
      for (final tab in ['Today', 'Routine', 'Homework', 'Profile']) {
        expect(find.text(tab), findsWidgets);
      }
      expect(find.text('Namaste, Ram Sharma'), findsOneWidget);
      expect(find.text('Aarav Sharma · Grade 10 – A'), findsOneWidget);
      expect(find.text('Mathematics'), findsWidgets);

      await tester.tap(find.text('Sita Sharma · Grade 6 – B'));
      await tester.pumpAndSettle();
      expect(api.requests.last.url.queryParameters['student'], '2');
      // Every portal request carries the account's token.
      expect(api.requests.last.headers['Authorization'], 'Bearer tok-guardian');

      await tester.tap(find.text('Profile').last);
      await tester.pumpAndSettle();
      expect(find.text('Parent'), findsWidgets);
      expect(find.text('Everest Academy'), findsWidgets);

      await _signOut(tester);
      expect(find.text('Phone, admission no. or email'), findsOneWidget);
      expect(app.signedIn, isFalse);
      expect(api.signedOut, 1);
    },
  );

  testWidgets('teacher and admin land in their own portals', (tester) async {
    final (app, _) = await _pumpApp(tester);
    await _signIn(tester, 'teacher@everest.np', 'secret');
    expect(app.account?.role, 'teacher');
    for (final tab in ['Today', 'Attendance', 'Homework', 'Profile']) {
      expect(find.text(tab), findsWidgets);
    }
    await tester.tap(find.text('Attendance').last);
    await tester.pumpAndSettle();
    expect(find.text('Grade 10 – A'), findsOneWidget); // real roll call now

    await _signOut(tester);
    await _signIn(tester, 'admin@everest.np', 'secret');
    expect(find.text('Overview'), findsWidgets);
    expect(find.text('Students'), findsOneWidget);
    expect(find.text('Attendance'), findsNothing);
  });

  testWidgets('a parent at two schools picks one, and can switch later', (
    tester,
  ) async {
    final (app, _) = await _pumpApp(tester);
    await _signIn(tester, '9812345678', '135790');

    expect(find.text('Choose a school'), findsOneWidget);
    expect(find.text('Himalayan Valley'), findsOneWidget);
    await tester.tap(find.text('Everest Academy'));
    await tester.pumpAndSettle();
    expect(app.account?.schoolName, 'Everest Academy');

    // Later: one tap to the other school from the greeting card.
    await tester.tap(find.byKey(const Key('greeting-switch')));
    await tester.pumpAndSettle();
    expect(find.text('Accounts'), findsOneWidget);
    await tester.tap(find.textContaining('Himalayan Valley').last);
    await tester.pumpAndSettle();
    expect(app.account?.schoolName, 'Himalayan Valley');
  });

  testWidgets('an expired or revoked token sends the user back to sign-in', (
    tester,
  ) async {
    final (app, _) = await _pumpApp(tester);
    const revoked = PortalAccount(
      token: 'revoked',
      role: 'guardian',
      name: 'Ram',
      subtitle: '',
      schoolCode: 'everest',
      schoolName: 'Everest Academy',
      apiUrl: apiUrl,
    );
    app.accounts = [revoked];
    await app.useAccount(revoked);
    await tester.pumpAndSettle();

    expect(app.signedIn, isFalse);
    expect(find.text('Phone, admission no. or email'), findsOneWidget);
  });

  testWidgets(
    'a student signs in with their admission number and sees their own portal',
    (tester) async {
      final (app, _) = await _pumpApp(tester);
      await _signIn(tester, '2083-0042', '112233');

      expect(app.account?.role, 'student');
      expect(find.text('Namaste, Aarav Sharma'), findsOneWidget);
      expect(find.text('Attendance'), findsWidgets);
      expect(find.text('Leave'), findsNothing); // parents request leave
      await tester.tap(find.text('Profile').last);
      await tester.pumpAndSettle();
      expect(find.text('Student'), findsWidgets);
    },
  );
}
