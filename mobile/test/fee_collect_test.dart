import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/fee_collect_screens.dart';
import 'package:school_app/widgets/documents.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

Future<(FakeApi, AppState)> _signIn(
  WidgetTester tester,
  String login, {
  FakeApi? api,
  FakeDeviceAuth? auth,
  Map<String, Object> prefs = const {},
}) async {
  tallView(tester);
  final fake = api ?? FakeApi();
  final app = await schoolState(fake, auth: auth, prefs: prefs);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return (fake, app);
}

/// Scrolls [f] to the middle of the screen (clear of the glass bottom nav), then taps it.
Future<void> _tap(WidgetTester tester, Finder f) async {
  await Scrollable.ensureVisible(tester.element(f.first), alignment: 0.5);
  await tester.pumpAndSettle();
  await tester.tap(f.first);
  await tester.pumpAndSettle();
}

/// Accountant home → "Collect fee" → Sita Sharma.
Future<void> _openForm(WidgetTester tester) async {
  await scrollToShortcuts(tester);
  await _tap(tester, find.text('Collect fee'));
  expect(find.text('Pick the student who is paying.'), findsOneWidget);
  await tester.tap(find.byKey(const Key('student-101')));
  await tester.pumpAndSettle();
}

/// Confirms the "Collect … from …?" question.
Future<void> _submitAndConfirm(WidgetTester tester) async {
  await _tap(tester, find.byKey(const Key('collect-submit')));
  await tester.tap(find.byKey(const Key('confirm-action')));
  await tester.pumpAndSettle();
}

final _uuid = RegExp(
  r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
);

