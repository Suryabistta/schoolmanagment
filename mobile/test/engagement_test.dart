import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/screens/detail_screens.dart';
import 'package:school_app/screens/portal/engagement_screens.dart';

import 'support/harness.dart';

/// Signed in as [login] (password [secret]) on the fake school.
Future<(AppState, FakeApi)> _signedIn(String login, String secret) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await app.signIn(login, secret);
  return (app, api);
}

Future<(AppState, FakeApi)> _parent() => _signedIn('9801234567', '246810');
Future<(AppState, FakeApi)> _teacher() =>
    _signedIn('teacher@everest.np', 'secret');
Future<(AppState, FakeApi)> _admin() => _signedIn('admin@everest.np', 'secret');

Future<void> _open(WidgetTester tester, Widget screen, AppState app) async {
  tallView(tester);
  await tester.pumpWidget(harness(screen, app: app));
  await tester.pumpAndSettle();
}

Future<void> _tap(WidgetTester tester, Finder f) async {
  // Lists build their rows lazily: scroll until the row exists.
  if (f.evaluate().isEmpty) {
    await tester.scrollUntilVisible(
      f,
      200,
      scrollable: find.byType(Scrollable).first,
    );
  }
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
  await tester.tap(f);
  await tester.pumpAndSettle();
}

String _ymd(DateTime d) =>
    '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

