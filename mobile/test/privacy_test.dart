import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/services/home_screen_widget.dart';
import 'package:school_app/services/response_cache.dart';
import 'package:school_app/services/shared_files.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'support/harness.dart';

void main() {
  test(
    'PrefsResponseCache drops pages saved by older versions on open',
    () async {
      SharedPreferences.setMockInitialValues({
        'cache:https://everest.edu.np/api/v1/portal/id-card': '{"data":{}}',
        'cache_index': ['https://everest.edu.np/api/v1/portal/id-card'],
        'language': 'ne',
      });
      final prefs = await SharedPreferences.getInstance();
      final c = await PrefsResponseCache.open(prefs);
      expect(prefs.getKeys(), {'language'});

      await c.write('account:a https://x/1', 'a1');
      await c.write('account:a https://x/2', 'a2');
      await c.write('account:ab https://x/1', 'ab1');
      await c.write('public https://x/1', 'p1');
      await c.clearPrefix('account:a ');
      expect(await c.read('account:a https://x/1'), isNull);
      expect(await c.read('account:a https://x/2'), isNull);
      expect(await c.read('account:ab https://x/1'), 'ab1');
      expect(await c.read('public https://x/1'), 'p1');
      await c.clear();
      expect(await c.read('public https://x/1'), isNull);
    },
  );

  testWidgets(
    'saved pages are kept per account and deleted with it; a full sign-out deletes all',
    (tester) async {
      final api = FakeApi();
      final cache = MemoryResponseCache();
      final widget = FakeHomeScreenWidget();
      final files = FakeSharedFiles();
      final app = await schoolState(
        api,
        cache: cache,
        homeWidget: widget,
        sharedFiles: files,
      );
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();

      // A parent opens the child's ID card (saved for offline use).
      await app.signIn('9801234567', '246810');
      await tester.pumpAndSettle();
      expect(widget.last, isNotNull); // the "Today" widget shows the child
      final parent = app.account!;
      await app.client!.idCard();
      final parentScope = '${AppState.cacheScopeOf(parent)} ';
      expect(
        cache.keys.where(
          (k) => k.startsWith(parentScope) && k.endsWith('/portal/id-card'),
        ),
        hasLength(1),
      );

      // The teacher at the same school on the same phone can't read it offline.
      await app.addAccount('teacher@everest.np', 'secret');
      await tester.pumpAndSettle();
      await app.client!.timetable(mine: true);
      api.offline = true;
      await expectLater(
        app.client!.idCard(),
        throwsA(
          isA<ApiException>().having((e) => e.isOffline, 'offline', true),
        ),
      );
      api.offline = false;
      final teacherScope = '${AppState.cacheScopeOf(app.account!)} ';
      expect(cache.keys.any((k) => k.startsWith(teacherScope)), isTrue);

      // Signing the parent out of the phone deletes the parent's pages, the widget
      // and any PDFs left for sharing; the teacher's stay.
      final purges = files.purges;
      await app.removeAccount(parent);
      expect(cache.keys.any((k) => k.startsWith(parentScope)), isFalse);
      expect(cache.keys.any((k) => k.startsWith(teacherScope)), isTrue);
      expect(widget.last, isNull);
      expect(files.purges, greaterThan(purges));

      // Full sign-out: nothing saved is left.
      await app.signOut();
      expect(cache.keys, isEmpty);
      expect(files.purges, greaterThan(purges + 1));
    },
  );

  testWidgets('removing the teacher keeps the parent\'s widget', (
    tester,
  ) async {
    final widget = FakeHomeScreenWidget();
    final app = await schoolState(FakeApi(), homeWidget: widget);
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await app.signIn('teacher@everest.np', 'secret');
    await app.addAccount('9801234567', '246810');
    await tester.pumpAndSettle();
    expect(widget.last, isNotNull);
    await app.removeAccount(app.accounts.first); // the teacher
    expect(widget.last, isNotNull);
  });
}
