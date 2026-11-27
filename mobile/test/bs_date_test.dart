import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/l10n/app_localizations.dart';
import 'package:school_app/widgets/bs_date.dart';

void main() {
  testWidgets('shows dates in Bikram Sambat, in the UI language', (
    tester,
  ) async {
    late String en, ne;
    Widget app(Locale locale, void Function(BuildContext) read) => MaterialApp(
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      home: Builder(
        builder: (c) {
          read(c);
          return const SizedBox();
        },
      ),
    );
    await tester.pumpWidget(
      app(
        const Locale('en'),
        (c) => en = bsDateLabel(c, DateTime(2026, 11, 23)),
      ),
    );
    await tester.pumpWidget(
      app(
        const Locale('ne'),
        (c) => ne = bsDateLabel(c, DateTime(2026, 11, 23)),
      ),
    );
    await tester.pumpAndSettle();
    expect(en, contains('2083'));
    expect(ne, contains('२०८३'));
  });

  testWidgets('portal BS dates read as words; anything else is left as is', (
    tester,
  ) async {
    late List<String> en, ne;
    Widget app(Locale locale, void Function(BuildContext) read) => MaterialApp(
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      home: Builder(
        builder: (c) {
          read(c);
          return const SizedBox();
        },
      ),
    );
    await tester.pumpWidget(
      app(
        const Locale('en'),
        (c) => en = [
          bsText(c, '2083-08-05'),
          bsText(c, '2083-06-20 10:00'),
          bsText(c, '2083-08-12', pattern: 'd'),
          bsText(c, '2083-08-12', pattern: 'MMMM'),
          bsText(c, null),
          bsText(c, '10:00'),
          bsText(c, 'Yesterday'),
        ],
      ),
    );
    await tester.pumpWidget(
      app(const Locale('ne'), (c) => ne = [bsText(c, '2083-08-05')]),
    );
    await tester.pumpAndSettle();
    expect(en, [
      '5 Mangsir 2083',
      '20 Ashwin 2083, 10:00',
      '12',
      'Mangsir',
      '',
      '10:00',
      'Yesterday',
    ]);
    expect(ne, ['५ मंसिर २०८३']);
  });
}
