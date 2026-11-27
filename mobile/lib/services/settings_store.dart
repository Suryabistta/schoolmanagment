import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import '../api/models.dart';
import 'draft_store.dart';

/// Small persisted preferences: the chosen school, push opt-outs and date display.
class SettingsStore {
  SettingsStore(this._prefs);

  final SharedPreferences _prefs;

  /// Unsaved work (roll call) kept on the phone.
  late final drafts = DraftStore(_prefs);

  String? get apiUrl => _prefs.getString('school_api_url');
  String? get schoolName => _prefs.getString('school_name');

  Future<void> saveSchool(String apiUrl, {String? name}) async {
    await _prefs.setString('school_api_url', apiUrl);
    if (name != null) {
      await _prefs.setString('school_name', name);
    } else {
      await _prefs.remove('school_name');
    }
  }

  Future<void> clearSchool() async {
    await _prefs.remove('school_api_url');
    await _prefs.remove('school_name');
    await _prefs.remove('subscribed_topics');
    await _prefs.remove('browse_as_guest');
  }

  /// The user chose to browse the school without signing in to the portal.
  bool get browseAsGuest => _prefs.getBool('browse_as_guest') ?? false;
  Future<void> setBrowseAsGuest(bool v) => v
      ? _prefs.setBool('browse_as_guest', true)
      : _prefs.remove('browse_as_guest');

  /// Channels the user switched off (notices / news / events). Announcements can't be.
  Set<String> get disabledChannels =>
      (_prefs.getStringList('push_disabled') ?? const []).toSet();
  Future<void> setDisabledChannels(Set<String> c) =>
      _prefs.setStringList('push_disabled', c.toList());

  /// Topics we are currently subscribed to, so they can be dropped on school switch.
  /// Private push topics per saved account (children's absence alerts, staff topic), so
  /// switching accounts keeps every account's alerts coming.
  Map<String, List<String>> get accountTopics {
    try {
      final raw = jsonDecode(_prefs.getString('account_topics') ?? '{}');
      return {
        for (final e in (raw as Map<String, dynamic>).entries)
          e.key: [for (final t in e.value as List) '$t'],
      };
    } catch (_) {
      return {};
    }
  }

  Future<void> setAccountTopics(Map<String, List<String>> v) =>
      _prefs.setString('account_topics', jsonEncode(v));

  List<String> get subscribedTopics =>
      _prefs.getStringList('subscribed_topics') ?? const [];
  Future<void> setSubscribedTopics(List<String> t) =>
      _prefs.setStringList('subscribed_topics', t);

  /// UI language: 'en', 'ne', or null to follow the device.
  String? get languageCode => _prefs.getString('language');
  Future<void> setLanguageCode(String? code) => code == null
      ? _prefs.remove('language')
      : _prefs.setString('language', code);

  /// Ask for fingerprint / face / phone PIN when opening the app while signed in.
  bool get appLock => _prefs.getBool('app_lock') ?? false;
  Future<void> setAppLock(bool v) => _prefs.setBool('app_lock', v);

  /// How long the app may sit in the background before it locks again.
  int get lockAfterSeconds => _prefs.getInt('lock_after_seconds') ?? 60;
  Future<void> setLockAfterSeconds(int v) =>
      _prefs.setInt('lock_after_seconds', v);

  /// The "turn on app lock?" offer is shown once, after the first sign-in.
  bool get appLockOffered => _prefs.getBool('app_lock_offered') ?? false;
  Future<void> setAppLockOffered() => _prefs.setBool('app_lock_offered', true);

  /// Solid surfaces instead of blur, as the user chose it (null: never chosen, so the
  /// phone's default applies, see `AppState.reduceEffects`).
  bool? get reduceEffects => _prefs.getBool('reduce_effects');
  Future<void> setReduceEffects(bool v) => _prefs.setBool('reduce_effects', v);

  /// The "turn on notifications?" question is asked once, after a sign-in.
  bool get notificationsAsked => _prefs.getBool('notifications_asked') ?? false;
  Future<void> setNotificationsAsked() =>
      _prefs.setBool('notifications_asked', true);

  DateMode get dateMode => DateMode.values.firstWhere(
    (m) => m.name == _prefs.getString('date_mode'),
    orElse: () => DateMode.school,
  );
  Future<void> setDateMode(DateMode m) => _prefs.setString('date_mode', m.name);
}
