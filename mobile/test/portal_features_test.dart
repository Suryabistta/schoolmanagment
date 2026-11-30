import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';

import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

Future<(AppState, FakeApi)> _signedIn(
  WidgetTester tester,
  String login,
  String secret,
) async {
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return (app, api);
}

/// Opens a home-screen shortcut, looking under "More" when it is not shown directly.
Future<void> _open(WidgetTester tester, String action) async {
  await scrollToShortcuts(tester);
  // Behind "More" only when the shortcut is not on the home grid at all (it may
  // just be scrolled under the see-through bottom bar).
  if (find.text(action).evaluate().isEmpty &&
      find.text('More').evaluate().isNotEmpty) {
    await Scrollable.ensureVisible(
      tester.element(find.text('More').first),
      alignment: 0.5,
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('More').first);
    await tester.pumpAndSettle();
  }
  await Scrollable.ensureVisible(
    tester.element(find.text(action).last),
    alignment: 0.5,
  );
  await tester.pumpAndSettle();
  await tester.tap(find.text(action).last);
  await tester.pumpAndSettle();
}

http.Response _ok(Map<String, dynamic> data) => http.Response.bytes(
  utf8.encode(jsonEncode({'data': data})),
  200,
  headers: {'content-type': 'application/json'},
);

void main() {
  testWidgets(
    'a parent\'s Today card says if the child is in school and what is owed, and opens the detail',
    (tester) async {
      await _signedIn(tester, '9801234567', '246810');

      expect(
        find.descendant(
          of: find.byKey(const Key('today-attendance')),
          matching: find.textContaining('was marked absent today'),
        ),
        findsOneWidget,
      );
      expect(
        find.descendant(
          of: find.byKey(const Key('today-fees')),
          matching: find.text('Fees overdue: Rs. 2,500.00'),
        ),
        findsOneWidget,
      );

      await tester.tap(find.byKey(const Key('today-fees')));
      await tester.pumpAndSettle();
      expect(find.text('Total due'), findsOneWidget);
    },
  );

  testWidgets(
    'a parent sees attendance, fees, results, calendar and class notices',
    (tester) async {
      final (app, api) = await _signedIn(tester, '9801234567', '246810');

      // The phone follows the child's private absence-alert topic.
      expect(app.childTopics, [
        'school-1-section-5-def',
        'school-1-student-1-abc',
      ]);

      await _open(tester, 'Attendance');
      expect(find.text('95%'), findsOneWidget);
      expect(find.text('Absent 1'), findsOneWidget);
      expect(find.text('7 Mangsir'), findsOneWidget);
      expect(api.requests.last.url.queryParameters['student'], '1');
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Fees');
      expect(find.text('Rs. 2,500.00'), findsWidgets);
      expect(find.text('Overdue'), findsOneWidget);
      expect(find.text('Includes late fine'), findsOneWidget);
      expect(find.text('Pay online (eSewa / Khalti)'), findsOneWidget);
      expect(find.byKey(const Key('receipt-pdf-0')), findsOneWidget);
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Results');
      expect(find.text('First Terminal'), findsOneWidget);
      expect(find.text('GPA 3.60'), findsOneWidget);
      await tester.tap(find.text('First Terminal'));
      await tester.pumpAndSettle();
      expect(find.text('Mathematics'), findsOneWidget);
      expect(find.text('92% · A+'), findsOneWidget);
      expect(find.text('Download report card (PDF)'), findsOneWidget);
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Calendar');
      expect(find.text('Mangsir 2083'), findsOneWidget);
      expect(find.text('Chhath'), findsOneWidget);
      expect(find.text('Annual sports day'), findsOneWidget);
      expect(
        find.text('Saturday'),
        findsNothing,
      ); // weekly days off are not listed as events
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Notices');
      expect(find.text('Grade 10 A picnic'), findsOneWidget);
      expect(find.text('For Grade 10 – A'), findsOneWidget);
    },
  );

  testWidgets(
    'a teacher takes roll call; save stays off until everyone is marked',
    (tester) async {
      final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');

      await tester.tap(find.text('Attendance').last);
      await tester.pumpAndSettle();
      expect(find.text('0 of 2 marked'), findsOneWidget);
      await tester.tap(find.text('Grade 10 – A'));
      await tester.pumpAndSettle();

      expect(find.text('2 not marked yet'), findsOneWidget);
      await tester.tap(find.text('All present'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('roll-42-absent')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('save-roll-call')));
      await tester.pumpAndSettle();

      expect(api.savedRollCall?['attendance'], {
        '41': {'status': 'present'},
        '42': {'status': 'absent'},
      });
      expect(
        find.text('Attendance saved. 1 parents were alerted about absences.'),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'the bell opens the inbox: images, links, and class messages for signed-in parents',
    (tester) async {
      await _signedIn(tester, '9801234567', '246810');
      await tester.tap(find.byKey(const Key('notifications-button')));
      await tester.pumpAndSettle();

      expect(find.text('Notifications'), findsOneWidget);
      expect(find.text('Grade 10 A: science fair forms'), findsOneWidget);
      expect(find.text('For Grade 10 – A'), findsOneWidget);
      // Its link goes to another site, so the app doesn't offer to open it.
      expect(find.textContaining('Open link'), findsNothing);
      expect(find.text('School closed tomorrow'), findsOneWidget);
      expect(find.byType(Image), findsWidgets); // the announcement's image
    },
  );

  testWidgets(
    'parents see leave requests; teachers approve the ones waiting for them',
    (tester) async {
      final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
      await _open(tester, 'Leave');

      expect(find.text('Waiting for your decision'), findsOneWidget);
      expect(find.text('Fever'), findsOneWidget);
      expect(find.text('Family wedding'), findsOneWidget);
      expect(find.text('Request leave'), findsOneWidget);

      await tester.tap(find.widgetWithText(FilledButton, 'Approve'));
      await tester.pumpAndSettle();
      expect(
        find.text('Approve Sita Testkumar\'s leave for 3 days?'),
        findsNothing,
      ); // name comes from the fake API
      await tester.enterText(
        find.byKey(const Key('confirm-note')),
        'Get well soon',
      );
      await tester.tap(find.byKey(const Key('confirm-action')));
      await tester.pumpAndSettle();
      expect(api.leaveActions.single, startsWith('/portal/leave/3/decision'));
      expect(api.leaveActions.single, contains('approve'));
      expect(find.text('Leave approved.'), findsOneWidget);
    },
  );

  testWidgets('a parent sees the bus stop, driver contact and borrowed books', (
    tester,
  ) async {
    await _signedIn(tester, '9801234567', '246810');
    await _open(tester, 'Bus');
    expect(find.text('Route 3'), findsOneWidget);
    expect(find.text('Chabahil Chowk'), findsOneWidget);
    expect(find.text('08:15'), findsOneWidget);
    expect(find.textContaining('9841000000'), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();

    await _open(tester, 'Library');
    expect(find.text('Muna Madan'), findsOneWidget);
    expect(find.text('3 days late'), findsOneWidget);
    expect(find.text('Fine Rs. 15.00'), findsOneWidget);
  });

  testWidgets(
    'the Homework and Routine tabs show all homework and the full week directly',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      await tester.tap(find.widgetWithText(AppTabButton, 'Homework'));
      await tester.pumpAndSettle();
      expect(find.text('See all'), findsNothing);
      expect(find.text('Upcoming'), findsOneWidget);
      expect(find.text('Exercise 4.2, Q1–10'), findsOneWidget);
      expect(find.text('Due today'), findsOneWidget);
      expect(find.text('Open attachment'), findsOneWidget);
      expect(find.text('Past'), findsOneWidget);
      expect(find.text('निबन्ध: मेरो विद्यालय'), findsOneWidget);
      // Asks for the selected child's homework.
      expect(
        api.requests.any(
          (r) =>
              r.url.path.endsWith('/homework') &&
              r.url.queryParameters['student'] != null,
        ),
        isTrue,
      );

      await tester.tap(find.widgetWithText(AppTabButton, 'Routine'));
      await tester.pumpAndSettle();
      expect(find.text('Full week'), findsNothing);
      expect(find.byKey(const Key('timetable-day-1')), findsOneWidget);
      expect(find.text('Break'), findsOneWidget);
      await tester.tap(find.byKey(const Key('timetable-day-3')));
      await tester.pumpAndSettle();
      expect(find.text('Science'), findsOneWidget);
      expect(find.textContaining('Room Lab 1'), findsOneWidget);
    },
  );

  testWidgets('a teacher sees their own payslips', (tester) async {
    await _signedIn(tester, 'teacher@everest.np', 'secret');
    await _open(tester, 'Payslips');
    expect(find.text('Kartik 2083'), findsOneWidget);
    expect(find.text('Rs. 38,700.00'), findsOneWidget);
    await tester.tap(find.text('Kartik 2083'));
    await tester.pumpAndSettle();
    expect(
      find.text('Dearness allowance', skipOffstage: false),
      findsNothing,
    ); // shown indented
    expect(find.textContaining('Dearness allowance'), findsOneWidget);
  });

  testWidgets(
    'each payslip shows its own lines, not the latest one\'s under every month',
    (tester) async {
      final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
      Map<String, dynamic> line(
        String key,
        String label,
        String type,
        String f,
      ) => {'key': key, 'label': label, 'type': type, 'amount_formatted': f};
      api.gets['/portal/payslips'] = (_) => _ok({
        'linked': true,
        'breakdown': {'House rent allowance': 'रु 6,000.00'},
        'payslips': [
          {
            'month': 'Mangsir 2083',
            'basic': 'रु 40,000.00',
            'allowances': 'रु 6,000.00',
            'deductions': 'रु 4,000.00',
            'net': 'रु 42,000.00',
            'gross': 'रु 46,000.00',
            'status': 'pending',
            'school_ssf': 'रु 8,000.00',
            'tds_adjusted': true,
            'lines': [
              line('basic_salary', 'Basic salary', 'earning', 'रु 40,000.00'),
              line(
                'hra_allowance',
                'House rent allowance',
                'earning',
                'रु 6,000.00',
              ),
              line('tds', 'Income tax (TDS)', 'deduction', 'रु 4,000.00'),
            ],
          },
          {
            'month': 'Kartik 2083',
            'basic': 'रु 38,000.00',
            'allowances': 'रु 4,500.00',
            'deductions': 'रु 3,800.00',
            'net': 'रु 38,700.00',
            'status': 'paid',
            // No lines: its own breakdown is used, not the top-level (latest) one.
            'breakdown': {
              'Dearness allowance': 'रु 4,500.00',
              'Provident fund': '- रु 3,800.00',
            },
          },
        ],
      });
      await _open(tester, 'Payslips');

      await tester.tap(find.text('Mangsir 2083'));
      await tester.pumpAndSettle();
      expect(find.text('  House rent allowance'), findsOneWidget);
      expect(find.text('  Income tax (TDS)'), findsOneWidget);
      expect(find.text('- रु 4,000.00'), findsWidgets);
      expect(find.text('रु 46,000.00'), findsOneWidget); // gross
      expect(find.text('रु 8,000.00'), findsOneWidget); // the school's SSF
      expect(find.byKey(const Key('payslip-tds-Mangsir 2083')), findsOneWidget);
      expect(find.text('  Basic salary'), findsNothing); // its own row, once
      await tester.tap(find.text('Mangsir 2083'));
      await tester.pumpAndSettle();

      await tester.tap(find.text('Kartik 2083'));
      await tester.pumpAndSettle();
      expect(find.text('  Dearness allowance'), findsOneWidget);
      expect(find.text('  Provident fund'), findsOneWidget);
      expect(find.text('  House rent allowance'), findsNothing);
      expect(find.byKey(const Key('payslip-tds-Kartik 2083')), findsNothing);
    },
  );

  testWidgets('a teacher assigns homework from the app', (tester) async {
    final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
    await tester.tap(find.text('Homework').last);
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('assign-homework')));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('hw-send')));
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Choose the class and subject, and fill in the title and details.',
      ),
      findsOneWidget,
    );

    await tester.tap(find.byKey(const Key('hw-section')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Grade 10 – A').last);
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const ValueKey('hw-subject-5')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Science').last);
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const Key('hw-title')),
      'Light chapter questions',
    );
    await tester.enterText(
      find.byKey(const Key('hw-description')),
      'Answer 1 to 5',
    );
    await tester.ensureVisible(find.byKey(const Key('hw-send')));
    await tester.tap(find.byKey(const Key('hw-send')));
    await tester.pumpAndSettle();

    expect(api.assignedHomework?['section_id'], 5);
    expect(api.assignedHomework?['subject_id'], 11);
    expect(find.text('Homework assigned.'), findsOneWidget);
  });

  testWidgets('a teacher enters marks', (tester) async {
    final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
    await _open(tester, 'Marks');
    await tester.tap(find.byKey(const Key('marks-term')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('First Terminal').last);
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('marks-subject')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Grade 10 – A · Science').last);
    await tester.pumpAndSettle();

    await tester.enterText(find.byKey(const Key('theory-42')), '55');
    await tester.tap(find.byKey(const Key('marks-save')));
    await tester.pumpAndSettle();
    expect(api.savedMarks?['marks']['42']['theory'], 55);
    expect(api.savedMarks?['marks']['41']['theory'], 60);
    expect(find.text('Marks saved for 2 students.'), findsOneWidget);
  });

  testWidgets('an accountant sees the fees overview', (tester) async {
    await _signedIn(tester, 'acc@everest.np', 'secret');
    expect(find.text('Rs. 12,500.00'), findsOneWidget);
    await tester.dragUntilVisible(
      find.text('RC-0101 · Cash · 7 Mangsir 2083'),
      find.byType(ListView).first,
      const Offset(0, -200),
    );
    expect(find.text('Dues by class'), findsOneWidget);
    expect(find.text('RC-0101 · Cash · 7 Mangsir 2083'), findsOneWidget);
  });

  testWidgets(
    'a parent sees hostel and gate passes, and replies to the teacher',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      await _open(tester, 'Hostel');
      expect(find.text('Girls Hostel'), findsOneWidget);
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Gate passes');
      expect(find.text('Dashain'), findsOneWidget);
      await tester.pageBack();
      await tester.pumpAndSettle();

      await _open(tester, 'Messages');
      expect(find.text('Write to Hari Sir about Sita Sharma'), findsOneWidget);
      await tester.tap(find.text('Gita Miss'));
      await tester.pumpAndSettle();
      expect(find.text('Please sign the diary.'), findsOneWidget);
      await tester.enterText(
        find.byKey(const Key('reply')),
        'Signed, thank you.',
      );
      await tester.tap(find.byKey(const Key('send-reply')));
      await tester.pumpAndSettle();
      expect(api.sentMessages, ['Signed, thank you.']);
    },
  );

  testWidgets(
    'a teacher starts a conversation with a parent of their student',
    (tester) async {
      final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
      await _open(tester, 'Messages');
      await tester.tap(find.byKey(const Key('new-message')));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('contact-search')), 'ram');
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('parent-1-7')));
      await tester.pumpAndSettle();
      expect(
        find.text('Message Ram Sharma about Aarav Sharma'),
        findsOneWidget,
      );
      await tester.enterText(
        find.byKey(const Key('compose-message')),
        'Please meet me on Friday.',
      );
      await tester.tap(find.text('Send'));
      await tester.pumpAndSettle();
      expect(api.startedConversations.single, {
        'student': 1,
        'body': 'Please meet me on Friday.',
        'guardian': 7,
      });
    },
  );

  testWidgets('a teacher sends a class notice to parents', (tester) async {
    final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
    await _open(tester, 'Class notice');
    await tester.tap(find.byKey(const Key('notice-section')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Grade 10 A').last);
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('notice-title')), 'Picnic');
    await tester.enterText(
      find.byKey(const Key('notice-body')),
      'Bring lunch on Friday.',
    );
    await tester.ensureVisible(find.byKey(const Key('notice-send')));
    await tester.tap(find.byKey(const Key('notice-send')));
    await tester.pumpAndSettle();
    expect(find.textContaining('Grade 10 A?'), findsOneWidget);
    await tester.tap(find.byKey(const Key('confirm-action')));
    await tester.pumpAndSettle();
    expect(find.text('Notice sent to the class\'s parents.'), findsOneWidget);
    expect(api.broadcasts.single, {
      'section': 4,
      'title': 'Picnic',
      'body': 'Bring lunch on Friday.',
    });
  });

  testWidgets(
    'parent fees show the advance held, TEST receipts, how it was paid and the extra kept',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      // An older server without these fields: nothing extra shows.
      await _open(tester, 'Fees');
      expect(find.byKey(const Key('fees-advance')), findsNothing);
      expect(find.byKey(const Key('receipt-test-0')), findsNothing);
      await tester.pageBack();
      await tester.pumpAndSettle();

      api.gets['/portal/fees'] = (_) => _ok({
        'total_due': 0,
        'total_due_formatted': 'रु 0.00',
        'advance': 150000,
        'advance_formatted': 'रु 1,500.00',
        'dues': [],
        'payments': [
          {
            'receipt_no': 'RC-0100',
            'paid_on_bs': '2083-08-05',
            'amount_formatted': 'रु 4,000.00',
            'method': 'qr',
            'is_pending': false,
            'is_test': true,
            'excess': 150000,
          },
        ],
      });
      await _open(tester, 'Fees');
      expect(find.text('Advance held: रु 1,500.00'), findsOneWidget);
      expect(find.byKey(const Key('receipt-test-0')), findsOneWidget);
      expect(find.text('TEST'), findsOneWidget);
      expect(find.text('QR / wallet'), findsOneWidget);
      expect(find.text('Extra रु 1,500.00 kept as advance'), findsOneWidget);
    },
  );

  testWidgets(
    'the fees screen reloads in place when the app comes back (from the payment page)',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      await _open(tester, 'Fees');
      expect(find.text('Rs. 2,500.00'), findsWidgets);

      // Paid on the eSewa page; the parent switches back to the app.
      api.gets['/portal/fees'] = (_) => _ok({
        'total_due': 0,
        'total_due_formatted': 'Rs. 0.00',
        'dues': [],
        'payments': [],
      });
      tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.paused);
      await tester.pump();
      tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
      await tester.pumpAndSettle();
      expect(find.text('Rs. 0.00'), findsOneWidget);
      expect(find.text('All fees are paid. Thank you!'), findsOneWidget);
    },
  );

  testWidgets(
    'a withheld result says the elective is not chosen yet, not a failing grade',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      api.gets['/portal/results'] = (_) => _ok({
        'terms': [
          {
            'term': 'First Terminal',
            'gpa': null,
            'grade': '–',
            'percent': 0,
            'rank': null,
            'passed': false,
            'withheld': true,
            'missing_electives': ['Optional I'],
            'subjects': [],
          },
        ],
      });
      await _open(tester, 'Results');
      expect(
        find.text('Result withheld: elective subject not chosen yet'),
        findsOneWidget,
      );
      expect(find.text('Still to choose: Optional I'), findsOneWidget);
      expect(find.text('Grade –'), findsNothing);
    },
  );

  testWidgets(
    'an inbox link to the school\'s own site names the site and asks before opening',
    (tester) async {
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      api.gets['/portal/notifications'] = (_) => http.Response.bytes(
        utf8.encode(
          jsonEncode({
            'data': [
              {
                'id': 9,
                'title': 'Science fair forms',
                'body': 'Fill the form by Friday.',
                'type': 'announcement',
                'link_url': 'https://everest.edu.np/forms/fair',
              },
            ],
          }),
        ),
        200,
        headers: {'content-type': 'application/json'},
      );
      await tester.tap(find.byKey(const Key('notifications-button')));
      await tester.pumpAndSettle();
      expect(find.text('Open link · everest.edu.np'), findsOneWidget);

      await tester.tap(find.text('Science fair forms'));
      await tester.pumpAndSettle();
      expect(find.text('Open this link?'), findsOneWidget);
      expect(
        tester
            .widget<Text>(find.byKey(const Key('open-link-destination')))
            .data,
        'everest.edu.np',
      );
      await tester.tap(find.text('Cancel'));
      await tester.pumpAndSettle();
      expect(find.text('Open this link?'), findsNothing);
    },
  );

  testWidgets(
    'a parent\'s everyday shortcuts are on the home grid, not behind More',
    (tester) async {
      await _signedIn(tester, '9801234567', '246810');
      final grid = find.byType(QuickActions);
      for (final label in [
        'Attendance',
        'Fees',
        'Messages',
        'Results',
        'Leave',
      ]) {
        expect(
          find.descendant(of: grid, matching: find.text(label)),
          findsOneWidget,
          reason: label,
        );
      }
      expect(
        find.descendant(of: grid, matching: find.text('More')),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'a long leave reason is one button for screen readers: show more, then less',
    (tester) async {
      final semantics = tester.ensureSemantics();
      final (_, api) = await _signedIn(tester, '9801234567', '246810');
      final reason = List.filled(12, 'Family wedding in Pokhara.').join(' ');
      api.gets['/portal/leave'] = (_) => _ok({
        'mine': [
          {
            'id': 1,
            'type': 'student',
            'name': 'Aarav Sharma',
            'from_bs': '2083-08-10',
            'to_bs': '2083-08-12',
            'days': 3,
            'reason': reason,
            'status': 'pending',
          },
        ],
        'to_review': [],
      });
      await _open(tester, 'Leave');
      final text = find.text(reason);
      expect(
        tester.getSemantics(text),
        matchesSemantics(
          isButton: true,
          hasExpandedState: true,
          isExpanded: false,
          hasTapAction: true,
          onTapHint: 'Show more',
          label: reason,
        ),
      );
      await tester.tap(text);
      await tester.pumpAndSettle();
      expect(
        tester.getSemantics(text),
        matchesSemantics(
          isButton: true,
          hasExpandedState: true,
          isExpanded: true,
          hasTapAction: true,
          onTapHint: 'Show less',
          label: reason,
        ),
      );
      semantics.dispose();
    },
  );
}
