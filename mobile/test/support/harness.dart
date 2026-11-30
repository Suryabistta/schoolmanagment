import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart' show formatPaisa;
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
import 'package:school_app/screens/portal/portal_widgets.dart';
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
    'editor@everest.np': 'editor',
    'twofa@everest.np': 'teacher',
  };
  static const secrets = {
    'acc@everest.np': 'secret',
    '2083-0042': '112233',
    '9801234567': '246810',
    '9812345678': '135790',
    'teacher@everest.np': 'secret',
    'admin@everest.np': 'secret',
    'editor@everest.np': 'secret',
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

  /// School admin: notices published and inquiry updates sent from the app.
  final postedNotices = <Map<String, dynamic>>[];
  final updatedInquiries = <String>[];

  /// SMS from the app: review (estimate) bodies and sent bodies.
  final smsEstimates = <Map<String, dynamic>>[];
  final sentSms = <Map<String, dynamic>>[];

  /// Recipients the SMS estimate states (the server's count after removing repeats).
  int smsRecipients = 2;

  /// Modules this school does not use: left out of the overview's `features`. Also the
  /// school's own switches ('leave', 'homework_submissions', 'staff_checkin',
  /// 'event_replies'); event replies switched off answer 404 like the server.
  final featuresOff = <String>{};

  /// Teachers: photo submissions already sent for each recent homework (overview).
  int recentHomeworkSubmissions = 0;

  /// What the admin home says is waiting (key => count).
  Map<String, int> adminAttention = {
    'deposits': 1,
    'leave': 2,
    'registers': 0,
    'marks': 0,
    'messages': 2,
    'admissions': 3,
    'contact': 1,
  };
  final decidedPayments = <String>[];

  /// Fee collection from the phone: every body posted, and the receipts saved by
  /// `request_id` (a retry with the same id gets the saved receipt back, like the server).
  final feeCollectBodies = <Map<String, dynamic>>[];
  final feeCollectReceipts = <String, Map<String, dynamic>>{};

  /// The collector's cash for today has been handed over (cash is refused).
  bool feeCollectCashHandedOver = false;

  /// The next collection is saved, but its answer never reaches the phone.
  bool dropNextFeeCollectAnswer = false;

  /// Parent engagement (meetings, event replies, permission slips): what the app sent.
  /// Meeting 4 (10:00–11:00, 15-minute slots): child id -> booked time; 10:30 is another
  /// family's, so booking it is refused like a slot taken a moment ago.
  final ptmBookings = <int, String>{2: '10:00'};
  final createdMeetings = <Map<String, dynamic>>[];
  final cancelledBookings = <int>[];

  /// Event slug -> the parent's reply ({response, attending}).
  final eventReplies = <String, Map<String, dynamic>>{};

  /// Slip 7: child id -> {decision, note}; and slips published from the app.
  final slipAnswers = <int, Map<String, dynamic>>{
    2: {'decision': 'allow', 'note': null},
  };
  final createdSlips = <Map<String, dynamic>>[];

  /// Gate pass id -> status, moved on by POST /portal/gate/{id}.
  final gate = <int, String>{21: 'approved', 22: 'departed'};

  /// Body of the last roll-call save.
  Map<String, dynamic>? savedRollCall;

  /// Homework photo submissions: homework id => the child's status (`submitted`, `seen`),
  /// and the submissions and "mark seen"s the app sent (fakes at the end of this file).
  final homeworkPhotoStatus = <int, String>{};
  final submittedHomework = <Map<String, dynamic>>[];
  final seenSubmissions = <Map<String, dynamic>>[];

  /// Staff check-in today ("HH:mm"); null = not yet.
  String? checkedInAt;
  String? checkedOutAt;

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
    if (_isEngagement(path) && !(r.method == 'POST' && posts[path] != null)) {
      return _engagement(r, path);
    }
    if (_homeworkPhotosOrCheckIn(r, path) case final res?) return res;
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
    if (r.method == 'PUT' && path.startsWith('/portal/admin/inquiries/')) {
      updatedInquiries.add('$path ${r.body}');
      final body = jsonDecode(r.body) as Map<String, dynamic>;
      return _json({
        'data': {..._inquiry(7), 'status': body['status']},
      });
    }
    if (r.method == 'GET' && path.startsWith('/portal/accounts/collect/')) {
      return _feeCollectDues(r, int.parse(path.split('/').last));
    }
    if (r.method == 'GET' && path.startsWith('/portal/admin/students/')) {
      return _adminStudent(r, int.parse(path.split('/').last));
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
      if (path.startsWith('/portal/accounts/collect/')) {
        final res = _collectFee(r, int.parse(path.split('/').last), body);
        if (dropNextFeeCollectAnswer) {
          dropNextFeeCollectAnswer = false;
          throw http.ClientException('Connection reset by peer');
        }
        return res;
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
      if (path == '/portal/sms/estimate' || path == '/portal/sms') {
        final message = '${body['message'] ?? ''}';
        final unicode = message.runes.any((c) => c > 0x7f);
        final length = message.length;
        final segments = length == 0
            ? 0
            : (unicode
                  ? (length <= 70 ? 1 : (length + 66) ~/ 67)
                  : (length <= 160 ? 1 : (length + 152) ~/ 153));
        if (path == '/portal/sms') {
          sentSms.add(body);
          return _json({
            'data': {
              'batch_id': 'b-${sentSms.length}',
              'queued': smsRecipients,
              'duplicates': 0,
              'invalid': 0,
              'credits': smsRecipients * segments,
            },
          }, 201);
        }
        smsEstimates.add(body);
        return _json({
          'data': {
            'recipients': smsRecipients,
            'duplicates': 1,
            'invalid': 0,
            'encoding': unicode ? 'unicode' : 'gsm7',
            'length': length,
            'segments': segments,
            'credits': smsRecipients * segments,
            'allowance': {'left': 4990, 'limit': 5000},
            'gateway_ready': true,
            'test_mode': false,
            'can_send': true,
          },
        });
      }
      if (path == '/portal/admin/notices') {
        postedNotices.add(body);
        return _json({
          'data': {'id': 9, 'slug': 'notice', 'title': body['title']},
        }, 201);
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
          'modules': ['admissions', 'news', 'notices', 'events', 'gallery'],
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
      '/portal/overview' => _withoutFeatures(_overview(r)),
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
      '/portal/admin/home' => _authed(r, {
        'students': {
          'active': 192,
          'admitted_this_year': 22,
          'year': '2083',
          'girls': 97,
          'boys': 95,
        },
        'attendance': {
          'holiday': null,
          'percent': 97.9,
          'present': 188,
          'marked': 192,
          'sections': 16,
          'sections_marked': 16,
          'change': 2.5,
          'trend': [95.1, 94.0, 96.2, 93.8, 95.5, 95.4, 97.9],
        },
        'fees': {
          'today': 'रु 12,200',
          'receipts': 3,
          'month': 'रु 2,75,400',
          'month_label': 'Mangsir 2083',
        },
        'dues': {
          'outstanding': 'रु 10,17,800',
          'overdue': 'रु 3,09,200',
          'students_owing': 142,
          'collected_percent': 60.6,
        },
        'attendance_trend': {
          'labels': [for (var i = 1; i <= 14; i++) '$i Man'],
          'values': [for (var i = 0; i < 14; i++) 90.0 + i % 7],
        },
        'fee_trend': {
          'labels': [for (var i = 1; i <= 30; i++) '$i Kar'],
          'values': [for (var i = 0; i < 30; i++) (i % 5) * 12000.0],
          'total': 'रु 7,33,200',
        },
        'attention': [
          for (final e in adminAttention.entries)
            {'key': e.key, 'label': e.key, 'count': e.value},
        ],
        'modules': ['staff', 'admissions'],
      }),
      '/portal/admin/students' => _adminStudents(r),
      '/portal/admin/staff' => _authedList(r, [
        {
          'id': 4,
          'name': 'Bishnu Prasad Dahal',
          'designation': 'Teacher',
          'department': 'Science',
          'phone': '9800000011',
          'email': 'bishnu@everest.np',
          'status': 'active',
          'status_label': 'Active',
        },
        {
          'id': 5,
          'name': 'Hari Bahadur Khadka',
          'designation': 'Accountant',
          'department': null,
          'phone': null,
          'email': null,
          'status': 'on_leave',
          'status_label': 'On leave',
        },
      ]),
      '/portal/admin/attendance' => _authed(r, {
        'date':
            r.url.queryParameters['date'] ??
            DateTime.now().toIso8601String().substring(0, 10),
        'date_bs': '2083-08-14',
        'holiday': null,
        'totals': {
          'students': 24,
          'marked': 12,
          'present': 10,
          'absent': 1,
          'late': 1,
          'leave': 0,
          'percent': 91.7,
        },
        'sections': [
          {
            'id': 42,
            'name': 'Grade 5 – A',
            'students': 12,
            'marked': 12,
            'present': 10,
            'absent': 1,
            'late': 1,
            'leave': 0,
          },
          {
            'id': 43,
            'name': 'Grade 5 – B',
            'students': 12,
            'marked': 0,
            'present': 0,
            'absent': 0,
            'late': 0,
            'leave': 0,
          },
        ],
      }),
      '/portal/admin/inquiries' => _authed(r, {
        'items': [_inquiry(7), _inquiry(8, status: 'contacted')],
        'page': 1,
        'last_page': 1,
        'counts': {'new': 1, 'contacted': 1, 'under_review': 0, 'closed': 0},
      }),
      '/portal/sms/options' => _authed(r, _smsOptions(r)),
      '/portal/sms/history' => _authed(r, {
        'batches': [
          {
            'batch_id': 'b-1',
            'message': 'School closed tomorrow due to heavy rain.',
            'purpose': 'emergency',
            'sent_by': 'Head Teacher',
            'created_bs': '2083-08-05',
            'recipients': 120,
            'sent': 110,
            'pending': 6,
            'failed': 3,
            'invalid': 1,
            'segments': 1,
            'credits': 119,
          },
        ],
      }),
      '/portal/admin/notice-options' => _authed(r, {
        'categories': [
          {'id': 1, 'name': 'General'},
        ],
        'audiences': [
          {'value': 'class:5', 'label': 'Grade 5 (all sections)'},
          {'value': 'section:42', 'label': 'Grade 5 – A'},
        ],
      }),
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
          'submission_status': homeworkPhotoStatus[1] ?? 'not_submitted',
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
          'submission_status': 'seen',
          'teacher_comment': 'Good handwriting.',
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
        'can_request': !featuresOff.contains('leave'),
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

  static bool _isEngagement(String path) =>
      path.startsWith('/portal/meetings') ||
      path.startsWith('/portal/slips') ||
      path.startsWith('/portal/events');

  /// Meetings, event replies and permission slips (see the fields above).
  http.Response _engagement(http.Request r, String path) {
    if (!_signedIn(r)) return _json({'message': 'Unauthenticated.'}, 401);
    final role = (r.headers['Authorization'] ?? '').substring(
      'Bearer tok-'.length,
    );
    final parent = role == 'guardian';
    final staff = role == 'teacher' || role == 'admin';
    if (!parent && !staff) {
      return _json({'message': 'Only parents and staff can see this.'}, 403);
    }
    if (path.startsWith('/portal/events') &&
        featuresOff.contains('event_replies')) {
      return _json({'message': 'This school does not use this feature.'}, 404);
    }
    final body = r.body.isEmpty
        ? <String, dynamic>{}
        : jsonDecode(r.body) as Map<String, dynamic>;
    const ends = {
      '10:00': '10:15',
      '10:15': '10:30',
      '10:30': '10:45',
      '10:45': '11:00',
    };
    final times = ends.keys;
    Map<String, dynamic> booking(int child) => {
      'id': 100 + child,
      'time': ptmBookings[child],
      'ends': ends[ptmBookings[child]],
      'can_cancel': true,
    };
    final taken = {...ptmBookings.values, '10:30'};
    Map<String, dynamic> meeting() => {
      'id': 4,
      'title': 'Parent–teacher meeting',
      'teacher': 'Gita Karki',
      'date': '2026-12-02',
      'date_bs': '2083-08-16',
      'day': 'Wednesday',
      'starts_at': '10:00',
      'ends_at': '11:00',
      'slot_minutes': 15,
      'location': 'Room 5',
      'sections': ['Grade 10 – A'],
      'total_slots': 4,
      'is_over': false,
      if (staff) 'booked': taken.length,
      if (parent) ...{
        'free_slots': times.where((t) => !taken.contains(t)).length,
        'children': [
          for (final c in const [(1, 'Aarav Sharma'), (2, 'Sita Sharma')])
            {
              'student_id': c.$1,
              'name': c.$2,
              'booking': ptmBookings.containsKey(c.$1) ? booking(c.$1) : null,
            },
        ],
      },
    };
    Map<String, dynamic> event() => {
      'slug': 'sports-day',
      'title': 'Annual sports day',
      'starts_at': '2026-11-27T10:00:00+05:45',
      'ends_at': null,
      'date_bs': '2083-08-11',
      'time': '10:00',
      'location': 'Ground',
      'is_cancelled': false,
      'can_reply': parent,
      'my_reply': parent ? eventReplies['sports-day'] : null,
      'counts': parent
          ? null
          : {
              'going': 12,
              'maybe': 3,
              'not_going': 2,
              'attending': 31,
              'replies': 17,
            },
    };
    Map<String, dynamic> answer(int child, String name, {int? roll}) => {
      'student_id': child,
      'name': name,
      'decision': slipAnswers[child]?['decision'],
      'note': slipAnswers[child]?['note'],
      'answered_by': slipAnswers.containsKey(child) ? 'Ram Sharma' : null,
      'answered_bs': slipAnswers.containsKey(child) ? '2083-08-07' : null,
      'roll_no': ?roll,
    };
    Map<String, dynamic> slip() => {
      'id': 7,
      'title': 'Picnic to Godawari',
      'details': 'The bus leaves at 8:00 and is back by 16:00. Bring lunch.',
      'audience': 'Grade 10 – A',
      'due_on': '2026-11-27',
      'due_bs': '2083-08-11',
      'requires_response': true,
      'is_open': true,
      if (parent)
        'children': [answer(1, 'Aarav Sharma'), answer(2, 'Sita Sharma')],
      if (staff)
        'counts': {'students': 3, 'allowed': 1, 'declined': 1, 'waiting': 1},
    };
    final info = {
      'id': 8,
      'title': 'Photos on the school website',
      'details': null,
      'audience': null,
      'due_on': '2026-11-20',
      'due_bs': '2083-08-04',
      'requires_response': false,
      'is_open': false,
      if (parent)
        'children': [
          {'student_id': 1, 'name': 'Aarav Sharma', 'decision': null},
        ],
      if (staff)
        'counts': {'students': 3, 'allowed': 0, 'declined': 0, 'waiting': 3},
    };
    final segments = path.split('/'); // '', portal, meetings|slips|events, …
    return switch ((r.method, segments.skip(2).toList())) {
      ('GET', ['meetings']) => _json({
        'data': {
          'meetings': [
            meeting(),
            if (staff) {...meeting(), 'id': 3, 'is_over': true, 'booked': 3},
          ],
          'cancel_hours': 2,
        },
      }),
      ('GET', ['meetings', 'options']) => _json({
        'data': {
          'sections': [
            {'id': 5, 'name': 'Grade 10 – A'},
            {'id': 6, 'name': 'Grade 10 – B'},
          ],
          'teachers': role == 'admin'
              ? [
                  {'id': 3, 'name': 'Gita Karki'},
                ]
              : [],
          'slot_minutes': [5, 10, 15, 20, 30],
          'cancel_hours': 2,
        },
      }),
      ('POST', ['meetings']) => () {
        createdMeetings.add(body);
        return _json({
          'data': {...meeting(), 'id': 9},
        }, 201);
      }(),
      ('GET', ['meetings', '4']) => _json({
        'data': {
          ...meeting(),
          'slots': [
            for (final t in times)
              {
                'time': t,
                'ends': ends[t],
                if (parent) ...{
                  'free': !taken.contains(t),
                  'past': false,
                  'mine': [
                    for (final e in ptmBookings.entries)
                      if (e.value == t) e.key,
                  ].firstOrNull,
                },
                if (staff)
                  'booking': t == '10:30'
                      ? {
                          'id': 50,
                          'student': 'Hari Thapa',
                          'class': 'Grade 10 – A',
                          'roll_no': 7,
                          'guardian': 'Maya Thapa',
                          'phone': role == 'admin' ? '9800000077' : null,
                        }
                      : null,
              },
          ],
        },
      }),
      ('POST', ['meetings', '4', 'book']) => () {
        final slot = body['slot'] as String;
        if (taken.contains(slot)) {
          return http422({
            'slot': [
              'Someone has just booked that time. Please choose another.',
            ],
          });
        }
        ptmBookings[body['student'] as int] = slot;
        return _json({'data': booking(body['student'] as int)}, 201);
      }(),
      ('POST', ['meetings', 'bookings', final id, 'cancel']) => () {
        cancelledBookings.add(int.parse(id));
        ptmBookings.remove(int.parse(id) - 100);
        return _json({
          'data': {'cancelled': true},
        });
      }(),
      ('GET', ['events']) => _json({
        'data': {
          'events': [event()],
        },
      }),
      ('GET', ['events', 'sports-day']) => _json({
        'data': {
          ...event(),
          if (staff)
            'replies': [
              {
                'guardian': 'Ram Sharma',
                'children': 'Aarav, Sita',
                'response': 'going',
                'attending': 3,
                'replied_bs': '2083-08-06',
              },
            ],
        },
      }),
      ('PUT', ['events', 'sports-day', 'reply']) => () {
        final response = body['response'] as String;
        eventReplies['sports-day'] = {
          'response': response,
          'attending': response == 'not_going'
              ? null
              : (body['attending'] ?? 1),
        };
        return _json({'data': event()});
      }(),
      ('GET', ['slips']) => _json({
        'data': {
          'slips': [slip(), info],
        },
      }),
      ('GET', ['slips', 'options']) => _json({
        'data': {
          'audiences': [
            {'value': 'class:5', 'label': 'Grade 10 (all sections)'},
            {'value': 'section:5', 'label': 'Grade 10 – A'},
          ],
        },
      }),
      ('POST', ['slips']) => () {
        createdSlips.add(body);
        return _json({'data': slip()}, 201);
      }(),
      ('GET', ['slips', '7']) => _json({
        'data': {
          ...slip(),
          if (staff)
            'sections': [
              {
                'id': 5,
                'name': 'Grade 10 – A',
                'counts': {
                  'students': 3,
                  'allowed': 1,
                  'declined': 1,
                  'waiting': 1,
                },
                'students': [
                  answer(2, 'Sita Sharma', roll: 2),
                  {
                    'student_id': 3,
                    'name': 'Hari Thapa',
                    'decision': 'decline',
                    'note': 'He has an exam the next day.',
                    'answered_by': 'Maya Thapa',
                    'answered_bs': '2083-08-07',
                    'roll_no': 7,
                  },
                  {
                    'student_id': 1,
                    'name': 'Aarav Sharma',
                    'decision': null,
                    'roll_no': 12,
                  },
                ],
              },
            ],
        },
      }),
      ('POST', ['slips', '7', 'respond']) => () {
        final child = body['student'] as int;
        slipAnswers[child] = {
          'decision': body['decision'],
          'note': body['note'],
        };
        return _json({'data': answer(child, 'Aarav Sharma')});
      }(),
      _ => _json({'message': 'Not Found'}, 404),
    };
  }

  bool _signedIn(http.Request r) =>
      (r.headers['Authorization'] ?? '').startsWith('Bearer tok-');

  /// SMS options: admins (`tok-admin`) every group, class teachers their own section.
  Map<String, dynamic> _smsOptions(http.Request r) {
    final admin = (r.headers['Authorization'] ?? '').contains('admin');
    final sectionA = {
      'id': 42,
      'name': 'A',
      'label': 'Grade 5 – A',
      'recipients': 30,
    };
    return {
      'full_access': admin,
      'targets': admin
          ? [
              {'value': 'all_guardians', 'recipients': 120},
              {'value': 'class', 'recipients': null},
              {'value': 'sections', 'recipients': null},
              {'value': 'all_staff', 'recipients': 28},
            ]
          : [
              {'value': 'sections', 'recipients': null},
            ],
      'classes': [
        {
          'id': 5,
          'name': 'Grade 5',
          'recipients': admin ? 58 : null,
          'sections': [
            sectionA,
            if (admin)
              {'id': 43, 'name': 'B', 'label': 'Grade 5 – B', 'recipients': 28},
          ],
        },
      ],
      'purposes': ['emergency', 'announcement', 'fee_due', 'custom'],
      'max_length': 500,
      'gateway_ready': smsGatewayReady,
      'test_mode': false,
      'allowance': admin
          ? {'left': 4990, 'limit': 5000}
          : {'left': 300, 'limit': 300},
      'balance': null,
      'parts': {
        'gsm7_single': 160,
        'gsm7_part': 153,
        'unicode_single': 70,
        'unicode_part': 67,
      },
    };
  }

  /// False: the school has no SMS gateway set up yet.
  bool smsGatewayReady = true;

  http.Response _authed(http.Request r, Map<String, dynamic> data) =>
      _signedIn(r)
      ? _json({'data': data})
      : _json({'message': 'Unauthenticated.'}, 401);

  http.Response _authedList(http.Request r, List<Map<String, dynamic>> data) =>
      _signedIn(r)
      ? _json({'data': data})
      : _json({'message': 'Unauthenticated.'}, 401);

  /// Admin student directory: 30 a page, `q` filters by name.
  int adminStudentCount = 3;
  http.Response _adminStudents(http.Request r) {
    final q = (r.url.queryParameters['q'] ?? '').toLowerCase();
    final page = int.tryParse(r.url.queryParameters['page'] ?? '') ?? 1;
    final all = [
      for (var i = 1; i <= adminStudentCount; i++)
        {
          'id': 100 + i,
          'name': i == 1 ? 'Sita Sharma' : 'Student $i',
          'admission_no': '2080-${i.toString().padLeft(4, '0')}',
          'class': 'Grade 5 – A',
          'roll_no': i,
          'gender': 'female',
          'photo_url': null,
        },
    ].where((s) => (s['name'] as String).toLowerCase().contains(q)).toList();
    return _authed(r, {
      'students': all.skip((page - 1) * 30).take(30).toList(),
      'page': page,
      'last_page': (all.length / 30).ceil().clamp(1, 1000),
      'total': all.length,
      'sections': [
        {'id': 42, 'name': 'Grade 5 – A'},
        {'id': 43, 'name': 'Grade 5 – B'},
      ],
    });
  }

  /// What a student owes today at the counter: Rs 9,300 (Rs 100 of it a late fine).
  http.Response _feeCollectDues(http.Request r, int id) {
    final admin = (r.headers['Authorization'] ?? '').contains('admin');
    Map<String, dynamic> method(
      String value,
      String label, {
      bool ref = true,
    }) => {
      'value': value,
      'label': label,
      'short_label': label,
      'needs_reference': ref,
      'needs_approval': ref && value != 'qr' && !admin,
    };
    return _authed(r, {
      'student': {
        'id': id,
        'name': 'Sita Sharma',
        'admission_no': '2080-0001',
        'class': 'Grade 5 – A',
        'roll_no': 1,
      },
      'date': '2026-11-23',
      'date_bs': '2083-08-07',
      'total_due': 930000,
      'total_due_formatted': 'रु 9,300.00',
      'fines': 10000,
      'fines_formatted': 'रु 100.00',
      'advance': 0,
      'advance_formatted': 'रु 0.00',
      'dues': [
        {
          'id': 1,
          'invoice_no': 'INV-2083-0101',
          'period': 'Kartik 2083',
          'due_on_bs': '2083-07-15',
          'fine': 10000,
          'fine_formatted': 'रु 100.00',
          'due': 510000,
          'due_formatted': 'रु 5,100.00',
          'is_overdue': true,
          'is_library_fine': false,
        },
        {
          'id': 2,
          'invoice_no': 'INV-2083-0102',
          'period': 'Mangsir 2083',
          'due_on_bs': '2083-08-15',
          'fine': 0,
          'fine_formatted': null,
          'due': 420000,
          'due_formatted': 'रु 4,200.00',
          'is_overdue': false,
          'is_library_fine': false,
        },
      ],
      'pending': [],
      'methods': [
        method('cash', 'Cash', ref: false),
        method('qr', 'QR / wallet (Fonepay)'),
        method('bank', 'Bank deposit voucher'),
        method('cheque', 'Cheque'),
      ],
      'cash_handed_over': feeCollectCashHandedOver && !admin,
      'can_waive_fine': admin,
    });
  }

  /// Records a collection like the server: the same `request_id` again returns that receipt.
  http.Response _collectFee(
    http.Request r,
    int student,
    Map<String, dynamic> body,
  ) {
    if (!_signedIn(r)) return _json({'message': 'Unauthenticated.'}, 401);
    feeCollectBodies.add(body);
    final requestId = body['request_id'] as String;
    final saved = feeCollectReceipts[requestId];
    if (saved != null) {
      return _json({
        'data': {...saved, 'replayed': true},
      });
    }
    final admin = (r.headers['Authorization'] ?? '').contains('admin');
    final method = body['method'] as String;
    if (method == 'cash' && feeCollectCashHandedOver && !admin) {
      return http422({
        'method': [
          'Cash for today has already been handed over. Ask a school admin to record this receipt.',
        ],
      });
    }
    int paisa(Object? v) => (double.parse('$v') * 100).round();
    final amount = paisa(body['amount']);
    final tendered = body['tendered'] == null ? null : paisa(body['tendered']);
    final pending = !admin && (method == 'bank' || method == 'cheque');
    final number = feeCollectReceipts.length + 12;
    final receipt = {
      'id': 50 + feeCollectReceipts.length,
      'receipt_no': '2083/84-${number.toString().padLeft(5, '0')}',
      'amount': formatPaisa(amount),
      'amount_paisa': amount,
      'method': method,
      'method_label': {
        'cash': 'Cash',
        'qr': 'QR / wallet (Fonepay)',
        'bank': 'Bank deposit voucher',
        'cheque': 'Cheque',
      }[method],
      'reference': body['reference'],
      'approval': pending ? 'pending' : 'approved',
      'is_pending': pending,
      'paid_on': '2026-11-23',
      'paid_bs': '2083-08-07',
      'fine': body['waive_fine'] == true ? null : 'रु 100.00',
      'tendered': tendered == null ? null : formatPaisa(tendered),
      'change': tendered != null && tendered > amount
          ? formatPaisa(tendered - amount)
          : null,
      'advance_kept': amount > 930000 ? formatPaisa(amount - 930000) : null,
      'student': {'id': student, 'name': 'Sita Sharma', 'class': 'Grade 5 – A'},
      'pdf_url':
          'https://everest.edu.np/documents/receipt/${50 + feeCollectReceipts.length}?signature=abc',
      'replayed': false,
    };
    feeCollectReceipts[requestId] = receipt;
    return _json({'data': receipt}, 201);
  }

  http.Response _adminStudent(http.Request r, int id) => _authed(r, {
    'id': id,
    'name': 'Sita Sharma',
    'name_np': 'सीता शर्मा',
    'admission_no': '2080-0001',
    'status': 'active',
    'status_label': 'Active',
    'class': 'Grade 5 – A',
    'section_id': 42,
    'roll_no': 1,
    'gender': 'female',
    'date_of_birth_bs': '2072-03-14',
    'blood_group': 'B+',
    'address': 'Lalitpur-3',
    'admitted_on_bs': '2080-01-05',
    'photo_url': null,
    'guardians': [
      {
        'name': 'Ram Sharma',
        'relation': 'Father',
        'phone': '9801234567',
        'email': null,
        'is_primary': true,
      },
    ],
    'attendance': {
      'days': 84,
      'present': 80,
      'absent': 3,
      'late': 1,
      'leave': 0,
      'percent': 96.4,
    },
    'fees': {'due': 'रु 9,300', 'overdue': true, 'invoices': 2},
  });

  Map<String, dynamic> _inquiry(int id, {String status = 'new'}) => {
    'id': id,
    'type': 'admission',
    'reference': 'ADM-2083-000$id',
    'name': 'Gita Thapa',
    'student_name': 'Asha Thapa',
    'applying_grade': 'Grade 5',
    'subject': null,
    'phone': '9800000999',
    'email': 'gita@example.com',
    'message': 'Is there a seat in Grade 5?',
    'status': status,
    'status_label': status,
    'admin_notes': null,
    'created_at': '2026-11-29T10:20:00+05:45',
    'created_bs': '2083-08-13',
  };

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

  /// The overview with [featuresOff] taken out of its `features`, like a school without those modules.
  http.Response _withoutFeatures(http.Response res) {
    if (featuresOff.isEmpty || res.statusCode != 200) return res;
    final body = jsonDecode(utf8.decode(res.bodyBytes)) as Map<String, dynamic>;
    final data = body['data'] as Map<String, dynamic>;
    data['features'] = [
      for (final f in data['features'] as List)
        if (!featuresOff.contains(f)) f,
    ];
    return _json(body);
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
          'admissions',
          'chat',
          'meetings',
          'permission_slips',
          // The school's own switches (Settings → App & features), all on here.
          'leave',
          'homework_submissions',
          'staff_checkin',
          'event_replies',
        ],
        // Staff: their private push topic (new messages, staff alerts).
        if (const {'teacher', 'admin', 'accountant', 'editor'}.contains(role))
          'staff_push_topic':
              'school-1-user-${const {'admin': 1, 'accountant': 3, 'editor': 5, 'teacher': 7}[role]}-abc',
        'can_send_sms': role == 'admin' || role == 'teacher',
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
            if (role == 'teacher') 'submissions': recentHomeworkSubmissions,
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
        'attendance_month': role == 'guardian' || role == 'student'
            ? {
                'month': 'Mangsir',
                'days': 10,
                'present': 9,
                'absent': 1,
                'late': 0,
                'leave': 0,
                'percent': 90.0,
              }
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

/// Homework photo submissions and staff check-in (`/portal/homework/…`, `/portal/check-in`,
/// `/portal/check-out`, `/portal/admin/staff-attendance`). Null for every other request;
/// a test's own `posts` override still wins.
extension on FakeApi {
  http.Response? _homeworkPhotosOrCheckIn(http.Request r, String path) {
    if (r.method == 'POST' && posts.containsKey(path)) return null;
    final get = r.method == 'GET';
    final post = r.method == 'POST';
    Map<String, dynamic> body() =>
        (r.headers['content-type'] ?? '').startsWith('multipart/')
        ? _multipartFields(r.body)
        : (r.body.isEmpty ? {} : jsonDecode(r.body) as Map<String, dynamic>);

    final mine = RegExp(
      r'^/portal/homework/(\d+)/submission$',
    ).firstMatch(path);
    if (mine != null) {
      final id = int.parse(mine[1]!);
      if (post) {
        final files = RegExp(
          r'filename="([^"]+)"',
        ).allMatches(r.body).map((m) => m[1]).toSet();
        submittedHomework.add({
          ...body()..removeWhere((k, _) => files.contains(k)),
          'homework': id,
          'files': files.length,
        });
        homeworkPhotoStatus[id] = 'submitted';
        return _json({'data': _familySubmission(id)}, 201);
      }
      if (get) return _authed(r, _familySubmission(id));
    }
    final list = RegExp(
      r'^/portal/homework/(\d+)/submissions$',
    ).firstMatch(path);
    if (list != null && get) {
      final subs = [
        _teacherSubmission(61, 41, 'Aarav Sharma', 1),
        _teacherSubmission(62, 42, 'Sita Sharma', 2, late: true),
      ];
      return _authed(r, {
        'homework': _hwSummary(int.parse(list[1]!)),
        'counts': {
          'class_size': 3,
          'submitted': 2,
          'seen': subs.where((s) => s['seen'] == true).length,
          'not_submitted': 1,
        },
        'submissions': subs,
        'not_submitted': [
          {'id': 43, 'name': 'Hari Thapa', 'roll_no': 3},
        ],
      });
    }
    final seen = RegExp(
      r'^/portal/homework-submissions/(\d+)/seen$',
    ).firstMatch(path);
    if (seen != null && post) {
      final id = int.parse(seen[1]!);
      seenSubmissions.add({'id': id, ...body()});
      return _json({'data': _teacherSubmission(id, 41, 'Aarav Sharma', 1)});
    }
    if (path == '/portal/check-in' && get) return _authed(r, _checkInState());
    if (path == '/portal/check-in' && post) {
      final created = checkedInAt == null;
      checkedInAt ??= '09:50';
      return _json({'data': _checkInState()}, created ? 201 : 200);
    }
    if (path == '/portal/check-out' && post) {
      if (checkedInAt == null) {
        return http422({
          'check_out': ['You have not checked in today.'],
        });
      }
      checkedOutAt = '16:05';
      return _json({'data': _checkInState()});
    }
    if (path == '/portal/admin/staff-attendance' && get) {
      Map<String, dynamic> row(
        int id,
        String name,
        String state, {
        String? checkIn,
        String? source,
      }) => {
        'id': id,
        'name': name,
        'designation': 'Teacher',
        'state': state,
        'status': state == 'not_yet' ? null : state,
        'check_in': checkIn,
        'check_out': null,
        'source': source,
        'remark': null,
      };
      return _authed(r, {
        'date': DateTime.now().toIso8601String().substring(0, 10),
        'date_bs': '2083-08-14',
        'holiday': null,
        'day_starts_at': '10:00',
        'late_after': '10:15',
        'totals': {
          'staff': 5,
          'checked_in': 2,
          'late': 1,
          'on_leave': 1,
          'absent': 0,
          'not_yet': 2,
        },
        'staff': [
          row(
            4,
            'Bishnu Prasad Dahal',
            'present',
            checkIn: '09:42',
            source: 'app',
          ),
          row(5, 'Gita Karki', 'late', checkIn: '10:31', source: 'app'),
          row(6, 'Hari Bahadur Khadka', 'leave', source: 'web'),
          row(7, 'Maya Gurung', 'not_yet'),
          row(8, 'Ram Prasad Adhikari', 'not_yet'),
        ],
      });
    }
    return null;
  }

  Map<String, dynamic> _hwSummary(int id) => {
    'id': id,
    'title': 'Optics numericals',
    'subject': 'Science',
    'class': 'Grade 10 – A',
    'due_on': DateTime.now().toIso8601String().substring(0, 10),
    'due_on_bs': '2083-08-08',
  };

  Map<String, dynamic> _familySubmission(int id) {
    final status = homeworkPhotoStatus[id] ?? 'not_submitted';
    final seen = status == 'seen';
    return {
      'homework': _hwSummary(id),
      'status': status,
      'can_submit': !seen,
      'max_photos': 3,
      'submission': status == 'not_submitted'
          ? null
          : {
              'id': 60 + id,
              'photos': [
                'https://everest.edu.np/media/homework-submission/1/0?signature=x',
              ],
              'note': 'Done with Aarav.',
              'submitted_bs': '2083-08-07 18:20',
              'submitted_by': 'guardian',
              'submitted_by_name': 'Ram Sharma',
              'is_late': false,
              'seen': seen,
              'seen_bs': seen ? '2083-08-08' : null,
              'seen_by': seen ? 'Gita Karki' : null,
              'teacher_comment': seen ? 'Neat work, well done!' : null,
            },
    };
  }

  Map<String, dynamic> _teacherSubmission(
    int id,
    int student,
    String name,
    int roll, {
    bool late = false,
  }) {
    final seen = seenSubmissions.any((s) => s['id'] == id);
    return {
      'id': id,
      'student': {'id': student, 'name': name, 'roll_no': roll},
      'photos': [
        'https://everest.edu.np/media/homework-submission/$id/0?signature=x',
        'https://everest.edu.np/media/homework-submission/$id/1?signature=x',
      ],
      'note': late ? null : 'Page 2 is the diagram.',
      'submitted_bs': '2083-08-07 18:20',
      'submitted_by': 'guardian',
      'submitted_by_name': 'Ram Sharma',
      'is_late': late,
      'seen': seen,
      'seen_bs': seen ? '2083-08-08' : null,
      'seen_by': seen ? 'Hari Prasad' : null,
      'teacher_comment': seen
          ? seenSubmissions.lastWhere((s) => s['id'] == id)['comment']
          : null,
    };
  }

  Map<String, dynamic> _checkInState() => {
    'linked': true,
    'date': DateTime.now().toIso8601String().substring(0, 10),
    'date_bs': '2083-08-14',
    'holiday': null,
    'status': checkedInAt == null ? null : 'present',
    'check_in': checkedInAt,
    'check_out': checkedOutAt,
    'source': checkedInAt == null ? null : 'app',
    'by_office': false,
    'can_check_in': checkedInAt == null,
    'can_check_out': checkedInAt != null && checkedOutAt == null,
    'day_starts_at': '10:00',
    'late_after': '10:15',
  };
}

/// Scrolls a portal home until its shortcut grid is built (it sits below the fold on small
/// test screens, and lists build their rows lazily).
Future<void> scrollToShortcuts(WidgetTester tester) async {
  if (find.byType(QuickActions).evaluate().isNotEmpty) return;
  await tester.scrollUntilVisible(
    find.byType(QuickActions),
    250,
    scrollable: find.byType(Scrollable).first,
  );
  await tester.pumpAndSettle();
}
