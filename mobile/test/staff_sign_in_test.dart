import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';

import 'support/harness.dart';

Future<(AppState, FakeApi)> _start(WidgetTester tester) async {
  tallView(tester);
  final api = FakeApi();
  final app = await schoolState(api);
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  return (app, api);
}

Future<void> _type(WidgetTester tester, String login, String secret) async {
  await tester.enterText(find.byKey(const Key('sign-in-login')), login);
  await tester.enterText(find.byKey(const Key('sign-in-secret')), secret);
  await tester.pumpAndSettle();
}

Future<void> _submit(WidgetTester tester) async {
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
}

/// The keyboard type of each new input connection since [TestTextInput.log] was cleared.
/// Only a new connection makes Android keyboards (Samsung's among them) change layout:
/// they ignore a changed type sent to the connection already open.
List<String> _openedKeyboards(WidgetTester tester) => [
  for (final c in tester.testTextInput.log)
    if (c.method == 'TextInput.setClient')
      (((c.arguments as List)[1] as Map)['inputType'] as Map)['name'] as String,
];

void main() {
  testWidgets(
    'two-factor sign-in asks for the code, says when it is wrong, then signs in',
    (tester) async {
      final (app, api) = await _start(tester);
      expect(find.byKey(const Key('sign-in-code')), findsNothing);

      await _type(tester, FakeApi.twoFactorLogin, 'secret');
      await _submit(tester);
      expect(find.byKey(const Key('sign-in-code')), findsOneWidget);
      expect(find.byKey(const Key('sign-in-error')), findsNothing);
      expect(app.signedIn, isFalse);
      expect(api.logins.single.containsKey('code'), isFalse);

      await tester.enterText(find.byKey(const Key('sign-in-code')), '000000');
      await _submit(tester);
      expect(
        find.text(
          'That code did not work. Check your authenticator app and try again.',
        ),
        findsOneWidget,
      );
      expect(app.signedIn, isFalse);

      await tester.enterText(find.byKey(const Key('sign-in-code')), '123456');
      await _submit(tester);
      expect(app.signedIn, isTrue);
      expect(api.logins.last, {
        'login': FakeApi.twoFactorLogin,
        'secret': 'secret',
        'device': 'Mobile app',
        'code': '123456',
      });
    },
  );

  testWidgets('a recovery code works too; another login drops the code field', (
    tester,
  ) async {
    final (app, _) = await _start(tester);
    await _type(tester, FakeApi.twoFactorLogin, 'secret');
    await _submit(tester);

    // An empty code isn't sent.
    await _submit(tester);
    expect(
      find.text('Enter the 6-digit code from your authenticator app.'),
      findsOneWidget,
    );

    await tester.enterText(find.byKey(const Key('sign-in-login')), 'x@y.np');
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('sign-in-code')), findsNothing);

    await _type(tester, FakeApi.twoFactorLogin, 'secret');
    await _submit(tester);
    await tester.tap(find.byKey(const Key('sign-in-code-keyboard')));
    await tester.enterText(
      find.byKey(const Key('sign-in-code')),
      'ab3d9-x7k2p',
    );
    await _submit(tester);
    expect(app.signedIn, isTrue);
  });

  testWidgets(
    'a temporary password shows why and offers the school\'s sign-in page',
    (tester) async {
      final (app, _) = await _start(tester);
      await _type(tester, FakeApi.temporaryPasswordLogin, 'secret');
      await _submit(tester);
      expect(app.signedIn, isFalse);
      expect(
        find.text(
          'Set a new password on the school website first, then sign in to the app.',
        ),
        findsOneWidget,
      );
      expect(find.byKey(const Key('sign-in-open-website')), findsOneWidget);

      // Plain wrong details: the one generic message, no website button.
      await _type(tester, 'teacher@everest.np', 'wrong');
      await _submit(tester);
      expect(
        find.text('Those details did not match. Check them and try again.'),
        findsOneWidget,
      );
      expect(find.byKey(const Key('sign-in-open-website')), findsNothing);
    },
  );

  testWidgets('ABC opens the email keyboard, even while typing', (
    tester,
  ) async {
    await _start(tester);
    // One field for everyone: no Parent / Student / Staff choice to make first.
    expect(find.byKey(const Key('sign-in-role-staff')), findsNothing);
    await tester.showKeyboard(find.byKey(const Key('sign-in-login')));
    expect(_openedKeyboards(tester), ['TextInputType.phone']);

    tester.testTextInput.log.clear();
    await tester.tap(find.byKey(const Key('sign-in-keyboard')));
    await tester.pumpAndSettle();
    expect(_openedKeyboards(tester), ['TextInputType.emailAddress']);

    // "123": the phone pad again.
    tester.testTextInput.log.clear();
    await tester.tap(find.byKey(const Key('sign-in-keyboard')));
    await tester.pumpAndSettle();
    expect(_openedKeyboards(tester), ['TextInputType.phone']);
  });

  testWidgets('ABC on the code field opens the letter keyboard', (
    tester,
  ) async {
    await _start(tester);
    await _type(tester, FakeApi.twoFactorLogin, 'secret');
    await _submit(tester);

    tester.testTextInput.log.clear();
    await tester.tap(find.byKey(const Key('sign-in-code-keyboard')));
    await tester.pumpAndSettle();
    expect(_openedKeyboards(tester), ['TextInputType.visiblePassword']);

    tester.testTextInput.log.clear();
    await tester.tap(find.byKey(const Key('sign-in-code-keyboard')));
    await tester.pumpAndSettle();
    expect(_openedKeyboards(tester), ['TextInputType.number']);
  });

  testWidgets('the help sheet says what each person signs in with', (
    tester,
  ) async {
    await _start(tester);
    expect(
      find.text('No PIN yet? Ask your school office to give you app access.'),
      findsNothing,
    );
    await tester.ensureVisible(find.byKey(const Key('sign-in-help')));
    await tester.tap(find.byKey(const Key('sign-in-help')));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('sign-in-help-sheet')), findsOneWidget);
    expect(
      find.text('No PIN yet? Ask your school office to give you app access.'),
      findsOneWidget,
    );
  });
}
