import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:school_app/services/home_screen_widget.dart';
import 'package:school_app/services/network_status.dart';
import 'package:school_app/services/device_auth.dart';
import 'package:school_app/services/device_profile.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/l10n/app_localizations.dart';
import 'package:school_app/services/push_service.dart';
import 'package:school_app/services/response_cache.dart';
import 'package:school_app/services/screen_privacy.dart';
import 'package:school_app/services/session_store.dart';
import 'package:school_app/services/settings_store.dart';
import 'package:school_app/services/shared_files.dart';
import 'package:school_app/theme/app_theme.dart';
import 'package:shared_preferences/shared_preferences.dart';

const apiUrl = 'https://everest.edu.np/api/v1';

Map<String, dynamic> date(String iso, String ad, String bs) => {
  'iso': iso,
  'ad': ad,
  'bs': bs,
  'bs_ne': bs,
  'display': '$ad ($bs BS)',
};

final d1 = date('2026-11-17', '17 Nov 2026', '1 Mangsir 2083');
final d2 = date('2026-12-15', '15 Dec 2026', '29 Mangsir 2083');

Map<String, dynamic> page(
  List<Map<String, dynamic>> items, {
  List<Map<String, String>> categories = const [],
}) => {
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
final album = {
  'slug': 'sports-day-2083',
  'title': 'Sports day 2083',
  'cover_url': null,
  'album_date': d1,
  'items_count': 2,
};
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

final announcement = {
  'id': 7,
  'title': 'School closed tomorrow',
  'body': 'Due to heavy rain the school stays closed on Monday.',
  'type': 'announcement',
  'image_url': 'https://everest.edu.np/storage/push/rain.jpg',
  'sent_bs': '2083-08-07',
};

/// In-memory stand-in for the school's Public API v1. Records every request.
class FakeApi {
  final requests = <http.Request>[];

  /// Central sign-in: login => role, login => secret.
  static const loginRoles = {
    'acc@everest.np': 'accountant',
    '2083-0042': 'student',
    '9801234567': 'guardian',
    '9812345678': 'guardian',
    'teacher@everest.np': 'teacher',
    'admin@everest.np': 'admin',
    'twofa@everest.np': 'teacher',
  };
  static const secrets = {
    'acc@everest.np': 'secret',
    '2083-0042': '112233',
    '9801234567': '246810',
    '9812345678': '135790',
    'teacher@everest.np': 'secret',
    'admin@everest.np': 'secret',
    'twofa@everest.np': 'secret',
  };

  /// This parent also has a child at a second school.
  static const multiSchoolLogin = '9812345678';

  /// A teacher with two-factor sign-in (password `secret`); [validCodes] let them in.
  static const twoFactorLogin = 'twofa@everest.np';
  static const validCodes = {'123456', 'ab3d9-x7k2p'};

  /// A teacher still on the temporary password an admin set (password `secret`).
  static const temporaryPasswordLogin = 'temp@everest.np';

  int signedOut = 0;

  /// Bodies sent by the app: marks saves and message replies.
  Map<String, dynamic>? savedMarks;
  final sentMessages = <String>[];
  final broadcasts = <Map<String, dynamic>>[];
  final startedConversations = <Map<String, dynamic>>[];

  /// Body of the last homework assigned from the app.
  Map<String, dynamic>? assignedHomework;

  /// Leave decisions/cancellations posted by the app.
  final leaveActions = <String>[];
  final decidedPayments = <String>[];

  /// Gate pass id -> status, moved on by POST /portal/gate/{id}.
  final gate = <int, String>{21: 'approved', 22: 'departed'};

  /// Body of the last roll-call save.
  Map<String, dynamic>? savedRollCall;

  /// Overrides for POST endpoints: path => response.
  final posts = <String, http.Response Function(Map<String, dynamic> body)>{};

  /// Overrides for GET endpoints: path => response.
  final gets = <String, http.Response Function(http.Request r)>{};

  /// Tokens the school no longer accepts (expired or revoked): 401 on every request.
  final revoked = <String>{};

  /// No network at all: every request fails like a dropped connection.
  bool offline = false;

  /// Every `/auth/login` body sent by the app.
  final logins = <Map<String, dynamic>>[];

  /// The platform directory (`GET /schools`).
  static final directory = [
    {
      'code': 'everest',
      'name': 'Everest Academy',
      'website_url': 'https://everest.edu.np/',
      'api_url': apiUrl,
    },
    {
      'code': 'hvs',
      'name': 'Himalayan Valley',
      'website_url': 'https://hvs.edu.np/',
      'api_url': 'https://hvs.edu.np/api/v1',
    },
  ];

  /// Not an email, not a Nepali mobile number: the server needs the school too.
  static bool _isAdmissionNo(String login) =>
      !login.contains('@') &&
      !RegExp(
        r'^9[678]\d{8}$',
      ).hasMatch(login.replaceAll(RegExp(r'[\s-]'), ''));

  http.Response _json(Object body, [int status = 200]) => http.Response.bytes(
    utf8.encode(jsonEncode(body)),
    status,
    headers: {'content-type': 'application/json'},
  );

  late final client = MockClient((r) async {
    if (offline) throw http.ClientException('Network is unreachable');
    requests.add(r);
    final path = r.url.path.replaceFirst('/api/v1', '');
    final bearer = r.headers['Authorization'] ?? '';
    if (bearer.startsWith('Bearer ') &&
        revoked.contains(bearer.substring('Bearer '.length))) {
      return _json({'message': 'Unauthenticated.'}, 401);
    }
    if (r.method == 'GET' && gets[path] != null) return gets[path]!(r);
    if (r.method == 'GET' && path == '/schools') {
      final q = (r.url.queryParameters['q'] ?? '').toLowerCase();
      return _json({
        'data': [
          for (final s in directory)
            if ((s['name'] as String).toLowerCase().contains(q) ||
                (s['code'] as String).contains(q))
              s,
        ],
      });
    }
    if (r.method == 'PUT' && path == '/portal/marks') {
      savedMarks = jsonDecode(r.body) as Map<String, dynamic>;
      return _json({
        'data': {'saved': 2},
      });
    }
    if (r.method == 'PUT' && path.startsWith('/portal/roll-call/')) {
      savedRollCall = jsonDecode(r.body) as Map<String, dynamic>;
      return _json({
        'data': {'created': 2, 'changed': 0, 'alerted': 1},
      });
    }
    if (r.method == 'POST') {
      final handler = posts[path];
      final body = (r.headers['content-type'] ?? '').startsWith('multipart/')
          ? _multipartFields(r.body)
          : jsonDecode(r.body) as Map<String, dynamic>;
      if (handler != null) return handler(body);
      if (path == '/auth/login') {
        logins.add(body);
        final login = (body['login'] as String?)?.trim().toLowerCase() ?? '';
        final school = body['school'] as String?;
        // Admission numbers are only unique within a school (backend contract).
        if (_isAdmissionNo(login) && (school == null || school.isEmpty)) {
          return _json({
            'message': 'Choose your school.',
            'errors': {
              'school': ['Choose your school.'],
            },
          }, 422);
        }
        if (school != null && !directory.any((s) => s['code'] == school)) {
          return _json({
            'message': 'We could not find that school.',
            'errors': {
              'school': ['We could not find that school.'],
            },
          }, 422);
        }
        // Two-factor sign-in on: the authenticator code (or a recovery code) too.
        if (login == twoFactorLogin && body['secret'] == 'secret') {
          final code = (body['code'] as String?)?.trim();
          if (code == null || code.isEmpty || !validCodes.contains(code)) {
            final message = code == null
                ? 'Enter the 6-digit code from your authenticator app.'
                : 'That code did not work. Check your authenticator app and try again.';
            return _json({
              'message': message,
              'reason': code == null
                  ? 'two_factor_required'
                  : 'two_factor_invalid',
              'errors': {
                'code': [message],
              },
            }, 422);
          }
        }
        if (login == temporaryPasswordLogin && body['secret'] == 'secret') {
          const message =
              'Set a new password on the school website first, then sign in to the app.';
          return _json({
            'message': message,
            'reason': 'password_change_required',
            'website_url': 'https://everest.edu.np/admin/login',
            'errors': {
              'login': [message],
            },
          }, 422);
        }
        final role = school == null || school == 'everest'
            ? loginRoles[login]
            : null;
        if (role == null || body['secret'] != secrets[login]) {
          return _json({
            'message': 'Those details did not match.',
            'errors': {
              'login': ['Those details did not match.'],
            },
          }, 422);
        }
        Map<String, dynamic> account(
          String role,
          String name,
          String school,
          String url,
        ) => {
          'token': 'tok-$role',
          'role': role,
          'name': name,
          'subtitle': role,
          'school': {
            'code': school == 'Everest Academy' ? 'everest' : 'hvs',
            'name': school,
            'api_url': url,
          },
        };
        return _json({
          'data': {
            'accounts': [
              account(
                role,
                role == 'guardian'
                    ? 'Ram Sharma'
                    : role == 'student'
                    ? 'Aarav Sharma'
                    : (role == 'teacher' ? 'Hari Prasad' : 'Head Teacher'),
                'Everest Academy',
                apiUrl,
              ),
              if (login == multiSchoolLogin)
                account(
                  role,
                  'Ram Sharma',
                  'Himalayan Valley',
                  'https://hvs.edu.np/api/v1',
                ),
            ],
          },
        });
      }
      if (path == '/portal/broadcast') {
        broadcasts.add(body);
        return _json({
          'data': {'sent': true},
        }, 201);
      }
      if (path == '/portal/messages') {
        startedConversations.add(body);
        return _json({
          'data': {'id': 3},
        }, 201);
      }
      if (path.startsWith('/portal/messages/')) {
        sentMessages.add(body['body'] as String);
        return _json({
          'data': {'sent': true},
        }, 201);
      }
      if (path == '/homework') {
        assignedHomework = body;
        return _json({
          'data': {'id': 9},
        }, 201);
      }
      if (path.startsWith('/portal/gate/')) {
        final id = int.parse(path.split('/').last);
        gate[id] = body['to'] as String;
        return _json({
          'data': {'id': id, 'status': gate[id]},
        });
      }
      if (path.startsWith('/portal/accounts/payments/')) {
        decidedPayments.add('$path ${r.body}');
        return _json({
          'data': {'id': 9, 'amount': 'Rs. 4,000.00', 'approval': 'approved'},
        });
      }
      if (path.startsWith('/portal/leave/')) {
        leaveActions.add('$path ${r.body}');
        return _json({
          'data': {'id': 3, 'status': 'approved'},
        });
      }
      if (path == '/auth/logout') {
        signedOut++;
        return _json({
          'data': {'signed_out': true},
        });
      }
      return _json({
        'data': {
          'reference': 'CNT-2083-0007',
          'message': 'Thank you, we will reply soon.',
        },
      }, 201);
    }
    return switch (path) {
      '/school' => _json({
        'data': {
          'name': 'Everest Academy',
          'name_ne': 'एभरेस्ट एकेडेमी',
          'modules': [
            'admissions',
            'news',
            'notices',
            'events',
            'gallery',
            'push',
          ],
          'contact': {'phone': '01-5550000'},
          'push': {
            'topics': {
              'notices': 'school-1-notices',
              'announcements': 'school-1-announcements',
            },
          },
        },
      }),
      '/home' => _json({
        'data': {
          'notices': [notice],
          'news': [article],
          'events': [event],
        },
      }),
      '/notices' => _json(
        page(
          [notice],
          categories: [
            {'slug': 'exams', 'name': 'Exams'},
          ],
        ),
      ),
      '/notices/exam-routine' => _json({
        'data': {...notice, 'content_html': '<p>Exams start on 1 Poush.</p>'},
      }),
      '/news' => _json(page([article])),
      '/news/science-fair' => _json({
        'data': {
          ...article,
          'content_html': '<p>Congratulations to all participants.</p>',
        },
      }),
      '/events' => _json(
        page(r.url.queryParameters['show'] == 'past' ? [] : [event]),
      ),
      '/events/sports-day' => _json({
        'data': {
          ...event,
          'content_html': '<p>Bring your house T-shirt.</p>',
          'albums': [album],
        },
      }),
      '/gallery' => _json(page([album])),
      '/gallery/sports-day-2083' => _json({
        'data': {
          ...album,
          'description': 'Races and relays',
          'items': [
            {
              'type': 'image',
              'url': null,
              'thumb_url': null,
              'caption': 'Relay',
            },
            {
              'type': 'video',
              'url': 'https://youtu.be/x',
              'embed_url': 'https://www.youtube.com/embed/x',
            },
          ],
        },
      }),
      '/portal/overview' => _overview(r),
      '/portal/marks/options' => _authed(r, {
        'terms': [
          {'id': 1, 'name': 'First Terminal', 'published': false},
        ],
        'subjects': [
          {
            'section_id': 5,
            'subject_id': 11,
            'name': 'Grade 10 – A · Science',
            'theory_full': 75,
            'practical_full': 25,
          },
        ],
      }),
      '/portal/marks' => _authed(r, {
        'locked': false,
        'theory_full': 75,
        'practical_full': 25,
        'students': [
          {
            'enrollment_id': 41,
            'roll_no': 1,
            'name': 'Aarav Sharma',
            'theory': 60,
            'practical': 20,
            'absent': false,
          },
          {
            'enrollment_id': 42,
            'roll_no': 2,
            'name': 'Sita Sharma',
            'theory': null,
            'practical': null,
            'absent': false,
          },
        ],
      }),
      '/portal/accounts' => _authed(r, {
        'month': 'Mangsir 2083',
        'today': 'Rs. 12,500.00',
        'this_month': 'Rs. 3,40,000.00',
        'outstanding': 'Rs. 1,20,000.00',
        'students_with_dues': 14,
        'pending_approval': 2,
        'daily': [
          for (var i = 0; i < 14; i++)
            {
              'date_bs': '2083-08-${(i + 1).toString().padLeft(2, '0')}',
              'amount': [
                0,
                120000,
                450000,
                80000,
                0,
                300000,
                510000,
                220000,
                90000,
                0,
                640000,
                380000,
                150000,
                1250000,
              ][i],
              'amount_formatted':
                  'Rs. ${[0, 1200, 4500, 800, 0, 3000, 5100, 2200, 900, 0, 6400, 3800, 1500, 12500][i]}.00',
            },
        ],
        'by_class': [
          {
            'class_id': 10,
            'class': 'Grade 10',
            'due': 'Rs. 45,000.00',
            'students': 6,
          },
        ],
        'recent': [
          {
            'receipt_no': 'RC-0101',
            'student': 'Aarav Sharma',
            'amount': 'Rs. 2,500.00',
            'method': 'Cash',
            'paid_bs': '2083-08-07',
            'pending': false,
          },
        ],
      }),
      '/portal/accounts/defaulters' => _defaulters(r),
      '/portal/accounts/collections' => _authed(r, {
        'date':
            r.url.queryParameters['date'] ??
            DateTime.now().toIso8601String().substring(0, 10),
        'date_bs': r.url.queryParameters['date'] == null
            ? '2083-08-07'
            : '2083-08-06',
        'total': r.url.queryParameters['date'] == null
            ? 'Rs. 12,500.00'
            : 'Rs. 0.00',
        'receipts': r.url.queryParameters['date'] == null ? 2 : 0,
        'by_method': r.url.queryParameters['date'] == null
            ? [
                {'method': 'Cash', 'amount': 'Rs. 10,000.00', 'count': 1},
                {'method': 'eSewa', 'amount': 'Rs. 2,500.00', 'count': 1},
              ]
            : [],
        'payments': r.url.queryParameters['date'] == null
            ? [
                {
                  'id': 7,
                  'receipt_no': 'RC-0101',
                  'student': 'Aarav Sharma',
                  'amount': 'Rs. 10,000.00',
                  'method': 'Cash',
                  'reference': null,
                  'paid_bs': '2083-08-07',
                  'approval': 'approved',
                },
              ]
            : [],
        'pending': decidedPayments.isEmpty
            ? [
                {
                  'id': 9,
                  'receipt_no': 'RC-0102',
                  'student': 'Sita Sharma',
                  'amount': 'Rs. 4,000.00',
                  'method': 'Bank deposit',
                  'reference': 'DEP-77',
                  'paid_bs': '2083-08-07',
                  'approval': 'pending',
                },
              ]
            : [],
        'can_approve': (r.headers['Authorization'] ?? '').contains('admin'),
      }),
      '/portal/gate' => _authedList(r, [
        for (final e in gate.entries)
          if (e.value != 'returned')
            {
              'id': e.key,
              'student': e.key == 21 ? 'Sita Sharma' : 'Hari Thapa',
              'class': 'Grade 10 – A',
              'type': 'medical',
              'reason': 'Dentist',
              'status': e.value,
              'departure': '11:00',
              'expected_return': '13:00',
              'overdue': e.key == 22,
              'picked_up_by': 'Ram Sharma',
              'guardian_phone': '9801234567',
            },
      ]),
      '/portal/hostel' => _authed(r, {
        'allocated': true,
        'building': 'Girls Hostel',
        'room': '12',
        'bed': 'B',
        'warden_name': 'Maya',
        'warden_phone': '9800000002',
        'monthly_fee': 'Rs. 5,000.00',
      }),
      '/portal/outpasses' => _authed(r, {
        'passes': [
          {
            'type': 'homepass',
            'reason': 'Dashain',
            'status': 'approved',
            'departure': '2083-06-20 10:00',
          },
        ],
      }),
      '/portal/broadcast' => _authed(r, {
        'remaining_today': 5,
        'sections': [
          {'id': 4, 'name': 'Grade 10 A'},
        ],
      }),
      '/portal/messages/contacts' => _authedList(r, [
        {
          'student_id': 1,
          'student': 'Aarav Sharma',
          'class': 'Grade 10 A',
          'guardians': [
            {'id': 7, 'name': 'Ram Sharma', 'relation': 'father'},
          ],
        },
      ]),
      '/portal/messages' => _authed(r, {
        'conversations': [
          {
            'id': 3,
            'student': 'Aarav Sharma',
            'with': 'Gita Miss',
            'unread': 1,
            'last_bs': '2083-08-07',
            'preview': 'Please sign the diary.',
          },
        ],
        'can_start': [
          {'student_id': 2, 'student': 'Sita Sharma', 'teacher': 'Hari Sir'},
        ],
      }),
      '/portal/messages/3' => _authed(r, {
        'with': 'Gita Miss',
        'student': 'Aarav Sharma',
        'can_reply': true,
        'messages': [
          {
            'mine': false,
            'from': 'Gita Miss',
            'body': 'Please sign the diary.',
            'sent_bs': '2083-08-07 09:10',
          },
        ],
      }),
      '/homework/options' => _authedList(r, [
        {
          'id': 5,
          'name': 'Grade 10 – A',
          'subjects': [
            {'id': 11, 'name': 'Science'},
            {'id': 12, 'name': 'Mathematics'},
          ],
        },
      ]),
      '/portal/payslips' => _authed(r, {
        'linked': true,
        'breakdown': {'Dearness allowance': 'Rs. 4,500.00'},
        'payslips': [
          {
            'id': 1,
            'month': 'Kartik 2083',
            'basic': 'Rs. 38,000.00',
            'allowances': 'Rs. 4,500.00',
            'deductions': 'Rs. 3,800.00',
            'net': 'Rs. 38,700.00',
            'status': 'paid',
            'paid_bs': '2083-07-30',
            'pdf_url': 'https://everest.test/documents/payslip/1?signature=x',
          },
        ],
      }),
      '/portal/transport' => _authed(r, {
        'assigned': true,
        'route': {'name': 'Route 3', 'from': 'Kalanki', 'to': 'School'},
        'vehicle': {
          'bus_no': 'Ba 2 Kha 1234',
          'driver_name': 'Hari Bahadur',
          'driver_phone': '9841000000',
        },
        'stop': {
          'name': 'Chabahil Chowk',
          'pickup_time': '08:15',
          'drop_time': '16:45',
          'monthly_fare_formatted': 'Rs. 1,500.00',
        },
      }),
      '/homework' => _authedList(r, [
        {
          'id': 1,
          'class': 'Grade 5',
          'section': 'A',
          'subject': 'Mathematics',
          'teacher': 'Gita Karki',
          'title': 'Exercise 4.2, Q1–10',
          'description': 'Show all working in the copy.',
          'assigned_on': '2026-11-23',
          'due_on': DateTime.now().toIso8601String().substring(0, 10),
          'due_on_bs': '2083-08-07',
          'status': 'active',
          'attachment_url': 'https://example.test/hw.pdf',
        },
        {
          'id': 2,
          'class': 'Grade 5',
          'section': 'A',
          'subject': 'Nepali',
          'teacher': 'Hari Adhikari',
          'title': 'निबन्ध: मेरो विद्यालय',
          'description': null,
          'assigned_on': '2026-11-01',
          'due_on': '2026-11-02',
          'due_on_bs': '2083-07-16',
          'status': 'active',
          'attachment_url': null,
        },
      ]),
      '/timetable' => _authedList(r, [
        for (var d = 1; d <= 6; d++) ...[
          {
            'day_of_week': d,
            'day_name': 'Day $d',
            'period_number': 1,
            'subject': 'Mathematics',
            'teacher': 'Gita Karki',
            'room_no': '5A',
            'starts_at': '10:00',
            'ends_at': '10:45',
            'type': 'class',
            'class': 'Grade 5',
            'section': 'A',
          },
          {
            'day_of_week': d,
            'day_name': 'Day $d',
            'period_number': 2,
            'subject': null,
            'teacher': null,
            'room_no': null,
            'starts_at': '10:45',
            'ends_at': '11:00',
            'type': 'break',
          },
          {
            'day_of_week': d,
            'day_name': 'Day $d',
            'period_number': 3,
            'subject': 'Science',
            'teacher': 'Ram Thapa',
            'room_no': 'Lab 1',
            'starts_at': '11:00',
            'ends_at': '11:45',
            'type': 'class',
            'class': 'Grade 8',
            'section': 'B',
          },
        ],
      ]),
      '/portal/exams' => _authedList(r, [
        {
          'id': 2,
          'name': 'Second Terminal',
          'finished': false,
          'admit_card_url':
              'https://everest.test/documents/admit-card/41/2?signature=x',
          'papers': [
            {
              'date': '2026-11-28',
              'date_bs': '2083-08-12',
              'day': 'Saturday',
              'subject': 'Mathematics',
              'starts_at': '10:00',
              'ends_at': '13:00',
              'room': 'Hall A',
            },
            {
              'date': '2026-11-30',
              'date_bs': '2083-08-14',
              'day': 'Monday',
              'subject': 'Nepali',
              'starts_at': '10:00',
              'ends_at': '13:00',
              'room': null,
            },
          ],
        },
        {
          'id': 1,
          'name': 'First Terminal',
          'finished': true,
          'admit_card_url': null,
          'papers': [
            {
              'date': '2026-08-10',
              'date_bs': '2083-04-25',
              'day': 'Monday',
              'subject': 'Science',
              'starts_at': '10:00',
              'ends_at': '13:00',
              'room': null,
            },
          ],
        },
      ]),
      '/portal/id-card' => _authed(r, {
        'name': 'Aarav Sharma',
        'name_np': 'आरव शर्मा',
        'photo_url': null,
        'admission_no': '2081-0042',
        'class': 'Grade 10',
        'section': 'A',
        'roll_no': 12,
        'blood_group': 'O+',
        'year': '2083',
        'school': 'Everest Academy',
        'school_phone': '01-5550000',
        'guardian_phone': '9801234567',
        'qr_url': 'https://everest.test/verify/student/41?signature=abc',
      }),
      '/portal/library' => _authed(r, {
        'borrowed': [
          {
            'title': 'Muna Madan',
            'author': 'Laxmi Prasad Devkota',
            'due_bs': '2083-08-04',
            'overdue_days': 3,
            'fine_formatted': 'Rs. 15.00',
            'fine_paid': false,
          },
        ],
        'returned': [],
      }),
      '/portal/leave' => _authed(r, {
        'mine': [
          {
            'id': 1,
            'type': 'student',
            'name': 'Aarav Sharma',
            'from_bs': '2083-08-10',
            'to_bs': '2083-08-12',
            'days': 3,
            'reason': 'Family wedding',
            'status': 'pending',
          },
        ],
        'to_review': (r.headers['Authorization'] ?? '').contains('teacher')
            ? [
                {
                  'id': 3,
                  'type': 'student',
                  'name': 'Sita Sharma',
                  'from_bs': '2083-08-11',
                  'to_bs': '2083-08-11',
                  'days': 1,
                  'reason': 'Fever',
                  'status': 'pending',
                },
              ]
            : [],
      }),
      '/notifications' => _json({
        'data': [announcement],
      }),
      '/portal/notifications' => _authedList(r, [
        {
          'id': 8,
          'title': 'Grade 10 A: science fair forms',
          'body': 'Fill the form by Friday.',
          'type': 'announcement',
          'audience': 'Grade 10 – A',
          'link_url': 'https://forms.example/fair',
          'sent_bs': '2083-08-06',
        },
        announcement,
      ]),
      '/portal/attendance' => _authed(r, {
        'student': {'id': 1, 'name': 'Aarav Sharma'},
        'month': {'year': 2083, 'month': 8, 'name': 'Mangsir'},
        'trend': [
          {
            'year': 2083,
            'month': 3,
            'name': 'Asar',
            'marked': 0,
            'percent': null,
          },
          {
            'year': 2083,
            'month': 4,
            'name': 'Shrawan',
            'marked': 22,
            'percent': 95.5,
          },
          {
            'year': 2083,
            'month': 5,
            'name': 'Bhadra',
            'marked': 20,
            'percent': 90.0,
          },
          {
            'year': 2083,
            'month': 6,
            'name': 'Ashwin',
            'marked': 12,
            'percent': 70.0,
          },
          {
            'year': 2083,
            'month': 7,
            'name': 'Kartik',
            'marked': 10,
            'percent': 80.0,
          },
          {
            'year': 2083,
            'month': 8,
            'name': 'Mangsir',
            'marked': 20,
            'percent': 90.0,
          },
        ],
        'summary': {
          'present': 18,
          'absent': 1,
          'late': 1,
          'leave': 0,
          'days_marked': 20,
          'percent': 95.0,
        },
        'days': [
          {
            'date': '2026-11-23',
            'date_bs': '2083-08-07',
            'day_name': 'Monday',
            'status': 'absent',
          },
          {
            'date': '2026-11-22',
            'date_bs': '2083-08-06',
            'day_name': 'Sunday',
            'status': 'present',
          },
          {
            'date': '2026-11-21',
            'date_bs': '2083-08-05',
            'day_name': 'Saturday',
            'status': null,
            'holiday': 'Saturday',
          },
        ],
      }),
      '/portal/fees' => _authed(r, {
        'total_due': 250000,
        'year_billed': 1000000,
        'year_paid': 750000,
        'year_billed_formatted': 'Rs. 10,000.00',
        'year_paid_formatted': 'Rs. 7,500.00',
        'total_due_formatted': 'Rs. 2,500.00',
        'dues': [
          {
            'invoice_no': 'INV-2083-0012',
            'period': 'Mangsir 2083',
            'due_on_bs': '2083-08-15',
            'due_formatted': 'Rs. 2,500.00',
            'is_overdue': true,
            'fine': 10000,
          },
        ],
        'payments': [
          {
            'receipt_no': 'RC-0099',
            'paid_on_bs': '2083-07-10',
            'amount_formatted': 'Rs. 2,500.00',
            'is_pending': false,
            'pdf_url': 'https://everest.edu.np/documents/receipt/9?signature=x',
          },
        ],
        'pay_url': 'https://everest.edu.np/pay-fees/app/1?signature=x',
      }),
      '/portal/results' => _authed(r, {
        'terms': [
          {
            'term': 'First Terminal',
            'pdf_url':
                'https://everest.edu.np/documents/report-card/1/1?signature=x',
            'gpa': 3.6,
            'grade': 'A',
            'remark': 'Excellent',
            'percent': 86.5,
            'rank': 3,
            'passed': true,
            'subjects': [
              {
                'name': 'Mathematics',
                'grade': 'A+',
                'passed': true,
                'absent': false,
                'percent': 92.0,
              },
              {
                'name': 'Science',
                'grade': 'B+',
                'passed': true,
                'absent': false,
                'percent': 71.0,
              },
              {
                'name': 'Nepali',
                'grade': 'NG',
                'passed': false,
                'absent': false,
                'percent': 31.0,
              },
            ],
          },
        ],
      }),
      '/portal/calendar' => _authed(r, {
        'month': {'year': 2083, 'month': 8, 'name': 'Mangsir'},
        'holidays': [
          {
            'date': '2026-11-21',
            'date_bs': '2083-08-05',
            'title': 'Saturday',
            'type': 'weekly_off',
          },
          {
            'date': '2026-11-25',
            'date_bs': '2083-08-09',
            'title': 'Chhath',
            'type': 'holiday',
          },
        ],
        'events': [
          {
            'slug': 'sports-day',
            'title': 'Annual sports day',
            'starts_at': '2026-11-27T10:00:00+05:45',
            'date_bs': '2083-08-11',
            'location': 'Ground',
          },
        ],
      }),
      '/portal/notices' => _authedList(r, [
        {
          'slug': 'picnic',
          'title': 'Grade 10 A picnic',
          'is_pinned': false,
          'audience': 'Grade 10 – A',
          'published_bs': '2083-08-01',
          'content_html': '<p>Bring lunch.</p>',
        },
      ]),
      '/portal/roll-call' => _authed(r, {
        'date': '2026-11-23',
        'date_bs': '2083-08-07',
        'holiday': null,
        'sections': [
          {'id': 5, 'name': 'Grade 10 – A', 'students': 2, 'marked': 0},
        ],
      }),
      '/portal/roll-call/5' => _authed(r, {
        'section': {'id': 5, 'name': 'Grade 10 – A'},
        'date': '2026-11-23',
        'date_bs': '2083-08-07',
        'holiday': null,
        'locked': false,
        'students': [
          {
            'enrollment_id': 41,
            'roll_no': 1,
            'name': 'Aarav Sharma',
            'status': null,
          },
          {
            'enrollment_id': 42,
            'roll_no': 2,
            'name': 'Sita Sharma',
            'status': null,
          },
        ],
      }),
      _ => _json({'message': 'Not Found'}, 404),
    };
  });

  bool _signedIn(http.Request r) =>
      (r.headers['Authorization'] ?? '').startsWith('Bearer tok-');

  http.Response _authed(http.Request r, Map<String, dynamic> data) =>
      _signedIn(r)
      ? _json({'data': data})
      : _json({'message': 'Unauthenticated.'}, 401);

  http.Response _authedList(http.Request r, List<Map<String, dynamic>> data) =>
      _signedIn(r)
      ? _json({'data': data})
      : _json({'message': 'Unauthenticated.'}, 401);

  /// More students with overdue fees after the two named ones (to test paging).
  int moreDefaulters = 0;

  /// Like the server: `q` searches name or admission no., 50 per `page`; `total` and
  /// `count` cover every match.
  http.Response _defaulters(http.Request r) {
    final cls = r.url.queryParameters['class'];
    final q = (r.url.queryParameters['q'] ?? '').toLowerCase();
    final page = int.tryParse(r.url.queryParameters['page'] ?? '') ?? 1;
    final all = [
      if (cls == null || cls == '10')
        {
          'student_id': 1,
          'name': 'Aarav Sharma',
          'admission_no': '2080-0001',
          'class': 'Grade 10 – A',
          'roll_no': 12,
          'due': 'Rs. 5,000.00',
          'due_paisa': 500000,
          'invoices': 2,
          'oldest_due_bs': '2083-07-15',
          'days_overdue': 45,
          'guardian': 'Ram Sharma',
          'guardian_phone': '9801234567',
        },
      if (cls == null)
        {
          'student_id': 2,
          'name': 'Sita Sharma',
          'admission_no': '2081-0002',
          'class': 'Grade 6 – B',
          'roll_no': 3,
          'due': 'Rs. 3,000.00',
          'due_paisa': 300000,
          'invoices': 1,
          'oldest_due_bs': '2083-08-01',
          'days_overdue': 6,
          'guardian': null,
          'guardian_phone': null,
        },
      if (cls == null)
        for (var i = 0; i < moreDefaulters; i++)
          {
            'student_id': 100 + i,
            'name': 'Student ${i + 1}',
            'admission_no': '2082-${(i + 1).toString().padLeft(4, '0')}',
            'class': 'Grade 8 – A',
            'roll_no': i + 1,
            'due': 'Rs. 100.00',
            'due_paisa': 10000,
            'invoices': 1,
            'oldest_due_bs': '2083-08-01',
            'days_overdue': 3,
            'guardian': null,
            'guardian_phone': null,
          },
    ];
    final matches = [
      for (final d in all)
        if (q.isEmpty ||
            (d['name'] as String).toLowerCase().contains(q) ||
            (d['admission_no'] as String).contains(q))
          d,
    ];
    final paisa = matches.fold<int>(0, (n, d) => n + (d['due_paisa'] as int));
    final lastPage = matches.isEmpty ? 1 : (matches.length + 49) ~/ 50;
    return _authed(r, {
      'total': 'Rs. ${_rupees(paisa)}',
      'count': matches.length,
      'students': matches.skip((page - 1) * 50).take(50).toList(),
      'page': page,
      'last_page': lastPage,
      'per_page': 50,
    });
  }

  static String _rupees(int paisa) {
    final r = '${paisa ~/ 100}'.replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (_) => ',',
    );
    return '$r.${(paisa % 100).toString().padLeft(2, '0')}';
  }

  http.Response _overview(http.Request r) {
    final auth = r.headers['Authorization'] ?? '';
    if (!auth.startsWith('Bearer tok-')) {
      return _json({'message': 'Unauthenticated.'}, 401);
    }
    final role = auth.substring('Bearer tok-'.length);
    final children = [
      {
        'id': 1,
        'name': 'Aarav Sharma',
        'class': 'Grade 10',
        'section': 'A',
        'roll_no': 12,
        'push_topic': 'school-1-student-1-abc',
        'section_push_topic': 'school-1-section-5-def',
      },
      {
        'id': 2,
        'name': 'Sita Sharma',
        'class': 'Grade 6',
        'section': 'B',
        'roll_no': 3,
      },
    ];
    final wanted = int.tryParse(r.url.queryParameters['student'] ?? '');
    return _json({
      'data': {
        'role': role,
        'features': [
          'attendance',
          'fees',
          'exams',
          'homework',
          'timetable',
          'notices',
          'events',
          'push',
          'transport',
          'library',
          'payroll',
          'hostel',
          'outpass',
        ],
        if (role == 'guardian' || role == 'student')
          'children': role == 'student' ? children.take(1).toList() : children,
        if (role == 'guardian' || role == 'student')
          'student': children.firstWhere(
            (c) => c['id'] == wanted,
            orElse: () => children.first,
          ),
        'academic_year': '2083/84',
        'today': {
          'date_ad': '2026-11-20',
          'date_bs': '2083-08-05',
          'day_name': 'Friday',
          'is_saturday': false,
        },
        'stats': role != 'admin'
            ? <String, int>{}
            : {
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
          },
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
          },
        ],
        'today_attendance': role == 'guardian' || role == 'student'
            ? 'absent'
            : null,
        'fees_due': role == 'guardian' || role == 'student'
            ? {'amount': 'Rs. 2,500.00', 'overdue': true}
            : null,
        'next_exam': role == 'guardian' || role == 'student'
            ? {
                'term': 'Second Terminal',
                'date': '2026-11-28',
                'date_bs': '2083-08-12',
                'day': 'Saturday',
                'subject': 'Mathematics',
                'starts_at': '10:00',
                'ends_at': '13:00',
                'room': 'Hall A',
                'days_left': 5,
              }
            : null,
      },
    });
  }
}

