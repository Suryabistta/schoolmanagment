import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../app_state.dart';
import '../l10n/app_localizations.dart';
import 'notification_prompt.dart';
import 'ui.dart';

/// Guards a signed-in app with fingerprint / face / phone PIN:
/// - locks on start and after [AppState.lockAfterSeconds] in the background;
/// - hides the screen in the recent-apps switcher (marks, fees, messages): this overlay,
///   plus Android's FLAG_SECURE set by [AppState] while the lock is on;
/// - while locked or covered, the app underneath can't be reached by touch, keyboard or a
///   screen reader (TalkBack would otherwise read the hidden screen);
/// - offers to turn the lock on once, after the first sign-in, and then asks once for
///   notifications ([askForNotifications]), so the two questions never overlap.
class AppLockGate extends StatefulWidget {
  const AppLockGate({
    super.key,
    required this.child,
    required this.navigatorKey,
    this.clock = DateTime.now,
  });
  final Widget child;
  final GlobalKey<NavigatorState> navigatorKey;

  /// Injectable for tests.
  final DateTime Function() clock;

  @override
  State<AppLockGate> createState() => _AppLockGateState();
}

class _AppLockGateState extends State<AppLockGate> with WidgetsBindingObserver {
  bool _locked = false;
  bool _covered = false;
  bool _authenticating = false;
  bool _wasSignedIn = false;
  DateTime? _leftAt;

  AppState get _app => context.read<AppState>();
  bool get _guarded => _app.signedIn && _app.appLock;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    final app = context.read<AppState>();
    _wasSignedIn = app.signedIn;
    if (app.signedIn && app.appLock) {
      _locked = true;
      WidgetsBinding.instance.addPostFrameCallback((_) => _unlock());
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  /// Sign-in / restored session / sign-out, seen on each rebuild.
  void _track(AppState app) {
    if (app.signedIn && !_wasSignedIn) {
      _wasSignedIn = true;
      if (app.appLock) {
        _locked = true;
        WidgetsBinding.instance.addPostFrameCallback((_) async {
          await _unlock();
          await _askForNotifications();
        });
      } else {
        final offer = !app.settings.appLockOffered;
        WidgetsBinding.instance.addPostFrameCallback((_) async {
          if (offer) await _offer();
          await _askForNotifications();
        });
      }
    } else if (!app.signedIn && _wasSignedIn) {
      _wasSignedIn = false;
      _locked = false;
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // The system prompt itself sends the app to "inactive" and back; ignore that.
    if (_authenticating || !_guarded) return;
    switch (state) {
      case AppLifecycleState.inactive:
      case AppLifecycleState.hidden:
      case AppLifecycleState.paused:
        _leftAt ??= widget.clock();
        if (!_covered) setState(() => _covered = true);
      case AppLifecycleState.resumed:
        final away = _leftAt == null
            ? Duration.zero
            : widget.clock().difference(_leftAt!);
        _leftAt = null;
        final relock = !_locked && away.inSeconds >= _app.lockAfterSeconds;
        setState(() {
          _covered = false;
          if (relock) _locked = true;
        });
        if (relock || _locked) _unlock();
      case AppLifecycleState.detached:
        break;
    }
  }

  Future<void> _unlock() async {
    if (_authenticating || !mounted) return;
    final l = AppLocalizations.of(context);
    _authenticating = true;
    final ok = await _app.deviceAuth.authenticate(l.unlockReason);
    _authenticating = false;
    if (ok && mounted) setState(() => _locked = false);
  }

  /// Not behind the lock screen: then it waits for the next sign-in or start.
  Future<void> _askForNotifications() async {
    final ctx = widget.navigatorKey.currentContext;
    if (ctx == null || !mounted || (_guarded && _locked)) return;
    await askForNotifications(ctx, _app);
  }

  Future<void> _offer() async {
    final ctx = widget.navigatorKey.currentContext;
    final app = _app;
    if (ctx == null || !app.signedIn || app.settings.appLockOffered) return;
    if (!await app.deviceAuth.available()) return;
    await app.settings.setAppLockOffered();
    if (!ctx.mounted) return;
    final l = AppLocalizations.of(ctx);
    final yes = await showDialog<bool>(
      context: ctx,
      builder: (d) => AlertDialog(
        icon: const Icon(Icons.fingerprint, size: 36),
        title: Text(l.appLockOfferTitle),
        content: Text(l.appLockOfferBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(d, false),
            child: Text(l.notNow),
          ),
          FilledButton(
            key: const Key('app-lock-offer-yes'),
            onPressed: () => Navigator.pop(d, true),
            child: Text(l.turnOn),
          ),
        ],
      ),
    );
    if (yes == true) {
      _authenticating = true;
      await app.setAppLock(true, reason: l.appLockEnableReason);
      _authenticating = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    _track(app);
    final guarded = app.signedIn && app.appLock;
    final hidden = guarded && (_locked || _covered);
    // Same tree either way, so the navigator underneath keeps its state.
    return Stack(
      textDirection: TextDirection.ltr,
      children: [
        ExcludeSemantics(
          key: const Key('app-lock-content'),
          excluding: hidden,
          child: IgnorePointer(
            ignoring: hidden,
            // Keyboard focus only while locked: a brief cover (notification shade) keeps
            // the text field the user is typing in.
            child: ExcludeFocus(
              excluding: guarded && _locked,
              child: widget.child,
            ),
          ),
        ),
        if (hidden)
          Positioned.fill(
            child: BlockSemantics(
              child: _LockScreen(
                showUnlock: _locked && !_covered,
                onUnlock: _unlock,
              ),
            ),
          ),
      ],
    );
  }
}

class _LockScreen extends StatelessWidget {
  const _LockScreen({required this.showUnlock, required this.onUnlock});
  final bool showUnlock;
  final VoidCallback onUnlock;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    return Material(
      key: const Key('app-lock-screen'),
      color: scheme.surface,
      child: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            children: [
              const Spacer(flex: 2),
              IconBadge(Icons.lock_outline, size: 72),
              const SizedBox(height: 20),
              Text(
                app.school?.name ?? l.appTitle,
                style: t.titleLarge,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 6),
              Text(
                l.appLockedHint,
                style: t.bodyMedium?.copyWith(color: scheme.onSurfaceVariant),
                textAlign: TextAlign.center,
              ),
              const Spacer(flex: 3),
              if (showUnlock) ...[
                AppButton(
                  key: const Key('app-unlock'),
                  primary: true,
                  icon: Icons.fingerprint,
                  label: l.unlock,
                  onPressed: onUnlock,
                ),
                const SizedBox(height: 8),
                TextButton(
                  onPressed: () => app.signOut(),
                  child: Text(l.signOut),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
