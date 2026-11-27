import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

/// A roll call being taken that is not saved on the server yet.
class RollCallDraft {
  const RollCallDraft({required this.statuses, required this.savedAt});

  /// enrollment id => present / absent / late / leave
  final Map<int, String> statuses;
  final DateTime savedAt;
}

/// Unsaved work kept on the phone (a teacher's roll call), per account, so a dropped
/// network or a closed app doesn't lose it. Drafts hold ids and statuses only, no names.
class DraftStore {
  DraftStore(this._prefs);

  final SharedPreferences _prefs;
  static const _prefix = 'draft:';

  /// Drafts older than this are forgotten (that day's register is long gone).
  static const maxAge = Duration(days: 3);

  String _rollCallKey(String scope, int section, String date) =>
      '$_prefix$scope roll-call/$section/$date';

  RollCallDraft? rollCall(String scope, int section, String date) {
    final raw = _prefs.getString(_rollCallKey(scope, section, date));
    if (raw == null) return null;
    try {
      final j = jsonDecode(raw) as Map<String, dynamic>;
      final statuses = <int, String>{
        for (final e in (j['statuses'] as Map<String, dynamic>).entries)
          if (int.tryParse(e.key) != null) int.parse(e.key): '${e.value}',
      };
      final savedAt =
          DateTime.tryParse('${j['saved_at']}') ??
          DateTime.fromMillisecondsSinceEpoch(0);
      return RollCallDraft(statuses: statuses, savedAt: savedAt);
    } catch (_) {
      return null;
    }
  }

  Future<void> saveRollCall(
    String scope,
    int section,
    String date,
    Map<int, String> statuses, {
    DateTime? now,
  }) => _prefs.setString(
    _rollCallKey(scope, section, date),
    jsonEncode({
      'statuses': {for (final e in statuses.entries) '${e.key}': e.value},
      'saved_at': (now ?? DateTime.now()).toIso8601String(),
    }),
  );

  Future<void> deleteRollCall(String scope, int section, String date) =>
      _prefs.remove(_rollCallKey(scope, section, date));

  /// Forgets drafts older than [maxAge].
  Future<void> dropStale({DateTime? now}) async {
    final limit = (now ?? DateTime.now()).subtract(maxAge);
    for (final key in _keys()) {
      try {
        final j = jsonDecode(_prefs.getString(key) ?? '') as Map;
        final at = DateTime.tryParse('${j['saved_at']}');
        if (at == null || at.isBefore(limit)) await _prefs.remove(key);
      } catch (_) {
        await _prefs.remove(key);
      }
    }
  }

  /// Every draft of one account (signed out of this phone).
  Future<void> clearScope(String scope) async {
    for (final key in _keys()) {
      if (key.startsWith('$_prefix$scope ')) await _prefs.remove(key);
    }
  }

  Future<void> clearAll() async {
    for (final key in _keys()) {
      await _prefs.remove(key);
    }
  }

  Iterable<String> _keys() =>
      _prefs.getKeys().where((k) => k.startsWith(_prefix)).toList();
}
