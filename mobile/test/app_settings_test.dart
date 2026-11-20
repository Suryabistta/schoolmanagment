import 'dart:ui' show ImageFilter;

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

Future<void> openSettings(WidgetTester tester, {String more = 'More', String settings = 'Settings'}) async {
  await tester.tap(find.text(more));
  await tester.pumpAndSettle();
  await tester.tap(find.text(settings));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('full app: home loads, language switch to Nepali is saved', (tester) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(ChangeNotifierProvider.value(value: app, child: const SchoolApp()));
    await tester.pumpAndSettle();
    expect(find.text('Latest notices'), findsOneWidget);
    expect(find.text('Exam routine published'), findsOneWidget);

    await openSettings(tester);
    await tester.tap(find.byKey(const Key('language-ne')));
    await tester.pumpAndSettle();
    expect(find.text('सेटिङ'), findsOneWidget);
    expect(find.text('भाषा'), findsOneWidget);
    expect(app.settings.languageCode, 'ne');

    await tester.tap(find.byKey(const Key('language-system')));
    await tester.pumpAndSettle();
    expect(app.settings.languageCode, isNull);
  });

  testWidgets('blur is capped and can be turned off', (tester) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(ChangeNotifierProvider.value(value: app, child: const SchoolApp()));
    await tester.pumpAndSettle();
    final blurs = find.byWidgetPredicate((w) => w is BackdropFilter && w.filter is ImageFilter);
    // App bar + bottom nav + the school header card.
    expect(blurs.evaluate().length, lessThanOrEqualTo(3));

    await openSettings(tester);
    await tester.tap(find.byKey(const Key('reduce-effects')));
    await tester.pumpAndSettle();
    expect(app.settings.reduceEffects, isTrue);
    expect(find.byType(BackdropFilter), findsNothing);
  });

  testWidgets('device reduced-motion request disables blur', (tester) async {
    final app = await schoolState(FakeApi());
    tester.platformDispatcher.accessibilityFeaturesTestValue = const FakeAccessibilityFeatures(disableAnimations: true);
    addTearDown(tester.platformDispatcher.clearAccessibilityFeaturesTestValue);
    await tester.pumpWidget(ChangeNotifierProvider.value(value: app, child: const SchoolApp()));
    await tester.pumpAndSettle();
    expect(find.byType(BackdropFilter), findsNothing);
  });
}
