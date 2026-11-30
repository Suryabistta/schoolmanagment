import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/config.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/school_picker_screen.dart';
import 'package:school_app/services/session_store.dart';

import 'support/harness.dart';

const _platform = 'https://admin.everest.test/api/v1';

/// Release builds (kReleaseMode) refuse plain http; tests switch that on by hand.
void main() {
  setUp(() => AppConfig.requireHttps = true);
  tearDown(() => AppConfig.requireHttps = false);

  test('typed http:// school addresses are refused in release', () {
    expect(apiUrlFromAddress('http://everest.edu.np'), isNull);
    expect(isInsecureAddress('http://everest.edu.np'), isTrue);
    expect(
      apiUrlFromAddress('everest.edu.np'),
      'https://everest.edu.np/api/v1',
    );
    AppConfig.requireHttps = false; // debug: a local dev server still works
    expect(
      apiUrlFromAddress('http://localhost:8000'),
      'http://localhost:8000/api/v1',
    );
    expect(isInsecureAddress('http://localhost:8000'), isFalse);
  });

  test(
    'the client sends nothing (least of all a token) to an http server',
    () async {
      var sent = 0;
      final c = ApiClient(
        'http://everest.edu.np/api/v1',
        httpClient: MockClient((r) async {
          sent++;
          return http.Response('{}', 200);
        }),
      )..token = 'secret-token';
      await expectLater(
        c.school(),
        throwsA(
          isA<ApiException>().having((e) => e.isInsecure, 'insecure', true),
        ),
      );
      await expectLater(
        c.signOut(),
        throwsA(
          isA<ApiException>().having((e) => e.isOffline, 'offline', false),
        ),
      );
      expect(sent, 0);
    },
  );

  test('the directory does not offer schools with an http address', () async {
    final c = ApiClient(
      _platform,
      httpClient: MockClient(
        (r) async => http.Response(
          jsonEncode({
            'data': [
              {'code': 'a', 'name': 'A', 'api_url': 'https://a.edu.np/api/v1'},
              {'code': 'b', 'name': 'B', 'api_url': 'http://b.edu.np/api/v1'},
            ],
          }),
          200,
        ),
      ),
    );
    expect((await c.schools('')).data.map((s) => s.code), ['a']);
  });

  test('a release build with an http server address is a set-up error', () {
    expect(
      AppConfig.insecureDefine(platform: 'http://admin.localhost:8000/api/v1'),
      'PLATFORM_API_URL',
    );
    expect(
      AppConfig.insecureDefine(
        platform: _platform,
        school: 'http://everest.edu.np/api/v1',
      ),
      'SCHOOL_API_URL',
    );
    expect(AppConfig.insecureDefine(platform: _platform, school: ''), isNull);
    AppConfig.requireHttps = false;
    expect(
      AppConfig.insecureDefine(platform: 'http://admin.localhost:8000/api/v1'),
      isNull,
    );
  });

  testWidgets('the app shows the set-up error instead of using http', (
    tester,
  ) async {
    final app = await schoolState(
      FakeApi(),
      platformApiUrl: 'http://admin.localhost:8000/api/v1',
    );
    await tester.pumpWidget(
      ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
    );
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('config-error')), findsOneWidget);
    expect(find.text('This app isn\'t set up correctly'), findsOneWidget);
    expect(find.textContaining('PLATFORM_API_URL'), findsOneWidget);
    expect(find.byKey(const Key('sign-in-login')), findsNothing);
  });

  testWidgets('a sign-in whose school address is http is refused', (
    tester,
  ) async {
    final api = FakeApi();
    api.posts['/auth/login'] = (_) => http.Response.bytes(
      utf8.encode(
        jsonEncode({
          'data': {
            'accounts': [
              {
                'token': 'tok-guardian',
                'role': 'guardian',
                'name': 'Ram Sharma',
                'school': {
                  'code': 'everest',
                  'name': 'Everest Academy',
                  'api_url': 'http://everest.edu.np/api/v1',
                },
              },
            ],
          },
        }),
      ),
      200,
      headers: {'content-type': 'application/json'},
    );
    final app = await schoolState(api, platformApiUrl: _platform);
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

    expect(app.signedIn, isFalse);
    expect(app.accounts, isEmpty);
    expect(
      find.textContaining('This school\'s address isn\'t secure'),
      findsOneWidget,
    );
    expect(
      api.requests.where((r) => r.url.scheme == 'http'),
      isEmpty,
    ); // the token never went to the http school
  });

  testWidgets('saved accounts with an http address are dropped on start', (
    tester,
  ) async {
    PortalAccount acc(String url) => PortalAccount(
      token: 'tok-guardian',
      role: 'guardian',
      name: 'Ram Sharma',
      subtitle: '',
      schoolCode: 'everest',
      schoolName: 'Everest Academy',
      apiUrl: url,
    );
    final sessions = MemorySessionStore()
      ..accounts = [acc('http://old.everest.edu.np/api/v1'), acc(apiUrl)]
      ..active = 0;
    final api = FakeApi();
    final app = await schoolState(
      api,
      platformApiUrl: _platform,
      sessions: sessions,
    );
    await app.bootstrap();
    expect(app.accounts.map((a) => a.apiUrl), [apiUrl]);
    expect(app.signedIn, isFalse); // the active one was the http account
    expect(api.requests.where((r) => r.url.scheme == 'http'), isEmpty);
  });

  testWidgets(
    'a school picked from the directory with an http address is refused',
    (tester) async {
      final api = FakeApi();
      final app = await schoolState(api, platformApiUrl: _platform);
      await app.selectSchool('http://insecure.edu.np/api/v1');
      expect(app.school, isNull);
      expect(app.schoolError?.isInsecure, isTrue);
      expect(api.requests.where((r) => r.url.scheme == 'http'), isEmpty);
    },
  );

  testWidgets('the address dialog explains that https is needed', (
    tester,
  ) async {
    await tester.pumpWidget(
      harness(
        SchoolPickerScreen(
          search: (q) async => const Loaded(<DirectorySchool>[]),
          onSelected: (_, _) {},
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Enter school website address'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const Key('address-field')),
      'http://everest.edu.np',
    );
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();
    expect(
      find.text('Use the school\'s secure address, starting with https://'),
      findsOneWidget,
    );
  });
}
