import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/sign_in_screen.dart';

import 'support/harness.dart';

Future<AppState> _pump(
  WidgetTester tester,
  FakeApi api, {
  String? whiteLabelUrl,
  String? whiteLabelCode,
}) async {
  final app = await schoolState(
    api,
    whiteLabelUrl: whiteLabelUrl,
    whiteLabelCode: whiteLabelCode,
  );
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  return app;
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

final _schoolField = find.byKey(const Key('sign-in-school'));

void main() {
  test('which logins are admission numbers', () {
    for (final v in ['2083-0042', 'EVR/2080/12', 'abc123', '01-5550000']) {
      expect(loginNeedsSchool(v), isTrue, reason: v);
    }
    for (final v in [
      '9801234567',
      '+977 980-1234567',
      '9779801234567',
      'teacher@everest.np',
      '',
    ]) {
      expect(loginNeedsSchool(v), isFalse, reason: v);
    }
    // While a parent is still typing a mobile number the picker stays away.
    for (final v in ['9', '98', '980123', '+977 98', '+9']) {
      expect(loginLooksLikeAdmissionNo(v), isFalse, reason: v);
    }
    expect(loginLooksLikeAdmissionNo('2083-0042'), isTrue);
  });

  testWidgets(
    'a student picks the school for an admission number, and it is sent',
    (tester) async {
      final api = FakeApi();
      final app = await _pump(tester, api);
      expect(_schoolField, findsNothing);

      await _type(tester, '2083-0042', '112233');
      expect(_schoolField, findsOneWidget);
      expect(find.text('Choose your school'), findsOneWidget);

      // Without a school nothing is sent; the picker says what's missing.
      await _submit(tester);
      expect(api.logins, isEmpty);
      expect(
        find.text('Choose your school to sign in with an admission number.'),
        findsOneWidget,
      );

      await tester.tap(_schoolField);
      await tester.pumpAndSettle();
      expect(find.text('Which school?'), findsOneWidget);
      expect(find.text('Enter school website address'), findsNothing);
      await tester.enterText(find.byKey(const Key('school-search')), 'ever');
      await tester.pumpAndSettle(const Duration(milliseconds: 500));
      expect(find.text('Himalayan Valley'), findsNothing);
      await tester.tap(find.byKey(const Key('school-everest')));
      await tester.pumpAndSettle();
      expect(find.text('Everest Academy'), findsOneWidget);

      await _submit(tester);
      expect(api.logins.single['school'], 'everest');
      expect(app.account?.role, 'student');
      expect(find.text('Namaste, Aarav Sharma'), findsOneWidget);
    },
  );

  testWidgets('a 422 on "school" is shown next to the school picker', (
    tester,
  ) async {
    final api = FakeApi();
    api.posts['/auth/login'] = (body) => http422({
      'school': ['This school does not use admission numbers in the app.'],
    });
    await _pump(tester, api);
    await _type(tester, '2083-0042', '112233');
    await pickSchoolIfAsked(tester);
    await _submit(tester);
    expect(
      find.descendant(
        of: _schoolField,
        matching: find.text(
          'This school does not use admission numbers in the app.',
        ),
      ),
      findsOneWidget,
    );
    expect(find.byKey(const Key('sign-in-error')), findsNothing);
  });

  testWidgets('phone and email logins never ask for a school or send one', (
    tester,
  ) async {
    final api = FakeApi();
    await _pump(tester, api);
    // A school picked for an admission number is not sent once the login is a phone.
    await _type(tester, '2083-0042', '246810');
    await pickSchoolIfAsked(tester);
    await _type(tester, '9801234567', '246810');
    expect(_schoolField, findsNothing);
    await _submit(tester);
    expect(api.logins.single.containsKey('school'), isFalse);
    expect(api.logins.single['login'], '9801234567');
  });

  testWidgets(
    'a white-label build sends its own school code without showing a picker',
    (tester) async {
      final api = FakeApi();
      final app = await _pump(
        tester,
        api,
        whiteLabelUrl: apiUrl,
        whiteLabelCode: 'everest',
      );
      await _type(tester, '2083-0042', '112233');
      expect(_schoolField, findsNothing);
      await _submit(tester);
      expect(api.logins.single['school'], 'everest');
      expect(app.account?.role, 'student');
    },
  );

  testWidgets(
    'a white-label build without SCHOOL_CODE finds its code in the directory',
    (tester) async {
      final api = FakeApi();
      final app = await _pump(tester, api, whiteLabelUrl: apiUrl);
      await _type(tester, '2083-0042', '112233');
      expect(_schoolField, findsNothing);
      await _submit(tester);
      expect(api.logins.single['school'], 'everest');
      expect(app.account?.role, 'student');

      // Staff email in the same build: the known code goes along, no extra lookup.
      final lookups = api.requests
          .where((r) => r.url.path.endsWith('/schools'))
          .length;
      await app.signOut();
      await app.signIn('teacher@everest.np', 'secret');
      expect(api.logins.last['school'], 'everest');
      expect(
        api.requests.where((r) => r.url.path.endsWith('/schools')).length,
        lookups,
      );
    },
  );

  testWidgets('the account chooser names the accountant role', (tester) async {
    final app = await schoolState(FakeApi());
    PortalAccount acc(String role, String school) => PortalAccount(
      token: 'tok-$role',
      role: role,
      name: 'Gita',
      subtitle: '',
      schoolCode: school.toLowerCase(),
      schoolName: school,
      apiUrl: apiUrl,
    );
    app.accounts = [acc('accountant', 'Everest Academy'), acc('teacher', 'B')];
    await tester.pumpWidget(harness(const ChooseAccountScreen(), app: app));
    await tester.pumpAndSettle();
    expect(find.text('Gita · Accountant'), findsOneWidget);
    expect(find.text('Gita · Teacher'), findsOneWidget);
  });
}
