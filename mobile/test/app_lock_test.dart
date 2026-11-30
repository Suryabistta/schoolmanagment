import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/settings_screen.dart';
import 'package:school_app/services/screen_privacy.dart';

import 'support/harness.dart';

Future<AppState> _signIn(
  WidgetTester tester,
  FakeDeviceAuth auth, {
  Map<String, Object> prefs = const {},
  FakeScreenPrivacy? screenPrivacy,
}) async {
  final app = await schoolState(
    FakeApi(),
    prefs: prefs,
    auth: auth,
    screenPrivacy: screenPrivacy,
  );
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), '9801234567');
  await tester.enterText(find.byKey(const Key('sign-in-secret')), '246810');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return app;
}

Future<void> _lifecycle(WidgetTester tester, AppLifecycleState s) async {
  tester.binding.handleAppLifecycleStateChanged(s);
  await tester.pumpAndSettle();
}

final _lockScreen = find.byKey(const Key('app-lock-screen'));

void main() {
  testWidgets(
    'after the first sign-in the app offers the lock once; yes needs one fingerprint',
    (tester) async {
      final auth = FakeDeviceAuth(supported: true);
      final app = await _signIn(tester, auth);

      expect(find.text('Lock the app?'), findsOneWidget);
      await tester.tap(find.byKey(const Key('app-lock-offer-yes')));
      await tester.pumpAndSettle();
      expect(app.appLock, isTrue);
      expect(auth.reasons, ['Confirm it\'s you to turn on the app lock']);
      expect(_lockScreen, findsNothing); // just proved it's them
    },
  );

  testWidgets('no offer on phones without a fingerprint, face or screen lock', (
    tester,
  ) async {
    final app = await _signIn(tester, FakeDeviceAuth());
    expect(find.text('Lock the app?'), findsNothing);
    expect(app.appLock, isFalse);
  });

  testWidgets(
    'hides the screen in recent apps and locks again after the chosen time',
    (tester) async {
      final auth = FakeDeviceAuth(supported: true);
      await _signIn(
        tester,
        auth,
        prefs: {
          'app_lock': true,
          'app_lock_offered': true,
          'lock_after_seconds': 0,
        },
      );
      // Locked on sign-in too, unlocked by the automatic prompt.
      expect(_lockScreen, findsNothing);
      final before = auth.reasons.length;

      // Leaving the app covers it (no marks or fees in the app switcher).
      await _lifecycle(tester, AppLifecycleState.inactive);
      expect(_lockScreen, findsOneWidget);
      expect(find.byKey(const Key('app-unlock')), findsNothing);

      // Coming back asks again ("immediately" setting); a refused prompt stays locked.
      auth.approve = false;
      await _lifecycle(tester, AppLifecycleState.resumed);
      expect(auth.reasons.length, before + 1);
      expect(find.byKey(const Key('app-unlock')), findsOneWidget);

      auth.approve = true;
      await tester.tap(find.byKey(const Key('app-unlock')));
      await tester.pumpAndSettle();
      expect(_lockScreen, findsNothing);
    },
  );

  testWidgets(
    'a quick switch away does not re-lock when the delay is a minute',
    (tester) async {
      final auth = FakeDeviceAuth(supported: true);
      await _signIn(
        tester,
        auth,
        prefs: {
          'app_lock': true,
          'app_lock_offered': true,
          'lock_after_seconds': 60,
        },
      );
      final before = auth.reasons.length;
      await _lifecycle(tester, AppLifecycleState.inactive);
      await _lifecycle(tester, AppLifecycleState.resumed);
      expect(_lockScreen, findsNothing);
      expect(auth.reasons.length, before);
    },
  );

  testWidgets('the lock screen can sign out instead', (tester) async {
    final auth = FakeDeviceAuth(supported: true, approve: false);
    final app = await _signIn(
      tester,
      auth,
      prefs: {'app_lock': true, 'app_lock_offered': true},
    );
    expect(find.byKey(const Key('app-unlock')), findsOneWidget);
    await tester.tap(find.text('Sign out'));
    await tester.pumpAndSettle();
    expect(app.signedIn, isFalse);
    expect(_lockScreen, findsNothing);
  });

  testWidgets('Settings turns the lock on only after a successful check', (
    tester,
  ) async {
    final auth = FakeDeviceAuth(supported: false);
    final app = await _signIn(tester, auth);
    navigatorKey.currentState!.push(
      MaterialPageRoute<void>(builder: (_) => const SettingsScreen()),
    );
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.byKey(const Key('app-lock')), 200);
    await tester.tap(find.byKey(const Key('app-lock')));
    await tester.pumpAndSettle();
    expect(app.appLock, isFalse);
    expect(
      find.text(
        'Set up a fingerprint, face or screen lock on this phone first.',
      ),
      findsOneWidget,
    );

    auth.supported = true;
    await tester.tap(find.byKey(const Key('app-lock')));
    await tester.pumpAndSettle();
    expect(app.appLock, isTrue);
    expect(find.byKey(const Key('lock-after')), findsOneWidget);
  });

  testWidgets('paying fees asks for the fingerprint when the lock is on', (
    tester,
  ) async {
    final auth = FakeDeviceAuth(supported: true);
    final app = await _signIn(
      tester,
      auth,
      prefs: {'app_lock': true, 'app_lock_offered': true},
    );
    expect(await app.confirmIdentity('x'), isTrue);
    auth.approve = false;
    expect(await app.confirmIdentity('x'), isFalse);
    auth.approve = true;
    await app.setAppLock(false, reason: 'x');
    auth.approve = false;
    expect(await app.confirmIdentity('x'), isTrue); // lock off: no prompt
  });

  testWidgets('turning the lock off needs the fingerprint too', (tester) async {
    final auth = FakeDeviceAuth(supported: true);
    final app = await _signIn(
      tester,
      auth,
      prefs: {'app_lock': true, 'app_lock_offered': true},
    );
    navigatorKey.currentState!.push(
      MaterialPageRoute<void>(builder: (_) => const SettingsScreen()),
    );
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.byKey(const Key('app-lock')), 200);

    // Someone else holding the unlocked phone can't switch it off.
    auth.approve = false;
    await tester.tap(find.byKey(const Key('app-lock')));
    await tester.pumpAndSettle();
    expect(app.appLock, isTrue);
    expect(auth.reasons.last, 'Confirm it\'s you to turn off the app lock');

    auth.approve = true;
    await tester.tap(find.byKey(const Key('app-lock')));
    await tester.pumpAndSettle();
    expect(app.appLock, isFalse);
  });

  testWidgets(
    'while locked, TalkBack and touches cannot reach the app underneath',
    (tester) async {
      final semantics = tester.ensureSemantics();
      final auth = FakeDeviceAuth(supported: true, approve: false);
      await _signIn(
        tester,
        auth,
        prefs: {'app_lock': true, 'app_lock_offered': true},
      );
      expect(_lockScreen, findsOneWidget);
      // The portal is built underneath, but a screen reader can't read it...
      expect(find.textContaining('Namaste, Ram'), findsWidgets);
      expect(find.bySemanticsLabel(RegExp('Namaste, Ram')), findsNothing);
      expect(find.bySemanticsLabel('Unlock'), findsOneWidget);
      // ...and nothing there takes a tap or keyboard focus.
      final content = find.byKey(const Key('app-lock-content'));
      expect(tester.widget<ExcludeSemantics>(content).excluding, isTrue);
      expect(
        tester
            .widget<IgnorePointer>(
              find
                  .descendant(of: content, matching: find.byType(IgnorePointer))
                  .first,
            )
            .ignoring,
        isTrue,
      );

      auth.approve = true;
      await tester.tap(find.byKey(const Key('app-unlock')));
      await tester.pumpAndSettle();
      expect(_lockScreen, findsNothing);
      expect(find.bySemanticsLabel(RegExp('Namaste, Ram')), findsWidgets);
      expect(tester.widget<ExcludeSemantics>(content).excluding, isFalse);
      semantics.dispose();
    },
  );

  testWidgets(
    'screenshots and the recents preview are blocked while the lock guards an account',
    (tester) async {
      final privacy = FakeScreenPrivacy();
      final auth = FakeDeviceAuth(supported: true);
      final app = await _signIn(
        tester,
        auth,
        prefs: {'app_lock_offered': true},
        screenPrivacy: privacy,
      );
      expect(privacy.secure, isFalse); // lock off

      await app.setAppLock(true, reason: 'x');
      await tester.pumpAndSettle();
      expect(privacy.secure, isTrue);

      await app.signOut();
      await tester.pumpAndSettle();
      expect(privacy.secure, isFalse); // nobody signed in: nothing to hide
      expect(privacy.calls, [false, true, false]);
    },
  );
}
