import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart' show CustomSemanticsAction;
import 'package:flutter/services.dart';

/// One side of a swipe: what it does, how it looks, and the work it runs.
class SwipeSide {
  const SwipeSide({
    required this.label,
    required this.icon,
    required this.color,
    required this.onSwipe,
  });
  final String label;
  final IconData icon;
  final Color color;

  /// Does the work (may ask for confirmation). True when it happened, so the row can go;
  /// false puts the row back (e.g. the user cancelled the reject dialog).
  final Future<bool> Function() onSwipe;
}

/// A list row that can be swiped right ([start], e.g. Approve) or left ([end], e.g. Reject).
/// The background names the action with an icon and a word (never colour alone), and the
/// phone gives a light tap when the swipe passes the point of no return. The row's own
/// buttons stay for screen readers and anyone who prefers tapping; the same actions are
/// also offered to screen readers as custom actions.
class SwipeRow extends StatefulWidget {
  const SwipeRow({
    super.key,
    required this.id,
    required this.child,
    this.start,
    this.end,
  });

  /// Identifies the row in its list (Dismissible needs a stable key).
  final Object id;
  final Widget child;
  final SwipeSide? start, end;

  @override
  State<SwipeRow> createState() => _SwipeRowState();
}

class _SwipeRowState extends State<SwipeRow> {
  bool _buzzed = false;

  @override
  Widget build(BuildContext context) {
    final start = widget.start, end = widget.end;
    return Semantics(
      customSemanticsActions: {
        if (start != null)
          CustomSemanticsAction(label: start.label): () => start.onSwipe(),
        if (end != null)
          CustomSemanticsAction(label: end.label): () => end.onSwipe(),
      },
      child: Dismissible(
        key: ValueKey(widget.id),
        direction: switch ((start != null, end != null)) {
          (true, true) => DismissDirection.horizontal,
          (true, false) => DismissDirection.startToEnd,
          (false, true) => DismissDirection.endToStart,
          _ => DismissDirection.none,
        },
        dismissThresholds: const {
          DismissDirection.startToEnd: 0.35,
          DismissDirection.endToStart: 0.35,
        },
        onUpdate: (d) {
          if (d.reached && !_buzzed) {
            _buzzed = true;
            HapticFeedback.mediumImpact();
          } else if (!d.reached) {
            _buzzed = false;
          }
        },
        confirmDismiss: (dir) async {
          _buzzed = false;
          final side = dir == DismissDirection.startToEnd ? start : end;
          if (side == null) return false;
          final ok = await side.onSwipe();
          if (ok) HapticFeedback.lightImpact();
          return ok;
        },
        background: start == null ? null : _Bg(side: start, alignStart: true),
        secondaryBackground: end == null
            ? null
            : _Bg(side: end, alignStart: false),
        child: widget.child,
      ),
    );
  }
}

class _Bg extends StatelessWidget {
  const _Bg({required this.side, required this.alignStart});
  final SwipeSide side;
  final bool alignStart;

  @override
  Widget build(BuildContext context) {
    final content = [
      Icon(side.icon, color: Colors.white),
      const SizedBox(width: 8),
      Text(
        side.label,
        style: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w700,
        ),
      ),
    ];
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      padding: const EdgeInsets.symmetric(horizontal: 20),
      decoration: BoxDecoration(
        color: side.color,
        borderRadius: BorderRadius.circular(16),
      ),
      alignment: alignStart ? Alignment.centerLeft : Alignment.centerRight,
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: alignStart ? content : content.reversed.toList(),
      ),
    );
  }
}
