import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs [login] in through the app on a phone-sized screen.
Future<(AppState, FakeApi)> _signedIn(
  WidgetTester tester,
  String login,
  String secret, {
  FakeApi? api,
}) async {
  tester.view.physicalSize = const Size(1170, 2532);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
  api ??= FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await app.signIn(login, secret);
  await tester.pumpAndSettle();
  return (app, api);
}

Future<void> _tapVisible(WidgetTester tester, Finder f) async {
  if (f.evaluate().isEmpty) {
    await tester.scrollUntilVisible(
      f,
      250,
      scrollable: find.byType(Scrollable).first,
    );
  }
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
  await tester.tap(f);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('a teacher checks in and later out from the Today tab', (
    tester,
  ) async {
    final (_, api) = await _signedIn(tester, 'teacher@everest.np', 'secret');
    expect(find.byKey(const Key('check-in-card')), findsOneWidget);
    expect(find.text('Not checked in yet. On time until 10:15.'), findsOne);
    expect(
      find.text('Uses the school\'s clock. Your location is not recorded.'),
      findsOneWidget,
    );

    await tester.tap(find.byKey(const Key('check-in')));
    await tester.pumpAndSettle();
    expect(api.checkedInAt, '09:50');
    expect(find.text('Checked in at 09:50'), findsWidgets); // card and snackbar
    expect(find.widgetWithText(StatusPill, 'Present'), findsOneWidget);

    await tester.tap(find.byKey(const Key('check-out')));
    await tester.pumpAndSettle();
    expect(find.text('Check out now?'), findsOneWidget);
    await tester.tap(find.byKey(const Key('confirm-action')));
    await tester.pumpAndSettle();
    expect(api.checkedOutAt, '16:05');
    expect(find.text('In 09:50 · out 16:05'), findsOneWidget);
    expect(find.byKey(const Key('check-out')), findsNothing);
  });

  testWidgets('cancelling the check-out question changes nothing', (
    tester,
  ) async {
    final api = FakeApi()..checkedInAt = '09:50';
    await _signedIn(tester, 'teacher@everest.np', 'secret', api: api);

    await tester.tap(find.byKey(const Key('check-out')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Cancel'));
    await tester.pumpAndSettle();
    expect(api.checkedOutAt, isNull);
    expect(find.byKey(const Key('check-out')), findsOneWidget);
  });

  testWidgets(
    'the card stays away when the school does not use staff attendance',
    (tester) async {
      final api = FakeApi()
        ..gets['/portal/check-in'] = (_) =>
            http.Response('{"message":"Not Found"}', 404);
      await _signedIn(tester, 'teacher@everest.np', 'secret', api: api);

      expect(find.byKey(const Key('check-in-card')), findsNothing);
    },
  );

  testWidgets('accountants check in from the Fees tab', (tester) async {
    await _signedIn(tester, 'acc@everest.np', 'secret');

    expect(find.byKey(const Key('check-in-card')), findsOneWidget);
    expect(find.byKey(const Key('check-in')), findsOneWidget);
  });

  testWidgets('a school admin sees who has not come yet from the Menu', (
    tester,
  ) async {
    await _signedIn(tester, 'admin@everest.np', 'secret');
    expect(find.byKey(const Key('check-in-card')), findsOneWidget);
    await tester.tap(find.widgetWithText(AppTabButton, 'Menu'));
    await tester.pumpAndSettle();
    await _tapVisible(tester, find.byKey(const Key('menu-staff-attendance')));

    expect(find.text('Staff attendance'), findsWidgets);
    expect(find.text('2 of 5 checked in'), findsOneWidget);
    expect(find.text('Not yet (2)'), findsOneWidget);
    expect(find.text('Maya Gurung'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.byKey(const Key('staff-day-5')),
      250,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Teacher · Checked in at 10:31'), findsOneWidget);
  });
}
