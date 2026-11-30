import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/screens/detail_screens.dart';
import 'package:school_app/screens/gallery_screens.dart';

import 'support/harness.dart';

void main() {
  testWidgets('notice detail: chips, validity, attachment and HTML body', (
    tester,
  ) async {
    tallView(tester);
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      harness(const NoticeDetailScreen(slug: 'exam-routine'), app: app),
    );
    await tester.pumpAndSettle();
    expect(find.text('Exam routine published'), findsOneWidget);
    expect(find.text('Pinned'), findsOneWidget);
    expect(find.text('Exams'), findsOneWidget);
    expect(find.textContaining('Valid until 15 Dec 2026'), findsOneWidget);
    expect(find.text('Open attachment (PDF)'), findsOneWidget);
    expect(
      find.textContaining('Exams start on 1 Poush.', findRichText: true),
      findsOneWidget,
    );
    expect(find.byTooltip('Open on website'), findsOneWidget);
  });

  testWidgets('news detail renders content', (tester) async {
    tallView(tester);
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      harness(const NewsDetailScreen(slug: 'science-fair'), app: app),
    );
    await tester.pumpAndSettle();
    expect(find.text('Science fair winners'), findsOneWidget);
    expect(
      find.textContaining('Congratulations', findRichText: true),
      findsOneWidget,
    );
  });

  testWidgets('event detail shows time, place and linked albums', (
    tester,
  ) async {
    tallView(tester);
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      harness(const EventDetailScreen(slug: 'sports-day'), app: app),
    );
    await tester.pumpAndSettle();
    expect(find.text('Annual sports day'), findsOneWidget);
    expect(find.text('School ground'), findsOneWidget);
    expect(find.textContaining('Until 15 Dec 2026'), findsOneWidget);
    expect(find.text('Photos'), findsOneWidget);
    expect(find.text('Sports day 2083'), findsOneWidget);
  });

  testWidgets(
    'album shows items with a video marker; missing item is a 404 error',
    (tester) async {
      tallView(tester);
      final app = await schoolState(FakeApi());
      await tester.pumpWidget(
        harness(const AlbumScreen(slug: 'sports-day-2083'), app: app),
      );
      await tester.pumpAndSettle();
      expect(find.text('Sports day 2083'), findsOneWidget);
      expect(find.textContaining('Races and relays'), findsOneWidget);
      expect(find.byIcon(Icons.play_circle_fill), findsOneWidget);
      // Screen readers hear each tile as a button with what it is.
      final semantics = tester.ensureSemantics();
      expect(
        tester.getSemantics(find.bySemanticsLabel('Photo 1 of 2, Relay')),
        matchesSemantics(
          isButton: true,
          hasTapAction: true,
          label: 'Photo 1 of 2, Relay',
        ),
      );
      expect(find.bySemanticsLabel('Video 2 of 2'), findsOneWidget);
      semantics.dispose();

      await tester.pumpWidget(
        harness(const NoticeDetailScreen(slug: 'missing'), app: app),
      );
      await tester.pumpAndSettle();
      expect(
        find.text('This section is not available for this school.'),
        findsOneWidget,
      );
      expect(find.text('Try again'), findsOneWidget);
    },
  );
}
