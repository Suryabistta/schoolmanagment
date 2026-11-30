import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';
import 'package:school_app/screens/portal/sms_screens.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs [login] in on a phone-wide screen.
Future<FakeApi> _signIn(WidgetTester tester, String login) async {
  // Tall enough for the whole SMS form (lists build their rows lazily).
  tester.view.physicalSize = const Size(1170, 6000);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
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

Future<void> _openCompose(WidgetTester tester) async {
  navigatorKey.currentState!.push(
    MaterialPageRoute<void>(builder: (_) => const SmsComposeScreen()),
  );
  await tester.pumpAndSettle();
}

Future<void> _tap(WidgetTester tester, Finder f) async {
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
  await tester.tap(f);
  await tester.pumpAndSettle();
}

void main() {
  group('SMS parts', () {
    const parts = SmsParts();

    test('plain English fits 160 characters in one SMS, then 153 a part', () {
      expect(parts.analyse('a' * 160).parts, 1);
      expect(parts.analyse('a' * 161).parts, 2);
      expect(parts.analyse('a' * 306).parts, 2);
      expect(parts.analyse('a' * 307).parts, 3);
      expect(parts.analyse('').parts, 0);
      expect(parts.analyse('a' * 161).unicode, isFalse);
    });

    test(
      'one Nepali letter makes it Unicode: 70 in one SMS, then 67 a part',
      () {
        final nepali = parts.analyse('क' * 70);
        expect(nepali.unicode, isTrue);
        expect(nepali.parts, 1);
        expect(parts.analyse('क' * 71).parts, 2);
        expect(parts.analyse('${'a' * 69}क').parts, 1);
        expect(parts.analyse('a' * 134 + 'क').parts, 3);
      },
    );

    test('extension characters take two places; an emoji two in Unicode', () {
      final braces = parts.analyse('{' * 80);
      expect(braces.unicode, isFalse);
      expect(braces.length, 160);
      expect(braces.parts, 1);
      expect(parts.analyse('{' * 81).parts, 2);
      expect(parts.analyse('${'a' * 68}🙂').length, 70);
    });
  });

  testWidgets(
    'an admin texts all parents in Nepali: live count, review, confirm, then history',
    (tester) async {
      final api = await _signIn(tester, 'admin@everest.np');
      await tester.tap(find.widgetWithText(AppTabButton, 'Menu'));
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(
        find.byKey(const Key('menu-sms')),
        250,
        scrollable: find.byType(Scrollable).first,
      );
      await _tap(tester, find.byKey(const Key('menu-sms')));

      // All parents is chosen first; its count shows on the row and in the summary.
      expect(
        find.descendant(
          of: find.byKey(const Key('sms-target-all_guardians')),
          matching: find.text('120 numbers'),
        ),
        findsOneWidget,
      );
      expect(find.text('120 numbers'), findsNWidgets(2));
      expect(find.text('4990 of 5000 SMS left today'), findsOneWidget);

      await tester.enterText(find.byKey(const Key('sms-message')), 'क' * 71);
      await tester.pumpAndSettle();
      expect(find.text('71/500 characters · 2 SMS each'), findsOneWidget);
      expect(find.textContaining('Nepali text: 70 characters'), findsOneWidget);
      expect(find.text('240'), findsOneWidget); // 120 numbers × 2 parts

      await _tap(tester, find.byKey(const Key('sms-purpose-emergency')));
      await _tap(tester, find.byKey(const Key('sms-review')));
      expect(api.smsEstimates.single['target'], 'all_guardians');
      expect(find.text('Send to 2 numbers?'), findsOneWidget);
      expect(
        find.textContaining('Each number gets 2 SMS. Estimated credits: 4.'),
        findsOneWidget,
      );
      expect(
        find.textContaining('1 repeated number gets only one copy.'),
        findsOneWidget,
      );
      expect(api.sentSms, isEmpty);

      await tester.tap(find.text('Send now'));
      await tester.pumpAndSettle();
      expect(api.sentSms.single, {
        'target': 'all_guardians',
        'message': 'क' * 71,
        'purpose': 'emergency',
        'expected_recipients': 2,
        'expected_credits': 4,
      });
      expect(find.byType(SmsHistoryScreen), findsOneWidget);
      expect(
        find.text('School closed tomorrow due to heavy rain.'),
        findsOneWidget,
      );
      expect(find.text('Sent 110'), findsOneWidget);
      expect(find.text('Failed 4'), findsOneWidget);
      expect(find.text('By Head Teacher'), findsOneWidget);
    },
  );

  testWidgets(
    'a class teacher gets the shortcut and texts their own section only',
    (tester) async {
      final api = await _signIn(tester, 'teacher@everest.np');
      await scrollToShortcuts(tester);
      final actions = tester
          .widget<QuickActions>(find.byType(QuickActions).first)
          .actions;
      expect(actions.map((a) => a.label), contains('Send SMS'));

      await _openCompose(tester);
      expect(find.byKey(const Key('sms-target-all_guardians')), findsNothing);
      expect(find.text('Grade 5 – B · 28'), findsNothing);

      await tester.enterText(
        find.byKey(const Key('sms-message')),
        'PTM on Friday at 10.',
      );
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('sms-review')));
      expect(find.text('Choose at least one section.'), findsOneWidget);
      expect(api.smsEstimates, isEmpty);

      await _tap(tester, find.byKey(const Key('sms-section-42')));
      await _tap(tester, find.byKey(const Key('sms-review')));
      await tester.tap(find.text('Send now'));
      await tester.pumpAndSettle();
      expect(api.sentSms.single['target'], 'sections');
      expect(api.sentSms.single['section_ids'], [42]);
      expect(api.sentSms.single['purpose'], 'announcement');
    },
  );

  testWidgets('without an SMS gateway nothing can be sent', (tester) async {
    final api = await _signIn(tester, 'admin@everest.np');
    api.smsGatewayReady = false;
    await _openCompose(tester);

    expect(find.byKey(const Key('sms-no-gateway')), findsOneWidget);
    await tester.enterText(find.byKey(const Key('sms-message')), 'Hello');
    await tester.pumpAndSettle();
    await _tap(tester, find.byKey(const Key('sms-review')));
    expect(api.smsEstimates, isEmpty);
  });
}
