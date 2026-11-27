import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/services/response_cache.dart';

http.Response json(
  Object body, [
  int status = 200,
  Map<String, String> headers = const {},
]) => http.Response.bytes(
  utf8.encode(jsonEncode(body)),
  status,
  headers: {'content-type': 'application/json', ...headers},
);

void main() {
  test('apiUrlFromAddress', () {
    expect(
      apiUrlFromAddress('everest.edu.np'),
      'https://everest.edu.np/api/v1',
    );
    expect(
      apiUrlFromAddress(' https://everest.edu.np/about '),
      'https://everest.edu.np/api/v1',
    );
    expect(
      apiUrlFromAddress('http://localhost:8000'),
      'http://localhost:8000/api/v1',
    );
    expect(apiUrlFromAddress('not a site'), isNull);
    expect(apiUrlFromAddress('ftp://x.np'), isNull);
    expect(apiUrlFromAddress(''), isNull);
  });

  test('builds URLs, drops empty query values and sends Accept', () async {
    late http.Request seen;
    final c = ApiClient(
      'https://s.np/api/v1/',
      httpClient: MockClient((r) async {
        seen = r;
        return json({
          'data': [],
          'meta': {'current_page': 2, 'last_page': 2, 'total': 16},
        });
      }),
    );
    final r = await c.notices(
      page: 2,
      q: '',
      category: 'exams',
      archived: true,
    );
    expect(
      seen.url.toString(),
      'https://s.np/api/v1/notices?page=2&category=exams&archived=1',
    );
    expect(seen.headers['Accept'], 'application/json');
    expect(r.data.hasMore, isFalse);
    expect(r.fromCache, isFalse);
  });

  test('falls back to cache when offline', () async {
    final cache = MemoryResponseCache();
    var online = true;
    final c = ApiClient(
      'https://s.np/api/v1',
      cache: cache,
      httpClient: MockClient((r) async {
        if (!online) throw http.ClientException('offline');
        return json({
          'data': {
            'name': 'Everest',
            'modules': ['news'],
          },
        });
      }),
    );
    expect((await c.school()).data.name, 'Everest');
    online = false;
    final cached = await c.school();
    expect(cached.fromCache, isTrue);
    expect(cached.data.has('news'), isTrue);
    await cache.clear();
    await expectLater(
      c.school(),
      throwsA(
        isA<ApiException>().having((e) => e.isOffline, 'offline', isTrue),
      ),
    );
  });

  test(
    'the portal home is saved for its account and shown offline for 12 hours only',
    () async {
      final cache = MemoryResponseCache();
      var online = true;
      final c =
          ApiClient(
              'https://s.np/api/v1',
              cache: cache,
              httpClient: MockClient((r) async {
                if (!online) throw http.ClientException('offline');
                return json({
                  'data': {'role': 'guardian', 'academic_year': '2083'},
                });
              }),
            )
            ..token = 'tok'
            ..accountScope = 'account:parent';
      expect((await c.portalOverview()).fromCache, isFalse);
      final key = cache.keys.single;
      expect(key, startsWith('account:parent '));

      online = false;
      final saved = await c.portalOverview();
      expect(saved.fromCache, isTrue);
      expect(saved.data.academicYear, '2083');
      expect(saved.savedAt, isNotNull);

      cache.backdate(
        key,
        DateTime.now().subtract(const Duration(hours: 12, minutes: 1)),
      );
      await expectLater(
        c.portalOverview(),
        throwsA(
          isA<ApiException>().having((e) => e.isOffline, 'offline', isTrue),
        ),
      );
    },
  );

  test('defaulters send the search and the page to the server', () async {
    final urls = <Uri>[];
    final c = ApiClient(
      'https://s.np/api/v1',
      httpClient: MockClient((r) async {
        urls.add(r.url);
        return json({'data': {}});
      }),
    )..token = 'tok';
    await c.defaulters(q: ' 2081-0002 ', page: 3);
    await c.defaulters(classId: 10);
    expect(urls[0].queryParameters, {'q': '2081-0002', 'page': '3'});
    expect(urls[1].queryParameters, {'class': '10'});
  });

  test('maps 422, 429 and 404 errors', () async {
    final c = ApiClient(
      'https://s.np/api/v1',
      httpClient: MockClient(
        (r) async => switch (r.url.path) {
          '/api/v1/contact' => json({
            'message': 'The phone field is invalid.',
            'errors': {
              'phone': ['Bad phone'],
            },
          }, 422),
          '/api/v1/admission-inquiries' => json(
            {'message': 'Too Many Attempts.'},
            429,
            {'retry-after': '30'},
          ),
          _ => http.Response('<html>', 404),
        },
      ),
    );
    await expectLater(
      c.submitContact({}),
      throwsA(
        isA<ApiException>().having(
          (e) => e.fieldError('phone'),
          'phone',
          'Bad phone',
        ),
      ),
    );
    await expectLater(
      c.submitAdmission({}),
      throwsA(
        isA<ApiException>()
            .having((e) => e.isRateLimited, 'rate', isTrue)
            .having((e) => e.retryAfter, 'retry', const Duration(seconds: 30)),
      ),
    );
    await expectLater(
      c.album('x'),
      throwsA(isA<ApiException>().having((e) => e.isNotFound, '404', isTrue)),
    );
  });

  test('posts JSON and parses the 201 reference', () async {
    final c = ApiClient(
      'https://s.np/api/v1',
      httpClient: MockClient((r) async {
        expect(jsonDecode(r.body)['consent'], isTrue);
        return json({
          'data': {'reference': 'ADM-2083-0001', 'message': 'Thanks'},
        }, 201);
      }),
    );
    final r = await c.submitAdmission({'consent': true});
    expect(r.reference, 'ADM-2083-0001');
  });

  test('directory skips schools without api_url', () async {
    final c = ApiClient(
      'https://admin.np/api/v1',
      httpClient: MockClient((r) async {
        expect(r.url.queryParameters['q'], 'ever');
        return json({
          'data': [
            {'code': 'a', 'name': 'A', 'api_url': 'https://a.np/api/v1'},
            {'code': 'b', 'name': 'B'},
          ],
        });
      }),
    );
    expect((await c.schools(' ever ')).data.map((s) => s.code), ['a']);
  });
}
