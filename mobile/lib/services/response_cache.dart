import 'package:shared_preferences/shared_preferences.dart';

/// Stores the last successful GET body per URL so screens still work offline.
abstract class ResponseCache {
  Future<String?> read(String key);
  Future<void> write(String key, String body);
  Future<void> clear();
}

class MemoryResponseCache implements ResponseCache {
  final Map<String, String> _store = {};

  @override
  Future<String?> read(String key) async => _store[key];

  @override
  Future<void> write(String key, String body) async => _store[key] = body;

  @override
  Future<void> clear() async => _store.clear();
}

/// shared_preferences-backed cache. Bodies are small JSON pages, and only the last
/// [maxEntries] URLs are kept so storage stays bounded on low-end phones.
class PrefsResponseCache implements ResponseCache {
  PrefsResponseCache(this._prefs, {this.maxEntries = 80});

  final SharedPreferences _prefs;
  final int maxEntries;
  static const _prefix = 'cache:';
  static const _indexKey = 'cache_index';

  @override
  Future<String?> read(String key) async => _prefs.getString(_prefix + key);

  @override
  Future<void> write(String key, String body) async {
    final index = _prefs.getStringList(_indexKey) ?? <String>[];
    index
      ..remove(key)
      ..add(key);
    while (index.length > maxEntries) {
      await _prefs.remove(_prefix + index.removeAt(0));
    }
    await _prefs.setString(_prefix + key, body);
    await _prefs.setStringList(_indexKey, index);
  }

  @override
  Future<void> clear() async {
    for (final key in _prefs.getStringList(_indexKey) ?? const <String>[]) {
      await _prefs.remove(_prefix + key);
    }
    await _prefs.remove(_indexKey);
  }
}
