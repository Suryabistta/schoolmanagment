import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/settings_screen.dart';
import 'package:school_app/services/push_service.dart';

import 'support/harness.dart';

Future<AppState> _start(
  WidgetTester tester, {
  PushPermission phone = PushPermission.notAsked,
}) async {
  final app = await schoolState(FakeApi());
  (app.push as FakePush).state = phone;
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  return app;
}

Future<void> _signIn(WidgetTester tester) async {
  await tester.enterText(find.byKey(const Key('sign-in-login')), '9801234567');
  await tester.enterText(find.byKey(const Key('sign-in-secret')), '246810');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'notifications are not asked for at start, but once after sign-in, with why',
    (tester) async {
      final app = await _start(tester);
      final push = app.push as FakePush;
      expect(find.byKey(const Key('notifications-ask')), findsNothing);
      expect(push.prompts, 0);

      await _signIn(tester);
      expect(find.byKey(const Key('notifications-ask')), findsOneWidget);
      expect(
        find.text(
          'Get absence alerts, fee reminders and school notices on this phone.',
        ),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('notifications-ask-yes')));
      await tester.pumpAndSettle();
      expect(push.prompts, 1);
      expect(app.settings.notificationsAsked, isTrue);
    },
  );

  testWidgets('"Not now" shows no system prompt and is not asked again', (
    tester,
  ) async {
    final app = await _start(tester);
    await _signIn(tester);
    await tester.tap(find.text('Not now'));
    await tester.pumpAndSettle();
    expect((app.push as FakePush).prompts, 0);
    expect(await app.shouldAskForNotifications(), isFalse);
  });

  testWidgets('a phone that already allows notifications is never asked', (
    tester,
  ) async {
    final app = await _start(tester, phone: PushPermission.allowed);
    await _signIn(tester);
    expect(find.byKey(const Key('notifications-ask')), findsNothing);
    expect((app.push as FakePush).prompts, 0);
  });

  testWidgets(
    'Settings offers to allow notifications while they are off, and says where if refused',
    (tester) async {
      tallView(tester); // the tile clear of the snack bar
      final app = await schoolState(FakeApi());
      final push = app.push as FakePush
        ..state = PushPermission.denied
        ..answer = PushPermission.denied;
      await tester.pumpWidget(harness(const SettingsScreen(), app: app));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('allow-notifications')), findsOneWidget);

      await tester.tap(find.byKey(const Key('allow-notifications')));
      await tester.pumpAndSettle();
      expect(push.prompts, 1);
      expect(
        find.text(
          'Turn on notifications for this app in your phone\'s settings.',
        ),
        findsOneWidget,
      );

      push.answer = PushPermission.allowed;
      await tester.tap(find.byKey(const Key('allow-notifications')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('allow-notifications')), findsNothing);
    },
  );
}
