import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/main.dart';
import 'package:school_app/theme/app_theme.dart';

import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

Future<void> openSettings(
  WidgetTester tester, {
  String more = 'More',
  String settings = 'Settings',
}) async {
  await tester.tap(find.text(more));
  await tester.pumpAndSettle();
  await tester.ensureVisible(find.text(settings));
  await tester.pumpAndSettle();
  await tester.tap(find.text(settings));
  await tester.pumpAndSettle();
}

School schoolWithColor(String hex) => School.fromJson({
  'name': 'Test',
  'colors': {'primary': hex},
});

Future<void> browseAsGuest(WidgetTester tester) async {
  await tester.ensureVisible(find.byKey(const Key('browse-as-guest')));
  await tester.tap(find.byKey(const Key('browse-as-guest')));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('app opens on portal sign-in; guests reach the school home', (
    tester,
  ) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    expect(find.text('Phone, admission no. or email'), findsOneWidget);
    await browseAsGuest(tester);
    expect(find.text('Latest notices'), findsOneWidget);
    expect(app.browseAsGuest, isTrue);
  });

  testWidgets('full app: home loads, language switch to Nepali is saved', (
    tester,
  ) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await browseAsGuest(tester);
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

  test('school colour is used when readable, otherwise the default brand', () {
    expect(AppTheme.brandFor(null), AppTheme.fallbackBrand);
    expect(
      AppTheme.brandFor(schoolWithColor('#7F1D1D')),
      const Color(0xFF7F1D1D),
    );
    // Too light for white text: fall back.
    expect(
      AppTheme.brandFor(schoolWithColor('#FDE68A')),
      AppTheme.fallbackBrand,
    );
  });

  testWidgets(
    'app uses a light surface theme; only the bottom nav is frosted glass',
    (tester) async {
      final app = await schoolState(FakeApi());
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await browseAsGuest(tester);
      expect(
        find.descendant(
          of: find.byType(AppBottomNav),
          matching: find.byType(BackdropFilter),
        ),
        findsOneWidget,
      );
      expect(find.byType(BackdropFilter), findsOneWidget); // nowhere else
      final theme = Theme.of(tester.element(find.text('Latest notices')));
      expect(theme.brightness, Brightness.light);
      expect(theme.colorScheme.surface, Colors.white);
    },
  );

  testWidgets('"Reduce visual effects" turns the glass nav solid (no blur)', (
    tester,
  ) async {
    final app = await schoolState(FakeApi(), prefs: {'reduce_effects': true});
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await browseAsGuest(tester);
    expect(find.byType(AppBottomNav), findsOneWidget);
    expect(find.byType(BackdropFilter), findsNothing);
  });
}
