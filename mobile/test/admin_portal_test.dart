import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/leave_screen.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs the school admin in (admin@everest.np) on a phone-sized screen.
Future<(AppState, FakeApi)> _admin(WidgetTester tester) async {
  tester.view.physicalSize = const Size(1170, 2532);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(
    find.byKey(const Key('sign-in-login')),
    'admin@everest.np',
  );
  await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return (app, api);
}

Future<void> _tab(WidgetTester tester, String label) async {
  await tester.tap(find.widgetWithText(AppTabButton, label));
  await tester.pumpAndSettle();
}

/// Scrolls the first list until [f] is built (lists build rows lazily).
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
  await tester.pumpAndSettle();
  await tester.tap(f);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('the admin gets five tabs, today\'s figures and the bell', (
    tester,
  ) async {
    final (app, _) = await _admin(tester);
    expect(app.account?.role, 'admin');
    for (final tab in ['Home', 'People', 'Inbox', 'Menu', 'Profile']) {
      expect(find.widgetWithText(AppTabButton, tab), findsOneWidget);
    }
    // The server sends push topics (never `push` in modules): the bell shows.
    expect(find.byKey(const Key('notifications-button')), findsOneWidget);
    expect(find.text('188 of 192 present'), findsOneWidget);
    expect(find.text('16 of 16 classes marked'), findsOneWidget);
    await _scrollTo(tester, find.byKey(const Key('kpi-dues')));
    expect(find.byKey(const Key('kpi-dues')), findsOneWidget);
    expect(find.text('रु 3,09,200 past the due date'), findsOneWidget);
    // Nothing points the admin to the web panel for day-to-day work any more.
    expect(find.textContaining('use the web admin panel'), findsNothing);
  });

  testWidgets('what needs attention opens the place to deal with it', (
    tester,
  ) async {
    await _admin(tester);
    // Zero counts are left out.
    expect(find.byKey(const Key('attention-registers')), findsNothing);
    await _tapVisible(tester, find.byKey(const Key('attention-leave')));
    expect(find.byType(LeaveScreen), findsOneWidget);
  });

  testWidgets('the inbox badge adds up everything waiting', (tester) async {
    await _admin(tester);
    // 1 deposit + 2 leave + 2 messages + 3 admissions + 1 contact.
    expect(
      find.descendant(
        of: find.widgetWithText(AppTabButton, 'Inbox'),
        matching: find.text('9'),
      ),
      findsOneWidget,
    );
    await _tab(tester, 'Inbox');
    expect(find.text('Needs your decision'), findsOneWidget);
    expect(find.byKey(const Key('inbox-admissions')), findsOneWidget);
  });

  testWidgets('an admission inquiry is called back and marked contacted', (
    tester,
  ) async {
    final (_, api) = await _admin(tester);
    await _tab(tester, 'Inbox');
    await _tapVisible(tester, find.byKey(const Key('inbox-admissions')));
    expect(find.text('Admission inquiries'), findsOneWidget);
    await tester.tap(find.byKey(const Key('inquiry-7')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('inquiry-call')), findsOneWidget);
    await tester.tap(find.byKey(const Key('inquiry-status-contacted')));
    await tester.enterText(
      find.byKey(const Key('inquiry-notes')),
      'Called, visiting Sunday',
    );
    await _tapVisible(tester, find.byKey(const Key('inquiry-save')));
    expect(api.updatedInquiries, hasLength(1));
    expect(
      api.updatedInquiries.single,
      startsWith('/portal/admin/inquiries/admission/7 '),
    );
    final body =
        jsonDecode(api.updatedInquiries.single.split(' ').skip(1).join(' '))
            as Map<String, dynamic>;
    expect(body, {
      'status': 'contacted',
      'admin_notes': 'Called, visiting Sunday',
    });
  });

  testWidgets('a student is found by name and their parent is one tap away', (
    tester,
  ) async {
    final (_, api) = await _admin(tester);
    await _tab(tester, 'People');
    expect(find.text('3 students'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('student-search')), 'sita');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    expect(
      api.requests.last.url.queryParameters['q'],
      'sita',
      reason: 'search runs on the server',
    );
    expect(find.text('1 student'), findsOneWidget);
    await tester.tap(find.byKey(const Key('student-101')));
    await tester.pumpAndSettle();
    expect(find.text('Ram Sharma'), findsOneWidget);
    expect(find.byKey(const Key('call-guardian-0')), findsOneWidget);
    expect(find.text('96.4%'), findsOneWidget);
    expect(find.text('रु 9,300'), findsOneWidget);
  });

  testWidgets('staff can be called from the directory', (tester) async {
    await _admin(tester);
    await _tab(tester, 'People');
    await tester.tap(find.byKey(const Key('segment-staff')));
    await tester.pumpAndSettle();
    expect(find.text('Bishnu Prasad Dahal'), findsOneWidget);
    expect(find.byKey(const Key('call-staff-4')), findsOneWidget);
    // No phone, no call button; on leave shows.
    expect(find.byKey(const Key('call-staff-5')), findsNothing);
    expect(find.text('On leave'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('staff-search')), 'account');
    await tester.pumpAndSettle();
    expect(find.text('Bishnu Prasad Dahal'), findsNothing);
    expect(find.text('Hari Bahadur Khadka'), findsOneWidget);
  });

  testWidgets('a notice is published to one section after confirming', (
    tester,
  ) async {
    final (_, api) = await _admin(tester);
    await _tab(tester, 'Menu');
    await _tapVisible(tester, find.byKey(const Key('menu-post-notice')));
    // A title is required.
    await _tapVisible(tester, find.byKey(const Key('notice-publish')));
    expect(find.text('Write a title.'), findsOneWidget);
    expect(api.postedNotices, isEmpty);

    await tester.enterText(
      find.byKey(const Key('notice-title')),
      'Sports day on Friday',
    );
    await tester.enterText(
      find.byKey(const Key('notice-body')),
      'Wear the house T-shirt.',
    );
    await _tapVisible(tester, find.byKey(const Key('notice-audience')));
    await tester.tap(find.text('Grade 5 – A').last);
    await tester.pumpAndSettle();
    await _tapVisible(tester, find.byKey(const Key('notice-pinned')));
    await _tapVisible(tester, find.byKey(const Key('notice-publish')));
    expect(find.text('Publish this notice now?'), findsOneWidget);
    await tester.tap(find.text('Publish notice').last);
    await tester.pumpAndSettle();
    expect(api.postedNotices.single, {
      'title': 'Sports day on Friday',
      'description': 'Wear the house T-shirt.',
      'audience': 'section:42',
      'is_pinned': true,
    });
    expect(find.text('Notice published.'), findsOneWidget);
  });

  testWidgets('school attendance lists classes still to be taken first', (
    tester,
  ) async {
    await _admin(tester);
    await _tapVisible(tester, find.byKey(const Key('today-panel')));
    expect(find.text('School attendance'), findsOneWidget);
    final pending = tester.getTopLeft(
      find.byKey(const Key('section-attendance-43')),
    );
    final done = tester.getTopLeft(
      find.byKey(const Key('section-attendance-42')),
    );
    expect(pending.dy, lessThan(done.dy));
    expect(find.text('Not marked'), findsOneWidget);
  });

  testWidgets('with nothing waiting the inbox says so', (tester) async {
    final api = FakeApi()
      ..adminAttention = {'deposits': 0, 'leave': 0, 'contact': 0};
    tester.view.physicalSize = const Size(1170, 2532);
    tester.view.devicePixelRatio = 3.0;
    addTearDown(tester.view.reset);
    final app = await schoolState(api);
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const Key('sign-in-login')),
      'admin@everest.np',
    );
    await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
    await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
    await tester.tap(find.byKey(const Key('sign-in-submit')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('attention-deposits')), findsNothing);
    await _tab(tester, 'Inbox');
    expect(find.text("You're all caught up"), findsOneWidget);
  });
}