/// Fingerprint/face stand-in. By default the phone has no lock, so nothing prompts.
class FakeDeviceAuth implements DeviceAuth {
  FakeDeviceAuth({this.supported = false, this.approve = true});
  bool supported;
  bool approve;
  final reasons = <String>[];

  @override
  Future<bool> available() async => supported;

  @override
  Future<bool> authenticate(String reason) async {
    reasons.add(reason);
    return supported && approve;
  }
}

class FakePush extends PushService {
  FakePush() {
    available = true;
  }

  /// What the phone says about notifications. Default: already allowed, so the app never
  /// asks (tests of the question set [PushPermission.notAsked]).
  PushPermission state = PushPermission.allowed;

  /// What the system prompt answers.
  PushPermission answer = PushPermission.allowed;
  int prompts = 0;

  @override
  Future<PushPermission> permission() async => state;

  @override
  Future<PushPermission> requestPermission() async {
    prompts++;
    return state = answer;
  }

  @override
  Future<List<String>> sync({
    required List<String> current,
    required List<String> wanted,
  }) async => wanted;
}

/// AppState with a school already selected, talking to [api].
Future<AppState> schoolState(
  FakeApi api, {
  Map<String, Object> prefs = const {},
  FakeDeviceAuth? auth,
  ManualNetworkStatus? network,
  FakeHomeScreenWidget? homeWidget,
  ResponseCache? cache,
  FakeScreenPrivacy? screenPrivacy,
  FakeSharedFiles? sharedFiles,
  FakeDeviceProfile? deviceProfile,
  String? whiteLabelUrl,
  String? whiteLabelCode,
  String? platformApiUrl,
  SessionStore? sessions,
}) async {
  SharedPreferences.setMockInitialValues(prefs);
  final p = await SharedPreferences.getInstance();
  final app = AppState(
    settings: SettingsStore(p),
    cache: cache ?? MemoryResponseCache(),
    push: FakePush(),
    sessions: sessions ?? MemorySessionStore(),
    httpClient: api.client,
    deviceAuth: auth ?? FakeDeviceAuth(),
    network: network ?? ManualNetworkStatus(),
    homeWidget: homeWidget ?? FakeHomeScreenWidget(),
    screenPrivacy: screenPrivacy ?? FakeScreenPrivacy(),
    sharedFiles: sharedFiles ?? FakeSharedFiles(),
    deviceProfile: deviceProfile ?? FakeDeviceProfile(),
    schoolApiUrl: whiteLabelUrl,
    schoolCode: whiteLabelCode,
    platformApiUrl: platformApiUrl,
  );
  await app.selectSchool(whiteLabelUrl ?? apiUrl, name: 'Everest Academy');
  app.ready = true;
  return app;
}

