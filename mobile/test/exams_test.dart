import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/widgets/documents.dart';

import 'support/harness.dart';

void main() {
  testWidgets(
    'a parent sees the exam countdown, the routine and shares the admit card',
    (tester) async {
      final shared = <String>[];
      documentSharer = (url, name, text) async => shared.add('$name $url');
      final app = await schoolState(FakeApi());
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('sign-in-login')),
        '9801234567',
      );
      await tester.enterText(find.byKey(const Key('sign-in-secret')), '246810');
      await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();

      // Countdown on the Today tab.
      expect(find.byKey(const Key('exam-countdown')), findsOneWidget);
      expect(find.text('Next exam · Second Terminal'), findsOneWidget);
      expect(find.text('5'), findsOneWidget);

      await tester.tap(find.byKey(const Key('exam-countdown')));
      await tester.pumpAndSettle();
      expect(find.text('Exams'), findsOneWidget);
      expect(find.text('Mathematics'), findsOneWidget);
      expect(find.textContaining('Room Hall A'), findsOneWidget);
      expect(
        find.text('Finished'),
        findsOneWidget,
      ); // First Terminal, no admit card

      await tester.tap(find.text('Admit card'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('doc-share')));
      await tester.pumpAndSettle();
      expect(
        shared.single,
        startsWith(
          'admit-card-Second-Terminal https://everest.test/documents/admit-card/',
        ),
      );
    },
  );
}
