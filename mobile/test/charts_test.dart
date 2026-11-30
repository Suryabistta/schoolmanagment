import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/widgets/charts.dart';

import 'support/harness.dart';

Future<void> _tap(WidgetTester tester, Finder f) async {
  await Scrollable.ensureVisible(tester.element(f.last), alignment: 0.5);
  await tester.pumpAndSettle();
  await tester.tap(f.last);
  await tester.pumpAndSettle();
}

Future<void> _signIn(WidgetTester tester, String login, String secret) async {
  final app = await schoolState(FakeApi());
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await _tap(tester, find.byKey(const Key('sign-in-submit')));
}

Future<void> _open(WidgetTester tester, String action) async {
  await scrollToShortcuts(tester);
  // Behind "More" only when the shortcut is not on the home grid at all (it may
  // just be scrolled under the see-through bottom bar).
  if (find.text(action).evaluate().isEmpty &&
      find.text('More').evaluate().isNotEmpty) {
    await _tap(tester, find.text('More'));
  }
  await _tap(tester, find.text(action));
}

void main() {
  testWidgets(
    'a parent sees the 6-month attendance trend and taps a month to read it',
    (tester) async {
      await _signIn(tester, '9801234567', '246810');
      await _open(tester, 'Attendance');
      expect(find.byKey(const Key('attendance-trend')), findsOneWidget);
      expect(
        find.text('90%'),
        findsOneWidget,
      ); // latest month labelled by default
      await _tap(tester, find.byKey(const Key('chart-col-3')));
      expect(find.text('70%'), findsOneWidget); // Ashwin, below the 75% line
      expect(find.text('75%'), findsOneWidget); // reference line label
    },
  );

  testWidgets(
    'results show a bar per subject, with failed subjects flagged by an icon, not colour alone',
    (tester) async {
      await _signIn(tester, '9801234567', '246810');
      await _open(tester, 'Results');
      await _tap(tester, find.text('First Terminal'));
      expect(find.byKey(const Key('results-bars')), findsOneWidget);
      expect(find.text('92% · A+'), findsOneWidget);
      expect(find.text('31% · NG'), findsOneWidget);
      expect(
        find.descendant(
          of: find.byKey(const Key('results-bars')),
          matching: find.byIcon(Icons.error_outline),
        ),
        findsOneWidget,
      );
    },
  );

  testWidgets('fees show how much of this year is paid', (tester) async {
    await _signIn(tester, '9801234567', '246810');
    await _open(tester, 'Fees');
    expect(find.byKey(const Key('fees-meter')), findsOneWidget);
    expect(find.text('75%'), findsOneWidget);
    expect(find.text('Rs. 7,500.00 of Rs. 10,000.00'), findsOneWidget);
  });

  testWidgets('the accountant sees the last 14 days of collection', (
    tester,
  ) async {
    await _signIn(tester, 'acc@everest.np', 'secret');
    await tester.scrollUntilVisible(
      find.byKey(const Key('daily-collection')),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.byKey(const Key('daily-collection')), findsOneWidget);
    expect(
      find.text('Rs. 12500.00'),
      findsOneWidget,
    ); // today, labelled by default
    // The amount is wider than its column: it must stay on one line, not wrap to "Rs.".
    final label = tester.renderObject<RenderParagraph>(
      find.text('Rs. 12500.00'),
    );
    expect(label.didExceedMaxLines, isFalse);
  });

  test('chart marks stay readable for any school colour, light and dark', () {
    double lum(Color c) => c.computeLuminance();
    for (final brand in const [
      Color(0xFF1D4ED8),
      Color(0xFFFFEB3B),
      Color(0xFF0B0B0B),
      Color(0xFFC8102E),
      Color(0xFFB4C5FF),
    ]) {
      final light = fitToBand(brand, dark: false);
      final dark = fitToBand(brand, dark: true);
      // WCAG contrast >= 3:1 against the app's surfaces (white / #16181D).
      expect(
        (1.05) / (lum(light) + 0.05),
        greaterThanOrEqualTo(2.9),
        reason: '$brand light',
      );
      expect(
        (lum(dark) + 0.05) / (lum(const Color(0xFF16181D)) + 0.05),
        greaterThanOrEqualTo(2.9),
        reason: '$brand dark',
      );
    }
  });
}
