import 'dart:ui' show PlatformDispatcher;

import 'package:flutter/widgets.dart';
import 'package:http/http.dart' as http;

import 'api/api_client.dart';
import 'api/models.dart';
import 'config.dart';
import 'services/device_auth.dart';
import 'services/home_screen_widget.dart';
import 'services/network_status.dart';
import 'services/push_service.dart';
import 'services/response_cache.dart';
import 'services/session_store.dart';
import 'services/settings_store.dart';

/// App-wide state: which school is selected, its profile, and user preferences.
class AppState extends ChangeNotifier {
  AppState({
    required this.settings,
    required this.cache,
    required this.push,
    SessionStore? sessions,
    this.httpClient,
    DeviceAuth? deviceAuth,
    NetworkStatus? network,
    HomeScreenWidget? homeWidget,
  }) : homeWidget = homeWidget ?? DeviceHomeScreenWidget(),
       sessions = sessions ?? MemorySessionStore(),
       deviceAuth = deviceAuth ?? LocalDeviceAuth(),
       network = network ?? DeviceNetworkStatus() {
    _watchNetwork();
  }

  final SettingsStore settings;
  final SessionStore sessions;
  final ResponseCache cache;
  final PushService push;
  final http.Client? httpClient;
  final DeviceAuth deviceAuth;
  final NetworkStatus network;
  final HomeScreenWidget homeWidget;

  /// Last "Today" summary, so locking/unlocking the app can re-hide or re-show it.
  TodayWidgetData? _widgetData;
  String _widgetPrompt = '';

  /// Updates the home-screen widget from the portal (parents and students).
  Future<void> updateTodayWidget(
    TodayWidgetData data, {
    required String prompt,
  }) {
    _widgetData = data;
    _widgetPrompt = prompt;
    return homeWidget.show(data, hidden: appLock, prompt: prompt);
  }

  /// False while the phone has no network at all (shows the offline strip).
  bool online = true;

  /// Bumped each time the network comes back, so screens showing saved data or an error reload.
  int reconnects = 0;

  Future<void> _watchNetwork() async {
    online = await network.isOnline();
    network.changes.listen((now) {
      if (now == online) return;
      online = now;
      if (now) reconnects++;
      notifyListeners();
    });
    if (!online) notifyListeners();
  }

  String? apiUrl;
  ApiClient? client;
  School? school;
  bool schoolFromCache = false;
  ApiException? schoolError;
  bool loading = false;
  bool ready = false;

  bool get isWhiteLabel => AppConfig.isWhiteLabel;

  ApiClient get directory =>
      ApiClient(AppConfig.platformApiUrl, httpClient: httpClient, cache: cache)
        ..language = languageCode;

  /// The language the UI is in (setting, else the device's), sent to the server.
  String get languageCode {
    final code =
        settings.languageCode ??
        PlatformDispatcher.instance.locale.languageCode;
    return code == 'ne' ? 'ne' : 'en';
  }

  Future<void> bootstrap() async {
    final saved = await sessions.load();
    accounts = saved.accounts.where(_allowed).toList();
    final i = saved.active;
    account =
        i != null && i < saved.accounts.length && _allowed(saved.accounts[i])
        ? saved.accounts[i]
        : null;
    final url =
        account?.apiUrl ??
        (isWhiteLabel ? AppConfig.schoolApiUrl : settings.apiUrl);
    if (url != null) await _open(url);
    ready = true;
    notifyListeners();
  }

  Future<void> _open(String url) async {
    apiUrl = url;
    client = ApiClient(url, httpClient: httpClient, cache: cache)
      ..token = _same(account?.apiUrl, url) ? account!.token : null
      ..language = languageCode
      ..onUnauthorized = () {
        if (signedIn) sessionExpired();
      };
    await loadSchool();
  }

  // ---- Sign-in -------------------------------------------------------------

  /// Every account from the last sign-in (one per school).
  List<PortalAccount> accounts = [];

  /// The account in use. Null when signed out, or when several matched and none is picked yet.
  PortalAccount? account;

  bool get signedIn => account != null;

  /// Signed in to several schools and one must be picked.
  bool get choosingAccount => account == null && accounts.length > 1;

  static String _trimUrl(String u) => u.replaceAll(RegExp(r'/+$'), '');
  static bool _same(String? a, String? b) =>
      a != null && b != null && _trimUrl(a) == _trimUrl(b);

  /// A white-label app only accepts accounts of its own school.
  bool _allowed(PortalAccount a) =>
      !isWhiteLabel || _same(a.apiUrl, AppConfig.schoolApiUrl);

  /// Central sign-in. The account (not the user) decides the school. Throws [ApiException] on failure.
  Future<List<PortalAccount>> signIn(String login, String secret) async {
    final found = (await directory.signIn(
      login: login,
      secret: secret,
    )).where(_allowed).toList();
    if (found.isEmpty) {
      throw ApiException('Those details did not match.', status: 422);
    }
    accounts = found;
    account = null;
    await settings.setBrowseAsGuest(false);
    if (found.length == 1) {
      await useAccount(found.first);
    } else {
      await sessions.save(accounts, null);
      notifyListeners();
    }
    return found;
  }

  /// Stable identity of an account across sign-ins (the token changes each time).
  static String accountKey(PortalAccount a) =>
      '${_trimUrl(a.apiUrl)}|${a.role}|${a.name}';

