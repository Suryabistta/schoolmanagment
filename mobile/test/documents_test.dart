import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/widgets/documents.dart';

import 'support/harness.dart';

Future<void> _signIn(WidgetTester tester, String login, String secret) async {
  final app = await schoolState(FakeApi());
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
}

Future<void> _open(WidgetTester tester, String action) async {
  await scrollToShortcuts(tester);
  // Behind "More" only when the shortcut is not on the home grid at all (it may
  // just be scrolled under the see-through bottom bar).
  if (find.text(action).evaluate().isEmpty &&
      find.text('More').evaluate().isNotEmpty) {
    await Scrollable.ensureVisible(
      tester.element(find.text('More').first),
      alignment: 0.5,
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('More').first);
    await tester.pumpAndSettle();
  }
  await Scrollable.ensureVisible(
    tester.element(find.text(action).last),
    alignment: 0.5,
  );
  await tester.pumpAndSettle();
  await tester.tap(find.text(action).last);
  await tester.pumpAndSettle();
}

void main() {
  final shared = <(String, String, String)>[];
  var fail = false;
  setUp(() {
    shared.clear();
    fail = false;
    documentSharer = (url, name, text) async {
      if (fail) throw Exception('offline');
      shared.add((url, name, text));
    };
  });

  testWidgets('a parent shares a fee receipt PDF (to WhatsApp, Viber…)', (
    tester,
  ) async {
    await _signIn(tester, '9801234567', '246810');
    await _open(tester, 'Fees');
    await tester.ensureVisible(find.byKey(const Key('receipt-pdf-0')));
    await tester.tap(find.byKey(const Key('receipt-pdf-0')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('doc-open')), findsOneWidget);
    expect(find.text('WhatsApp, Viber, email…'), findsOneWidget);

    await tester.tap(find.byKey(const Key('doc-share')));
    await tester.pumpAndSettle();
    expect(shared, hasLength(1));
    expect(shared.single.$2, startsWith('receipt-'));
    expect(shared.single.$2, isNot(contains(' ')));
  });

  testWidgets('a failed download says so instead of failing silently', (
    tester,
  ) async {
    await _signIn(tester, '9801234567', '246810');
    await _open(tester, 'Fees');
    fail = true;
    await tester.ensureVisible(find.byKey(const Key('receipt-pdf-0')));
    await tester.tap(find.byKey(const Key('receipt-pdf-0')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('doc-share')));
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Couldn\'t download the PDF. Check your internet and try again.',
      ),
      findsOneWidget,
    );
  });

  testWidgets('a teacher shares a payslip PDF', (tester) async {
    await _signIn(tester, 'teacher@everest.np', 'secret');
    await _open(tester, 'Payslips');
    await tester.tap(find.text('Kartik 2083'));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('Payslip PDF'));
    await tester.tap(find.text('Payslip PDF'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('doc-share')));
    await tester.pumpAndSettle();
    expect(shared.single.$1, contains('/documents/payslip/1'));
    expect(shared.single.$2, 'payslip-Kartik-2083');
  });
}
