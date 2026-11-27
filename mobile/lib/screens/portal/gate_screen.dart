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
/// and again when they come back (the buttons do the same).
class GateScreen extends StatefulWidget {
  const GateScreen({super.key});

  @override
  State<GateScreen> createState() => _GateScreenState();
}

class _GateScreenState extends State<GateScreen> {
  int _reload = 0;

  Future<bool> _step(GateItem p) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    try {
      await context.read<AppState>().client!.gateStep(
        p.id,
        p.isOut ? 'returned' : 'departed',
      );
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            p.isOut
                ? l.gateMarkedReturned(p.student)
                : l.gateMarkedLeft(p.student),
          ),
        ),
      );
      if (mounted) setState(() => _reload++);
      return true;
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
        setState(() => _reload++);
      }
      return false;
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
          final out = items.where((p) => p.isOut).toList();
          final leaving = items.where((p) => !p.isOut).toList();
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
