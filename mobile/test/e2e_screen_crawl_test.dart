import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';

import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// End-to-end screen crawl: every role signs in, visits every bottom tab and opens every
/// quick action (including those under "More") on a small phone, in English and Nepali,
/// at normal and large system font. Any exception or layout overflow fails the test.
const _roles = {
  'guardian': ('9801234567', '246810'),
  'student': ('2083-0042', '112233'),
  'teacher': ('teacher@everest.np', 'secret'),
  'admin': ('admin@everest.np', 'secret'),
  'accountant': ('acc@everest.np', 'secret'),
  'editor': ('editor@everest.np', 'secret'),
};

/// Like pumpAndSettle, but gives up after a while (some screens refresh on a timer or spin forever).
Future<void> _settle(WidgetTester tester) async {
  for (var i = 0; i < 40; i++) {
    await tester.pump(const Duration(milliseconds: 100));
    if (!tester.binding.hasScheduledFrame) return;
  }
}

void main() {
  for (final role in _roles.entries) {
    for (final lang in ['en', 'ne']) {
      for (final scale in [1.0, 1.6]) {
        testWidgets(
          '${role.key} · $lang · font ×$scale: every screen opens cleanly',
          (tester) async {
            // A small Android phone (360×740 dp).
            tester.view.physicalSize = const Size(1080, 2220);
            tester.view.devicePixelRatio = 3.0;
            tester.platformDispatcher.textScaleFactorTestValue = scale;
            addTearDown(tester.view.reset);
            addTearDown(
              tester.platformDispatcher.clearTextScaleFactorTestValue,
            );

            final problems = <String>[];
            var where = 'sign-in';
            final previous = FlutterError.onError;
            FlutterError.onError = (d) {
              final at =
                  RegExp(
                    r'lib/[\w/]+\.dart:\d+',
                  ).firstMatch(d.toString())?.group(0) ??
                  '?';
              problems.add(
                '[$where] ${d.exceptionAsString().split('\n').first} @ $at',
              );
            };

            final api = FakeApi();
            final app = await schoolState(api, prefs: {'language': lang});
            await tester.pumpWidget(
              ChangeNotifierProvider.value(
                value: app,
                child: const SchoolApp(),
              ),
            );
            await _settle(tester);
            await tester.enterText(
              find.byKey(const Key('sign-in-login')),
              role.value.$1,
            );
            await tester.enterText(
              find.byKey(const Key('sign-in-secret')),
              role.value.$2,
            );
            // Students: an admission number needs the school.
            if (find.byKey(const Key('sign-in-school')).evaluate().isNotEmpty) {
              where = 'school picker';
              await tester.ensureVisible(
                find.byKey(const Key('sign-in-school')),
              );
              await tester.tap(find.byKey(const Key('sign-in-school')));
              await _settle(tester);
              await tester.tap(find.byKey(const Key('school-everest')));
              await _settle(tester);
              where = 'sign-in';
            }
            await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
            await tester.tap(find.byKey(const Key('sign-in-submit')));
            await _settle(tester);
            expect(
              app.account,
              isNotNull,
              reason: 'sign-in failed for ${role.key}',
            );

            // Bottom tabs.
            final tabs = find.byType(AppTabButton);
            final tabCount = tabs.evaluate().length;
            for (var i = 0; i < tabCount; i++) {
              where = 'tab $i';
              await tester.tap(find.byType(AppTabButton).at(i));
              await _settle(tester);
            }
            if (tabCount > 0) {
              await tester.tap(find.byType(AppTabButton).first);
              await _settle(tester);
            }

            // Every quick action, including the ones behind "More".
            final quick = find.byType(QuickActions);
            final actions = quick.evaluate().isEmpty
                ? <QuickAction>[]
                : tester.widget<QuickActions>(quick.first).actions;
            final nav = Navigator.of(
              tester.element(
                quick.evaluate().isEmpty
                    ? find.byType(Scaffold).first
                    : quick.first,
              ),
            );
            for (final a in actions) {
              where = a.label;
              debugPrint('CRAWL ${role.key} $lang $scale → ${a.label}');
              nav.push(MaterialPageRoute<void>(builder: (_) => a.screen()));
              await _settle(tester);
              // Scroll to the bottom so lazily built rows are laid out too.
              final scrollable = find.byType(Scrollable);
              if (scrollable.evaluate().isNotEmpty) {
                await tester.fling(
                  scrollable.first,
                  const Offset(0, -2000),
                  3000,
                );
                await _settle(tester);
              }
              nav.pop();
              await _settle(tester);
            }

            // School admin: every row of the Menu tab, and a student's profile.
            if (role.key == 'admin') {
              try {
                final tabs = find.byType(AppTabButton);
                await tester.tap(tabs.at(3)); // Menu
                await _settle(tester);
                final list = find.byType(Scrollable).first;
                final keys = <Key>[];
                // Rows build lazily: scroll through the menu collecting them.
                for (var i = 0; i < 12; i++) {
                  for (final e in find.byType(MenuRow).evaluate()) {
                    final k = e.widget.key;
                    if (k != null && !keys.contains(k)) keys.add(k);
                  }
                  await tester.drag(list, const Offset(0, -300));
                  await _settle(tester);
                }
                for (final k in keys) {
                  where = '$k';
                  // Back to the top, then down to the row.
                  await tester.drag(list, const Offset(0, 4000));
                  await _settle(tester);
                  await tester.scrollUntilVisible(
                    find.byKey(k),
                    200,
                    scrollable: list,
                  );
                  await tester.ensureVisible(find.byKey(k));
                  await _settle(tester);
                  await tester.tap(find.byKey(k));
                  await _settle(tester);
                  final inner = find.byType(Scrollable);
                  if (inner.evaluate().isNotEmpty) {
                    await tester.fling(
                      inner.first,
                      const Offset(0, -2000),
                      3000,
                    );
                    await _settle(tester);
                  }
                  await tester.tap(find.byType(BackButton).first);
                  await _settle(tester);
                }
                expect(keys.length, greaterThan(8));

                where = 'people';
                await tester.tap(tabs.at(1));
                await _settle(tester);
                await tester.tap(find.byKey(const Key('student-101')));
                await _settle(tester);
                where = 'student profile';
                await tester.fling(
                  find.byType(Scrollable).first,
                  const Offset(0, -2000),
                  3000,
                );
                await _settle(tester);
                await tester.tap(find.byType(BackButton).first);
                await _settle(tester);
                await tester.tap(find.byKey(const Key('segment-staff')));
                await _settle(tester);
              } catch (e) {
                problems.add('[$where] $e');
              }
            }

            FlutterError.onError = previous;
            expect(problems, isEmpty, reason: problems.toSet().join('\n'));
            expect(actions.length + tabCount, greaterThan(0));
          },
          timeout: const Timeout(Duration(seconds: 90)),
        );
      }
    }
  }
}
