import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/screens/gallery_screens.dart';
import 'package:school_app/screens/list_screens.dart';

import 'support/harness.dart';

void main() {
  testWidgets('notices list shows items, dates and filters by category', (
    tester,
  ) async {
    final api = FakeApi();
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const NoticesScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('Exam routine published'), findsOneWidget);
    expect(
      find.text('17 Nov 2026 (1 Mangsir 2083 BS) · Exams'),
      findsOneWidget,
    );
    expect(find.byIcon(Icons.push_pin_outlined), findsOneWidget);
    expect(find.byIcon(Icons.attach_file), findsOneWidget);

    await tester.tap(find.widgetWithText(ChoiceChip, 'Exams'));
    await tester.pumpAndSettle();
    expect(
      api.requests.last.url.queryParameters,
      containsPair('category', 'exams'),
    );
  });

  testWidgets('notices search sends q after typing pauses', (tester) async {
    final api = FakeApi();
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const NoticesScreen(), app: app));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'exam');
    await tester.pump(const Duration(milliseconds: 600));
    await tester.pumpAndSettle();
    expect(api.requests.last.url.queryParameters, containsPair('q', 'exam'));
  });

  testWidgets('events: upcoming and empty past tab', (tester) async {
    final api = FakeApi();
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const EventsScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('Annual sports day'), findsOneWidget);
    await tester.tap(find.text('Past'));
    await tester.pumpAndSettle();
    expect(api.requests.last.url.queryParameters, containsPair('show', 'past'));
    expect(find.text('No past events.'), findsOneWidget);
  });

  testWidgets('news list and gallery albums', (tester) async {
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(harness(const NewsScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('Science fair winners'), findsOneWidget);
    expect(find.text('Grade 9 wins'), findsOneWidget);

    await tester.pumpWidget(harness(const GalleryScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('Sports day 2083'), findsOneWidget);
    expect(find.textContaining('2 items'), findsOneWidget);
  });

  testWidgets('BS date mode changes how list dates are shown', (tester) async {
    final app = await schoolState(FakeApi(), prefs: {'date_mode': 'bs'});
    await tester.pumpWidget(harness(const NoticesScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('1 Mangsir 2083 BS · Exams'), findsOneWidget);
  });
}
