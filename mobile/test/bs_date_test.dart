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
}
