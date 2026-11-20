import 'package:flutter/widgets.dart';
import 'package:http/http.dart' as http;

import 'api/api_client.dart';
import 'api/models.dart';
import 'config.dart';
import 'services/push_service.dart';
import 'services/response_cache.dart';
import 'services/settings_store.dart';

/// App-wide state: which school is selected, its profile, and user preferences.
class AppState extends ChangeNotifier {
  AppState({required this.settings, required this.cache, required this.push, this.httpClient});

  final SettingsStore settings;
  final ResponseCache cache;
  final PushService push;
  final http.Client? httpClient;

  String? apiUrl;
  ApiClient? client;
  School? school;
  bool schoolFromCache = false;
  ApiException? schoolError;
  bool loading = false;
  bool ready = false;

  bool get isWhiteLabel => AppConfig.isWhiteLabel;

  ApiClient get directory => ApiClient(AppConfig.platformApiUrl, httpClient: httpClient, cache: cache);

  Future<void> bootstrap() async {
    final url = isWhiteLabel ? AppConfig.schoolApiUrl : settings.apiUrl;
    if (url != null) await _open(url);
    ready = true;
    notifyListeners();
  }

  Future<void> _open(String url) async {
    apiUrl = url;
    client = ApiClient(url, httpClient: httpClient, cache: cache);
    await loadSchool();
  }

  Future<void> loadSchool() async {
    final c = client;
    if (c == null) return;
    loading = true;
    schoolError = null;
    notifyListeners();
    try {
      final r = await c.school();
      school = r.data;
      schoolFromCache = r.fromCache;
      await syncPush();
    } on ApiException catch (e) {
      schoolError = e;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> selectSchool(String url, {String? name}) async {
    await settings.saveSchool(url, name: name);
    school = null;
    await _open(url);
  }

  /// Back to the picker: drops push topics and cached content of the old school.
  Future<void> switchSchool() async {
    await push.sync(current: settings.subscribedTopics, wanted: const []);
    await settings.clearSchool();
    await cache.clear();
    apiUrl = null;
    client = null;
    school = null;
    schoolError = null;
    notifyListeners();
  }

  // ---- Push --------------------------------------------------------------

  static const alwaysOn = 'announcements';

  bool channelEnabled(String channel) => channel == alwaysOn || !settings.disabledChannels.contains(channel);

  Future<void> setChannel(String channel, bool enabled) async {
    if (channel == alwaysOn) return;
    final d = settings.disabledChannels;
    enabled ? d.remove(channel) : d.add(channel);
    await settings.setDisabledChannels(d);
    await syncPush();
    notifyListeners();
  }

  Future<void> syncPush() async {
    final topics = school?.pushTopics ?? const {};
    final wanted = [
      for (final e in topics.entries)
        if (channelEnabled(e.key)) e.value,
    ];
    final now = await push.sync(current: settings.subscribedTopics, wanted: wanted);
    await settings.setSubscribedTopics(now);
  }

  // ---- Language ----------------------------------------------------------

  static const languages = ['en', 'ne'];

  /// Null follows the device language (Nepali if the device is Nepali, otherwise English).
  Locale? get locale {
    final code = settings.languageCode;
    return code == null ? null : Locale(code);
  }

  Future<void> setLanguage(String? code) async {
    await settings.setLanguageCode(code);
    notifyListeners();
  }

  // ---- Appearance --------------------------------------------------------

  bool get reduceEffects => settings.reduceEffects;

  Future<void> setReduceEffects(bool v) async {
    await settings.setReduceEffects(v);
    notifyListeners();
  }

  // ---- Dates -------------------------------------------------------------

  DateMode get dateMode => settings.dateMode;

  Future<void> setDateMode(DateMode m) async {
    await settings.setDateMode(m);
    notifyListeners();
  }

  String date(ApiDate? d) => d == null ? '' : d.format(dateMode);
}
