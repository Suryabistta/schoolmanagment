import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/homework_submission_screens.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs [login] in through the app on a phone-sized screen.
Future<(AppState, FakeApi)> _signedIn(
  WidgetTester tester,
  String login,
  String secret,
) async {
  tester.view.physicalSize = const Size(1170, 2532);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await app.signIn(login, secret);
  await tester.pumpAndSettle();
  return (app, api);
}

/// The family's submission screen on its own, with a picker that returns [photo] bytes.
Future<FakeApi> _submissionScreen(WidgetTester tester, {FakeApi? api}) async {
  tallView(tester);
  api ??= FakeApi();
  final app = await schoolState(api);
  await app.signIn('9801234567', '246810');
  var n = 0;
  await tester.pumpWidget(
    harness(
      HomeworkSubmissionScreen(
        homeworkId: 101,
        studentId: 1,
        pickPhoto: (_) async => ('page-${++n}.jpg', utf8.encode('jpeg $n')),
      ),
      app: app,
    ),
  );
  await tester.pumpAndSettle();
  return api;
}

/// Scrolls the first list until [f] is built and on screen (rows build lazily).
Future<void> _scrollTo(WidgetTester tester, Finder f) async {
  if (f.evaluate().isEmpty) {
    await tester.scrollUntilVisible(
      f,
      250,
      scrollable: find.byType(Scrollable).first,
    );
  }
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
}

Future<void> _tapVisible(WidgetTester tester, Finder f) async {
  await _scrollTo(tester, f);
  await tester.tap(f);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'a parent sends up to three photos with a note, then sees it submitted',
    (tester) async {
      final api = await _submissionScreen(tester);
      expect(find.text('Optics numericals'), findsOneWidget);
      expect(find.text('Take a clear photo of each page, up to 3.'), findsOne);

      // Nothing picked yet: asked for a photo, nothing sent.
      await tester.tap(find.byKey(const Key('hws-send')));
      await tester.pumpAndSettle();
      expect(find.text('Add at least one photo.'), findsOneWidget);
      expect(api.submittedHomework, isEmpty);
      await tester.pump(const Duration(seconds: 5)); // the message goes away
      await tester.pumpAndSettle();

      for (var i = 0; i < 3; i++) {
        await tester.tap(find.byKey(const Key('hws-add-photo')));
        await tester.pumpAndSettle();
      }
      expect(find.byKey(const Key('hws-picked-2')), findsOneWidget);
      expect(find.byKey(const Key('hws-add-photo')), findsNothing); // at most 3
      await tester.tap(find.byKey(const Key('hws-remove-2')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('hws-picked-2')), findsNothing);

      await tester.enterText(find.byKey(const Key('hws-note')), 'Done today.');
      await tester.tap(find.byKey(const Key('hws-send')));
      await tester.pumpAndSettle();

      expect(api.submittedHomework.single, {
        'student': 1,
        'note': 'Done today.',
        'homework': 101,
        'files': 2,
      });
      expect(find.text('Homework sent to the teacher.'), findsOneWidget);
      expect(find.text('Submitted'), findsOneWidget);
      expect(find.text('Send again'), findsOneWidget);
      expect(find.text('Sending again replaces the photos above.'), findsOne);
    },
  );

  testWidgets('once the teacher has seen it, the family reads the comment and '
      'can no longer change it', (tester) async {
    final api = FakeApi()..homeworkPhotoStatus[101] = 'seen';
    await _submissionScreen(tester, api: api);

    expect(find.byKey(const Key('hws-seen-banner')), findsOneWidget);
    expect(find.text('The teacher has seen this homework'), findsOneWidget);
    expect(find.text('Neat work, well done!'), findsOneWidget);
    expect(find.text('Seen ✓'), findsOneWidget);
    expect(find.byKey(const Key('hws-send')), findsNothing);
    expect(find.byKey(const Key('hws-add-photo')), findsNothing);
  });

  testWidgets('the Homework tab shows each submission\'s status and opens it', (
    tester,
  ) async {
    final (_, api) = await _signedIn(tester, '9801234567', '246810');
    await tester.tap(find.widgetWithText(AppTabButton, 'Homework'));
    await tester.pumpAndSettle();

    expect(find.text('Seen ✓'), findsOneWidget);
    await _scrollTo(tester, find.text('Teacher\'s comment: Good handwriting.'));
    await _tapVisible(tester, find.byKey(const Key('hws-open-1')));
    expect(find.text('Submit homework'), findsOneWidget); // the page title
    expect(
      api.requests.any(
        (r) =>
            r.url.path.endsWith('/portal/homework/1/submission') &&
            r.url.queryParameters['student'] != null,
      ),
      isTrue,
    );
  });

  testWidgets('a teacher sees who has submitted, opens the photos and marks '
      'one seen with a comment', (tester) async {
    final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
    await tester.tap(find.widgetWithText(AppTabButton, 'Homework'));
    await tester.pumpAndSettle();
    await _tapVisible(tester, find.byKey(const Key('hws-open-101')));

    expect(find.text('2 of 3 submitted'), findsOneWidget);
    expect(find.text('0 seen'), findsOneWidget);
    expect(find.text('Aarav Sharma'), findsOneWidget);
    expect(
      find.text('Late'),
      findsOneWidget,
    ); // Sita sent it after the due date

    await tester.tap(find.byKey(const Key('hws-photo-0')).first);
    await tester.pumpAndSettle();
    expect(
      find.text('1 / 2'),
      findsOneWidget,
    ); // full screen, swipe for the next
    await tester.pageBack();
    await tester.pumpAndSettle();

    await _tapVisible(tester, find.byKey(const Key('hws-mark-seen-61')));
    expect(find.text('Mark Aarav Sharma\'s homework as seen?'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('confirm-note')), 'Well done');
    await tester.tap(find.byKey(const Key('confirm-action')));
    await tester.pumpAndSettle();

    expect(api.seenSubmissions, [
      {'id': 61, 'comment': 'Well done'},
    ]);
    expect(find.text('Marked as seen.'), findsOneWidget);
    expect(find.byKey(const Key('hws-mark-seen-61')), findsNothing);
    expect(find.text('1 seen'), findsOneWidget);

    await tester.tap(find.byKey(const Key('segment-true')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('hws-missing-43')), findsOneWidget);
    expect(find.text('Roll 3'), findsOneWidget);
  });
}
