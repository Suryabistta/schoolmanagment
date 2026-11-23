import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../api/models.dart';

/// Signed-in accounts (tokens) and which one is active. Tokens never go to SharedPreferences.
abstract class SessionStore {
  Future<({List<PortalAccount> accounts, int? active})> load();
  Future<void> save(List<PortalAccount> accounts, int? active);
  Future<void> clear();
}

/// Keychain (iOS) / encrypted storage (Android) backed store.
class SecureSessionStore implements SessionStore {
  SecureSessionStore([FlutterSecureStorage? storage])
    : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'portal_session_v1';
  final FlutterSecureStorage _storage;

  @override
  Future<({List<PortalAccount> accounts, int? active})> load() async {
    try {
      final raw = await _storage.read(key: _key);
      if (raw == null) return (accounts: <PortalAccount>[], active: null);
      final j = jsonDecode(raw) as Map<String, dynamic>;
      final accounts = (j['accounts'] as List? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(PortalAccount.fromJson)
          .toList();
      final active = (j['active'] as num?)?.toInt();
      return (
        accounts: accounts,
        active: active != null && active < accounts.length ? active : null,
      );
    } catch (_) {
      // Unreadable (e.g. restored backup on a new device): start signed out.
      return (accounts: <PortalAccount>[], active: null);
    }
  }

  @override
  Future<void> save(List<PortalAccount> accounts, int? active) =>
      _storage.write(
        key: _key,
        value: jsonEncode({
          'accounts': [for (final a in accounts) a.toJson()],
          'active': active,
        }),
      );

  @override
  Future<void> clear() => _storage.delete(key: _key);
}

/// In-memory store for tests.
class MemorySessionStore implements SessionStore {
  List<PortalAccount> accounts = [];
  int? active;

  @override
  Future<({List<PortalAccount> accounts, int? active})> load() async =>
      (accounts: [...accounts], active: active);

  @override
  Future<void> save(List<PortalAccount> a, int? i) async {
    accounts = [...a];
    active = i;
  }

  @override
  Future<void> clear() async {
    accounts = [];
    active = null;
  }
}
