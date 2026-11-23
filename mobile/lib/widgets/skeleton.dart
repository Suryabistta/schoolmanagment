import 'package:flutter/material.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';

/// Grey placeholder cards shaped like a list of content, shown while a screen loads.
/// Shimmers gently unless visual effects are reduced (low-end phones, reduced motion).
class SkeletonList extends StatefulWidget {
  const SkeletonList({super.key, this.cards = 5, this.slow = false});
  final int cards;

  /// Loading is taking long (slow 3G): show a reassuring note on top.
  final bool slow;

  @override
  State<SkeletonList> createState() => _SkeletonListState();
}

class _SkeletonListState extends State<SkeletonList>
    with SingleTickerProviderStateMixin {
  late final AnimationController _shimmer = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 1200),
  );

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final still =
        AppEffects.reducedOf(context) ||
        (MediaQuery.maybeDisableAnimationsOf(context) ?? false);
    if (still) {
      _shimmer.stop();
      _shimmer.value = 0.5;
    } else if (!_shimmer.isAnimating) {
      _shimmer.repeat(reverse: true);
    }
  }

  @override
  void dispose() {
    _shimmer.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Semantics(
      label: l.loading,
      liveRegion: true,
      child: ExcludeSemantics(
        child: AnimatedBuilder(
          animation: _shimmer,
          builder: (context, _) {
            final c = Color.lerp(
              scheme.surfaceContainerHighest,
              scheme.surfaceContainerHigh,
              _shimmer.value,
            )!;
            return ListView(
              key: const Key('skeleton'),
              physics: const NeverScrollableScrollPhysics(),
              padding: const EdgeInsets.only(top: 8),
              children: [
                if (widget.slow)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 4, 20, 8),
                    child: Row(
                      children: [
                        Icon(
                          Icons.network_check,
                          size: 18,
                          color: scheme.onSurfaceVariant,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            l.slowConnection,
                            key: const Key('slow-connection'),
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ),
                      ],
                    ),
                  ),
                for (var i = 0; i < widget.cards; i++)
                  _SkeletonCard(color: c, wide: i.isEven),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _SkeletonCard extends StatelessWidget {
  const _SkeletonCard({required this.color, required this.wide});
  final Color color;
  final bool wide;

  @override
  Widget build(BuildContext context) {
    Widget bar(double widthFactor, double height) => FractionallySizedBox(
      alignment: Alignment.centerLeft,
      widthFactor: widthFactor,
      child: Container(
        height: height,
        decoration: BoxDecoration(
          color: color,
          borderRadius: BorderRadius.circular(6),
        ),
      ),
    );
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: color,
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    bar(wide ? 0.7 : 0.5, 14),
                    const SizedBox(height: 8),
                    bar(wide ? 0.45 : 0.6, 11),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// App-wide strip while the phone has no network; a brief green "Back online" after.
class NetworkStrip extends StatelessWidget {
  const NetworkStrip({super.key, required this.online});
  final bool online;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final fg = online ? Colors.white : const Color(0xFF1A1300);
    return Material(
      key: Key(online ? 'back-online' : 'offline-strip'),
      color: online ? AppTheme.success : const Color(0xFFFFE08A),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          child: Row(
            children: [
              Icon(online ? Icons.wifi : Icons.cloud_off, size: 16, color: fg),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  online ? l.backOnline : l.noNetwork,
                  style: TextStyle(fontSize: 13, color: fg),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