void main() {
  group('parents: forms & meetings', () {
    testWidgets('answers a permission slip for a child, with a note', (
      tester,
    ) async {
      final (app, api) = await _parent();
      await _open(tester, const FormsMeetingsScreen(), app);

      expect(find.text('Permission slips · 1 answer needed'), findsOneWidget);
      expect(find.text('Picnic to Godawari'), findsOneWidget);
      expect(find.text('Allowed'), findsOneWidget); // Sita
      // Closed, information-only slip: no answer button.
      expect(find.byKey(const Key('slip-answer-8-1')), findsNothing);

      await _tap(tester, find.byKey(const Key('slip-answer-7-1')));
      expect(find.text('Permission for Aarav Sharma'), findsOneWidget);
      await tester.tap(find.byKey(const Key('slip-send')));
      await tester.pumpAndSettle();
      expect(find.text('Choose Allow or Decline.'), findsOneWidget);
      expect(api.slipAnswers.containsKey(1), isFalse);

      await tester.tap(find.byKey(const Key('slip-decline')));
      await tester.enterText(
        find.byKey(const Key('slip-note')),
        'He has an exam the next day.',
      );
      await tester.tap(find.byKey(const Key('slip-send')));
      await tester.pumpAndSettle();

      expect(api.slipAnswers[1], {
        'decision': 'decline',
        'note': 'He has an exam the next day.',
      });
      expect(find.text('Answer sent.'), findsOneWidget);
      expect(find.text('Permission slips'), findsOneWidget); // none waiting now
      expect(find.text('“He has an exam the next day.”'), findsOneWidget);
    });

    testWidgets('books a free time; taken times cannot be picked', (
      tester,
    ) async {
      final (app, api) = await _parent();
      await _open(tester, const FormsMeetingsScreen(), app);

      expect(find.text('Booked 10:00'), findsOneWidget); // Sita
      expect(find.text('2 times free'), findsOneWidget);
      await _tap(tester, find.byKey(const Key('ptm-book-4-1')));

      expect(find.text('Choose a time for Aarav Sharma'), findsOneWidget);
      final taken = tester.widget<ChoiceChip>(
        find.byKey(const Key('ptm-slot-10:30')),
      );
      expect(taken.onSelected, isNull);
      await tester.tap(find.byKey(const Key('ptm-slot-10:15')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('ptm-book-confirm')));
      await tester.pumpAndSettle();

      expect(api.ptmBookings[1], '10:15');
      expect(find.text('Booked for 10:15.'), findsOneWidget);
      expect(find.text('Booked 10:15'), findsOneWidget);
    });

    testWidgets(
      'a time someone took a moment ago is refused and the times reload',
      (tester) async {
        final (app, api) = await _parent();
        api.posts['/portal/meetings/4/book'] = (_) => http422({
          'slot': ['Someone has just booked that time. Please choose another.'],
        });
        await _open(tester, const FormsMeetingsScreen(), app);
        await _tap(tester, find.byKey(const Key('ptm-book-4-1')));
        await tester.tap(find.byKey(const Key('ptm-slot-10:45')));
        await tester.pumpAndSettle();
        await tester.tap(find.byKey(const Key('ptm-book-confirm')));
        await tester.pumpAndSettle();

        expect(
          find.text(
            'Someone has just booked that time. Please choose another.',
          ),
          findsOneWidget,
        );
        expect(find.text('Choose a time for Aarav Sharma'), findsOneWidget);
        expect(
          api.requests.where((r) => r.url.path.endsWith('/meetings/4')).length,
          2,
        );
      },
    );

    testWidgets('cancels a booking after asking', (tester) async {
      final (app, api) = await _parent();
      await _open(tester, const FormsMeetingsScreen(), app);

      await _tap(tester, find.byKey(const Key('ptm-cancel-4-2')));
      expect(
        find.text('Cancel Sita Sharma\'s meeting at 10:00?'),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();

      expect(api.cancelledBookings, [102]);
      expect(find.text('Booking cancelled.'), findsOneWidget);
      expect(find.text('Booked 10:00'), findsNothing);
    });

    testWidgets('replies Going with a head count, then Not going', (
      tester,
    ) async {
      final (app, api) = await _parent();
      await _open(tester, const FormsMeetingsScreen(), app);

      await _tap(tester, find.byKey(const Key('rsvp-sports-day-going')));
      expect(find.text('How many of you are coming?'), findsOneWidget);
      await tester.tap(find.byKey(const Key('rsvp-people-3')));
      await tester.tap(find.byKey(const Key('rsvp-save')));
      await tester.pumpAndSettle();

      expect(api.eventReplies['sports-day'], {
        'response': 'going',
        'attending': 3,
      });
      expect(find.text('3 people'), findsOneWidget);
      expect(
        tester
            .widget<ChoiceChip>(find.byKey(const Key('rsvp-sports-day-going')))
            .selected,
        isTrue,
      );

      await _tap(tester, find.byKey(const Key('rsvp-sports-day-not_going')));
      expect(api.eventReplies['sports-day'], {
        'response': 'not_going',
        'attending': null,
      });
      expect(find.text('3 people'), findsNothing);
    });

    testWidgets('leaves events out when the school does not use them', (
      tester,
    ) async {
      final (app, api) = await _parent();
      await _open(tester, const FormsMeetingsScreen(events: false), app);

      expect(find.text('Upcoming events'), findsNothing);
      expect(
        api.requests.where((r) => r.url.path.endsWith('/portal/events')),
        isEmpty,
      );
    });

    testWidgets('an event page lets a signed-in parent reply', (tester) async {
      final (app, api) = await _parent();
      api.eventReplies['sports-day'] = {'response': 'maybe', 'attending': 1};
      await _open(tester, const EventDetailScreen(slug: 'sports-day'), app);

      expect(find.byKey(const Key('event-reply')), findsOneWidget);
      expect(
        tester
            .widget<ChoiceChip>(find.byKey(const Key('rsvp-sports-day-maybe')))
            .selected,
        isTrue,
      );
    });
  });

  testWidgets('an event page shows no reply buttons when signed out', (
    tester,
  ) async {
    final api = FakeApi();
    final app = await schoolState(api);
    await _open(tester, const EventDetailScreen(slug: 'sports-day'), app);

    expect(find.text('Annual sports day'), findsWidgets);
    expect(find.byKey(const Key('event-reply')), findsNothing);
  });

  group('teachers and admins: meetings', () {
    testWidgets('a teacher sees who booked, without parents\' phones', (
      tester,
    ) async {
      final (app, _) = await _teacher();
      await _open(tester, const MeetingsScreen(), app);

      expect(find.text('2 of 4 booked'), findsOneWidget);
      expect(find.text('Finished'), findsOneWidget); // the past meeting
      await _tap(tester, find.byKey(const Key('ptm-4')));

      expect(find.text('Hari Thapa'), findsOneWidget);
      expect(find.text('Parent: Maya Thapa'), findsOneWidget);
      expect(find.textContaining('9800000077'), findsNothing);
    });

    testWidgets('an admin sees the parent\'s phone on the schedule', (
      tester,
    ) async {
      final (app, _) = await _admin();
      await _open(
        tester,
        const MeetingScheduleScreen(id: 4, title: 'Parent–teacher meeting'),
        app,
      );

      expect(find.text('Parent: Maya Thapa · 9800000077'), findsOneWidget);
    });

    testWidgets('a teacher opens a meeting day for a class', (tester) async {
      final (app, api) = await _teacher();
      await _open(tester, const NewMeetingScreen(), app);

      expect(find.byKey(const Key('ptm-teacher')), findsNothing);
      await _tap(tester, find.byKey(const Key('ptm-create')));
      expect(find.text('Choose a date.'), findsOneWidget);

      await _tap(tester, find.byKey(const Key('ptm-date')));
      await tester.tap(find.text('OK'));
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('ptm-create')));
      expect(find.text('Choose at least one class.'), findsOneWidget);

      await _tap(tester, find.byKey(const Key('ptm-section-5')));
      await tester.enterText(find.byKey(const Key('ptm-location')), 'Room 5');
      await _tap(tester, find.byKey(const Key('ptm-create')));

      final tomorrow = DateUtils.dateOnly(
        DateTime.now(),
      ).add(const Duration(days: 1));
      expect(api.createdMeetings.single, {
        'date': _ymd(tomorrow),
        'start': '10:00',
        'end': '12:00',
        'slot_minutes': 10,
        'sections': [5],
        'location': 'Room 5',
      });
    });

    testWidgets('an admin must choose the teacher', (tester) async {
      final (app, api) = await _admin();
      await _open(tester, const NewMeetingScreen(), app);

      await _tap(tester, find.byKey(const Key('ptm-create')));
      expect(find.text('Choose a teacher.'), findsOneWidget);
      expect(api.createdMeetings, isEmpty);
    });
  });

  group('admins: permission slips and event replies', () {
    testWidgets('follows the answers class by class', (tester) async {
      final (app, _) = await _admin();
      await _open(tester, const SlipsAdminScreen(), app);

      expect(
        find.text('1 allowed · 1 declined · 1 not answered'),
        findsOneWidget,
      );
      await _tap(tester, find.byKey(const Key('slip-7')));

      expect(find.text('Grade 10 – A'), findsWidgets);
      expect(find.text('Hari Thapa'), findsOneWidget);
      expect(find.text('“He has an exam the next day.”'), findsOneWidget);
      expect(find.text('Roll 12'), findsOneWidget); // Aarav, not answered
      expect(find.text('Not answered'), findsOneWidget);
    });

    testWidgets('publishes a slip for a class after asking', (tester) async {
      final (app, api) = await _admin();
      await _open(tester, const NewSlipScreen(), app);

      await tester.enterText(
        find.byKey(const Key('slip-title')),
        'Science museum visit',
      );
      await _tap(tester, find.byKey(const Key('slip-publish')));
      expect(find.text('Choose the answer-by date.'), findsOneWidget);

      await _tap(tester, find.byKey(const Key('slip-due')));
      await tester.tap(find.text('OK'));
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('slip-audience')));
      await tester.tap(find.text('Grade 10 – A').last);
      await tester.pumpAndSettle();
      await _tap(tester, find.byKey(const Key('slip-publish')));
      expect(
        find.text(
          'Publish this permission slip now? Parents get a notification.',
        ),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();

      final week = DateUtils.dateOnly(
        DateTime.now(),
      ).add(const Duration(days: 7));
      expect(api.createdSlips.single, {
        'title': 'Science museum visit',
        'audience': 'section:5',
        'due_on': _ymd(week),
        'requires_response': true,
      });
    });

    testWidgets('shows reply counts and who replied', (tester) async {
      final (app, _) = await _admin();
      await _open(tester, const EventRepliesScreen(), app);

      expect(find.text('Going 12'), findsOneWidget);
      expect(find.text('31 people coming'), findsOneWidget);
      await _tap(tester, find.byKey(const Key('rsvp-sports-day')));
      expect(find.text('Ram Sharma'), findsOneWidget);
      expect(find.text('Aarav, Sita'), findsOneWidget);
      expect(find.text('3 people'), findsOneWidget);
    });
  });

  // Screens the end-to-end crawl does not reach (pushed from a list, or sheets): Nepali,
  // large font, small phone, no overflow.
  testWidgets('sub-screens and sheets fit a small phone in Nepali at ×1.6', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1080, 2220);
    tester.view.devicePixelRatio = 3.0;
    tester.platformDispatcher.textScaleFactorTestValue = 1.6;
    addTearDown(tester.view.reset);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    const ne = Locale('ne');
    Future<void> show(Widget screen, AppState app) async {
      await tester.pumpWidget(harness(screen, app: app, locale: ne));
      await tester.pumpAndSettle();
      await tester.fling(
        find.byType(Scrollable).first,
        const Offset(0, -2000),
        3000,
      );
      await tester.pumpAndSettle();
    }

    final (admin, _) = await _admin();
    await show(const NewMeetingScreen(), admin);
    await show(
      const MeetingScheduleScreen(id: 4, title: 'अभिभावक–शिक्षक भेटघाट'),
      admin,
    );
    await show(const NewSlipScreen(), admin);
    await show(
      const SlipResponsesScreen(id: 7, title: 'Picnic to Godawari'),
      admin,
    );
    await show(
      const EventRepliesDetailScreen(
        slug: 'sports-day',
        title: 'Annual sports day',
      ),
      admin,
    );

    final (parent, _) = await _parent();
    await tester.pumpWidget(
      harness(const FormsMeetingsScreen(), app: parent, locale: ne),
    );
    await tester.pumpAndSettle();
    Future<void> closeSheet() async {
      tester.state<NavigatorState>(find.byType(Navigator).first).pop();
      await tester.pumpAndSettle();
    }

    await _tap(tester, find.byKey(const Key('slip-answer-7-1')));
    expect(find.byKey(const Key('slip-send')), findsOneWidget);
    await closeSheet();
    await _tap(tester, find.byKey(const Key('ptm-book-4-1')));
    expect(find.byKey(const Key('ptm-book-confirm')), findsOneWidget);
    await closeSheet();
    await _tap(tester, find.byKey(const Key('rsvp-sports-day-going')));
    expect(find.text('तपाईंहरू कति जना आउँदै हुनुहुन्छ?'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
