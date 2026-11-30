import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../config.dart';
import '../services/response_cache.dart';
import 'models.dart';

/// Any failed API call. [status] is null when the network itself failed.
class ApiException implements Exception {
  ApiException(
    this.message, {
    this.status,
    this.errors = const {},
    this.retryAfter,
    this.serverMessage,
    this.isFormSend = false,
    this.isInsecure = false,
    this.reason,
    this.websiteUrl,
    this.schoolClosed = false,
  });

  /// The address is plain http in a release build: nothing was sent.
  ApiException.insecure()
    : this('This address is not secure (https is required).', isInsecure: true);

  /// English fallback text (logs, tests). The UI shows a localized text via `errorText()`.
  final String message;

  /// The `message` field of the server's JSON error, if any (already in the school's language).
  final String? serverMessage;

  /// True when a form POST failed, so the UI can say the form was not sent.
  final bool isFormSend;

  /// True when the request was refused before sending because the address is not https.
  final bool isInsecure;

  /// Machine-readable cause the server may add (e.g. `password_change_required` at sign-in).
  final String? reason;

  /// A web page the server suggests for fixing it (e.g. the school's set-password page).
  final String? websiteUrl;

  /// 503 with `school_status: closed`: the school left the platform (not maintenance).
  final bool schoolClosed;

  /// Staff sign-in needs the authenticator code (sent again with `code`).
  bool get needsCode => isValidation && fieldError('code') != null;
  final int? status;

  /// 422 validation errors: field => messages.
  final Map<String, List<String>> errors;

  /// From the `Retry-After` header on 429.
  final Duration? retryAfter;

  bool get isOffline => status == null && !isInsecure;
  bool get isNotFound => status == 404;
  bool get isValidation => status == 422;
  bool get isRateLimited => status == 429;
  bool get isSuspended => status == 503;

  String? fieldError(String field) =>
      errors[field]?.isNotEmpty == true ? errors[field]!.first : null;

  @override
  String toString() => 'ApiException($status): $message';
}

/// A parsed response, flagged when it came from the offline cache.
class Loaded<T> {
  const Loaded(this.data, {this.fromCache = false, this.savedAt});
  final T data;
  final bool fromCache;

  /// When the saved copy was fetched (only for [fromCache], and null for copies saved by
  /// older versions of the app).
  final DateTime? savedAt;
}

class ApiClient {
  ApiClient(
    String baseUrl, {
    http.Client? httpClient,
    this.cache,
    this.timeout = const Duration(seconds: 20),
  }) : baseUrl = baseUrl.replaceAll(RegExp(r'/+$'), ''),
       _http = httpClient ?? http.Client();

  final String baseUrl;
  final http.Client _http;
  final ResponseCache? cache;
  final Duration timeout;

  static const _baseHeaders = {'Accept': 'application/json'};

  /// Bearer token of the signed-in account on this school (null for public use).
  String? token;

  /// Offline-cache namespace of the signed-in account ([token]'s owner), so two accounts at
  /// one school never see each other's saved pages and one account's pages can be wiped
  /// on its own. Requests without a token are cached as public pages.
  String? accountScope;

  /// Cache namespace for requests sent without a token.
  static const publicScope = 'public';

  /// UI language ("en" / "ne"): the server answers validation messages in it.
  String? language;

  /// Called with the token that was sent when a signed-in request is rejected (token expired
  /// or revoked), wherever it happens. The token tells which saved account it was.
  void Function(String token)? onUnauthorized;

  Map<String, String> _headersFor(String? sentToken) => {
    ..._baseHeaders,
    'Authorization': ?(sentToken == null ? null : 'Bearer $sentToken'),
    'Accept-Language': ?language,
  };

  /// Release builds never send anything (least of all a token) over plain http.
  void _requireSecure() {
    if (!AppConfig.isAllowedUrl(baseUrl)) throw ApiException.insecure();
  }

  String _cacheKey(Uri url, String? sentToken) =>
      '${sentToken == null ? publicScope : (accountScope ?? 'account')} $url';

  Uri uri(String path, [Map<String, String?>? query]) {
    final q = <String, String>{};
    query?.forEach((k, v) {
      if (v != null && v.isNotEmpty) q[k] = v;
    });
    final u = Uri.parse('$baseUrl$path');
    return q.isEmpty ? u : u.replace(queryParameters: q);
  }

  /// GET with offline fallback: on a network failure the last good body for the same URL is used.
  /// [cacheable] false keeps personal (signed-in) data out of the offline cache. [maxAge]
  /// makes the saved copy short-lived: an older one (or one without a time) is dropped
  /// instead of shown.
  Future<Loaded<Map<String, dynamic>>> getJson(
    String path, {
    Map<String, String?>? query,
    bool cacheable = true,
    Duration? maxAge,
  }) async {
    _requireSecure();
    final url = uri(path, query);
    final sentToken = token;
    final key = _cacheKey(url, sentToken);
    final cache = cacheable ? this.cache : null;
    http.Response res;
    try {
      res = await _http
          .get(url, headers: _headersFor(sentToken))
          .timeout(timeout);
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      final cached = await cache?.read(key);
      final savedAt = cached == null ? null : await cache?.savedAt(key);
      final fresh =
          maxAge == null ||
          (savedAt != null && DateTime.now().difference(savedAt) <= maxAge);
      if (cached != null && fresh) {
        return Loaded(_decode(cached), fromCache: true, savedAt: savedAt);
      }
      throw ApiException(
        'No internet connection. Check your data or Wi-Fi and try again.',
      );
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      final body = utf8.decode(res.bodyBytes);
      final json = _decode(body);
      await cache?.write(key, body);
      return Loaded(json);
    }
    throw _error(res, sentToken);
  }

