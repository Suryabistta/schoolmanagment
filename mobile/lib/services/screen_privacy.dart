import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Keeps the screen out of screenshots, screen recordings and the recent-apps preview
/// (Android `FLAG_SECURE`) while the app lock is on and someone is signed in.
/// Behind an interface so tests can see what was asked.
abstract class ScreenPrivacy {
  Future<void> setSecure(bool on);
}

/// Talks to `MainActivity.kt` over a method channel. Other platforms: nothing to do
/// (the app-lock overlay still covers the screen in the iOS app switcher).
class PlatformScreenPrivacy implements ScreenPrivacy {
  static const channel = MethodChannel('np.edu.schoolapp/screen_privacy');

  @override
  Future<void> setSecure(bool on) async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await channel.invokeMethod<void>('setSecure', {'secure': on});
    } catch (e) {
      // Tests and builds without the native side: the Flutter overlay still covers the app.
      debugPrint('Screen privacy not changed: $e');
    }
  }
}

/// Records what would be set.
class FakeScreenPrivacy implements ScreenPrivacy {
  bool secure = false;
  final calls = <bool>[];

  @override
  Future<void> setSecure(bool on) async {
    secure = on;
    calls.add(on);
  }
}
