import 'dart:async';
import 'dart:ui' show PlatformDispatcher;

import 'package:flutter/material.dart' show ThemeMode;
import 'package:flutter/widgets.dart';
import 'package:http/http.dart' as http;

import 'api/api_client.dart';
import 'api/models.dart';
import 'config.dart';
import 'l10n/app_localizations.dart';
import 'services/device_auth.dart';
import 'services/device_profile.dart';
import 'services/draft_store.dart';
import 'services/home_screen_widget.dart';
import 'services/network_status.dart';
import 'services/push_service.dart';
import 'services/response_cache.dart';
import 'services/screen_privacy.dart';
import 'services/session_store.dart';
import 'services/settings_store.dart';
import 'services/shared_files.dart';

/// A saved account was dropped because the server no longer accepts its token.
class SessionEnded {
  const SessionEnded({required this.schoolName, required this.wasActive});
  final String schoolName;

  /// It was the account in use, so the screens of that account were closed.
  final bool wasActive;
}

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
    ScreenPrivacy? screenPrivacy,
    SharedFiles? sharedFiles,
    DeviceProfile? deviceProfile,
    String? schoolApiUrl,
    String? schoolCode,
    String? platformApiUrl,
  }) : homeWidget = homeWidget ?? DeviceHomeScreenWidget(),
       sessions = sessions ?? MemorySessionStore(),
       deviceAuth = deviceAuth ?? LocalDeviceAuth(),
       network = network ?? DeviceNetworkStatus(),
       screenPrivacy = screenPrivacy ?? PlatformScreenPrivacy(),
       sharedFiles = sharedFiles ?? sharedDocuments,
       deviceProfile = deviceProfile ?? PlatformDeviceProfile(),
       whiteLabelApiUrl = schoolApiUrl ?? AppConfig.schoolApiUrl,
       _schoolCode = schoolCode ?? AppConfig.schoolCode,
       platformUrl = platformApiUrl ?? AppConfig.platformApiUrl {
    _watchNetwork();
    _checkDevice();
  }

  final SettingsStore settings;
  final SessionStore sessions;
  final ResponseCache cache;
  final PushService push;
  final http.Client? httpClient;
  final DeviceAuth deviceAuth;
  final NetworkStatus network;
  final HomeScreenWidget homeWidget;
  final ScreenPrivacy screenPrivacy;
  final SharedFiles sharedFiles;
  final DeviceProfile deviceProfile;

  /// White-label build: the one school's API base (empty in the shared app).
  final String whiteLabelApiUrl;

  /// Platform API: central sign-in and the school directory (`PLATFORM_API_URL`).
  final String platformUrl;
  final String _schoolCode;

  DraftStore get drafts => settings.drafts;

  /// Whose data each home-screen widget shows, since the app started (before that the
  /// widget's own record says, see [widgetOwner]).
  final _widgetOwners = <HomeWidgetKind, String>{};

  /// Updates a home-screen widget from the portal: the child's day (parents and students)
  /// or the staff one, as [TodayWidgetData.kind] says. Details stay hidden under the app lock.
  Future<void> updateTodayWidget(
    TodayWidgetData data, {
    required String prompt,
  }) {
    final owner = account == null ? null : accountKey(account!);
    if (owner == null) {
      _widgetOwners.remove(data.kind);
    } else {
      _widgetOwners[data.kind] = owner;
    }
    return homeWidget.show(
      data.kind,
      data,
      hidden: appLock,
      prompt: prompt,
      owner: owner,
    );
  }

  /// The account (its [accountKey]) whose data the [kind] widget shows, so a tap on it opens
  /// that account's screens. Null: nobody's, or unknown.
  Future<String?> widgetOwner(HomeWidgetKind kind) async =>
      _widgetOwners[kind] ?? await homeWidget.ownerOf(kind);

  /// Clears the widgets showing [owner]'s data or nobody known's; with no [owner], all of them.
  Future<void> _clearTodayWidget([String? owner]) async {
    for (final kind in HomeWidgetKind.values) {
      final shows = await widgetOwner(kind);
      if (owner != null && shows != null && shows != owner) continue;
      _widgetOwners.remove(kind);
      // The lock flag is shared: the other widget stays as the app lock says.
      await homeWidget.show(kind, null, hidden: appLock, prompt: '');
    }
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

  bool get isWhiteLabel => whiteLabelApiUrl.isNotEmpty;

  /// The `--dart-define` holding a plain http:// address in a release build, which this
  /// build therefore cannot use (shown as a set-up error instead of talking http).
  String? get insecureConfig =>
      AppConfig.insecureDefine(platform: platformUrl, school: whiteLabelApiUrl);

  ApiClient get directory =>
      ApiClient(platformUrl, httpClient: httpClient, cache: cache)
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
    await drafts.dropStale();
    final url =
        account?.apiUrl ?? (isWhiteLabel ? whiteLabelApiUrl : settings.apiUrl);
    if (url != null) await _open(url);
    ready = true;
    notifyListeners();
  }

  /// Opens a school. Release builds refuse a plain http:// address: the client then sends
  /// nothing and the school shows an "address is not secure" error.
  Future<void> _open(String url) async {
    apiUrl = url;
    client = ApiClient(url, httpClient: httpClient, cache: cache)
      ..language = languageCode
      ..onUnauthorized = _unauthorized;
    _bindClient();
    await loadSchool();
  }

  /// Gives the school's client the token (and cache namespace) of the account in use,
  /// or none when that account belongs to another school or nobody is signed in.
  void _bindClient() {
    final c = client;
    if (c == null) return;
    final a = account;
    final mine = a != null && _same(a.apiUrl, c.baseUrl);
    c.token = mine ? a.token : null;
    c.accountScope = mine ? cacheScopeOf(a) : null;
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
  bool _ownSchool(PortalAccount a) =>
      !isWhiteLabel || _same(a.apiUrl, whiteLabelApiUrl);

  /// Accounts this build may use: its own school, and an https address in release builds.
  bool _allowed(PortalAccount a) =>
      _ownSchool(a) && AppConfig.isAllowedUrl(a.apiUrl);

  /// The school whose session ended last (expired or revoked token) while no account was
  /// left, shown on the sign-in screen until someone signs in again.
  String? endedSessionSchool;

  final _sessionEnded = StreamController<SessionEnded>.broadcast();

  /// A saved account was signed out because its token was refused (see [sessionExpired]).
  Stream<SessionEnded> get sessionEnded => _sessionEnded.stream;

  String? _resolvedSchoolCode;

  /// White-label build: this school's directory code, from `SCHOOL_CODE`, else looked up in
  /// the directory (by name, matching the build's API address) when [lookup] allows it.
  Future<String?> whiteLabelSchoolCode({bool lookup = true}) async {
    if (!isWhiteLabel) return null;
    if (_schoolCode.isNotEmpty) return _schoolCode;
    if (_resolvedSchoolCode != null || !lookup) return _resolvedSchoolCode;
    final host = Uri.tryParse(whiteLabelApiUrl)?.host ?? '';
    final queries = <String>{
      if (school?.name.isNotEmpty ?? false) school!.name,
      if (host.isNotEmpty) host.split('.').first,
    };
    for (final q in queries) {
      try {
        final found = (await directory.schools(q)).data.where(
          (s) => s.code.isNotEmpty && _same(s.apiUrl, whiteLabelApiUrl),
        );
        if (found.isNotEmpty) return _resolvedSchoolCode = found.first.code;
      } on ApiException {
        // Directory unreachable: try the next query, else sign in without the code.
      }
    }
    return null;
  }

  /// The `school` sent with a sign-in. The shared app sends the school the user picked,
  /// and only for an admission number. A white-label build sends its own code for any login
  /// (looking it up first only when an admission number needs it).
  Future<String?> _schoolFor(String login, String? chosen) async {
    final needed = loginNeedsSchool(login);
    if (isWhiteLabel) return whiteLabelSchoolCode(lookup: needed);
    return needed ? chosen : null;
  }

  Future<List<PortalAccount>> _centralSignIn(
    String login,
    String secret,
    String? school,
    String? code,
  ) async {
    final all = await directory.signIn(
      login: login,
      secret: secret,
      school: await _schoolFor(login, school),
      code: code,
    );
    final mine = all.where(_ownSchool).toList();
    final found = mine.where(_allowed).toList();
    if (found.isEmpty) {
      // Matched, but the server gave a plain http:// school address: never send the token there.
      if (mine.isNotEmpty) throw ApiException.insecure();
      throw ApiException('Those details did not match.', status: 422);
    }
    endedSessionSchool = null;
    return found;
  }

  /// Central sign-in. The account (not the user) decides the school, except for students:
  /// an admission number needs the [school] code (see [loginNeedsSchool]). Staff with
  /// two-factor sign-in also send [code] (see [ApiException.needsCode]).
  /// Throws [ApiException] on failure.
  Future<List<PortalAccount>> signIn(
    String login,
    String secret, {
    String? school,
    String? code,
  }) async {
    final found = await _centralSignIn(login, secret, school, code);
    accounts = found;
    account = null;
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

  /// The account's own namespace in the offline cache and the drafts (no spaces, so it is a
  /// safe key prefix).
  static String cacheScopeOf(PortalAccount a) =>
      'account:${Uri.encodeComponent(accountKey(a))}';

  /// Signs in with another login (e.g. a teacher who is also a parent) and keeps the
  /// accounts already saved. Switches to the first new account. Throws [ApiException].
  Future<List<PortalAccount>> addAccount(
    String login,
    String secret, {
    String? school,
    String? code,
  }) async {
    final found = await _centralSignIn(login, secret, school, code);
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
  /// Its saved pages, drafts and shared PDFs are deleted.
  Future<void> removeAccount(PortalAccount a) async {
    if (accounts.length <= 1) return signOut();
    await _dropAccount(a, revoke: true, keepDrafts: false);
  }

  /// Drops [a] from this phone. Switches to another saved account when [a] was in use, or
  /// signs out completely (on this phone) when none is left.
  Future<void> _dropAccount(
    PortalAccount a, {
    required bool revoke,
    required bool keepDrafts,
  }) async {
    final key = accountKey(a);
    if (!accounts.any((x) => accountKey(x) == key)) return;
    final wasActive = account != null && accountKey(account!) == key;
    // Off the list first, so a burst of refused requests drops it only once.
    accounts = accounts.where((x) => accountKey(x) != key).toList();
    if (wasActive) {
      account = null;
      _bindClient();
    }
    if (revoke) await _revoke(a);
    final scope = cacheScopeOf(a);
    await cache.clearPrefix('$scope ');
    if (!keepDrafts) await drafts.clearScope(scope);
    await sharedFiles.purge();
    await _clearTodayWidget(key);
    final topics = settings.accountTopics..remove(key);
    await settings.setAccountTopics(topics);
    if (accounts.isEmpty) {
      await _signOutLocally(keepDrafts: keepDrafts);
      return;
    }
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

  Future<void> _revoke(PortalAccount a) async {
    try {
      await (ApiClient(
        a.apiUrl,
        httpClient: httpClient,
      )..token = a.token).signOut();
    } catch (_) {
      // Offline or already revoked: dropped locally anyway.
    }
  }

  /// Switches to [a] (one of [accounts]) and opens its school.
  Future<void> useAccount(PortalAccount a) async {
    account = a;
    await sessions.save(accounts, accounts.indexOf(a));
    if (_same(apiUrl, a.apiUrl) && client != null) {
      _bindClient();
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
    _bindClient();
    await sessions.save(accounts, null);
    notifyListeners();
  }

  /// Signs out of every account. [remote] also revokes the tokens on the servers (best effort).
  /// Everything personal goes with it: saved pages, drafts, shared PDFs, the widget.
  Future<void> signOut({bool remote = true}) async {
    if (remote) {
      for (final a in accounts) {
        await _revoke(a);
      }
    }
    await _signOutLocally(keepDrafts: false);
  }

  Future<void> _signOutLocally({required bool keepDrafts}) async {
    accounts = [];
    account = null;
    _bindClient();
    await sessions.clear();
    await settings.setAccountTopics({});
    await cache.clear();
    if (!keepDrafts) await drafts.clearAll();
    await sharedFiles.purge();
    await _clearTodayWidget();
    await syncPush();
    notifyListeners();
  }

  /// The server rejected the token of a signed-in request (see [ApiClient.onUnauthorized]).
  void _unauthorized(String token) {
    final a = accounts.where((x) => x.token == token).firstOrNull;
    if (a != null) unawaited(sessionExpired(a));
  }

  /// The server rejected [a]'s token (expired or revoked by the school); default: the
  /// account in use. Only that account is signed out of this phone: the app switches to
  /// another saved account, or goes back to sign-in when none is left, and says why.
  /// Its roll-call drafts stay, so signing in again brings them back.
  Future<void> sessionExpired([PortalAccount? a]) async {
    a ??= account;
    if (a == null) return;
    final key = accountKey(a);
    if (!accounts.any((x) => accountKey(x) == key)) return;
    final wasActive = account != null && accountKey(account!) == key;
    final last = accounts.length == 1;
    await _dropAccount(a, revoke: false, keepDrafts: true);
    if (last) {
      endedSessionSchool = a.schoolName;
      notifyListeners();
    }
    _sessionEnded.add(
      SessionEnded(schoolName: a.schoolName, wasActive: wasActive),
    );
  }

  @override
  void dispose() {
    _sessionEnded.close();
    super.dispose();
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

  /// Whether the phone lets this app show notifications (checked again on demand).
  PushPermission pushPermission = PushPermission.allowed;

  Future<PushPermission> checkPushPermission() async {
    final now = await push.permission();
    if (now != pushPermission) {
      pushPermission = now;
      notifyListeners();
    }
    return now;
  }

  /// Shows the system notification prompt. Returns true when notifications are allowed.
  Future<bool> requestPushPermission() async {
    await settings.setNotificationsAsked();
    pushPermission = await push.requestPermission();
    notifyListeners();
    return pushPermission == PushPermission.allowed;
  }

  /// Whether to ask (once, after a sign-in) for notifications: only while the phone has
  /// never been asked, and only when the school can send any.
  Future<bool> shouldAskForNotifications() async {
    if (!push.available || settings.notificationsAsked || !signedIn) {
      return false;
    }
    final now = await checkPushPermission();
    if (now != PushPermission.notAsked) {
      await settings.setNotificationsAsked();
      return false;
    }
    return true;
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

  // ---- Links -------------------------------------------------------------

  /// Web hosts of the schools on this phone (signed-in accounts, the school being browsed,
  /// a white-label build's own school), for deciding which links may open.
  Set<String> get schoolHosts => {
    for (final url in [
      ...accounts.map((a) => a.apiUrl),
      apiUrl,
      settings.apiUrl,
      whiteLabelApiUrl,
      school?.websiteUrl,
    ])
      if (Uri.tryParse(url ?? '')?.host case final host? when host.isNotEmpty)
        host.toLowerCase(),
  };

  // ---- Language ----------------------------------------------------------

  static const languages = ['en', 'ne'];

  /// Null follows the device language (Nepali if the device is Nepali, otherwise English).
  Locale? get locale {
    final code = settings.languageCode;
    return code == null ? null : Locale(code);
  }

  /// Light unless the user picked Dark or "Same as phone" in Settings: a phone in dark
  /// mode alone doesn't turn the school app dark.
  ThemeMode get themeMode => switch (settings.theme) {
    'dark' => ThemeMode.dark,
    'system' => ThemeMode.system,
    _ => ThemeMode.light,
  };

  Future<void> setThemeMode(ThemeMode mode) async {
    await settings.setTheme(mode.name);
    notifyListeners();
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
  /// Turning it off needs one too, so someone handed an unlocked phone can't switch it off
  /// for later (unless the phone has no fingerprint, face or screen lock any more).
  Future<bool> setAppLock(bool on, {required String reason}) async {
    if (on == appLock) return true;
    if (on) {
      if (!await deviceAuth.available()) return false;
      if (!await deviceAuth.authenticate(reason)) return false;
    } else if (await deviceAuth.available() &&
        !await deviceAuth.authenticate(reason)) {
      return false;
    }
    await settings.setAppLock(on);
    await settings.setAppLockOffered();
    await homeWidget.setHidden(on);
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

  bool? _secureScreen;

  /// FLAG_SECURE (no screenshots, blank recent-apps preview) while the lock guards an account.
  void _syncScreenPrivacy() {
    final want = signedIn && appLock;
    if (want == _secureScreen) return;
    _secureScreen = want;
    unawaited(screenPrivacy.setSecure(want));
  }

  @override
  void notifyListeners() {
    _syncScreenPrivacy();
    super.notifyListeners();
  }

  /// A phone with little memory (see [DeviceProfile]): visual effects start reduced.
  bool lowRamDevice = false;

  Future<void> _checkDevice() async {
    lowRamDevice = await deviceProfile.isLowRam();
    if (lowRamDevice && settings.reduceEffects == null) notifyListeners();
  }

  /// The user's choice, else on for low-RAM phones.
  bool get reduceEffects => settings.reduceEffects ?? lowRamDevice;

  /// On only because this is a low-RAM phone (the user never chose).
  bool get reduceEffectsByDefault =>
      settings.reduceEffects == null && lowRamDevice;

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

  String date(ApiDate? d) => d == null
      ? ''
      : d.format(
          dateMode,
          bsLabel: lookupAppLocalizations(Locale(languageCode)).dateBsSuffix,
        );
}
