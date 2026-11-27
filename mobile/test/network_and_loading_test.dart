import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/main.dart';
import 'package:school_app/services/network_status.dart';
import 'package:school_app/widgets/common.dart';
import 'package:school_app/widgets/network_gate.dart';

import 'support/harness.dart';

void main() {
  testWidgets(
    'shows skeleton cards while loading, then a slow-connection note, then the content',
    (tester) async {
      final app = await schoolState(FakeApi());
      final done = Completer<Loaded<String>>();
      await tester.pumpWidget(
        harness(
          Scaffold(
            body: LoadView<String>(
              load: () => done.future,
              builder: (_, s) => ListView(children: [Text(s)]),
            ),
          ),
          app: app,
        ),
      );
      await tester.pump();
      expect(find.byKey(const Key('skeleton')), findsOneWidget);
      expect(find.byType(CircularProgressIndicator), findsNothing);
      expect(find.byKey(const Key('slow-connection')), findsNothing);

      await tester.pump(const Duration(seconds: 9));
      expect(find.byKey(const Key('slow-connection')), findsOneWidget);

      done.complete(const Loaded('Hello'));
      await tester.pumpAndSettle();
      expect(find.text('Hello'), findsOneWidget);
      expect(find.byKey(const Key('skeleton')), findsNothing);
    },
  );

  testWidgets('the skeleton stays still when visual effects are reduced', (
    tester,
  ) async {
    final app = await schoolState(FakeApi(), prefs: {'reduce_effects': true});
    final never = Completer<Loaded<String>>();
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    navigatorKey.currentState!.push(
      MaterialPageRoute<void>(
        builder: (_) => Scaffold(
          body: LoadView<String>(
            load: () => never.future,
            builder: (_, s) => Text(s),
          ),
        ),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.byKey(const Key('skeleton')), findsOneWidget);
    // No running animation: settles even though loading never finishes.
    await tester.pumpAndSettle();
    expect(tester.binding.hasScheduledFrame, isFalse);
    never.complete(const Loaded('x'));
  });

  testWidgets(
    'no network shows a strip on every screen; coming back says so and reloads failed screens',
    (tester) async {
      final net = ManualNetworkStatus();
      final app = await schoolState(FakeApi(), network: net);
      var calls = 0;
      var failing = true;
      await tester.pumpWidget(
        harness(
          NetworkGate(
            child: Scaffold(
              body: LoadView<String>(
                load: () async {
                  calls++;
                  if (failing) throw ApiException('offline', status: 0);
                  return const Loaded('Fresh data');
                },
                builder: (_, s) => ListView(children: [Text(s)]),
              ),
            ),
          ),
          app: app,
        ),
      );
      await tester.pumpAndSettle();
      expect(calls, 1);
      expect(find.byKey(const Key('offline-strip')), findsNothing);

      net.set(false);
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('offline-strip')), findsOneWidget);
      expect(
        find.text('No internet. Showing what\'s saved on this phone.'),
        findsOneWidget,
      );

      failing = false;
      net.set(true);
      await tester.pump();
      await tester.pump();
      expect(find.byKey(const Key('back-online')), findsOneWidget);
      await tester.pumpAndSettle();
      expect(
        calls,
        2,
      ); // reloaded by itself, once (the screen was not rebuilt from scratch)
      expect(find.text('Fresh data'), findsOneWidget);

      await tester.pump(const Duration(seconds: 4));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('back-online')), findsNothing);
    },
  );

  testWidgets('losing and regaining the network keeps the screen you were on', (
    tester,
  ) async {
    final net = ManualNetworkStatus();
    final app = await schoolState(FakeApi(), network: net);
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    navigatorKey.currentState!.push(
      MaterialPageRoute<void>(
        builder: (_) => const Scaffold(body: Text('Deep screen')),
      ),
    );
    await tester.pumpAndSettle();

    net.set(false);
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('offline-strip')), findsOneWidget);
    expect(find.text('Deep screen'), findsOneWidget);

    net.set(true);
    await tester.pump(const Duration(seconds: 4));
    await tester.pumpAndSettle();
    expect(find.text('Deep screen'), findsOneWidget);
    expect(navigatorKey.currentState!.canPop(), isTrue);
  });

  testWidgets(
    'offline, a parent\'s home shows the saved copy and when it was fetched',
    (tester) async {
      final api = FakeApi();
      final app = await schoolState(api);
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('sign-in-login')),
        '9801234567',
      );
      await tester.enterText(find.byKey(const Key('sign-in-secret')), '246810');
      await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('offline-banner')), findsNothing);

      // Opened again without internet: not a blank home.
      api.offline = true;
      await tester.pumpWidget(const SizedBox());
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('offline-banner')), findsOneWidget);
      expect(
        find.textContaining(
          RegExp(r'Offline: showing saved content · Updated \d{1,2}:\d{2}'),
        ),
        findsOneWidget,
      );
      expect(find.byKey(const Key('today-attendance')), findsOneWidget);
    },
  );
}
