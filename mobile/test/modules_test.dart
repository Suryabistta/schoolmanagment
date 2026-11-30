import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/engagement_screens.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';
import 'package:school_app/services/home_screen_widget.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Parent–teacher messages (`chat`), meetings (`meetings`) and permission slips
/// (`permission_slips`) are modules of their own: a school without one shows no entry for it.

/// Signs [login] in on a tall phone screen (every row built), at a school without the
/// modules in [off].
Future<FakeApi> _signIn(
  WidgetTester tester,
  String login,
  String secret, {
  Set<String> off = const {},
  FakeHomeScreenWidget? homeWidget,
}) async {
  tester.view.physicalSize = const Size(1080, 8000);
  tester.view.devicePixelRatio = 2.0;
  addTearDown(tester.view.reset);
  final api = FakeApi()..featuresOff.addAll(off);
  final app = await schoolState(api, homeWidget: homeWidget);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return api;
}

/// Labels of the home screen's shortcuts, also those behind "More".
Future<List<String>> _shortcuts(WidgetTester tester) async {
  await scrollToShortcuts(tester);
  return [
    for (final a
        in tester.widget<QuickActions>(find.byType(QuickActions).first).actions)
      a.label,
  ];
}

Future<void> _tab(WidgetTester tester, String label) async {
  await tester.tap(find.widgetWithText(AppTabButton, label));
  await tester.pumpAndSettle();
}

void main() {
  group('parents', () {
    testWidgets('get Messages only when the school uses them', (tester) async {
      await _signIn(tester, '9801234567', '246810');
      expect(await _shortcuts(tester), contains('Messages'));

      await _signIn(tester, '9801234567', '246810', off: {'chat'});
      final shortcuts = await _shortcuts(tester);
      expect(shortcuts, isNot(contains('Messages')));
      expect(shortcuts, contains('Forms & meetings'));
    });

    testWidgets('see only the parts of Forms & meetings the school uses', (
      tester,
    ) async {
      final api = await _signIn(
        tester,
        '9801234567',
        '246810',
        off: {'meetings'},
      );
      await scrollToShortcuts(tester);
      await tester.tap(find.text('Forms & meetings').last);
      await tester.pumpAndSettle();

      expect(find.byType(FormsMeetingsScreen), findsOneWidget);
      expect(find.textContaining('Permission slips'), findsOneWidget);
      expect(find.text('Parent–teacher meetings'), findsNothing);
      expect(
        api.requests.where((r) => r.url.path.endsWith('/portal/meetings')),
        isEmpty,
      );
    });

    testWidgets('get no Forms & meetings when the school uses none of them', (
      tester,
    ) async {
      await _signIn(
        tester,
        '9801234567',
        '246810',
        off: {'permission_slips', 'meetings', 'events', 'event_replies'},
      );
      expect(await _shortcuts(tester), isNot(contains('Forms & meetings')));
    });
  });

  testWidgets(
    'teachers get Messages and Meetings only when the school uses them',
    (tester) async {
      await _signIn(tester, 'teacher@everest.np', 'secret');
      expect(await _shortcuts(tester), containsAll(['Messages', 'Meetings']));

      final homeWidget = FakeHomeScreenWidget();
      await _signIn(
        tester,
        'teacher@everest.np',
        'secret',
        off: {'chat', 'meetings'},
        homeWidget: homeWidget,
      );
      final shortcuts = await _shortcuts(tester);
      expect(shortcuts, isNot(contains('Messages')));
      expect(shortcuts, isNot(contains('Meetings')));
      // The home-screen widget has no messages line either.
      expect(homeWidget.staff!.rowFor('timetable'), isNotNull);
      expect(homeWidget.staff!.rowFor('messages'), isNull);
    },
  );

  group('admins', () {
    const entries = [
      Key('attention-messages'),
      Key('inbox-messages'),
      Key('menu-messages'),
      Key('menu-meetings'),
      Key('menu-slips'),
    ];

    /// Which of [entries] the admin's Home, Inbox and Menu tabs show.
    Future<List<Key>> shown(WidgetTester tester) async {
      final found = <Key>[];
      void look() => found.addAll([
        for (final k in entries)
          if (find.byKey(k).evaluate().isNotEmpty) k,
      ]);
      look();
      await _tab(tester, 'Inbox');
      look();
      await _tab(tester, 'Menu');
      look();
      return found;
    }

    testWidgets('see messages, meetings and slips when the school uses them', (
      tester,
    ) async {
      await _signIn(tester, 'admin@everest.np', 'secret');
      expect(await _shortcuts(tester), contains('Messages'));
      expect(await shown(tester), entries);
    });

    testWidgets('see none of them when the school does not', (tester) async {
      await _signIn(
        tester,
        'admin@everest.np',
        'secret',
        off: {'chat', 'meetings', 'permission_slips'},
      );
      expect(await _shortcuts(tester), isNot(contains('Messages')));
      expect(await shown(tester), isEmpty);
      expect(find.byKey(const Key('menu-calendar')), findsOneWidget);
    });
  });
}
