import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart' show OverflowBoxFit;
import 'package:flutter/services.dart';

/// Small, dependency-free charts for the portal. One hue (the school's brand colour) for
/// magnitude, thin rounded marks anchored to the baseline, recessive axes, selective direct
/// labels, tap-to-read values, and a spoken summary for screen readers. Text always uses
/// text colours, never the series colour.

/// The chart mark colour: the school's brand hue, moved into a lightness band that stays
/// readable on this mode's surface (OKLCH L 0.43–0.77 light, 0.48–0.67 dark) with enough
/// chroma not to read as grey. Material's dark-mode primary is too pale for a mark.
Color chartColor(BuildContext context) {
  final dark = Theme.of(context).brightness == Brightness.dark;
  return fitToBand(Theme.of(context).colorScheme.primary, dark: dark);
}

Color fitToBand(Color c, {required bool dark}) {
  final (l, ch, h) = _toOklch(c);
  final lo = dark ? 0.55 : 0.45, hi = dark ? 0.66 : 0.62;
  final targetL = l.clamp(lo, hi).toDouble();
  var targetC = math.max(ch, 0.13);
  // Reduce chroma until the colour fits in sRGB.
  for (var i = 0; i < 40; i++) {
    final rgb = _fromOklch(targetL, targetC, h);
    if (rgb.every((v) => v >= -0.0005 && v <= 1.0005)) {
      return Color.from(
        alpha: 1,
        red: rgb[0].clamp(0, 1),
        green: rgb[1].clamp(0, 1),
        blue: rgb[2].clamp(0, 1),
      );
    }
    targetC -= 0.005;
  }
  return c;
}

double _lin(double v) =>
    v <= 0.04045 ? v / 12.92 : math.pow((v + 0.055) / 1.055, 2.4).toDouble();
double _gam(double v) => v <= 0.0031308
    ? 12.92 * v
    : 1.055 * math.pow(v.clamp(0, double.infinity), 1 / 2.4) - 0.055;

(double, double, double) _toOklch(Color c) {
  final r = _lin(c.r), g = _lin(c.g), b = _lin(c.b);
  final l = math.pow(
    0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b,
    1 / 3,
  );
  final m = math.pow(
    0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b,
    1 / 3,
  );
  final s = math.pow(
    0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b,
    1 / 3,
  );
  final ll = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s;
  final aa = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s;
  final bb = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s;
  return (ll, math.sqrt(aa * aa + bb * bb), math.atan2(bb, aa));
}

List<double> _fromOklch(double l, double c, double h) {
  final a = c * math.cos(h), b = c * math.sin(h);
  final l_ = math.pow(l + 0.3963377774 * a + 0.2158037573 * b, 3).toDouble();
  final m_ = math.pow(l - 0.1055613458 * a - 0.0638541728 * b, 3).toDouble();
  final s_ = math.pow(l - 0.0894841775 * a - 1.2914855480 * b, 3).toDouble();
  return [
    _gam(4.0767416621 * l_ - 3.3077115913 * m_ + 0.2309699292 * s_),
    _gam(-1.2684380046 * l_ + 2.6097574011 * m_ - 0.3413193965 * s_),
    _gam(-0.0041960771 * l_ - 0.7034186147 * m_ + 1.7076147010 * s_),
  ];
}

/// One column per period (e.g. attendance % per BS month). Null values are gaps, not zero.
class ColumnChart extends StatefulWidget {
  const ColumnChart({
    super.key,
    required this.points,
    required this.max,
    required this.semanticsLabel,
    this.target,
    this.targetLabel,
    this.height = 150,
  });

  /// (axis label, value or null, value as text for labels/tooltips).
  final List<(String, double?, String)> points;
  final double max;

  /// Optional reference line (e.g. 75% attendance requirement).
  final double? target;
  final String? targetLabel;
  final double height;
  final String semanticsLabel;

  @override
  State<ColumnChart> createState() => _ColumnChartState();
}

