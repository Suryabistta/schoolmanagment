import 'package:shared_preferences/shared_preferences.dart';

import '../api/models.dart';

/// Small persisted preferences: the chosen school, push opt-outs and date display.
class SettingsStore {
  SettingsStore(this._prefs);

  final SharedPreferences _prefs;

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
  }

  /// Channels the user switched off (notices / news / events). Announcements can't be.
  Set<String> get disabledChannels => (_prefs.getStringList('push_disabled') ?? const []).toSet();
  Future<void> setDisabledChannels(Set<String> c) => _prefs.setStringList('push_disabled', c.toList());

  /// Topics we are currently subscribed to, so they can be dropped on school switch.
  List<String> get subscribedTopics => _prefs.getStringList('subscribed_topics') ?? const [];
  Future<void> setSubscribedTopics(List<String> t) => _prefs.setStringList('subscribed_topics', t);

  /// UI language: 'en', 'ne', or null to follow the device.
  String? get languageCode => _prefs.getString('language');
  Future<void> setLanguageCode(String? code) =>
      code == null ? _prefs.remove('language') : _prefs.setString('language', code);

  /// Solid surfaces instead of blur (low-end phones).
  bool get reduceEffects => _prefs.getBool('reduce_effects') ?? false;
  Future<void> setReduceEffects(bool v) => _prefs.setBool('reduce_effects', v);

  DateMode get dateMode => DateMode.values.firstWhere((m) => m.name == _prefs.getString('date_mode'), orElse: () => DateMode.school);
  Future<void> setDateMode(DateMode m) => _prefs.setString('date_mode', m.name);
}