void main() {
  final shared = <String>[];
  setUp(() {
    shared.clear();
    documentSharer = (url, name, text) async => shared.add('$name $url');
  });

  test('amounts are read like the server reads them, Nepali digits too', () {
    expect(parseRupees('5100'), 510000);
    expect(parseRupees('1,500.5'), 150050);
    expect(parseRupees('५१००'), 510000);
    expect(parseRupees('12.345'), isNull);
    expect(parseRupees('five'), isNull);
    expect(rupeesText(510000), '5100');
    expect(rupeesText(510050), '5100.50');
    expect(newRequestId(), matches(_uuid));
    expect(newRequestId(), isNot(newRequestId()));
  });

  testWidgets(
    'an accountant takes cash from the first shortcut, sees the change and shares the receipt',
    (tester) async {
      final (api, _) = await _signIn(tester, 'acc@everest.np');
      await _openForm(tester);

      expect(find.text('रु 9,300.00'), findsOneWidget); // due today, prefilled
      expect(find.text('Includes रु 100.00 late fine'), findsWidgets);
      expect(
        tester
            .widget<TextField>(find.byKey(const Key('collect-amount')))
            .controller!
            .text,
        '9300',
      );
      await _tap(tester, find.byKey(const Key('collect-chip-oldest')));
      await tester.enterText(find.byKey(const Key('collect-tendered')), '6000');
      await tester.pumpAndSettle();
      expect(find.text('रु 900.00'), findsOneWidget); // change to give back

      await _tap(tester, find.byKey(const Key('collect-submit')));
      expect(
        find.text('Collect रु 5,100.00 from Sita Sharma?'),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();

      final body = api.feeCollectBodies.single;
      expect(body['amount'], '5100');
      expect(body['method'], 'cash');
      expect(body['tendered'], '6000');
      expect(body['keep_advance'], isFalse);
      expect(body['request_id'], matches(_uuid));
      expect(find.text('Payment received'), findsOneWidget);
      expect(find.text('Receipt 2083/84-00012'), findsOneWidget);
      expect(find.text('Give back रु 900.00 change'), findsOneWidget);

      await tester.tap(find.byKey(const Key('collect-share')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('doc-share')));
      await tester.pumpAndSettle();
      expect(shared.single, startsWith('receipt-2083-84-00012 https://'));

      // Collect another: back to the student list for the next payer.
      await tester.tap(find.byKey(const Key('collect-another')));
      await tester.pumpAndSettle();
      expect(find.text('Pick the student who is paying.'), findsOneWidget);
    },
  );

  testWidgets(
    'a bank deposit needs its voucher number and waits for an admin\'s approval',
    (tester) async {
      final (api, _) = await _signIn(tester, 'acc@everest.np');
      await _openForm(tester);
      await _tap(tester, find.byKey(const Key('segment-bank')));
      expect(find.byKey(const Key('collect-needs-approval')), findsOneWidget);
      expect(find.byKey(const Key('collect-tendered')), findsNothing);

      await _tap(tester, find.byKey(const Key('collect-submit')));
      expect(
        find.text('Enter the voucher, cheque or transaction number.'),
        findsOneWidget,
      );
      expect(find.byKey(const Key('confirm-action')), findsNothing);
      expect(api.feeCollectBodies, isEmpty);

      await tester.enterText(
        find.byKey(const Key('collect-reference')),
        'DEP-42',
      );
      await _submitAndConfirm(tester);
      expect(api.feeCollectBodies.single['reference'], 'DEP-42');
      expect(api.feeCollectBodies.single.containsKey('tendered'), isFalse);
      expect(find.text('Saved, waiting for approval'), findsOneWidget);

      await tester.tap(find.byKey(const Key('collect-done')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('collect-form')), findsNothing);
      expect(find.text('Pick the student who is paying.'), findsNothing);
    },
  );

  testWidgets(
    'a dropped connection is retried with the same request id and never charged twice',
    (tester) async {
      final (api, _) = await _signIn(tester, 'acc@everest.np');
      api.dropNextFeeCollectAnswer = true;
      await _openForm(tester);

      await _submitAndConfirm(tester);
      expect(find.byKey(const Key('collect-unsure')), findsOneWidget);
      expect(find.text('Try again'), findsOneWidget);
      expect(
        api.feeCollectReceipts,
        hasLength(1),
      ); // saved, the answer was lost

      await _submitAndConfirm(tester);
      expect(api.feeCollectBodies, hasLength(2));
      expect(
        api.feeCollectBodies.last['request_id'],
        api.feeCollectBodies.first['request_id'],
      );
      expect(api.feeCollectReceipts, hasLength(1));
      expect(find.text('Receipt 2083/84-00012'), findsOneWidget);
      expect(find.byKey(const Key('collect-replayed')), findsOneWidget);
    },
  );

  testWidgets(
    'more than is due is taken only once the collector keeps the extra as advance',
    (tester) async {
      final (api, _) = await _signIn(tester, 'acc@everest.np');
      await _openForm(tester);
      await tester.enterText(find.byKey(const Key('collect-amount')), '10000');
      await tester.pumpAndSettle();
      expect(find.text('Keep the extra रु 700.00 as advance'), findsOneWidget);

      await _tap(tester, find.byKey(const Key('collect-submit')));
      expect(find.byKey(const Key('confirm-action')), findsNothing);

      await _tap(tester, find.byKey(const Key('collect-keep-advance')));
      await _submitAndConfirm(tester);
      expect(api.feeCollectBodies.single['keep_advance'], isTrue);
      expect(find.text('रु 700.00 kept as advance'), findsOneWidget);
    },
  );

  testWidgets('no more cash once today\'s cash is handed over', (tester) async {
    final api = FakeApi()..feeCollectCashHandedOver = true;
    await _signIn(tester, 'acc@everest.np', api: api);
    await _openForm(tester);

    // Opens on another method; cash says why it is closed and cannot be sent.
    expect(find.byKey(const Key('collect-reference')), findsOneWidget);
    await _tap(tester, find.byKey(const Key('segment-cash')));
    expect(find.byKey(const Key('collect-cash-closed')), findsOneWidget);
    await _tap(tester, find.byKey(const Key('collect-submit')));
    expect(find.byKey(const Key('confirm-action')), findsNothing);
    expect(api.feeCollectBodies, isEmpty);
  });

  testWidgets(
    'with the app lock on, recording a payment needs the fingerprint',
    (tester) async {
      final auth = FakeDeviceAuth(supported: true);
      final (api, app) = await _signIn(
        tester,
        'acc@everest.np',
        auth: auth,
        prefs: {'app_lock_offered': true},
      );
      await app.setAppLock(true, reason: 'test');
      await tester.pumpAndSettle();
      await _openForm(tester);

      auth.approve = false;
      await _submitAndConfirm(tester);
      expect(auth.reasons.last, 'Confirm it\'s you to record this payment');
      expect(api.feeCollectBodies, isEmpty);

      auth.approve = true;
      await _submitAndConfirm(tester);
      expect(api.feeCollectBodies, hasLength(1));
      expect(find.text('Payment received'), findsOneWidget);
    },
  );

  testWidgets(
    'an admin collects from a student\'s profile and comes back to it',
    (tester) async {
      final (api, _) = await _signIn(tester, 'admin@everest.np');
      await tester.tap(find.byType(AppTabButton).at(1)); // People
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('student-101')));
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('student-collect')));

      // Admins' own deposits never wait, and they may waive the late fine.
      await _tap(tester, find.byKey(const Key('collect-waive-fine')));
      expect(
        tester
            .widget<TextField>(find.byKey(const Key('collect-amount')))
            .controller!
            .text,
        '9200',
      );
      await _tap(tester, find.byKey(const Key('segment-cheque')));
      expect(find.byKey(const Key('collect-needs-approval')), findsNothing);
      await tester.enterText(
        find.byKey(const Key('collect-reference')),
        'CHQ-7',
      );
      await _submitAndConfirm(tester);
      expect(api.feeCollectBodies.single['waive_fine'], isTrue);
      expect(find.text('Payment received'), findsOneWidget);

      await tester.tap(find.byKey(const Key('collect-done')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('student-collect')), findsOneWidget);
    },
  );
}