  Future<Map<String, dynamic>> postJson(
    String path,
    Map<String, dynamic> body, {
    bool isForm = true,
  }) async {
    _requireSecure();
    final sentToken = token;
    http.Response res;
    try {
      res = await _http
          .post(
            uri(path),
            headers: {
              ..._headersFor(sentToken),
              'Content-Type': 'application/json',
            },
            body: jsonEncode(body),
          )
          .timeout(timeout);
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      throw isForm
          ? ApiException(
              'No internet connection. Your form was not sent; please try again.',
              isFormSend: true,
            )
          : ApiException(
              'No internet connection. Check your data or Wi-Fi and try again.',
            );
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return _decode(utf8.decode(res.bodyBytes));
    }
    throw _error(res, sentToken);
  }

  /// PUT/PATCH with a JSON body (signed-in portal actions).
  Future<Map<String, dynamic>> sendJson(
    String method,
    String path,
    Map<String, dynamic> body,
  ) async {
    _requireSecure();
    final sentToken = token;
    http.Response res;
    try {
      final req = http.Request(method, uri(path))
        ..headers.addAll({
          ..._headersFor(sentToken),
          'Content-Type': 'application/json',
        })
        ..body = jsonEncode(body);
      res = await http.Response.fromStream(
        await _http.send(req).timeout(timeout),
      );
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      throw ApiException(
        'No internet connection. Nothing was saved; please try again.',
      );
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return _decode(utf8.decode(res.bodyBytes));
    }
    throw _error(res, sentToken);
  }

  bool _isNetworkError(Object e) =>
      e is SocketException ||
      e is TimeoutException ||
      e is http.ClientException ||
      e is HandshakeException;

  Map<String, dynamic> _decode(String body) {
    final json = jsonDecode(body);
    if (json is Map<String, dynamic>) return json;
    throw ApiException('Unexpected response from the server.', status: 500);
  }

  ApiException _error(http.Response res, String? sentToken) {
    if (res.statusCode == 401 && sentToken != null) {
      onUnauthorized?.call(sentToken);
    }
    Map<String, dynamic> json = const {};
    try {
      final d = jsonDecode(utf8.decode(res.bodyBytes));
      if (d is Map<String, dynamic>) json = d;
    } on FormatException {
      // Non-JSON error page (proxy, HTML); use the defaults below.
    }
    final errors = <String, List<String>>{};
    final raw = json['errors'];
    if (raw is Map) {
      raw.forEach((k, v) {
        errors[k.toString()] = v is List
            ? v.map((e) => e.toString()).toList()
            : [v.toString()];
      });
    }
    final retry = int.tryParse(res.headers['retry-after'] ?? '');
    final serverMessage = json['message'] is String
        ? json['message'] as String
        : null;
    final message = switch (res.statusCode) {
      404 => 'This section is not available for this school.',
      429 =>
        'Too many requests. Please wait${retry != null ? ' $retry seconds' : ' a moment'} and try again.',
      503 => 'This school\'s website is temporarily unavailable.',
      422 => serverMessage ?? 'Please check the form.',
      _ =>
        serverMessage ??
            'Something went wrong (${res.statusCode}). Please try again.',
    };
    final website = json['website_url'];
    return ApiException(
      message,
      status: res.statusCode,
      errors: errors,
      retryAfter: retry != null ? Duration(seconds: retry) : null,
      serverMessage: serverMessage,
      reason: json['reason'] is String ? json['reason'] as String : null,
      websiteUrl: website is String && Uri.tryParse(website)?.scheme == 'https'
          ? website
          : null,
      schoolClosed: res.statusCode == 503 && json['school_status'] == 'closed',
    );
  }

  // ---- Typed endpoints -------------------------------------------------

  Future<Loaded<T>> _get<T>(
    String path,
    T Function(Map<String, dynamic>) parse, {
    Map<String, String?>? query,
    bool cacheable = true,
    Duration? maxAge,
  }) async {
    final r = await getJson(
      path,
      query: query,
      cacheable: cacheable,
      maxAge: maxAge,
    );
    return Loaded(parse(r.data), fromCache: r.fromCache, savedAt: r.savedAt);
  }

  /// How long the portal home stays available offline.
  static const overviewMaxAge = Duration(hours: 12);

  static Map<String, dynamic> _data(Map<String, dynamic> j) =>
      j['data'] is Map<String, dynamic>
      ? j['data'] as Map<String, dynamic>
      : const {};