/// Sign-in with an admission number asks for the school: picks Everest Academy.
Future<void> pickSchoolIfAsked(WidgetTester tester) async {
  final field = find.byKey(const Key('sign-in-school'));
  if (field.evaluate().isEmpty) return;
  await tester.ensureVisible(field);
  await tester.tap(field);
  await tester.pumpAndSettle();
  await tester.tap(find.byKey(const Key('school-everest')));
  await tester.pumpAndSettle();
}

/// Localized, themed app around [child] with [app] provided.
Widget harness(
  Widget child, {
  AppState? app,
  Locale locale = const Locale('en'),
}) {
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
  return app == null
      ? material
      : ChangeNotifierProvider.value(value: app, child: material);
}

/// A tall phone viewport so a whole form or detail page fits on screen.
void tallView(WidgetTester tester) {
  tester.view.physicalSize = const Size(1080, 4000);
  tester.view.devicePixelRatio = 2.0;
  addTearDown(tester.view.reset);
}

/// Text fields of a multipart/form-data body (numbers as ints, like the JSON tests expect).
Map<String, dynamic> _multipartFields(String body) {
  final out = <String, dynamic>{};
  for (final m in RegExp(
    r'name="([^"]+)"\r\n\r\n([^\r]*)\r\n',
  ).allMatches(body)) {
    final v = m.group(2)!;
    out[m.group(1)!] = int.tryParse(v) ?? v;
  }
  return out;
}

/// A 422 validation error response, as Laravel sends it.
http.Response http422(Map<String, List<String>> errors) => http.Response.bytes(
  utf8.encode(
    jsonEncode({'message': errors.values.first.first, 'errors': errors}),
  ),
  422,
  headers: {'content-type': 'application/json'},
);