class _ColumnChartState extends State<ColumnChart> {
  int? _selected;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    final mark = chartColor(context);
    final pts = widget.points;
    if (pts.isEmpty) return const SizedBox.shrink();
    final lastWithValue = pts.lastIndexWhere((p) => p.$2 != null);
    final shown = _selected ?? lastWithValue;
    return Semantics(
      label: widget.semanticsLabel,
      child: ExcludeSemantics(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(
              height: widget.height,
              child: LayoutBuilder(
                builder: (context, c) {
                  const labelBand =
                      20.0; // room for the value label above a column
                  final plotH = c.maxHeight - labelBand;
                  // A right gutter holds the reference-line label, clear of every column.
                  final gutter = widget.targetLabel != null ? 34.0 : 0.0;
                  final slot = (c.maxWidth - gutter) / pts.length;
                  final barW = (slot * 0.56).clamp(10.0, 36.0);
                  final valueW = c.maxWidth < 96 ? c.maxWidth : 96.0;
                  double y(double v) =>
                      labelBand + plotH * (1 - (v / widget.max).clamp(0, 1));
                  return Stack(
                    clipBehavior: Clip.none,
                    children: [
                      // Baseline.
                      Positioned(
                        left: 0,
                        right: 0,
                        top: c.maxHeight - 1,
                        child: Container(
                          height: 1,
                          color: scheme.outlineVariant,
                        ),
                      ),
                      if (widget.target != null)
                        Positioned(
                          left: 0,
                          right: gutter,
                          top: y(widget.target!) - 0.5,
                          child: _Dashed(color: scheme.onSurfaceVariant),
                        ),
                      if (widget.target != null && widget.targetLabel != null)
                        Positioned(
                          right: 0,
                          width: gutter - 4,
                          top: y(widget.target!) - 8,
                          child: Text(
                            widget.targetLabel!,
                            textAlign: TextAlign.right,
                            maxLines: 1,
                            softWrap: false,
                            overflow: TextOverflow.visible,
                            style: t.labelSmall?.copyWith(
                              color: scheme.onSurfaceVariant,
                            ),
                          ),
                        ),
                      for (var i = 0; i < pts.length; i++)
                        if (pts[i].$2 != null) ...[
                          Positioned(
                            left: slot * i + (slot - barW) / 2,
                            width: barW,
                            top: y(pts[i].$2!),
                            bottom: 0,
                            child: DecoratedBox(
                              decoration: BoxDecoration(
                                // Others recede toward the card, but stay readable (no transparency).
                                color: shown == i
                                    ? mark
                                    : Color.lerp(mark, scheme.surface, 0.35),
                                borderRadius: const BorderRadius.vertical(
                                  top: Radius.circular(4),
                                ),
                              ),
                            ),
                          ),
                          if (shown == i)
                            // Wider than one slot ("Rs. 12,500" over a 14-day chart), centred
                            // on the column and kept inside the chart; never wraps.
                            Positioned(
                              left: (slot * i + slot / 2 - valueW / 2).clamp(
                                0.0,
                                c.maxWidth - valueW,
                              ),
                              width: valueW,
                              top: y(pts[i].$2!) - 18,
                              child: FittedBox(
                                fit: BoxFit.scaleDown,
                                child: Text(
                                  pts[i].$3,
                                  key: Key('chart-value-$i'),
                                  textAlign: TextAlign.center,
                                  maxLines: 1,
                                  softWrap: false,
                                  style: t.labelSmall?.copyWith(
                                    fontWeight: FontWeight.w700,
                                    color: scheme.onSurface,
                                  ),
                                ),
                              ),
                            ),
                        ],
                      // Hit targets: the whole slot, taller than the mark.
                      for (var i = 0; i < pts.length; i++)
                        Positioned(
                          left: slot * i,
                          width: slot,
                          top: 0,
                          bottom: 0,
                          child: GestureDetector(
                            key: Key('chart-col-$i'),
                            behavior: HitTestBehavior.opaque,
                            onTap: pts[i].$2 == null
                                ? null
                                : () {
                                    HapticFeedback.selectionClick();
                                    setState(() => _selected = i);
                                  },
                          ),
                        ),
                    ],
                  );
                },
              ),
            ),
            const SizedBox(height: 6),
            // Every column keeps its slot, but only every n-th label is written (plus the
            // selected one) when the columns are too narrow for all of them.
            LayoutBuilder(
              builder: (context, box) {
                final room =
                    box.maxWidth - (widget.targetLabel != null ? 34 : 0);
                final every =
                    (pts.length / (room / 40).floor().clamp(1, pts.length))
                        .ceil()
                        .clamp(1, pts.length);
                return Row(
                  children: [
                    for (var i = 0; i < pts.length; i++)
                      Expanded(
                        child: OverflowBox(
                          fit: OverflowBoxFit.deferToChild,
                          maxWidth: every > 1
                              ? room / pts.length * every
                              : null,
                          child: Text(
                            (i % every == 0 && (shown - i).abs() >= every) ||
                                    shown == i
                                ? pts[i].$1
                                : '',
                            textAlign: TextAlign.center,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: t.labelSmall?.copyWith(
                              color: shown == i
                                  ? scheme.onSurface
                                  : scheme.onSurfaceVariant,
                              fontWeight: shown == i ? FontWeight.w700 : null,
                            ),
                          ),
                        ),
                      ),
                    if (widget.targetLabel != null) const SizedBox(width: 34),
                  ],
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}

class _Dashed extends StatelessWidget {
  const _Dashed({required this.color});
  final Color color;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, c) => Row(
      children: [
        for (var i = 0; i < (c.maxWidth / 8).floor(); i++)
          Container(
            width: 4,
            height: 1,
            margin: const EdgeInsets.only(right: 4),
            color: color,
          ),
      ],
    ),
  );
}

/// One horizontal bar per row on a shared 0–[max] axis (e.g. % per subject), with the value
/// and a note (grade) printed beside it. [flagged] rows get an icon + their note, not colour alone.
class BarList extends StatelessWidget {
  const BarList({
    super.key,
    required this.rows,
    required this.max,
    required this.semanticsLabel,
  });

  /// (name, value or null, value text, flagged).
  final List<(String, double?, String, bool)> rows;
  final double max;
  final String semanticsLabel;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    return Semantics(
      label: semanticsLabel,
      child: ExcludeSemantics(
        child: Column(
          children: [
            for (final r in rows)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 6),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            r.$1,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: t.bodyMedium,
                          ),
                        ),
                        if (r.$4) ...[
                          Icon(
                            Icons.error_outline,
                            size: 16,
                            color: scheme.error,
                          ),
                          const SizedBox(width: 4),
                        ],
                        Text(
                          r.$3,
                          style: t.labelLarge?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    _Track(
                      fraction: r.$2 == null ? 0 : (r.$2! / max).clamp(0, 1),
                      color: chartColor(context),
                      track: scheme.onSurface.withValues(alpha: 0.08),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _Track extends StatelessWidget {
  const _Track({
    required this.fraction,
    required this.color,
    required this.track,
    this.height = 8,
  });
  final double fraction;
  final Color color, track;
  final double height;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, c) => ClipRRect(
      borderRadius: BorderRadius.circular(height / 2),
      child: Container(
        width: c.maxWidth,
        height: height,
        color: track,
        alignment: Alignment.centerLeft,
        child: Container(
          width: c.maxWidth * fraction.clamp(0, 1),
          height: height,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(height / 2),
          ),
        ),
      ),
    ),
  );
}

/// A single ratio against its whole (e.g. fees paid of this year's bills).
class Meter extends StatelessWidget {
  const Meter({
    super.key,
    required this.fraction,
    required this.label,
    required this.valueText,
    this.caption,
  });
  final double fraction;
  final String label, valueText;
  final String? caption;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    final pct = (fraction.clamp(0, 1) * 100).round();
    return Semantics(
      label: '$label: $valueText, $pct%',
      child: ExcludeSemantics(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(label, style: t.bodyMedium)),
                Text(
                  '$pct%',
                  key: const Key('meter-percent'),
                  style: t.titleSmall?.copyWith(fontWeight: FontWeight.w800),
                ),
              ],
            ),
            const SizedBox(height: 6),
            _Track(
              fraction: fraction.clamp(0, 1),
              color: chartColor(context),
              track: scheme.onSurface.withValues(alpha: 0.08),
              height: 10,
            ),
            const SizedBox(height: 6),
            Text(valueText, style: t.bodySmall),
            if (caption != null)
              Text(
                caption!,
                style: t.bodySmall?.copyWith(color: scheme.onSurfaceVariant),
              ),
          ],
        ),
      ),
    );
  }
}
