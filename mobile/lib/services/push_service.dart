import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

typedef PushHandler = void Function(Map<String, String> data);

/// Firebase Cloud Messaging via topics. Firebase config files are optional: without them
/// [available] stays false and the rest of the app works normally.
class PushService {
  bool available = false;

  Future<void> init({
    required PushHandler onOpen,
    required PushHandler onForeground,
  }) async {
    try {
      await Firebase.initializeApp();
      final fm = FirebaseMessaging.instance;
      await fm.requestPermission();
      FirebaseMessaging.onMessageOpenedApp.listen(
        (m) => onOpen(_strings(m.data)),
      );
      FirebaseMessaging.onMessage.listen((m) {
        final data = _strings(m.data);
        if (m.notification?.title != null) {
          data['_title'] = m.notification!.title!;
        }
        onForeground(data);
      });
      final initial = await fm.getInitialMessage();
      available = true;
      if (initial != null) onOpen(_strings(initial.data));
    } catch (e) {
      available = false;
      debugPrint('Push disabled: $e');
    }
  }

  /// Subscribes to [wanted] and unsubscribes from anything else in [current]. Returns the new set.
  Future<List<String>> sync({
    required List<String> current,
    required List<String> wanted,
  }) async {
    if (!available) return current;
    final fm = FirebaseMessaging.instance;
    for (final t in current.where((t) => !wanted.contains(t))) {
      await _safe(() => fm.unsubscribeFromTopic(t));
    }
    for (final t in wanted.where((t) => !current.contains(t))) {
      await _safe(() => fm.subscribeToTopic(t));
    }
    return wanted;
  }

  Future<void> _safe(Future<void> Function() f) async {
    try {
      await f();
    } catch (e) {
      debugPrint('Push topic change failed: $e');
    }
  }

  static Map<String, String> _strings(Map<String, dynamic> d) =>
      d.map((k, v) => MapEntry(k, '$v'));
}
