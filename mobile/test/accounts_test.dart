import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

Future<FakeApi> _signIn(WidgetTester tester, String login) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return api;
}

/// Scrolls [f] to the middle of the screen (clear of the glass bottom nav), then taps it.
Future<void> _tap(WidgetTester tester, Finder f) async {
  await Scrollable.ensureVisible(tester.element(f.first), alignment: 0.5);
  await tester.pumpAndSettle();
  await tester.tap(f.first);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'an accountant works through the defaulters list and filters by class',
    (tester) async {
      await _signIn(tester, 'acc@everest.np');
      await _tap(tester, find.byKey(const Key('open-defaulters')));

      expect(find.text('Rs. 8,000.00'), findsOneWidget);
      expect(find.text('Aarav Sharma'), findsOneWidget);
      expect(find.text('45 days overdue'), findsOneWidget);
      expect(find.byKey(const Key('call-1')), findsOneWidget);
      expect(find.byKey(const Key('sms-1')), findsOneWidget);
      expect(
        find.byKey(const Key('sms-2')),
        findsNothing,
      ); // no guardian phone on file

      // The server searches, once typing pauses.
      await tester.enterText(find.byKey(const Key('defaulter-search')), 'sita');
      await tester.pump(const Duration(milliseconds: 500));
      await tester.pumpAndSettle();
      expect(find.text('Aarav Sharma'), findsNothing);
      expect(find.text('Sita Sharma'), findsOneWidget);
      expect(find.text('1 student'), findsOneWidget);

      await tester.pageBack();
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(
        find.byKey(const Key('dues-class-10')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await _tap(tester, find.byKey(const Key('dues-class-10')));
      expect(find.text('Defaulters · Grade 10'), findsOneWidget);
      expect(find.text('Sita Sharma'), findsNothing);
    },
  );

  testWidgets(
    'an accountant sees the day\'s collection and earlier days, but cannot approve',
    (tester) async {
      await _signIn(tester, 'acc@everest.np');
      await _tap(tester, find.byKey(const Key('open-collection')));

      expect(find.text('7 Mangsir 2083'), findsOneWidget);
      expect(find.text('Cash · 1'), findsOneWidget);
      expect(find.text('Waiting for approval'), findsOneWidget);
      expect(find.byKey(const Key('approve-9')), findsNothing);
      expect(
        tester
            .widget<IconButton>(find.byKey(const Key('collection-next')))
            .onPressed,
        isNull,
      ); // no future days

      await tester.tap(find.byKey(const Key('collection-prev')));
      await tester.pumpAndSettle();
      expect(find.text('6 Mangsir 2083'), findsOneWidget);
      expect(find.text('Nothing collected on this day'), findsOneWidget);
    },
  );

  testWidgets('an admin approves a bank deposit from the phone', (
    tester,
  ) async {
    final api = await _signIn(tester, 'admin@everest.np');
    await scrollToShortcuts(tester);
    if (find.text('Day\'s collection').hitTestable().evaluate().isEmpty) {
      await _tap(tester, find.text('More'));
    }
    await _tap(tester, find.text('Day\'s collection').last);

    await _tap(tester, find.byKey(const Key('approve-9')));
    // Always asked first, with whose money, how much and the bank reference.
    expect(api.decidedPayments, isEmpty);
    expect(find.text('Approve Rs. 4,000.00 from Sita Sharma?'), findsOneWidget);
    expect(find.textContaining('Student: Sita Sharma'), findsOneWidget);
    expect(find.textContaining('Amount: Rs. 4,000.00'), findsOneWidget);
    await tester.tap(find.byKey(const Key('confirm-action')));
    await tester.pumpAndSettle();
    expect(
      api.decidedPayments.single,
      contains('/portal/accounts/payments/9/decision'),
    );
    expect(api.decidedPayments.single, contains('"approve":true'));
    expect(find.text('Payment approved.'), findsOneWidget);
    expect(find.byKey(const Key('approve-9')), findsNothing); // list reloaded
  });

  testWidgets(
    'defaulters load 50 at a time as the list scrolls, and the server does the search',
    (tester) async {
      final api = FakeApi()..moreDefaulters = 118;
      final app = await schoolState(api);
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('sign-in-login')),
        'acc@everest.np',
      );
      await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
      await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('open-defaulters')));

      List<String?> pages() => [
        for (final r in api.requests)
          if (r.url.path.endsWith('/portal/accounts/defaulters'))
            r.url.queryParameters['page'],
      ];
      expect(find.text('120 students'), findsOneWidget);
      expect(pages(), [null]);

      await tester.scrollUntilVisible(
        find.text('Student 118'),
        600,
        scrollable: find.descendant(
          of: find.byKey(const Key('defaulters-list')),
          matching: find.byType(Scrollable),
        ),
        maxScrolls: 200,
      );
      await tester.pumpAndSettle();
      expect(pages(), [null, '2', '3']);

      await tester.enterText(
        find.byKey(const Key('defaulter-search')),
        '2082-0007',
      );
      await tester.pump(const Duration(milliseconds: 500));
      await tester.pumpAndSettle();
      expect(
        api.requests.last.url.queryParameters,
        containsPair('q', '2082-0007'),
      );
      expect(find.text('Student 7'), findsOneWidget);
      expect(find.text('1 student'), findsOneWidget);

      await tester.enterText(find.byKey(const Key('defaulter-search')), 'zzz');
      await tester.pump(const Duration(milliseconds: 500));
      await tester.pumpAndSettle();
      expect(find.text('No student matches “zzz”.'), findsOneWidget);
    },
  );
}
