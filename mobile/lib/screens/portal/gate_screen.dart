import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/common.dart';
import '../../widgets/swipe.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show passTypeLabel, portalLoad;

/// Teachers and admins at the gate: today's passes. Swipe right when a student leaves,
/// and again when they come back (the buttons do the same). Each step waits
/// [GateScreen.undoTime] with an Undo before it is sent, since a swipe is easy to make
/// by mistake in a crowd at the gate.
class GateScreen extends StatefulWidget {
  const GateScreen({super.key});

  static const undoTime = Duration(seconds: 5);

  @override
  State<GateScreen> createState() => _GateScreenState();
}

/// A step not sent yet: the pass, its new status, and what to send it with.
class _Waiting {
  _Waiting(this.pass, this.to, this.client, this.messenger, this.l);
  final GateItem pass;
  final String to;
  final ApiClient client;
  final ScaffoldMessengerState messenger;
  final AppLocalizations l;
  late final Timer timer;

  /// The Undo bar while it shows (it is then the current snack bar).
  ScaffoldFeatureController<SnackBar, SnackBarClosedReason>? bar;
}

class _GateScreenState extends State<GateScreen> {
  int _reload = 0;

  /// Passes swiped in the last few seconds: hidden here, sent when the Undo time is up.
  final _waiting = <int, _Waiting>{};

  @override
  void dispose() {
    // Leaving the screen doesn't drop a step: what is waiting goes now.
    for (final w in _waiting.values.toList()) {
      _send(w);
    }
    super.dispose();
  }

  /// Hides the pass and offers Undo; sends it after [GateScreen.undoTime]. An earlier
  /// step still waiting is sent first, so Undo always means the latest one.
  Future<bool> _step(GateItem p) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    for (final w in _waiting.values.toList()) {
      _send(w);
    }
    final w = _Waiting(
      p,
      p.isOut ? 'returned' : 'departed',
      context.read<AppState>().client!,
      messenger,
      l,
    );
    w.timer = Timer(GateScreen.undoTime, () => _send(w));
    setState(() => _waiting[p.id] = w);
    // At once, so this Undo bar is the current one (and can be closed when sent).
    messenger.removeCurrentSnackBar();
    final bar = w.bar = messenger.showSnackBar(
      SnackBar(
        key: Key('gate-undo-${p.id}'),
        duration: GateScreen.undoTime,
        persist: false,
        content: Text(
          p.isOut
              ? l.gateMarkedReturned(p.student)
              : l.gateMarkedLeft(p.student),
        ),
        action: SnackBarAction(label: l.undo, onPressed: () => _undo(w)),
      ),
    );
    bar.closed.then((_) {
      if (w.bar == bar) w.bar = null;
    });
    return true;
  }

  void _undo(_Waiting w) {
    if (_waiting[w.pass.id] != w) return;
    w.timer.cancel();
    if (mounted) setState(() => _waiting.remove(w.pass.id));
  }

  Future<void> _send(_Waiting w) async {
    if (_waiting[w.pass.id] != w) return;
    w.timer.cancel();
    _waiting.remove(w.pass.id);
    final bar = w.bar;
    w.bar = null;
    bar?.close();
    try {
      await w.client.gateStep(w.pass.id, w.to);
      if (mounted) setState(() => _reload++);
    } on ApiException catch (e) {
      w.messenger.showSnackBar(
        SnackBar(
          content: Text(mounted ? apiErrorText(context, e) : w.l.errorGeneric),
        ),
      );
      if (mounted) setState(() => _reload++);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.gateTitle),
      body: LoadView<List<GateItem>>(
        key: ValueKey(_reload),
        load: () => portalLoad(context, (c) => c.gate()),
        builder: (context, items) {
          if (items.isEmpty) {
            return EmptyState(
              icon: Icons.door_front_door_outlined,
              title: l.gateNone,
            );
          }
          final shown = items.where((p) => !_waiting.containsKey(p.id));
          final out = shown.where((p) => p.isOut).toList();
          final leaving = shown.where((p) => !p.isOut).toList();
          Widget row(GateItem p) => SwipeRow(
            key: Key('swipe-gate-${p.id}'),
            id: 'gate-${p.id}-${p.status}',
            start: SwipeSide(
              label: p.isOut ? l.gateReturned : l.gateLeft,
              icon: p.isOut ? Icons.login : Icons.logout,
              color: p.isOut ? StatusColors.success : StatusColors.info,
              onSwipe: () => _step(p),
            ),
            child: _GateCard(p, onStep: () => _step(p)),
          );
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 0),
                child: Text(
                  l.gateHint,
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
              if (out.isNotEmpty) ...[
                SectionHeader(l.gateOut),
                for (final p in out) row(p),
              ],
              if (leaving.isNotEmpty) ...[
                SectionHeader(l.gateLeaving),
                for (final p in leaving) row(p),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _GateCard extends StatelessWidget {
  const _GateCard(this.p, {required this.onStep});
  final GateItem p;
  final VoidCallback onStep;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(p.student, style: t.titleSmall),
          Text(
            [
              p.className,
              if (p.type != null) passTypeLabel(l, p.type!),
              p.reason,
            ].whereType<String>().where((s) => s.isNotEmpty).join(' · '),
            style: t.bodySmall,
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              if (!p.isOut && p.departure != null)
                StatusPill(
                  l.gateLeaves(p.departure!),
                  color: StatusColors.info,
                ),
              if (p.expectedReturn != null)
                StatusPill(
                  l.gateExpected(p.expectedReturn!),
                  color: p.overdue ? StatusColors.danger : StatusColors.info,
                ),
              if (p.overdue)
                StatusPill(
                  l.gateOverdue,
                  icon: Icons.schedule,
                  color: StatusColors.danger,
                ),
              if (p.pickedUpBy != null)
                StatusPill(
                  p.pickedUpBy!,
                  icon: Icons.person_outline,
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
            ],
          ),
          const SizedBox(height: 8),
          Align(
            alignment: Alignment.centerRight,
            child: FilledButton.tonalIcon(
              key: Key('gate-step-${p.id}'),
              icon: Icon(p.isOut ? Icons.login : Icons.logout, size: 18),
              label: Text(p.isOut ? l.gateMarkReturned : l.gateMarkLeft),
              onPressed: onStep,
            ),
          ),
        ],
      ),
    );
  }
}
