import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/l10n/app_localizations.dart';
import 'package:school_app/services/push_service.dart';
import 'package:school_app/services/response_cache.dart';
import 'package:school_app/services/settings_store.dart';
import 'package:school_app/theme/app_theme.dart';
import 'package:shared_preferences/shared_preferences.dart';

const apiUrl = 'https://everest.edu.np/api/v1';

Map<String, dynamic> date(String iso, String ad, String bs) =>
    {'iso': iso, 'ad': ad, 'bs': bs, 'bs_ne': bs, 'display': '$ad ($bs BS)'};

final d1 = date('2026-11-17', '17 Nov 2026', '1 Mangsir 2083');
final d2 = date('2026-12-15', '15 Dec 2026', '29 Mangsir 2083');

Map<String, dynamic> page(List<Map<String, dynamic>> items, {List<Map<String, String>> categories = const []}) => {
      'data': items,
      'links': {},
      'meta': {'current_page': 1, 'last_page': 1, 'total': items.length},
      if (categories.isNotEmpty) 'categories': categories,
    };

final notice = {
  'slug': 'exam-routine',
  'title': 'Exam routine published',
  'category': {'slug': 'exams', 'name': 'Exams'},
  'is_pinned': true,
  'is_expired': false,
  'published_at': d1,
  'expires_at': d2,
  'attachment_url': 'https://everest.edu.np/storage/routine.pdf',
  'web_url': 'https://everest.edu.np/notices/exam-routine',
};
final article = {
  'slug': 'science-fair',
  'title': 'Science fair winners',
  'excerpt': 'Grade 9 wins',
  'category': {'slug': 'events', 'name': 'Events'},
  'is_featured': true,
  'image_url': null,
  'published_at': d1,
  'web_url': 'https://everest.edu.np/news/science-fair',
};
final album = {'slug': 'sports-day-2083', 'title': 'Sports day 2083', 'cover_url': null, 'album_date': d1, 'items_count': 2};
final event = {
  'slug': 'sports-day',
  'title': 'Annual sports day',
  'location': 'School ground',
  'image_url': null,
  'starts_at': d2,
  'ends_at': d2,
  'is_cancelled': false,
  'web_url': 'https://everest.edu.np/events/sports-day',
};

/// In-memory stand-in for the school's Public API v1. Records every request.
class FakeApi {
  final requests = <http.Request>[];

  /// Overrides for POST endpoints: path => response.
  final posts = <String, http.Response Function(Map<String, dynamic> body)>{};

  http.Response _json(Object body, [int status = 200]) =>
      http.Response.bytes(utf8.encode(jsonEncode(body)), status, headers: {'content-type': 'application/json'});

