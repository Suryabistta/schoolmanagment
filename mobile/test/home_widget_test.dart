import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/main.dart';
import 'package:school_app/services/home_screen_widget.dart';

import 'support/harness.dart';

void main() {
  testWidgets(
    'the "Today" widget shows the child\'s day, hides it under the app lock, and clears on sign-out',
    (tester) async {
      final widget = FakeHomeScreenWidget();
      final auth = FakeDeviceAuth(supported: true);
      final app = await schoolState(
        FakeApi(),
        homeWidget: widget,
        auth: auth,
        prefs: {'app_lock_offered': true},
      );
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

      final d = widget.last!;
      expect(d.title, startsWith('Aarav Sharma · '));
      expect(d.attendance, 'Aarav was marked absent today');
      expect(d.fees, 'Fees overdue: Rs. 2,500.00');
      expect(d.exam, 'Mathematics exam in 5 days');
      expect(widget.hidden, isFalse);

      // Home screens are visible without unlocking: with the app lock on, details are hidden.
      await app.setAppLock(true, reason: 'x');
      expect(widget.hidden, isTrue);
      expect(widget.lines.values.join(' '), isNot(contains('Aarav')));
      expect(widget.lines['title'], isNotEmpty); // the school
      await app.setAppLock(false, reason: 'x');
      expect(widget.hidden, isFalse);

      await app.signOut();
      expect(widget.last, isNull);
    },
  );

  testWidgets('teachers do not fill the parents\' widget', (tester) async {
    final widget = FakeHomeScreenWidget();
    final app = await schoolState(FakeApi(), homeWidget: widget);
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const Key('sign-in-login')),
      'teacher@everest.np',
    );
    await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
    await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
    await tester.tap(find.byKey(const Key('sign-in-submit')));
    await tester.pumpAndSettle();
    expect(widget.updates, 0);
  });
}
