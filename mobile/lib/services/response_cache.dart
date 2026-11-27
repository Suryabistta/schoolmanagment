import 'package:shared_preferences/shared_preferences.dart';

/// Stores the last successful GET body per request so screens still work offline.
///
/// Keys are `"<scope> <url>"` (see `ApiClient`): the scope is `public` for pages fetched
/// without a token, otherwise the signed-in account's own namespace. So two accounts at one
/// school never share saved pages, and one account's pages can be wiped with
/// [clearPrefix] when it signs out.
abstract class ResponseCache {
  Future<String?> read(String key);
  Future<void> write(String key, String body);

  /// When [key] was last written (null: not saved, or saved by an older version).
  Future<DateTime?> savedAt(String key);

  /// Drops every saved page.
  Future<void> clear();

  /// Drops the saved pages whose key starts with [prefix] (one account's scope).
  Future<void> clearPrefix(String prefix);
}

class MemoryResponseCache implements ResponseCache {
  MemoryResponseCache({DateTime Function()? clock})
    : _clock = clock ?? DateTime.now;

  final DateTime Function() _clock;
  final Map<String, String> _store = {};
  final Map<String, DateTime> _savedAt = {};

  /// Keys currently saved (tests).
  Iterable<String> get keys => _store.keys;

  @override
  Future<String?> read(String key) async => _store[key];

  @override
  Future<void> write(String key, String body) async {
    _store[key] = body;
    _savedAt[key] = _clock();
  }

  @override
  Future<DateTime?> savedAt(String key) async => _savedAt[key];

  /// Pretends [key] was saved at [at] (tests of expiry).
  void backdate(String key, DateTime at) => _savedAt[key] = at;

  @override
  Future<void> clear() async {
    _store.clear();
    _savedAt.clear();
  }

  @override
  Future<void> clearPrefix(String prefix) async {
    _store.removeWhere((k, _) => k.startsWith(prefix));
    _savedAt.removeWhere((k, _) => k.startsWith(prefix));
  }
}

/// shared_preferences-backed cache. Bodies are small JSON pages, and only the last
/// [maxEntries] requests are kept so storage stays bounded on low-end phones.
class PrefsResponseCache implements ResponseCache {
  PrefsResponseCache(this._prefs, {this.maxEntries = 80});

  /// Opens the cache and drops pages saved by older versions of the app, which were keyed
  /// by URL only (shared between accounts and never cleared on sign-out).
  static Future<PrefsResponseCache> open(
    SharedPreferences prefs, {
    int maxEntries = 80,
  }) async {
    for (final key in prefs.getKeys().toList()) {
      if (key.startsWith(_legacyPrefix) || key == _legacyIndexKey) {
        await prefs.remove(key);
      }
    }
    return PrefsResponseCache(prefs, maxEntries: maxEntries);
  }

  final SharedPreferences _prefs;
  final int maxEntries;
  static const _prefix = 'cache2:';
  static const _timePrefix = 'cache2_at:';
  static const _indexKey = 'cache2_index';
  static const _legacyPrefix = 'cache:';
  static const _legacyIndexKey = 'cache_index';

  @override
  Future<String?> read(String key) async => _prefs.getString(_prefix + key);

  @override
  Future<void> write(String key, String body) async {
    final index = _prefs.getStringList(_indexKey) ?? <String>[];
    index
      ..remove(key)
      ..add(key);
    while (index.length > maxEntries) {
      await _remove(index.removeAt(0));
    }
    await _prefs.setString(_prefix + key, body);
    await _prefs.setInt(
      _timePrefix + key,
      DateTime.now().millisecondsSinceEpoch,
    );
    await _prefs.setStringList(_indexKey, index);
  }

  @override
  Future<DateTime?> savedAt(String key) async {
    final ms = _prefs.getInt(_timePrefix + key);
    return ms == null ? null : DateTime.fromMillisecondsSinceEpoch(ms);
  }

  Future<void> _remove(String key) async {
    await _prefs.remove(_prefix + key);
    await _prefs.remove(_timePrefix + key);
  }

  @override
  Future<void> clear() async {
    for (final key in _prefs.getStringList(_indexKey) ?? const <String>[]) {
      await _remove(key);
    }
    await _prefs.remove(_indexKey);
  }

  @override
  Future<void> clearPrefix(String prefix) async {
    final index = _prefs.getStringList(_indexKey) ?? <String>[];
    final gone = index.where((k) => k.startsWith(prefix)).toList();
    if (gone.isEmpty) return;
    for (final key in gone) {
      await _remove(key);
    }
    index.removeWhere(gone.contains);
    await _prefs.setStringList(_indexKey, index);
  }
}
