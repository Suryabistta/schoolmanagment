import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/services/network_status.dart';

import 'support/harness.dart';

const _date = '2026-11-23'; // the day the fake roll call is for
const _section = 5;

Future<(AppState, FakeApi, ManualNetworkStatus)> _teacher(
  WidgetTester tester,
) async {
  final api = FakeApi();
  final net = ManualNetworkStatus();
  final app = await schoolState(api, network: net);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await app.signIn('teacher@everest.np', 'secret');
  await tester.pumpAndSettle();
  await tester.tap(find.text('Attendance').last);
  await tester.pumpAndSettle();
  return (app, api, net);
}

Future<void> _openRegister(WidgetTester tester) async {
  await tester.tap(find.text('Grade 10 – A'));
  await tester.pumpAndSettle();
}

bool _selected(WidgetTester tester, String key) =>
    tester.widget<ChoiceChip>(find.byKey(Key(key))).selected;

Map<int, String>? _draft(AppState app) => app.drafts
    .rollCall(AppState.cacheScopeOf(app.account!), _section, _date)
    ?.statuses;

void main() {
  testWidgets(
    'marks are kept as a draft, leaving asks first, and a reopened register restores them',
    (tester) async {
      final (app, _, _) = await _teacher(tester);
      await _openRegister(tester);
      expect(find.byKey(const Key('roll-call-draft-restored')), findsNothing);

      await tester.tap(find.byKey(const Key('roll-41-absent')));
      await tester.pumpAndSettle();
      expect(_draft(app), {41: 'absent'});

      // Back with unsaved marks: asked first; "Keep editing" stays.
      await tester.pageBack();
      await tester.pumpAndSettle();
      expect(find.text('Discard your changes?'), findsOneWidget);
      await tester.tap(find.text('Keep editing'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('save-roll-call')), findsOneWidget);

      // The app goes away without saving (closed, phone restarted)...
      navigatorKey.currentState!.pop();
      await tester.pumpAndSettle();
      // ...and the register comes back with the marks and a note.
      await _openRegister(tester);
      expect(find.byKey(const Key('roll-call-draft-restored')), findsOneWidget);
      expect(_selected(tester, 'roll-41-absent'), isTrue);

      // Discarding on purpose forgets the draft.
      await tester.pageBack();
      await tester.pumpAndSettle();
      await tester.tap(find.text('Discard'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('save-roll-call')), findsNothing);
      expect(_draft(app), isNull);
    },
  );

  testWidgets(
    'a save without network keeps the draft, offers retry, and asks to save when back online',
    (tester) async {
      final (app, api, net) = await _teacher(tester);
      await _openRegister(tester);
      await tester.tap(find.text('All present'));
      await tester.pumpAndSettle();

      api.offline = true;
      await tester.tap(find.byKey(const Key('save-roll-call')));
      await tester.pumpAndSettle();
      expect(api.savedRollCall, isNull);
      expect(find.byKey(const Key('roll-call-offline')), findsOneWidget);
      expect(find.text('Retry'), findsOneWidget);
      expect(find.byKey(const Key('roll-call-waiting')), findsOneWidget);
      expect(_draft(app), {41: 'present', 42: 'present'});

      // The phone reconnects.
      api.offline = false;
      net.set(false);
      await tester.pumpAndSettle();
      net.set(true);
      await tester.pumpAndSettle();
      expect(
        find.text(
          'You\'re back online. Save the attendance for Grade 10 – A now?',
        ),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('roll-call-save-now')));
      await tester.pumpAndSettle();

      expect(api.savedRollCall?['attendance'], {
        '41': {'status': 'present'},
        '42': {'status': 'present'},
      });
      expect(_draft(app), isNull);
      expect(find.byKey(const Key('save-roll-call')), findsNothing);
      expect(
        find.text('Attendance saved. 1 parents were alerted about absences.'),
        findsOneWidget,
      );
    },
  );

  testWidgets('drafts are per account and go when that account signs out', (
    tester,
  ) async {
    final (app, _, _) = await _teacher(tester);
    await _openRegister(tester);
    await tester.tap(find.byKey(const Key('roll-42-late')));
    await tester.pumpAndSettle();
    final teacherScope = AppState.cacheScopeOf(app.account!);
    navigatorKey.currentState!.pop();
    await tester.pumpAndSettle();

    await app.addAccount('admin@everest.np', 'secret');
    await tester.pumpAndSettle();
    expect(
      app.drafts.rollCall(AppState.cacheScopeOf(app.account!), _section, _date),
      isNull,
    );
    expect(app.drafts.rollCall(teacherScope, _section, _date), isNotNull);

    await app.removeAccount(app.accounts.first); // the teacher
    expect(app.drafts.rollCall(teacherScope, _section, _date), isNull);
  });
}