  Future<Loaded<List<DirectorySchool>>> schools(String q) => _get('/schools', (
    j,
  ) {
    final list = j['data'] is List ? j['data'] as List : const [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(DirectorySchool.fromJson)
        // Release builds can't use an http:// school, so it isn't offered.
        .where((s) => s.apiUrl.isNotEmpty && AppConfig.isAllowedUrl(s.apiUrl))
        .toList();
  }, query: {'q': q.trim()});

  Future<Loaded<School>> school() =>
      _get('/school', (j) => School.fromJson(_data(j)));

  Future<Loaded<HomeData>> home() =>
      _get('/home', (j) => HomeData.fromJson(_data(j)));

  Future<Loaded<Paginated<Notice>>> notices({
    int page = 1,
    String? category,
    String? q,
    bool archived = false,
  }) => _get(
    '/notices',
    (j) => Paginated.fromJson(j, Notice.fromJson),
    query: {
      'page': '$page',
      'category': category,
      'q': q,
      'archived': archived ? '1' : null,
    },
  );

  Future<Loaded<Notice>> notice(String slug) => _get(
    '/notices/${Uri.encodeComponent(slug)}',
    (j) => Notice.fromJson(_data(j)),
  );

  Future<Loaded<Paginated<NewsArticle>>> news({
    int page = 1,
    String? category,
    String? q,
  }) => _get(
    '/news',
    (j) => Paginated.fromJson(j, NewsArticle.fromJson),
    query: {'page': '$page', 'category': category, 'q': q},
  );

  Future<Loaded<NewsArticle>> article(String slug) => _get(
    '/news/${Uri.encodeComponent(slug)}',
    (j) => NewsArticle.fromJson(_data(j)),
  );

  Future<Loaded<Paginated<SchoolEvent>>> events({
    int page = 1,
    bool past = false,
  }) => _get(
    '/events',
    (j) => Paginated.fromJson(j, SchoolEvent.fromJson),
    query: {'page': '$page', 'show': past ? 'past' : null},
  );

  Future<Loaded<SchoolEvent>> event(String slug) => _get(
    '/events/${Uri.encodeComponent(slug)}',
    (j) => SchoolEvent.fromJson(_data(j)),
  );

  Future<Loaded<Paginated<Album>>> albums({int page = 1, String? category}) =>
      _get(
        '/gallery',
        (j) => Paginated.fromJson(j, Album.fromJson),
        query: {'page': '$page', 'category': category},
      );

  Future<Loaded<Album>> album(String slug) => _get(
    '/gallery/${Uri.encodeComponent(slug)}',
    (j) => Album.fromJson(_data(j)),
  );

  Future<InquiryResult> submitAdmission(Map<String, dynamic> body) async =>
      InquiryResult.fromJson(await postJson('/admission-inquiries', body));

  Future<InquiryResult> submitContact(Map<String, dynamic> body) async =>
      InquiryResult.fromJson(await postJson('/contact', body));

  /// Central sign-in (platform API). Returns every account that matched, one per school.
  /// [school] is the directory `code` of the school; the server requires it when [login] is an
  /// admission number (only unique within one school), see [loginNeedsSchool].
  /// [code]: staff with two-factor sign-in send their authenticator (or recovery) code,
  /// after a first try without it was refused with a 422 on `code`.
  Future<List<PortalAccount>> signIn({
    required String login,
    required String secret,
    String? school,
    String? code,
    String device = 'Mobile app',
  }) async {
    final res = await postJson('/auth/login', {
      'login': login,
      'secret': secret,
      'device': device,
      if (school != null && school.isNotEmpty) 'school': school,
      if (code != null && code.trim().isNotEmpty) 'code': code.trim(),
    }, isForm: false);
    return _list(_data(res)['accounts'])
        .whereType<Map<String, dynamic>>()
        .map(PortalAccount.fromJson)
        .where((a) => a.token.isNotEmpty && a.apiUrl.isNotEmpty)
        .toList();
  }

  /// Signed-in portal data. Guardians may pass a child's [student] id.
  /// Kept for [overviewMaxAge] in the account's own offline cache, so the home tab is not
  /// blank without internet.
  Future<Loaded<PortalData>> portalOverview({int? student}) => _get(
    '/portal/overview',
    (j) => PortalData.fromJson(_data(j)),
    query: {'student': student?.toString()},
    maxAge: overviewMaxAge,
  );

  Future<Loaded<ChildAttendance>> childAttendance({
    int? student,
    BsMonth? month,
  }) => _get(
    '/portal/attendance',
    (j) => ChildAttendance.fromJson(_data(j)),
    query: {'student': student?.toString(), 'month': month?.param},
    cacheable: false,
  );

  Future<Loaded<ChildFees>> childFees({int? student}) => _get(
    '/portal/fees',
    (j) => ChildFees.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<List<TermResult>>> childResults({int? student}) => _get(
    '/portal/results',
    (j) => _list(
      _data(j)['terms'],
    ).whereType<Map<String, dynamic>>().map(TermResult.fromJson).toList(),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<SchoolCalendar>> calendar({BsMonth? month}) => _get(
    '/portal/calendar',
    (j) => SchoolCalendar.fromJson(_data(j)),
    query: {'month': month?.param},
    cacheable: false,
  );

  Future<Loaded<List<PortalNotice>>> portalNotices({int? student}) => _get(
    '/portal/notices',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(PortalNotice.fromJson).toList(),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<RollCallSections>> rollCallSections() => _get(
    '/portal/roll-call',
    (j) => RollCallSections.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<RollCall>> rollCall(int section, {String? date}) => _get(
    '/portal/roll-call/$section',
    (j) => RollCall.fromJson(_data(j)),
    query: {'date': date},
    cacheable: false,
  );

  /// Saves a register; returns how many parents were alerted about new absences.
  Future<int> saveRollCall(
    int section,
    String date,
    Map<int, String> statuses,
  ) async {
    final res = await sendJson('PUT', '/portal/roll-call/$section', {
      'date': date,
      'attendance': {
        for (final e in statuses.entries) '${e.key}': {'status': e.value},
      },
    });
    return (_data(res)['alerted'] as num?)?.toInt() ?? 0;
  }

  /// Sent notifications: the signed-in inbox also includes the child's class messages.
  Future<Loaded<List<AppNotification>>> notifications({
    bool signedIn = false,
    int? student,
  }) => _get(
    signedIn ? '/portal/notifications' : '/notifications',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(AppNotification.fromJson).toList(),
    query: {'student': student?.toString()},
    cacheable: !signedIn,
  );

  Future<Loaded<LeaveOverview>> leave({int? student}) => _get(
    '/portal/leave',
    (j) => LeaveOverview.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<void> requestLeave({
    int? student,
    required String from,
    required String to,
    required String reason,
  }) => postJson(
    student == null ? '/portal/leave' : '/portal/leave?student=$student',
    {'from_date': from, 'to_date': to, 'reason': reason},
    isForm: false,
  );

  Future<void> cancelLeave(int id) =>
      postJson('/portal/leave/$id/cancel', const {}, isForm: false);

  /// One page (50) of the students with overdue fees; [q] searches name or admission no.
  Future<Loaded<DefaultersList>> defaulters({
    int? classId,
    String? q,
    int page = 1,
  }) => _get(
    '/portal/accounts/defaulters',
    (j) => DefaultersList.fromJson(_data(j)),
    query: {
      'class': classId?.toString(),
      'q': q?.trim(),
      'page': page > 1 ? '$page' : null,
    },
    cacheable: false,
  );

  Future<Loaded<DayCollection>> collections({DateTime? date}) => _get(
    '/portal/accounts/collections',
    (j) => DayCollection.fromJson(_data(j)),
    query: {
      'date': date == null
          ? null
          : '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}',
    },
    cacheable: false,
  );

  Future<Map<String, dynamic>> decidePayment(int id, {required bool approve}) =>
      postJson('/portal/accounts/payments/$id/decision', {
        'approve': approve,
      }, isForm: false);

  /// What [student] owes today, for collecting it at the counter. Never cached: money
  /// needs the server.
  Future<Loaded<FeeCollectDues>> feeCollectDues(int student) => _get(
    '/portal/accounts/collect/$student',
    (j) => FeeCollectDues.fromJson(_data(j)),
    cacheable: false,
  );

  /// Records money received today. Send the same [requestId] for every retry of one
  /// collection: the server answers a retry with the receipt it already saved, never a second.
  /// [amount] and [tendered] are rupees as typed ("1500.50").
  Future<FeeCollectReceipt> collectFee(
    int student, {
    required String requestId,
    required String amount,
    required String method,
    String? reference,
    String? tendered,
    bool keepAdvance = false,
    bool waiveFine = false,
  }) async {
    final res = await postJson('/portal/accounts/collect/$student', {
      'request_id': requestId,
      'amount': amount,
      'method': method,
      'reference': ?reference,
      'tendered': ?tendered,
      'keep_advance': keepAdvance,
      'waive_fine': waiveFine,
    }, isForm: false);
    return FeeCollectReceipt.fromJson(_data(res));
  }

  Future<Loaded<List<GateItem>>> gate() => _get(
    '/portal/gate',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(GateItem.fromJson).toList(),
    cacheable: false,
  );

  /// Moves a pass on at the gate: [to] is 'departed' or 'returned'.
  Future<Map<String, dynamic>> gateStep(int id, String to) =>
      postJson('/portal/gate/$id', {'to': to}, isForm: false);

  Future<void> decideLeave(int id, {required bool approve, String? note}) =>
      postJson('/portal/leave/$id/decision', {
        'decision': approve ? 'approve' : 'reject',
        if (note != null && note.isNotEmpty) 'note': note,
      }, isForm: false);

  Future<Loaded<ChildTransport>> childTransport({int? student}) => _get(
    '/portal/transport',
    (j) => ChildTransport.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<ChildLibrary>> childLibrary({int? student}) => _get(
    '/portal/library',
    (j) => ChildLibrary.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<List<HomeworkItem>>> homework({int? student}) => _get(
    '/homework',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(HomeworkItem.fromJson).toList(),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  /// [mine]: a teacher's own periods across all their classes.
  Future<Loaded<List<TimetableSlot>>> timetable({
    int? student,
    bool mine = false,
  }) => _get(
    '/timetable',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(TimetableSlot.fromJson).toList(),
    query: {'student': student?.toString(), if (mine) 'mine': '1'},
  );

  /// Cached: the routine is checked often and rarely changes.
  Future<Loaded<List<ExamRoutineTerm>>> exams({int? student}) => _get(
    '/portal/exams',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(ExamRoutineTerm.fromJson).toList(),
    query: {'student': student?.toString()},
  );

  /// Cached, so the card (and its QR) still opens without internet.
  Future<Loaded<StudentIdCard>> idCard({int? student}) => _get(
    '/portal/id-card',
    (j) => StudentIdCard.fromJson(_data(j)),
    query: {'student': student?.toString()},
  );

  Future<Loaded<MyPayslips>> payslips() => _get(
    '/portal/payslips',
    (j) => MyPayslips.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<List<HomeworkSectionOption>>> homeworkOptions() => _get(
    '/homework/options',
    (j) => _list(j['data'])
        .whereType<Map<String, dynamic>>()
        .map(HomeworkSectionOption.fromJson)
        .toList(),
    cacheable: false,
  );

  Future<void> assignHomework({
    required int section,
    required int subject,
    required String title,
    required String description,
    required String dueOn,
  }) => postJson('/homework', {
    'section_id': section,
    'subject_id': subject,
    'title': title,
    'description': description,
    'due_on': dueOn,
  }, isForm: false);

  /// Parents and students: the child's photo submission for one homework.
  Future<Loaded<HomeworkSubmissionStatus>> homeworkSubmission(
    int homework, {
    int? student,
  }) => _get(
    '/portal/homework/$homework/submission',
    (j) => HomeworkSubmissionStatus.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  /// Sends (or replaces, until the teacher has seen it) 1–3 [photos] = (file name, bytes).
  Future<HomeworkSubmissionStatus> submitHomework(
    int homework, {
    int? student,
    required List<(String, List<int>)> photos,
    String? note,
  }) async {
    final res = await sendMultipart('/portal/homework/$homework/submission', {
      'student': ?student?.toString(),
      if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
    }, photos: photos);
    return HomeworkSubmissionStatus.fromJson(_data(res));
  }

  /// Teachers of the class and admins: who has sent photos and who has not.
  Future<Loaded<HomeworkSubmissionList>> homeworkSubmissions(int homework) =>
      _get(
        '/portal/homework/$homework/submissions',
        (j) => HomeworkSubmissionList.fromJson(_data(j)),
        cacheable: false,
      );

  Future<HomeworkSubmission> markHomeworkSeen(
    int submission, {
    String? comment,
  }) async {
    final res = await postJson(
      '/portal/homework-submissions/$submission/seen',
      {if (comment != null && comment.trim().isNotEmpty) 'comment': comment},
      isForm: false,
    );
    return HomeworkSubmission.fromJson(_data(res));
  }

  /// Staff: today's check-in (server time; no location).
  Future<Loaded<StaffCheckInState>> checkInState() => _get(
    '/portal/check-in',
    (j) => StaffCheckInState.fromJson(_data(j)),
    cacheable: false,
  );

  Future<StaffCheckInState> checkIn() async => StaffCheckInState.fromJson(
    _data(await postJson('/portal/check-in', const {}, isForm: false)),
  );

  Future<StaffCheckInState> checkOut() async => StaffCheckInState.fromJson(
    _data(await postJson('/portal/check-out', const {}, isForm: false)),
  );

  /// School admins: every staff member's day (default today).
  Future<Loaded<StaffDay>> staffAttendance({DateTime? date}) => _get(
    '/portal/admin/staff-attendance',
    (j) => StaffDay.fromJson(_data(j)),
    query: {'date': date == null ? null : _ymd(date)},
    cacheable: false,
  );

  Future<Loaded<MarksOptions>> marksOptions() => _get(
    '/portal/marks/options',
    (j) => MarksOptions.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<MarkSheet>> markSheet(int term, int section, int subject) =>
      _get(
        '/portal/marks',
        (j) => MarkSheet.fromJson(_data(j)),
        query: {'term': '$term', 'section': '$section', 'subject': '$subject'},
        cacheable: false,
      );

  Future<int> saveMarks(
    int term,
    int section,
    int subject,
    List<MarkRow> rows,
  ) async {
    final res = await sendJson('PUT', '/portal/marks', {
      'term': term,
      'section': section,
      'subject': subject,
      'marks': {
        for (final r in rows)
          '${r.enrollmentId}': {
            'theory': r.theory,
            'practical': r.practical,
            'absent': r.absent,
          },
      },
    });
    return (_data(res)['saved'] as num?)?.toInt() ?? 0;
  }

  Future<Loaded<AccountsOverview>> accounts() => _get(
    '/portal/accounts',
    (j) => AccountsOverview.fromJson(_data(j)),
    cacheable: false,
  );

  // ---- School admin --------------------------------------------------------

  static String _ymd(DateTime d) =>
      '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

  /// Headline figures, trends and what is waiting. Kept offline like the portal home
  /// (figures only, no names).
  Future<Loaded<AdminHome>> adminHome() => _get(
    '/portal/admin/home',
    (j) => AdminHome.fromJson(_data(j)),
    maxAge: overviewMaxAge,
  );

  /// One page (30) of active students; [q] searches name or admission no.
  /// Never cached: children's records stay off the phone.
  Future<Loaded<AdminStudentPage>> adminStudents({
    String? q,
    int? section,
    int page = 1,
  }) => _get(
    '/portal/admin/students',
    (j) => AdminStudentPage.fromJson(_data(j)),
    query: {
      'q': (q?.trim().isEmpty ?? true) ? null : q!.trim(),
      'section': section?.toString(),
      'page': page > 1 ? '$page' : null,
    },
    cacheable: false,
  );

  Future<Loaded<AdminStudent>> adminStudent(int id) => _get(
    '/portal/admin/students/$id',
    (j) => AdminStudent.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<List<AdminStaff>>> adminStaff({String? q}) => _get(
    '/portal/admin/staff',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(AdminStaff.fromJson).toList(),
    query: {'q': (q?.trim().isEmpty ?? true) ? null : q!.trim()},
    cacheable: false,
  );

  /// The whole school's attendance on [date] (default today), by section.
  Future<Loaded<SchoolAttendance>> schoolAttendance({DateTime? date}) => _get(
    '/portal/admin/attendance',
    (j) => SchoolAttendance.fromJson(_data(j)),
    query: {'date': date == null ? null : _ymd(date)},
    cacheable: false,
  );

  /// Website inquiries: [type] 'admission' or 'contact'; [status] 'open' (default) or
  /// 'all' or one status.
  Future<Loaded<InquiryPage>> inquiries({
    required String type,
    String status = 'open',
    int page = 1,
  }) => _get(
    '/portal/admin/inquiries',
    (j) => InquiryPage.fromJson(_data(j)),
    query: {'type': type, 'status': status, 'page': page > 1 ? '$page' : null},
    cacheable: false,
  );

  Future<Inquiry> updateInquiry(
    Inquiry inquiry, {
    required String status,
    String? notes,
  }) async {
    final res = await sendJson(
      'PUT',
      '/portal/admin/inquiries/${inquiry.type}/${inquiry.id}',
      {'status': status, 'admin_notes': ?notes},
    );
    return Inquiry.fromJson(_data(res));
  }

  Future<Loaded<NoticeOptions>> noticeOptions() => _get(
    '/portal/admin/notice-options',
    (j) => NoticeOptions.fromJson(_data(j)),
    cacheable: false,
  );

  /// Publishes a notice now. [description] is plain text. Returns the notice id.
  Future<int> postNotice({
    required String title,
    String? description,
    String? audience,
    int? categoryId,
    bool pinned = false,
    DateTime? expiresOn,
  }) async {
    final res = await postJson('/portal/admin/notices', {
      'title': title,
      if (description != null && description.trim().isNotEmpty)
        'description': description.trim(),
      'audience': ?audience,
      'category_id': ?categoryId,
      'is_pinned': pinned,
      if (expiresOn != null) 'expires_at': _ymd(expiresOn),
    }, isForm: false);
    return (_data(res)['id'] as num?)?.toInt() ?? 0;
  }

  // ---- Parent engagement: meetings, event replies, permission slips ----

  /// Parents: meetings to book for their children. Teachers: their own. Admins: all.
  Future<Loaded<PtmList>> meetings() => _get(
    '/portal/meetings',
    (j) => PtmList.fromJson(_data(j)),
    cacheable: false,
  );

  /// One meeting with its times (parents: free/taken; staff: who booked).
  Future<Loaded<PtmMeeting>> meeting(int id) => _get(
    '/portal/meetings/$id',
    (j) => PtmMeeting.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<PtmOptions>> meetingOptions() => _get(
    '/portal/meetings/options',
    (j) => PtmOptions.fromJson(_data(j)),
    cacheable: false,
  );

  /// Opens a meeting day ([start]/[end] "HH:mm"); [teacher] is required for admins.
  Future<PtmMeeting> createMeeting({
    required DateTime date,
    required String start,
    required String end,
    required int slotMinutes,
    required List<int> sections,
    int? teacher,
    String? title,
    String? location,
  }) async {
    final res = await postJson('/portal/meetings', {
      'date': _ymd(date),
      'start': start,
      'end': end,
      'slot_minutes': slotMinutes,
      'sections': sections,
      'teacher': ?teacher,
      if (title != null && title.trim().isNotEmpty) 'title': title.trim(),
      if (location != null && location.trim().isNotEmpty)
        'location': location.trim(),
    }, isForm: false);
    return PtmMeeting.fromJson(_data(res));
  }

  Future<PtmBooking?> bookMeeting(
    int meeting, {
    required int student,
    required String slot,
  }) async => PtmBooking.fromJson(
    _data(
      await postJson('/portal/meetings/$meeting/book', {
        'student': student,
        'slot': slot,
      }, isForm: false),
    ),
  );

  Future<void> cancelMeetingBooking(int booking) => postJson(
    '/portal/meetings/bookings/$booking/cancel',
    const {},
    isForm: false,
  );

  /// Parents: upcoming events with their reply. Admins: with the reply counts.
  Future<Loaded<List<RsvpEvent>>> rsvpEvents() => _get(
    '/portal/events',
    (j) => _list(
      _data(j)['events'],
    ).whereType<Map<String, dynamic>>().map(RsvpEvent.fromJson).toList(),
    cacheable: false,
  );

  Future<Loaded<RsvpEvent>> rsvpEvent(String slug) => _get(
    '/portal/events/${Uri.encodeComponent(slug)}',
    (j) => RsvpEvent.fromJson(_data(j)),
    cacheable: false,
  );

  /// [response]: going | maybe | not_going.
  Future<RsvpEvent> replyToEvent(
    String slug, {
    required String response,
    int? attending,
  }) async {
    final res = await sendJson(
      'PUT',
      '/portal/events/${Uri.encodeComponent(slug)}/reply',
      {'response': response, 'attending': ?attending},
    );
    return RsvpEvent.fromJson(_data(res));
  }

  /// Parents: slips for their children. Admins: the latest with answer counts.
  Future<Loaded<List<PermissionSlip>>> slips() => _get(
    '/portal/slips',
    (j) => _list(
      _data(j)['slips'],
    ).whereType<Map<String, dynamic>>().map(PermissionSlip.fromJson).toList(),
    cacheable: false,
  );

  Future<Loaded<PermissionSlip>> slip(int id) => _get(
    '/portal/slips/$id',
    (j) => PermissionSlip.fromJson(_data(j)),
    cacheable: false,
  );

  /// Who a new slip can be for (same audiences as notices).
  Future<Loaded<NoticeOptions>> slipOptions() => _get(
    '/portal/slips/options',
    (j) => NoticeOptions.fromJson(_data(j)),
    cacheable: false,
  );

  Future<PermissionSlip> createSlip({
    required String title,
    required DateTime dueOn,
    String? details,
    String? audience,
    bool requiresResponse = true,
  }) async {
    final res = await postJson('/portal/slips', {
      'title': title.trim(),
      if (details != null && details.trim().isNotEmpty)
        'details': details.trim(),
      'audience': ?audience,
      'due_on': _ymd(dueOn),
      'requires_response': requiresResponse,
    }, isForm: false);
    return PermissionSlip.fromJson(_data(res));
  }

  /// [decision]: allow | decline.
  Future<SlipAnswer> answerSlip(
    int slip, {
    required int student,
    required String decision,
    String? note,
  }) async {
    final res = await postJson('/portal/slips/$slip/respond', {
      'student': student,
      'decision': decision,
      if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
    }, isForm: false);
    return SlipAnswer.fromJson(_data(res));
  }

  Future<Loaded<ChildHostel>> childHostel({int? student}) => _get(
    '/portal/hostel',
    (j) => ChildHostel.fromJson(_data(j)),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<List<GatePass>>> gatePasses({int? student}) => _get(
    '/portal/outpasses',
    (j) => _list(
      _data(j)['passes'],
    ).whereType<Map<String, dynamic>>().map(GatePass.fromJson).toList(),
    query: {'student': student?.toString()},
    cacheable: false,
  );

  Future<Loaded<MessageInbox>> inbox() => _get(
    '/portal/messages',
    (j) => MessageInbox.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<ChatThread>> thread(int id) => _get(
    '/portal/messages/$id',
    (j) => ChatThread.fromJson(_data(j)),
    cacheable: false,
  );

  Future<Loaded<List<MessageContact>>> messageContacts() => _get(
    '/portal/messages/contacts',
    (j) => _list(
      j['data'],
    ).whereType<Map<String, dynamic>>().map(MessageContact.fromJson).toList(),
    cacheable: false,
  );

  /// Parents: [teacher] picks one of the child's teachers (default: class teacher). Teachers: the [guardian] to write to.
  /// [photo] = (file name, bytes) of an attached picture.
  Future<int> startConversation(
    int student,
    String body, {
    int? guardian,
    int? teacher,
    (String, List<int>)? photo,
  }) async {
    final res = await sendMultipart('/portal/messages', {
      'student': '$student',
      'body': body,
      'guardian': ?guardian?.toString(),
      'teacher': ?teacher?.toString(),
    }, photo: photo);
    return (_data(res)['id'] as num?)?.toInt() ?? 0;
  }

  Future<void> reply(
    int conversation,
    String body, {
    (String, List<int>)? photo,
  }) => sendMultipart('/portal/messages/$conversation', {
    'body': body,
  }, photo: photo);

  Future<Loaded<BroadcastOptions>> broadcastOptions() => _get(
    '/portal/broadcast',
    (j) => BroadcastOptions.fromJson(_data(j)),
    cacheable: false,
  );

  Future<void> broadcast(int section, String title, String body) => postJson(
    '/portal/broadcast',
    {'section': section, 'title': title, 'body': body},
    isForm: false,
  );

  /// SMS composer: the groups this person may text (with how many numbers each reaches),
  /// today's allowance and the SMS part rules.
  Future<Loaded<SmsOptions>> smsOptions() => _get(
    '/portal/sms/options',
    (j) => SmsOptions.fromJson(_data(j)),
    cacheable: false,
  );

  static Map<String, dynamic> _smsBody(
    String target,
    int? classId,
    List<int> sectionIds,
    String message,
  ) => {
    'target': target,
    if (target == 'class') 'class_id': classId,
    if (target == 'sections') 'section_ids': sectionIds,
    'message': message,
  };

  /// The review step: recipients after removing repeated numbers, SMS parts and credits.
  /// Nothing is sent.
  Future<SmsEstimate> smsEstimate({
    required String target,
    int? classId,
    List<int> sectionIds = const [],
    required String message,
  }) async => SmsEstimate.fromJson(
    _data(
      await postJson(
        '/portal/sms/estimate',
        _smsBody(target, classId, sectionIds, message),
        isForm: false,
      ),
    ),
  );

  /// Queues the SMS for sending. [estimate] is the one the sender confirmed: the server
  /// refuses (422) when the recipients changed since.
  Future<({int queued, int credits})> sendSms({
    required String target,
    int? classId,
    List<int> sectionIds = const [],
    required String message,
    required String purpose,
    required SmsEstimate estimate,
  }) async {
    final d = _data(
      await postJson('/portal/sms', {
        ..._smsBody(target, classId, sectionIds, message),
        'purpose': purpose,
        'expected_recipients': estimate.recipients,
        'expected_credits': estimate.credits,
      }, isForm: false),
    );
    return (
      queued: (d['queued'] as num?)?.toInt() ?? 0,
      credits: (d['credits'] as num?)?.toInt() ?? 0,
    );
  }

  /// Recent broadcasts: the school's for admins, their own for class teachers.
  Future<Loaded<List<SmsBatch>>> smsHistory() => _get(
    '/portal/sms/history',
    (j) => _list(
      _data(j)['batches'],
    ).whereType<Map<String, dynamic>>().map(SmsBatch.fromJson).toList(),
    cacheable: false,
  );

  /// POST multipart/form-data (text fields + an optional photo, or several [photos]
  /// sent as `photos[]`).
  Future<Map<String, dynamic>> sendMultipart(
    String path,
    Map<String, String> fields, {
    (String, List<int>)? photo,
    List<(String, List<int>)> photos = const [],
  }) async {
    _requireSecure();
    final sentToken = token;
    http.Response res;
    try {
      final req = http.MultipartRequest('POST', uri(path))
        ..headers.addAll(_headersFor(sentToken))
        ..fields.addAll(fields);
      if (photo != null) {
        req.files.add(
          http.MultipartFile.fromBytes('photo', photo.$2, filename: photo.$1),
        );
      }
      for (final p in photos) {
        req.files.add(
          http.MultipartFile.fromBytes('photos[]', p.$2, filename: p.$1),
        );
      }
      res = await http.Response.fromStream(
        await _http.send(req).timeout(const Duration(seconds: 60)),
      );
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      throw ApiException(
        'No internet connection. Nothing was sent; please try again.',
      );
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return _decode(utf8.decode(res.bodyBytes));
    }
    throw _error(res, sentToken);
  }

  /// Revokes this device's token on the server.
  Future<void> signOut() => postJson('/auth/logout', const {}, isForm: false);

  static List<dynamic> _list(Object? v) => v is List ? v : const [];
}

/// Whether a sign-in [login] is an admission number: not an email and not a Nepali mobile
/// number. The server then needs to know the school (`school` field of `/auth/login`).
bool loginNeedsSchool(String login) {
  final v = login.trim();
  if (v.isEmpty || v.contains('@')) return false;
  final digits = v
      .replaceAll(_phoneSeparators, '')
      .replaceFirst(RegExp(r'^(\+977|00977|977)(?=\d{8,10}$)'), '');
  return !RegExp(r'^9[678]\d{8}$').hasMatch(digits);
}

/// Like [loginNeedsSchool], but a phone number still being typed ("98", "+977 98") does not
/// count yet, so the school picker doesn't flash up while a parent types their number.
bool loginLooksLikeAdmissionNo(String login) {
  if (!loginNeedsSchool(login)) return false;
  final digits = login
      .trim()
      .replaceAll(_phoneSeparators, '')
      .replaceFirst(RegExp(r'^(\+977|00977|\+9?7?)'), '');
  return !RegExp(r'^(9\d{0,9})?$').hasMatch(digits);
}

/// What App\Rules\NepalPhone ignores in a phone number.
final _phoneSeparators = RegExp(r'[\s\-().]');

/// Turns what a parent types ("everest.edu.np", "https://everest.edu.np/about") into the API base.
/// Returns null when it doesn't look like a web address, or is plain http:// in a release
/// build (see [AppConfig.requireHttps]; [isInsecureAddress] tells the two apart).
String? apiUrlFromAddress(String input) {
  var text = input.trim();
  if (text.isEmpty) return null;
  if (!text.contains('://')) text = 'https://$text';
  final u = Uri.tryParse(text);
  if (u == null ||
      u.host.isEmpty ||
      !u.host.contains('.') && u.host != 'localhost') {
    return null;
  }
  if (u.scheme != 'https' && u.scheme != 'http') return null;
  if (u.scheme == 'http' && AppConfig.requireHttps) return null;
  final port = u.hasPort ? ':${u.port}' : '';
  return '${u.scheme}://${u.host}$port/api/v1';
}

/// The user typed a plain http:// address, which release builds refuse.
bool isInsecureAddress(String input) =>
    AppConfig.requireHttps && input.trim().toLowerCase().startsWith('http://');
