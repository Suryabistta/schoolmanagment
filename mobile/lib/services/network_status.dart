import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';

/// Whether the phone has any network (Wi-Fi, mobile data, ethernet).
/// Behind an interface so tests can switch the network off and on.
abstract class NetworkStatus {
  Future<bool> isOnline();
  Stream<bool> get changes;
}

class DeviceNetworkStatus implements NetworkStatus {
  final _c = Connectivity();

  static bool _online(List<ConnectivityResult> r) =>
      r.any((x) => x != ConnectivityResult.none);

  @override
  Future<bool> isOnline() async {
    try {
      return _online(await _c.checkConnectivity());
    } catch (e) {
      debugPrint('Connectivity unknown: $e');
      return true; // unknown: don't claim offline
    }
  }

  @override
  Stream<bool> get changes =>
      _c.onConnectivityChanged.map(_online).handleError((_) {}).distinct();
}

/// Always online; tests drive it with [set].
class ManualNetworkStatus implements NetworkStatus {
  ManualNetworkStatus({bool online = true}) : _online = online;
  bool _online;
  final _ctrl = StreamController<bool>.broadcast();

  void set(bool online) {
    _online = online;
    _ctrl.add(online);
  }

  @override
  Future<bool> isOnline() async => _online;

  @override
  Stream<bool> get changes => _ctrl.stream;
}
