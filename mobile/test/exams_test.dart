import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/exams_screen.dart';
import 'package:school_app/widgets/documents.dart';

import 'support/harness.dart';

void main() {
  testWidgets(
    'a parent sees the exam countdown, the routine and shares the admit card',
    (tester) async {
      final shared = <String>[];
      documentSharer = (url, name, text) async => shared.add('$name $url');
      final app = await schoolState(FakeApi());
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

      // Countdown on the Today tab (under the child's card and the shortcuts).
      await tester.scrollUntilVisible(
        find.byKey(const Key('exam-countdown')),
        250,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('exam-countdown')), findsOneWidget);
      expect(find.text('Next exam · Second Terminal'), findsOneWidget);
      expect(find.text('5'), findsOneWidget);

      await tester.tap(find.byKey(const Key('exam-countdown')));
      await tester.pumpAndSettle();
      expect(find.text('Exams'), findsOneWidget);
      expect(find.text('Mathematics'), findsOneWidget);
      expect(find.textContaining('Room Hall A'), findsOneWidget);
      expect(
        find.text('Finished'),
        findsOneWidget,
      ); // First Terminal, no admit card

      await tester.tap(find.text('Admit card'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('doc-share')));
      await tester.pumpAndSettle();
      expect(
        shared.single,
        startsWith(
          'admit-card-Second-Terminal https://everest.test/documents/admit-card/',
        ),
      );
    },
  );

  // Papers today and tomorrow carry a pill; at large system fonts on a small phone the
  // card used to overflow (the date chip was a fixed 54 px).
  for (final lang in ['en', 'ne']) {
    for (final scale in [1.0, 1.6, 2.0]) {
      testWidgets('exam cards fit a small phone · $lang · font ×$scale', (
        tester,
      ) async {
        tester.view.physicalSize = const Size(1080, 2220);
        tester.view.devicePixelRatio = 3.0;
        tester.platformDispatcher.textScaleFactorTestValue = scale;
        addTearDown(tester.view.reset);
        addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
        String iso(int days) {
          final d = DateTime.now().add(Duration(days: days));
          return '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
        }

        Map<String, dynamic> paper(int days, String subject) => {
          'date': iso(days),
          'date_bs': '2083-08-1$days',
          'day': 'Wednesday',
          'subject': subject,
          'starts_at': '10:00',
          'ends_at': '13:00',
          'room': 'Hall A',
        };
        final api = FakeApi();
        api.gets['/portal/exams'] = (_) => http.Response.bytes(
          utf8.encode(
            jsonEncode({
              'data': [
                {
                  'id': 2,
                  'name': 'Second Terminal',
                  'finished': false,
                  'admit_card_url': null,
                  'papers': [
                    paper(0, 'Optional Mathematics'),
                    paper(1, 'Computer Science'),
                    paper(3, 'Nepali'),
                  ],
                },
              ],
            }),
          ),
          200,
          headers: {'content-type': 'application/json'},
        );
        final app = await schoolState(api, prefs: {'language': lang});
        await app.signIn('9801234567', '246810');
        await tester.pumpWidget(
          harness(const ExamsScreen(), app: app, locale: Locale(lang)),
        );
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull);
        expect(
          find.text(lang == 'en' ? 'Exam tomorrow' : 'भोलि परीक्षा'),
          findsOneWidget,
        );
      });
    }
  }
}
