import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

void main() {
  testWidgets(
    'a teacher opens their own week and sees the class for each period',
    (tester) async {
      final api = FakeApi();
      final app = await schoolState(api);
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('sign-in-login')),
        'teacher@everest.np',
      );
      await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
      await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();

      // Below the check-in card and shortcuts: rows further down build as they scroll in.
      final week = find.text('Full week');
      await tester.scrollUntilVisible(
        week,
        250,
        scrollable: find.byType(Scrollable).first,
      );
      await Scrollable.ensureVisible(tester.element(week), alignment: 0.5);
      await tester.pumpAndSettle();
      await tester.tap(week);
      await tester.pumpAndSettle();

      expect(find.text('My timetable'), findsOneWidget);
      expect(find.textContaining('Grade 5 – A'), findsOneWidget);
      expect(
        find.textContaining('Gita Karki'),
        findsNothing,
      ); // their own name isn't repeated
      expect(
        api.requests.any(
          (r) =>
              r.url.path.endsWith('/timetable') &&
              r.url.queryParameters['mine'] == '1',
        ),
        isTrue,
      );
    },
  );
}