  late final client = MockClient((r) async {
    requests.add(r);
    final path = r.url.path.replaceFirst('/api/v1', '');
    if (r.method == 'POST') {
      final handler = posts[path];
      final body = jsonDecode(r.body) as Map<String, dynamic>;
      if (handler != null) return handler(body);
      if (path == '/portal/login') {
        final login = (body['login'] as String?)?.trim() ?? '';
        final isAdmin = login.toLowerCase() == 'admin';
        final isTeacher = login.toLowerCase() == 'teacher';
        return _json({
          'data': {
            'name': isAdmin ? 'School Administrator' : (isTeacher ? 'Senior Teacher' : 'Aarav Sharma'),
            'identifier': login,
            'role': isAdmin ? 'admin' : (isTeacher ? 'teacher' : 'student'),
            'subtitle': isAdmin ? 'Administration Desk' : (isTeacher ? 'Faculty Member' : 'Roll #12 • Grade 10'),
            'token': 'portal_mock_token_1234',
          }
        }, 200);
      }
      return _json({'data': {'reference': 'CNT-2083-0007', 'message': 'Thank you, we will reply soon.'}}, 201);
    }
    return switch (path) {
      '/school' => _json({
          'data': {
            'name': 'Everest Academy',
            'name_ne': 'एभरेस्ट एकेडेमी',
            'modules': ['admissions', 'news', 'notices', 'events', 'gallery'],
            'contact': {'phone': '01-5550000'},
            'push': {'topics': {'notices': 'school-1-notices', 'announcements': 'school-1-announcements'}},
          }
        }),
      '/home' => _json({'data': {'notices': [notice], 'news': [article], 'events': [event]}}),
      '/notices' => _json(page([notice], categories: [{'slug': 'exams', 'name': 'Exams'}])),
      '/notices/exam-routine' => _json({'data': {...notice, 'content_html': '<p>Exams start on 1 Poush.</p>'}}),
      '/news' => _json(page([article])),
      '/news/science-fair' => _json({'data': {...article, 'content_html': '<p>Congratulations to all participants.</p>'}}),
      '/events' => _json(page(r.url.queryParameters['show'] == 'past' ? [] : [event])),
      '/events/sports-day' => _json({'data': {...event, 'content_html': '<p>Bring your house T-shirt.</p>', 'albums': [album]}}),
      '/gallery' => _json(page([album])),
      '/gallery/sports-day-2083' => _json({
          'data': {
            ...album,
            'description': 'Races and relays',
            'items': [
              {'type': 'image', 'url': null, 'thumb_url': null, 'caption': 'Relay'},
              {'type': 'video', 'url': 'https://youtu.be/x', 'embed_url': 'https://www.youtube.com/embed/x'},
            ],
          }
        }),
      '/portal/overview' => _json({
          'data': {
            'academic_year': '2083/84',
            'today': {
              'date_ad': '2026-11-20',
              'date_bs': '2083-08-05',
              'day_name': 'Friday',
              'is_saturday': false,
            },
            'stats': {
              'total_students': 420,
              'total_teachers': 28,
              'total_classes': 12,
              'total_bus_routes': 4,
              'total_hostel_rooms': 16,
              'pending_outpasses': 3,
            },
            'recent_homework': [
              {
                'id': 101,
                'class': 'Grade 10',
                'section': 'Section A',
                'subject': 'Science',
                'teacher': 'Ram Sharma',
                'title': 'Optics numericals',
                'description': 'Solve problems 1 to 5 from chapter 4',
                'due_on_bs': '2083-08-08',
                'status': 'assigned',
              }
            ],
            'today_routine': [
              {
                'period': 1,
                'starts_at': '10:00 AM',
                'ends_at': '10:45 AM',
                'subject': 'Mathematics',
                'class': 'Grade 10',
                'section': 'Section A',
                'room_no': '204',
                'teacher': 'Hari Prasad',
              }
            ],
          }
        }),
      _ => _json({'message': 'Not Found'}, 404),
    };
  });
}

class FakePush extends PushService {
  FakePush() {
    available = true;
  }

  @override
  Future<List<String>> sync({required List<String> current, required List<String> wanted}) async => wanted;
}

/// AppState with a school already selected, talking to [api].
Future<AppState> schoolState(FakeApi api, {Map<String, Object> prefs = const {}}) async {
  SharedPreferences.setMockInitialValues(prefs);
  final p = await SharedPreferences.getInstance();
  final app = AppState(settings: SettingsStore(p), cache: MemoryResponseCache(), push: FakePush(), httpClient: api.client);
  await app.selectSchool(apiUrl, name: 'Everest Academy');
  app.ready = true;
  return app;
}

/// Localized, themed app around [child] with [app] provided.
Widget harness(Widget child, {AppState? app, Locale locale = const Locale('en')}) {
  final material = MaterialApp(
    locale: locale,
    supportedLocales: AppLocalizations.supportedLocales,
    localizationsDelegates: const [
      AppLocalizations.delegate,
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      GlobalCupertinoLocalizations.delegate,
    ],
    theme: AppTheme.build(app?.school),
    home: child,
  );
  return app == null ? material : ChangeNotifierProvider.value(value: app, child: material);
}

/// A tall phone viewport so a whole form or detail page fits on screen.
void tallView(WidgetTester tester) {
  tester.view.physicalSize = const Size(1080, 4000);
  tester.view.devicePixelRatio = 2.0;
  addTearDown(tester.view.reset);
}
