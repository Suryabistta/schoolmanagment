import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/notifications_screen.dart';

import 'support/harness.dart';

/// A teacher who is also a parent at the same school: two accounts on one phone.
Future<(AppState, FakeApi)> _twoAccounts(WidgetTester tester) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await app.signIn('teacher@everest.np', 'secret');
  await app.addAccount('9801234567', '246810');
  await tester.pumpAndSettle();
  expect(app.accounts.map((a) => a.role), ['teacher', 'guardian']);
  expect(app.account?.role, 'guardian');
  return (app, api);
}

void main() {
  testWidgets(
    'an expired token signs out only that account and switches to the other',
    (tester) async {
      final (app, api) = await _twoAccounts(tester);
      // The school revoked the parent's token; the inbox opens with it and is refused.
      api.revoked.add('tok-guardian');
      navigatorKey.currentState!.push(
        MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
      );
      await tester.pumpAndSettle();

      expect(app.accounts.map((a) => a.role), ['teacher']);
      expect(app.account?.role, 'teacher');
      expect(app.signedIn, isTrue);
      expect(
        find.byType(NotificationsScreen),
        findsNothing,
      ); // its screens closed
      expect(
        find.text(
          'Your session at Everest Academy ended. Please sign in again.',
        ),
        findsOneWidget,
      );
      expect(app.client!.token, 'tok-teacher');
    },
  );

  testWidgets(
    'a refused token of an account not in use drops it and leaves the screen alone',
    (tester) async {
      final (app, _) = await _twoAccounts(tester);
      await app.useAccount(app.accounts.first); // teacher in use
      await tester.pumpAndSettle();
      final parent = app.accounts.last;

      await app.sessionExpired(parent);
      await tester.pumpAndSettle();
      expect(app.accounts.single.role, 'teacher');
      expect(app.account?.role, 'teacher');
      expect(
        find.text(
          'Your session at Everest Academy ended. Please sign in again.',
        ),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'when the last account expires the sign-in screen says which school',
    (tester) async {
      final api = FakeApi();
      final app = await schoolState(api);
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await app.signIn('9801234567', '246810');
      await tester.pumpAndSettle();

      api.revoked.add('tok-guardian');
      await app.loadSchool();
      await tester.pumpAndSettle();

      expect(app.signedIn, isFalse);
      expect(app.accounts, isEmpty);
      expect(find.byKey(const Key('sign-in-session-ended')), findsOneWidget);
      expect(
        find.text(
          'Your session at Everest Academy ended. Please sign in again.',
        ),
        findsOneWidget,
      );

      // Signing in again clears the note.
      api.revoked.clear();
      await app.signIn('9801234567', '246810');
      expect(app.endedSessionSchool, isNull);
    },
  );
}
