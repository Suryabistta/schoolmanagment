import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../services/response_cache.dart';
import 'models.dart';

/// Any failed API call. [status] is null when the network itself failed.
class ApiException implements Exception {
  ApiException(this.message, {this.status, this.errors = const {}, this.retryAfter, this.serverMessage, this.isFormSend = false});

  /// English fallback text (logs, tests). The UI shows a localized text via `errorText()`.
  final String message;

  /// The `message` field of the server's JSON error, if any (already in the school's language).
  final String? serverMessage;

  /// True when a form POST failed, so the UI can say the form was not sent.
  final bool isFormSend;
  final int? status;

  /// 422 validation errors: field => messages.
  final Map<String, List<String>> errors;

  /// From the `Retry-After` header on 429.
  final Duration? retryAfter;

  bool get isOffline => status == null;
  bool get isNotFound => status == 404;
  bool get isValidation => status == 422;
  bool get isRateLimited => status == 429;
  bool get isSuspended => status == 503;

  String? fieldError(String field) => errors[field]?.isNotEmpty == true ? errors[field]!.first : null;

  @override
  String toString() => 'ApiException($status): $message';
}

/// A parsed response, flagged when it came from the offline cache.
class Loaded<T> {
  const Loaded(this.data, {this.fromCache = false});
  final T data;
  final bool fromCache;
}

class ApiClient {
  ApiClient(String baseUrl, {http.Client? httpClient, this.cache, this.timeout = const Duration(seconds: 20)})
      : baseUrl = baseUrl.replaceAll(RegExp(r'/+$'), ''),
        _http = httpClient ?? http.Client();

  final String baseUrl;
  final http.Client _http;
  final ResponseCache? cache;
  final Duration timeout;

  static const _headers = {'Accept': 'application/json'};

  Uri uri(String path, [Map<String, String?>? query]) {
    final q = <String, String>{};
    query?.forEach((k, v) {
      if (v != null && v.isNotEmpty) q[k] = v;
    });
    final u = Uri.parse('$baseUrl$path');
    return q.isEmpty ? u : u.replace(queryParameters: q);
  }

  /// GET with offline fallback: on a network failure the last good body for the same URL is used.
  Future<Loaded<Map<String, dynamic>>> getJson(String path, {Map<String, String?>? query}) async {
    final url = uri(path, query);
    final key = url.toString();
    http.Response res;
    try {
      res = await _http.get(url, headers: _headers).timeout(timeout);
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      final cached = await cache?.read(key);
      if (cached != null) {
        return Loaded(_decode(cached), fromCache: true);
      }
      throw ApiException('No internet connection. Check your data or Wi-Fi and try again.');
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      final body = utf8.decode(res.bodyBytes);
      final json = _decode(body);
      await cache?.write(key, body);
      return Loaded(json);
    }
    throw _error(res);
  }

