import 'package:flutter/foundation.dart';
import 'package:local_auth/local_auth.dart';

/// Fingerprint / face check, falling back to the phone's own PIN or pattern.
/// Behind an interface so tests (and phones without a lock screen) can swap it.
abstract class DeviceAuth {
  /// The phone has a fingerprint, face or screen lock we can ask for.
  Future<bool> available();

  /// Shows the system prompt. True only when the person proved it's them.
  Future<bool> authenticate(String reason);
}

class LocalDeviceAuth implements DeviceAuth {
  final _auth = LocalAuthentication();

  @override
  Future<bool> available() async {
    try {
      return await _auth.isDeviceSupported();
    } catch (e) {
      debugPrint('Device auth unavailable: $e');
      return false;
    }
  }

  @override
  Future<bool> authenticate(String reason) async {
    try {
      // Not biometric-only: many budget phones have no sensor, so the phone PIN works too.
      return await _auth.authenticate(
        localizedReason: reason,
        persistAcrossBackgrounding: true,
      );
    } catch (e) {
      debugPrint('Device auth failed: $e');
      return false;
    }
  }
}
