import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

void main() {
  testWidgets('a parent shows the child\'s digital ID card with a signed QR', (
    tester,
  ) async {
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

    if (find.text('ID card').hitTestable().evaluate().isEmpty) {
      await tester.ensureVisible(find.text('More').first);
      await tester.tap(find.text('More').first);
      await tester.pumpAndSettle();
    }
    await tester.ensureVisible(find.text('ID card').last);
    await tester.tap(find.text('ID card').last);
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('id-card')), findsOneWidget);
    expect(find.text('Aarav Sharma'), findsOneWidget);
    expect(find.text('आरव शर्मा'), findsOneWidget);
    expect(find.text('Grade 10 – A'), findsOneWidget);
    expect(find.text('O+'), findsOneWidget);
    expect(find.text('Valid 2083'), findsOneWidget);
    final qr = tester.widget<QrImageView>(find.byKey(const Key('id-card-qr')));
    expect(
      api.requests.any((r) => r.url.path.endsWith('/portal/id-card')),
      isTrue,
    );
    expect(qr, isNotNull);
  });
}
