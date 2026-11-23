import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../app_state.dart';
import 'skeleton.dart';

/// Puts a slim strip above every screen while the phone has no network, and a short
/// green "Back online" once it returns (screens reload on their own then).
class NetworkGate extends StatefulWidget {
  const NetworkGate({super.key, required this.child});
  final Widget child;

  @override
  State<NetworkGate> createState() => _NetworkGateState();
}

class _NetworkGateState extends State<NetworkGate> {
  bool _wasOnline = true;
  bool _backOnline = false;
  Timer? _hide;

  @override
  void dispose() {
    _hide?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final online = context.select<AppState, bool>((a) => a.online);
    if (online != _wasOnline) {
      _wasOnline = online;
      _hide?.cancel();
      _backOnline = online;
      if (online) {
        _hide = Timer(const Duration(seconds: 3), () {
          if (mounted) setState(() => _backOnline = false);
        });
      }
    }
    final showStrip = !online || _backOnline;
    return Column(
      children: [
        AnimatedSize(
          duration: const Duration(milliseconds: 200),
          child: showStrip
              ? NetworkStrip(online: online)
              : const SizedBox(width: double.infinity),
        ),
        Expanded(
          // Same tree shape either way, so the screens (and the navigator) underneath
          // keep their state when the strip comes and goes. The strip already sits
          // under the status bar, so the top padding goes while it shows.
          child: MediaQuery.removePadding(
            context: context,
            removeTop: showStrip,
            child: widget.child,
          ),
        ),
      ],
    );
  }
}