  /// Signs in with another login (e.g. a teacher who is also a parent) and keeps the
  /// accounts already saved. Switches to the first new account. Throws [ApiException].
  Future<List<PortalAccount>> addAccount(String login, String secret) async {
    final found = (await directory.signIn(
      login: login,
      secret: secret,
    )).where(_allowed).toList();
    if (found.isEmpty) {
      throw ApiException('Those details did not match.', status: 422);
    }
    final merged = [...accounts];
    for (final f in found) {
      final i = merged.indexWhere((a) => accountKey(a) == accountKey(f));
      i >= 0 ? merged[i] = f : merged.add(f);
    }
    accounts = merged;
    await useAccount(found.first);
    return found;
  }

  /// Signs one account out of this phone (revoking its token); the others stay.
  Future<void> removeAccount(PortalAccount a) async {
    if (accounts.length <= 1) return signOut();
    try {
      await (ApiClient(
        a.apiUrl,
        httpClient: httpClient,
      )..token = a.token).signOut();
    } catch (_) {
      // Offline or already revoked: dropped locally anyway.
    }
    final key = accountKey(a);
    final wasActive = account != null && accountKey(account!) == key;
    accounts = accounts.where((x) => accountKey(x) != key).toList();
    final topics = settings.accountTopics..remove(key);
    await settings.setAccountTopics(topics);
    if (wasActive) {
      await useAccount(accounts.first);
    } else {
      await sessions.save(
        accounts,
        account == null ? null : accounts.indexOf(account!),
      );
    }
    await syncPush();
    notifyListeners();
  }

  /// Switches to [a] (one of [accounts]) and opens its school.
  Future<void> useAccount(PortalAccount a) async {
    account = a;
    await sessions.save(accounts, accounts.indexOf(a));
    if (_same(apiUrl, a.apiUrl) && client != null) {
      client!.token = a.token;
      notifyListeners();
      return;
    }
    if (!isWhiteLabel) await settings.saveSchool(a.apiUrl, name: a.schoolName);
    school = null;
    await _open(a.apiUrl);
  }

  /// Back to the school chooser (only meaningful with several accounts).
  Future<void> chooseAnotherAccount() async {
    account = null;
    client?.token = null;
    await sessions.save(accounts, null);
    notifyListeners();
  }

  /// Signs out of every account. [remote] also revokes the tokens on the servers (best effort).
  Future<void> signOut({bool remote = true}) async {
    if (remote) {
      for (final a in accounts) {
        try {
          await (ApiClient(
            a.apiUrl,
            httpClient: httpClient,
          )..token = a.token).signOut();
        } catch (_) {
          // Offline or already revoked: the token is dropped locally anyway.
        }
      }
    }
    accounts = [];
    account = null;
    client?.token = null;
    await sessions.clear();
    await settings.setAccountTopics({});
    _widgetData = null;
    await homeWidget.show(null, hidden: true, prompt: '');
    await syncPush();
    notifyListeners();
  }

  /// The server rejected our token (expired or revoked by the school).
  Future<void> sessionExpired() => signOut(remote: false);

  /// Leave sign-in to browse a school's public pages (picks a school first if none is chosen).
  Future<void> browseWithoutSignIn() => setBrowseAsGuest(true);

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

  /// Guests see the public school pages; everyone else lands on portal sign-in.
  bool get browseAsGuest => settings.browseAsGuest;
  Future<void> setBrowseAsGuest(bool v) async {
    await settings.setBrowseAsGuest(v);
    notifyListeners();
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

  /// Setting key for the per-child absence alerts.
  static const attendanceChannel = 'attendance';

  /// One saved account's private push topics (to match an alert to its account).
  List<String> topicsOf(PortalAccount a) =>
      settings.accountTopics[accountKey(a)] ?? const [];

  /// Private topics of every saved account (children's absence alerts, staff topics),
  /// so a teacher who is also a parent keeps the children's alerts in the teacher view.
  List<String> get childTopics {
    final keys = accounts.map(accountKey).toSet();
    final all = <String>{
      for (final e in settings.accountTopics.entries)
        if (keys.contains(e.key)) ...e.value,
    };
    return all.toList()..sort();
  }

  /// Called with the topics the portal returned for the account in use; resubscribes
  /// only when that account's set changed.
  Future<void> setChildTopics(List<String> topics) async {
    final a = account;
    if (a == null) return;
    final next = topics.toSet().toList()..sort();
    final map = settings.accountTopics;
    final key = accountKey(a);
    if ((map[key] ?? const []).join('|') == next.join('|')) return;
    map[key] = next;
    await settings.setAccountTopics(map);
    await syncPush();
  }

  bool channelEnabled(String channel) =>
      channel == alwaysOn || !settings.disabledChannels.contains(channel);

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
      // Signed-in parent: each child's private topic (absence alerts).
      if (channelEnabled(attendanceChannel)) ...childTopics,
    ];
    final now = await push.sync(
      current: settings.subscribedTopics,
      wanted: wanted,
    );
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
    client?.language = languageCode;
    notifyListeners();
  }

  // ---- Appearance --------------------------------------------------------

  bool get appLock => settings.appLock;
  int get lockAfterSeconds => settings.lockAfterSeconds;

  /// Turning the lock on needs one successful check first, so nobody locks themselves out.
  Future<bool> setAppLock(bool on, {required String reason}) async {
    if (on) {
      if (!await deviceAuth.available()) return false;
      if (!await deviceAuth.authenticate(reason)) return false;
    }
    await settings.setAppLock(on);
    await settings.setAppLockOffered();
    if (_widgetData != null) {
      await homeWidget.show(_widgetData, hidden: on, prompt: _widgetPrompt);
    }
    notifyListeners();
    return true;
  }

  Future<void> setLockAfterSeconds(int v) async {
    await settings.setLockAfterSeconds(v);
    notifyListeners();
  }

  /// Before sensitive actions (paying fees): asks only when the app lock is on.
  Future<bool> confirmIdentity(String reason) async =>
      !appLock || await deviceAuth.authenticate(reason);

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
