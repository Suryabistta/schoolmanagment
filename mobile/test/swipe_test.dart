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

Future<FakeApi> _signIn(WidgetTester tester, String login) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
  await _tap(tester, find.byKey(const Key('sign-in-submit')));
  return api;
}

Future<void> _open(WidgetTester tester, String action) async {
  await scrollToShortcuts(tester);
  if (find.text(action).hitTestable().evaluate().isEmpty &&
      find.text('More').evaluate().isNotEmpty) {
    await _tap(tester, find.text('More'));
  }
  await _tap(tester, find.text(action));
}

Future<void> _swipe(WidgetTester tester, Key key, {required bool right}) async {
  await Scrollable.ensureVisible(
    tester.element(find.byKey(key)),
    alignment: 0.5,
  );
  await tester.pumpAndSettle();
  await tester.drag(find.byKey(key), Offset(right ? 500 : -500, 0));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'a teacher swipes a leave request right to approve; a cancelled reject puts it back',
    (tester) async {
      final api = await _signIn(tester, 'teacher@everest.np');
      await _open(tester, 'Leave');
      expect(
        find.text('Swipe right to approve, left to reject.'),
        findsOneWidget,
      );

      // Swipe left, then cancel the reject dialog: nothing happens, the request stays.
      await _swipe(tester, const Key('swipe-leave-3'), right: false);
      expect(find.text('Reject'), findsWidgets);
      await tester.tap(find.text('Cancel'));
      await tester.pumpAndSettle();
      expect(api.leaveActions, isEmpty);
      expect(find.byKey(const Key('swipe-leave-3')), findsOneWidget);

      // Swipe right and confirm: approved.
      await _swipe(tester, const Key('swipe-leave-3'), right: true);
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();
      expect(api.leaveActions.single, contains('/portal/leave/3/decision'));
      expect(api.leaveActions.single, contains('approve'));
      expect(find.text('Leave approved.'), findsOneWidget);
    },
  );

  testWidgets(
    'at the gate, a swipe marks a student as left and they move to "Out now"',
    (tester) async {
      final api = await _signIn(tester, 'teacher@everest.np');
      await _open(tester, 'Gate passes');
      expect(find.text('Out now'), findsOneWidget);
      expect(find.text('Leaving today'), findsOneWidget);
      expect(find.text('Late back'), findsOneWidget); // Hari, out past his time

      // The row goes at once, but nothing is sent until the Undo time is up.
      await _swipe(tester, const Key('swipe-gate-21'), right: true);
      expect(find.text('Sita Sharma marked as left.'), findsOneWidget);
      expect(find.text('Undo'), findsOneWidget);
      expect(find.text('Leaving today'), findsNothing);
      expect(api.gate[21], 'approved');
      await tester.pump(const Duration(seconds: 5));
      await tester.pumpAndSettle();
      expect(api.gate[21], 'departed');
      expect(find.text('Undo'), findsNothing);

      // The button does the same: Hari comes back.
      await _tap(tester, find.byKey(const Key('gate-step-22')));
      await tester.pump(const Duration(seconds: 5));
      await tester.pumpAndSettle();
      expect(api.gate[22], 'returned');
      expect(find.text('Hari Thapa'), findsNothing);
    },
  );

  testWidgets(
    'at the gate, Undo within five seconds sends nothing and puts the pass back',
    (tester) async {
      final api = await _signIn(tester, 'teacher@everest.np');
      await _open(tester, 'Gate passes');

      await _swipe(tester, const Key('swipe-gate-21'), right: true);
      expect(find.byKey(const Key('swipe-gate-21')), findsNothing);
      await tester.tap(find.text('Undo'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('swipe-gate-21')), findsOneWidget);

      await tester.pump(const Duration(seconds: 6));
      await tester.pumpAndSettle();
      expect(api.gate[21], 'approved');
      expect(
        api.requests.where(
          (r) => r.method == 'POST' && r.url.path.contains('/portal/gate/'),
        ),
        isEmpty,
      );
    },
  );

  testWidgets(
    'at the gate, a step still waiting is sent when the screen is left',
    (tester) async {
      final api = await _signIn(tester, 'teacher@everest.np');
      await _open(tester, 'Gate passes');

      await _swipe(tester, const Key('swipe-gate-21'), right: true);
      await tester.pageBack();
      await tester.pumpAndSettle();
      expect(api.gate[21], 'departed');
    },
  );

  testWidgets(
    'an admin rejects a bank deposit with a swipe, after confirming',
    (tester) async {
      final api = await _signIn(tester, 'admin@everest.np');
      await _open(tester, 'Day\'s collection');
      await _swipe(tester, const Key('swipe-payment-9'), right: false);
      expect(
        find.textContaining('Reject Rs. 4,000.00 from Sita Sharma?'),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();
      expect(api.decidedPayments.single, contains('"approve":false'));
      expect(find.text('Payment rejected.'), findsOneWidget);
    },
  );

  testWidgets(
    'a swipe right never approves a deposit by itself: it asks first, with the details',
    (tester) async {
      final api = await _signIn(tester, 'admin@everest.np');
      await _open(tester, 'Day\'s collection');

      await _swipe(tester, const Key('swipe-payment-9'), right: true);
      expect(api.decidedPayments, isEmpty);
      expect(
        find.text('Approve Rs. 4,000.00 from Sita Sharma?'),
        findsOneWidget,
      );
      expect(find.textContaining('Student: Sita Sharma'), findsOneWidget);
      expect(find.textContaining('Amount: Rs. 4,000.00'), findsOneWidget);
      expect(find.textContaining('Method: Bank deposit'), findsOneWidget);
      expect(find.textContaining('Reference: DEP-77'), findsOneWidget);

      // Cancel: nothing sent, the deposit stays in the list.
      await tester.tap(find.text('Cancel'));
      await tester.pumpAndSettle();
      expect(api.decidedPayments, isEmpty);
      expect(find.byKey(const Key('swipe-payment-9')), findsOneWidget);

      await _swipe(tester, const Key('swipe-payment-9'), right: true);
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();
      expect(api.decidedPayments.single, contains('"approve":true'));
      expect(find.text('Payment approved.'), findsOneWidget);
    },
  );

  testWidgets('a failed decision shows a readable error, not the exception', (
    tester,
  ) async {
    final api = await _signIn(tester, 'admin@everest.np');
    api.posts['/portal/accounts/payments/9/decision'] = (_) => http422({
      'payment': ['This payment was already decided.'],
    });
    await _open(tester, 'Day\'s collection');
    await _tap(tester, find.byKey(const Key('approve-9')));
    await tester.tap(find.byKey(const Key('confirm-action')));
    await tester.pumpAndSettle();
    expect(find.text('This payment was already decided.'), findsOneWidget);
    expect(find.textContaining('ApiException'), findsNothing);
  });
}