  Future<Map<String, dynamic>> postJson(String path, Map<String, dynamic> body) async {
    http.Response res;
    try {
      res = await _http
          .post(uri(path), headers: {..._headers, 'Content-Type': 'application/json'}, body: jsonEncode(body))
          .timeout(timeout);
    } on Object catch (e) {
      if (!_isNetworkError(e)) rethrow;
      throw ApiException('No internet connection. Your form was not sent; please try again.', isFormSend: true);
    }
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return _decode(utf8.decode(res.bodyBytes));
    }
    throw _error(res);
  }

  bool _isNetworkError(Object e) => e is SocketException || e is TimeoutException || e is http.ClientException || e is HandshakeException;

  Map<String, dynamic> _decode(String body) {
    final json = jsonDecode(body);
    if (json is Map<String, dynamic>) return json;
    throw ApiException('Unexpected response from the server.', status: 500);
  }

  ApiException _error(http.Response res) {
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
        errors[k.toString()] = v is List ? v.map((e) => e.toString()).toList() : [v.toString()];
      });
    }
    final retry = int.tryParse(res.headers['retry-after'] ?? '');
    final serverMessage = json['message'] is String ? json['message'] as String : null;
    final message = switch (res.statusCode) {
      404 => 'This section is not available for this school.',
      429 => 'Too many requests. Please wait${retry != null ? ' $retry seconds' : ' a moment'} and try again.',
      503 => 'This school\'s website is temporarily unavailable.',
      422 => serverMessage ?? 'Please check the form.',
      _ => serverMessage ?? 'Something went wrong (${res.statusCode}). Please try again.',
    };
    return ApiException(message,
        status: res.statusCode, errors: errors, retryAfter: retry != null ? Duration(seconds: retry) : null, serverMessage: serverMessage);
  }

  // ---- Typed endpoints -------------------------------------------------

  Future<Loaded<T>> _get<T>(String path, T Function(Map<String, dynamic>) parse, {Map<String, String?>? query}) async {
    final r = await getJson(path, query: query);
    return Loaded(parse(r.data), fromCache: r.fromCache);
  }

  static Map<String, dynamic> _data(Map<String, dynamic> j) => j['data'] is Map<String, dynamic> ? j['data'] as Map<String, dynamic> : const {};

  Future<Loaded<List<DirectorySchool>>> schools(String q) => _get('/schools', (j) {
        final list = j['data'] is List ? j['data'] as List : const [];
        return list.whereType<Map<String, dynamic>>().map(DirectorySchool.fromJson).where((s) => s.apiUrl.isNotEmpty).toList();
      }, query: {'q': q.trim()});

  Future<Loaded<School>> school() => _get('/school', (j) => School.fromJson(_data(j)));

  Future<Loaded<HomeData>> home() => _get('/home', (j) => HomeData.fromJson(_data(j)));

  Future<Loaded<Paginated<Notice>>> notices({int page = 1, String? category, String? q, bool archived = false}) =>
      _get('/notices', (j) => Paginated.fromJson(j, Notice.fromJson),
          query: {'page': '$page', 'category': category, 'q': q, 'archived': archived ? '1' : null});

  Future<Loaded<Notice>> notice(String slug) => _get('/notices/${Uri.encodeComponent(slug)}', (j) => Notice.fromJson(_data(j)));

  Future<Loaded<Paginated<NewsArticle>>> news({int page = 1, String? category, String? q}) =>
      _get('/news', (j) => Paginated.fromJson(j, NewsArticle.fromJson), query: {'page': '$page', 'category': category, 'q': q});

  Future<Loaded<NewsArticle>> article(String slug) => _get('/news/${Uri.encodeComponent(slug)}', (j) => NewsArticle.fromJson(_data(j)));

  Future<Loaded<Paginated<SchoolEvent>>> events({int page = 1, bool past = false}) =>
      _get('/events', (j) => Paginated.fromJson(j, SchoolEvent.fromJson), query: {'page': '$page', 'show': past ? 'past' : null});

  Future<Loaded<SchoolEvent>> event(String slug) => _get('/events/${Uri.encodeComponent(slug)}', (j) => SchoolEvent.fromJson(_data(j)));

  Future<Loaded<Paginated<Album>>> albums({int page = 1, String? category}) =>
      _get('/gallery', (j) => Paginated.fromJson(j, Album.fromJson), query: {'page': '$page', 'category': category});

  Future<Loaded<Album>> album(String slug) => _get('/gallery/${Uri.encodeComponent(slug)}', (j) => Album.fromJson(_data(j)));

  Future<InquiryResult> submitAdmission(Map<String, dynamic> body) async => InquiryResult.fromJson(await postJson('/admission-inquiries', body));

  Future<InquiryResult> submitContact(Map<String, dynamic> body) async => InquiryResult.fromJson(await postJson('/contact', body));

  Future<Loaded<PortalData>> portalOverview() => _get('/portal/overview', (j) => PortalData.fromJson(_data(j)));

  Future<PortalUser> portalLogin({required String login, required String pin}) async {
    final res = await postJson('/portal/login', {'login': login, 'pin': pin});
    return PortalUser.fromJson(_data(res));
  }
}

/// Turns what a parent types ("everest.edu.np", "https://everest.edu.np/about") into the API base.
/// Returns null when it doesn't look like a web address.
String? apiUrlFromAddress(String input) {
  var text = input.trim();
  if (text.isEmpty) return null;
  if (!text.contains('://')) text = 'https://$text';
  final u = Uri.tryParse(text);
  if (u == null || u.host.isEmpty || !u.host.contains('.') && u.host != 'localhost') return null;
  if (u.scheme != 'https' && u.scheme != 'http') return null;
  final port = u.hasPort ? ':${u.port}' : '';
  return '${u.scheme}://${u.host}$port/api/v1';
}
