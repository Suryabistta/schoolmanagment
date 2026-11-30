import 'dart:math' as math;

import 'dart:ui' show ImageFilter;

import 'package:flutter/foundation.dart' show listEquals;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/app_theme.dart';

/// Standard page: neutral background, flat app bar, optional bottom navigation.
class AppScaffold extends StatelessWidget {
  const AppScaffold({
    super.key,
    this.title,
    this.leading,
    this.actions,
    this.appBarBottom,
    this.appBarShape,
    required this.body,
    this.bottomNavigationBar,
  });

  final Widget? title;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? appBarBottom;

  /// E.g. a hairline under the bar once content scrolls beneath it.
  final ShapeBorder? appBarShape;
  final Widget body;
  final Widget? bottomNavigationBar;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: title == null
        ? null
        : AppBar(
            leading: leading,
            title: title,
            actions: actions == null
                ? null
                : [...actions!, const SizedBox(width: 4)],
            bottom: appBarBottom,
            shape: appBarShape,
          ),
    body: body,
    // Content scrolls under the glass nav; Scaffold pads the body's MediaQuery.
    extendBody: bottomNavigationBar is AppBottomNav,
    bottomNavigationBar: bottomNavigationBar,
  );
}

/// White card with a hairline border. Tappable when [onTap] is set.
class AppCard extends StatelessWidget {
  const AppCard({
    super.key,
    required this.child,
    this.onTap,
    this.padding = const EdgeInsets.all(16),
    this.margin = const EdgeInsets.symmetric(horizontal: 16, vertical: 5),
    this.color,
  });

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry margin;
  final Color? color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: margin,
    child: Card(
      color: color,
      child: InkWell(
        onTap: onTap,
        child: Padding(padding: padding, child: child),
      ),
    ),
  );
}

/// One tab of [AppBottomNav].
class AppNavItem {
  const AppNavItem({
    required this.icon,
    required this.selectedIcon,
    required this.label,
    this.badge = 0,
  });
  final IconData icon;
  final IconData selectedIcon;
  final String label;

  /// Count on the icon (e.g. things waiting in the inbox); 0 hides it.
  final int badge;
}

/// iOS-style floating tab bar ("Liquid Glass"): a frosted pill above the home indicator
/// with a tinted lens that glides to the selected tab. Content scrolls underneath it.
/// Solid and still when visual effects are reduced (low-end phones, reduce motion).
class AppBottomNav extends StatelessWidget {
  const AppBottomNav({
    super.key,
    required this.selectedIndex,
    required this.onSelected,
    required this.items,
  });

  final int selectedIndex;
  final ValueChanged<int> onSelected;
  final List<AppNavItem> items;

  static const double barHeight = 64;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final reduced =
        AppEffects.reducedOf(context) ||
        MediaQuery.disableAnimationsOf(context);
    final dark = Theme.of(context).brightness == Brightness.dark;
    final radius = BorderRadius.circular(barHeight / 2);

    final bar = LayoutBuilder(
      builder: (context, box) {
        final slot = box.maxWidth / items.length;
        return Stack(
          children: [
            AnimatedPositioned(
              duration: reduced
                  ? Duration.zero
                  : const Duration(milliseconds: 340),
              curve: Curves.easeOutBack,
              left: slot * selectedIndex + 5,
              width: slot - 10,
              top: 6,
              bottom: 6,
              child: DecoratedBox(
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(barHeight / 2 - 6),
                  color: scheme.primary.withValues(alpha: dark ? 0.26 : 0.11),
                ),
              ),
            ),
            Row(
              children: [
                for (var i = 0; i < items.length; i++)
                  Expanded(
                    child: AppTabButton(
                      key: Key('tab-$i'),
                      item: items[i],
                      selected: i == selectedIndex,
                      onTap: () {
                        if (i != selectedIndex) HapticFeedback.selectionClick();
                        onSelected(i);
                      },
                    ),
                  ),
              ],
            ),
          ],
        );
      },
    );

    final surface = DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: radius,
        color: reduced
            ? scheme.surface
            : scheme.surface.withValues(alpha: dark ? 0.62 : 0.72),
        border: Border.all(
          color: reduced
              ? scheme.outlineVariant
              : (dark ? Colors.white : Colors.white).withValues(
                  alpha: dark ? 0.10 : 0.65,
                ),
          width: 0.8,
        ),
      ),
      child: SizedBox(height: barHeight, child: bar),
    );

    return SafeArea(
      top: false,
      minimum: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 2),
        child: DecoratedBox(
          decoration: BoxDecoration(
            borderRadius: radius,
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: dark ? 0.45 : 0.10),
                blurRadius: 30,
                offset: const Offset(0, 10),
              ),
            ],
          ),
          child: ClipRRect(
            borderRadius: radius,
            child: reduced
                ? surface
                : BackdropFilter(
                    filter: ImageFilter.blur(sigmaX: 24, sigmaY: 24),
                    child: surface,
                  ),
          ),
        ),
      ),
    );
  }
}

/// One tab in [AppBottomNav]: icon over a short label, tinted when selected.
class AppTabButton extends StatelessWidget {
  const AppTabButton({
    super.key,
    required this.item,
    required this.selected,
    required this.onTap,
  });
  final AppNavItem item;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final color = selected ? scheme.primary : scheme.onSurfaceVariant;
    Widget icon = Icon(
      selected ? item.selectedIcon : item.icon,
      color: color,
      size: 24,
    );
    if (item.badge > 0) {
      icon = Badge(
        label: Text(item.badge > 99 ? '99+' : '${item.badge}'),
        child: icon,
      );
    }
    // Tab labels stay short, like iOS: large system fonts grow them a little, not without limit.
    final scaler = MediaQuery.textScalerOf(context).clamp(maxScaleFactor: 1.25);
    return Semantics(
      button: true,
      selected: selected,
      label: item.badge > 0 ? '${item.label}, ${item.badge}' : item.label,
      excludeSemantics: true,
      child: InkResponse(
        onTap: onTap,
        radius: 36,
        highlightShape: BoxShape.circle,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            icon,
            const SizedBox(height: 3),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4),
              child: FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  item.label,
                  maxLines: 1,
                  textScaler: scaler,
                  style: Theme.of(context).textTheme.labelSmall?.copyWith(
                    fontSize: 11,
                    color: color,
                    fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
                    letterSpacing: 0,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// The school's colour as a panel: a deep brand gradient with a faint ring. White text on
/// it always reads (see [AppTheme.deepBrandFor]), in light and dark mode alike.
class BrandPanel extends StatelessWidget {
  const BrandPanel({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(20),
  });
  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    final brand = AppBrand.of(context).deep;
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(20),
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [brand, Color.lerp(brand, Colors.black, 0.3)!],
        ),
      ),
      child: Stack(
        children: [
          const Positioned(right: -56, top: -64, child: BrandRing(size: 180)),
          Padding(padding: padding, child: child),
        ],
      ),
    );
  }
}

/// A faint white ring: depth on brand panels without a picture to load.
class BrandRing extends StatelessWidget {
  const BrandRing({super.key, required this.size});
  final double size;

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.07),
          width: size * 0.12,
        ),
      ),
    ),
  );
}

/// Full-width button. [primary] is the filled brand-colour call to action.
class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.icon,
    this.primary = false,
    this.loading = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final IconData? icon;
  final bool primary;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final child = loading
        ? SizedBox(
            height: 20,
            width: 20,
            child: CircularProgressIndicator(
              strokeWidth: 2,
              color: primary ? scheme.onPrimary : scheme.primary,
            ),
          )
        : Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[
                Icon(icon, size: 20),
                const SizedBox(width: 8),
              ],
              Flexible(child: Text(label, textAlign: TextAlign.center)),
            ],
          );
    final tap = onPressed;
    final press = loading || tap == null
        ? null
        : () {
            if (primary) HapticFeedback.lightImpact();
            tap();
          };
    return SizedBox(
      width: double.infinity,
      child: primary
          ? FilledButton(onPressed: press, child: child)
          : OutlinedButton(onPressed: press, child: child),
    );
  }
}

/// Scrollable page whose content sits on one card (detail pages, forms).
class AppPage extends StatelessWidget {
  const AppPage({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => ListView(
    physics: const AlwaysScrollableScrollPhysics(),
    padding: const EdgeInsets.only(top: 8, bottom: 24),
    children: [
      AppCard(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: children,
        ),
      ),
    ],
  );
}

/// Grouped rows (ListTiles, switches) on one card, like a settings list.
class AppGroup extends StatelessWidget {
  const AppGroup({
    super.key,
    required this.children,
    this.title,
    this.indent = 72,
  });
  final List<Widget> children;
  final String? title;

  /// Where row dividers start (72 for ListTiles with an icon, 62 for [MenuRow]s).
  final double indent;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      if (title != null) SectionHeader(title!),
      AppCard(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Column(
          children: [
            for (var i = 0; i < children.length; i++) ...[
              if (i > 0) Divider(indent: indent),
              children[i],
            ],
          ],
        ),
      ),
    ],
  );
}

/// Section title with an optional trailing action.
class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.actionLabel, this.onAction});
  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Padding(
    padding: EdgeInsets.fromLTRB(20, 18, onAction != null ? 8 : 20, 8),
    // The action sits at the end of the row (at most half of it, for large fonts).
    child: LayoutBuilder(
      builder: (context, box) => Row(
        children: [
          Expanded(
            child: Semantics(
              header: true,
              child: Text(
                title,
                style: Theme.of(
                  context,
                ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
              ),
            ),
          ),
          if (onAction != null)
            ConstrainedBox(
              constraints: BoxConstraints(maxWidth: box.maxWidth / 2),
              child: TextButton(
                onPressed: onAction,
                child: Text(
                  actionLabel ?? '',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
        ],
      ),
    ),
  );
}

/// Icon on a soft tinted square.
class IconBadge extends StatelessWidget {
  const IconBadge(this.icon, {super.key, this.color, this.size = 40});
  final IconData icon;
  final Color? color;
  final double size;

  @override
  Widget build(BuildContext context) {
    final c = color ?? Theme.of(context).colorScheme.primary;
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: c.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(size * 0.3),
      ),
      child: Icon(icon, color: c, size: size * 0.5),
    );
  }
}

/// A status colour (green/amber/blue/red) adjusted to be readable as small text on [on]
/// (default: the card surface): lightened in dark mode, deepened in light mode, until it
/// reaches WCAG 4.5:1. The raw status colours were picked for white and fail on dark cards.
Color readableStatus(BuildContext context, Color c, {Color? on}) {
  final scheme = Theme.of(context).colorScheme;
  final bg = on ?? scheme.surface;
  final dark = Theme.of(context).brightness == Brightness.dark;
  double ratio(Color a) {
    final la = a.computeLuminance(), lb = bg.computeLuminance();
    return (math.max(la, lb) + 0.05) / (math.min(la, lb) + 0.05);
  }

  var out = c;
  for (var i = 1; i <= 20 && ratio(out) < 4.5; i++) {
    out = Color.lerp(c, dark ? Colors.white : Colors.black, i * 0.05)!;
  }
  return out;
}

/// Small coloured label, e.g. a status or subject.
class StatusPill extends StatelessWidget {
  const StatusPill(this.label, {super.key, this.color, this.icon});
  final String label;
  final Color? color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final base = color ?? Theme.of(context).colorScheme.primary;
    final bg = Color.alphaBlend(
      base.withValues(alpha: 0.12),
      Theme.of(context).colorScheme.surface,
    );
    final c = readableStatus(context, base, on: bg);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 14, color: c),
            const SizedBox(width: 4),
          ],
          Flexible(
            child: Text(
              label,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 12,
                color: c,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Number + label tile for dashboards: icon on the left, value over label.
/// Shows a chevron when it opens the detail behind the number.
class StatTile extends StatelessWidget {
  const StatTile({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    this.color,
    this.onTap,
  });
  final String label;
  final String value;
  final IconData icon;

  /// A status colour when the number means something (collected, overdue); else the brand.
  final Color? color;

  /// Opens the detail behind the number (e.g. the defaulters list).
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 8, 12),
          child: Row(
            children: [
              IconBadge(icon, color: color, size: 36),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    // Long NPR amounts / large fonts shrink instead of overflowing.
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text(
                        value,
                        style: t.titleLarge?.copyWith(fontSize: 18),
                        maxLines: 1,
                      ),
                    ),
                    Text(
                      label,
                      style: t.bodySmall,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              if (onTap != null)
                Icon(
                  Icons.chevron_right,
                  size: 18,
                  color: Theme.of(context).colorScheme.outline,
                ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Stat tiles [columns] per row (one for long amounts, so they stay full size);
/// each row is as tall as its tallest tile, at any font size.
class StatGrid extends StatelessWidget {
  const StatGrid({super.key, required this.tiles, this.columns = 2});
  final List<Widget> tiles;
  final int columns;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
    child: Column(
      children: [
        for (var i = 0; i < tiles.length; i += columns)
          Padding(
            padding: EdgeInsets.only(top: i == 0 ? 0 : 10),
            child: IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  for (var j = i; j < i + columns; j++) ...[
                    if (j > i) const SizedBox(width: 10),
                    Expanded(
                      child: j < tiles.length
                          ? tiles[j]
                          : const SizedBox.shrink(),
                    ),
                  ],
                ],
              ),
            ),
          ),
      ],
    ),
  );
}

/// Label on the left, value on the right.
class InfoRow extends StatelessWidget {
  const InfoRow(this.label, this.value, {super.key});
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: t.bodyMedium?.copyWith(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: t.bodyMedium?.copyWith(fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }
}

/// Friendly empty or "not available yet" state.
class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.compact = false,
    this.actionLabel,
    this.onAction,
  });
  final IconData icon;
  final String title;
  final String? message;
  final bool compact;

  /// Optional next step (e.g. "Request leave"), shown as a button.
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final art = StateArt(icon, compact: compact);
    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: 32,
        vertical: compact ? 20 : 40,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ExcludeSemantics(child: art),
          SizedBox(height: compact ? 12 : 18),
          Text(
            title,
            textAlign: TextAlign.center,
            style: compact ? t.titleSmall : t.titleMedium,
          ),
          if (message != null) ...[
            const SizedBox(height: 6),
            Text(
              message!,
              textAlign: TextAlign.center,
              style: t.bodySmall?.copyWith(color: scheme.onSurfaceVariant),
            ),
          ],
          if (actionLabel != null && onAction != null) ...[
            const SizedBox(height: 16),
            FilledButton.tonal(onPressed: onAction, child: Text(actionLabel!)),
          ],
        ],
      ),
    );
  }
}

/// The picture of an empty or error state: [icon] on a soft halo (full page) or a small
/// tinted circle ([compact], inline). Brand colour by default; neutral for errors.
class StateArt extends StatelessWidget {
  const StateArt(this.icon, {super.key, this.color, this.compact = false});
  final IconData icon;
  final Color? color;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final c = color ?? scheme.primary;
    if (compact) {
      return Container(
        width: 52,
        height: 52,
        decoration: BoxDecoration(
          color: c.withValues(alpha: 0.10),
          shape: BoxShape.circle,
        ),
        child: Icon(icon, color: c, size: 26),
      );
    }
    return SizedBox(
      width: 128,
      height: 128,
      child: Stack(
        alignment: Alignment.center,
        children: [
          Container(
            decoration: BoxDecoration(
              color: c.withValues(alpha: 0.06),
              shape: BoxShape.circle,
            ),
          ),
          Container(
            width: 92,
            height: 92,
            decoration: BoxDecoration(
              color: c.withValues(alpha: 0.10),
              shape: BoxShape.circle,
            ),
          ),
          Container(
            width: 60,
            height: 60,
            decoration: BoxDecoration(
              color: scheme.surface,
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: c.withValues(alpha: 0.18),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Icon(icon, color: c, size: 30),
          ),
        ],
      ),
    );
  }
}

/// Colours for statuses, independent of the school brand.
abstract final class StatusColors {
  static const success = AppTheme.success;
  static const warning = AppTheme.warning;
  static const info = AppTheme.info;
  static const danger = AppTheme.crimson;
}

/// Bottom padding for scrolling lists: keeps the last item clear of the
/// glass bottom nav (and the home indicator) while content scrolls beneath it.
EdgeInsets listPadding(BuildContext context, {double top = 0}) =>
    EdgeInsets.only(
      top: top,
      bottom: 24 + MediaQuery.paddingOf(context).bottom,
    );

/// iOS-style large title at the top of a tab root, with an optional line under it.
/// The compact title in the navigation bar fades in once this scrolls away.
class LargeTitle extends StatelessWidget {
  const LargeTitle(this.title, {super.key, this.subtitle, this.trailing});
  final String title;
  final String? subtitle;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Semantics(
                  header: true,
                  child: Text(title, style: t.headlineMedium),
                ),
                if (subtitle != null) ...[
                  const SizedBox(height: 2),
                  Text(
                    subtitle!,
                    style: t.bodyMedium?.copyWith(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ],
            ),
          ),
          if (trailing != null) ...[const SizedBox(width: 12), trailing!],
        ],
      ),
    );
  }
}

/// The brand hue at a lightness that reads as colour (not grey) on cards in both modes:
/// icon tiles and chart marks use it, so a navy school still gets a lively blue.
Color brandVivid(BuildContext context) {
  final dark = Theme.of(context).brightness == Brightness.dark;
  final c = Theme.of(context).colorScheme.primary;
  final hsl = HSLColor.fromColor(c);
  final l = hsl.lightness.clamp(dark ? 0.62 : 0.40, dark ? 0.72 : 0.50);
  return hsl
      .withLightness(l.toDouble())
      .withSaturation(math.max(hsl.saturation, 0.55))
      .toColor();
}

/// A dashboard figure: label, big value, a line of context, and an optional sparkline or
/// progress bar. [color] tints the context line when the number carries a status.
class KpiCard extends StatelessWidget {
  const KpiCard({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    this.caption,
    this.captionColor,
    this.trend,
    this.progress,
    this.onTap,
  });
  final String label;
  final String value;
  final IconData icon;
  final String? caption;
  final Color? captionColor;

  /// Recent values for a sparkline (oldest first).
  final List<double>? trend;

  /// 0–1 for a progress bar (e.g. share of fees collected).
  final double? progress;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final accent = brandVivid(context);
    return Card(
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 12, 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: t.labelMedium?.copyWith(
                        color: scheme.onSurfaceVariant,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  const SizedBox(width: 6),
                  ExcludeSemantics(child: Icon(icon, size: 18, color: accent)),
                ],
              ),
              const SizedBox(height: 6),
              FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(
                  value,
                  maxLines: 1,
                  style: t.headlineSmall?.copyWith(
                    fontSize: 24,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ),
              if (caption != null)
                Text(
                  caption!,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: t.bodySmall?.copyWith(
                    color: captionColor == null
                        ? scheme.onSurfaceVariant
                        : readableStatus(context, captionColor!),
                    fontWeight: captionColor == null ? null : FontWeight.w600,
                  ),
                ),
              if (trend != null && trend!.length > 1) ...[
                const SizedBox(height: 8),
                ExcludeSemantics(
                  child: SizedBox(
                    height: 26,
                    width: double.infinity,
                    child: CustomPaint(
                      painter: _SparklinePainter(trend!, accent),
                    ),
                  ),
                ),
              ],
              if (progress != null) ...[
                const SizedBox(height: 10),
                ClipRRect(
                  borderRadius: BorderRadius.circular(4),
                  child: LinearProgressIndicator(
                    value: progress!.clamp(0, 1).toDouble(),
                    minHeight: 6,
                    color: StatusColors.success,
                    backgroundColor: scheme.surfaceContainerHighest,
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _SparklinePainter extends CustomPainter {
  _SparklinePainter(this.values, this.color);
  final List<double> values;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final lo = values.reduce(math.min), hi = values.reduce(math.max);
    final span = (hi - lo).abs() < 0.0001 ? 1.0 : hi - lo;
    final dx = size.width / (values.length - 1);
    Offset at(int i) => Offset(
      i * dx,
      size.height - 2 - (values[i] - lo) / span * (size.height - 4),
    );
    final line = Path()..moveTo(at(0).dx, at(0).dy);
    for (var i = 1; i < values.length; i++) {
      final p0 = at(i - 1), p1 = at(i);
      final mid = (p0.dx + p1.dx) / 2;
      line.cubicTo(mid, p0.dy, mid, p1.dy, p1.dx, p1.dy);
    }
    final fill = Path.from(line)
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();
    canvas.drawPath(
      fill,
      Paint()
        ..shader = LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [color.withValues(alpha: 0.22), color.withValues(alpha: 0)],
        ).createShader(Offset.zero & size),
    );
    canvas.drawPath(
      line,
      Paint()
        ..color = color
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2
        ..strokeCap = StrokeCap.round,
    );
    canvas.drawCircle(at(values.length - 1), 3, Paint()..color = color);
  }

  @override
  bool shouldRepaint(_SparklinePainter old) =>
      old.color != color || !listEquals(old.values, values);
}

/// A percentage as a ring (e.g. today's attendance) with the number in the middle.
class RingProgress extends StatelessWidget {
  const RingProgress({
    super.key,
    required this.value,
    required this.label,
    this.size = 76,
    this.color = Colors.white,
    this.trackColor,
  });

  /// 0–1, or null for "not marked yet" (empty ring, dash).
  final double? value;
  final String label;
  final double size;
  final Color color;
  final Color? trackColor;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: size,
    height: size,
    child: Stack(
      alignment: Alignment.center,
      children: [
        SizedBox.expand(
          child: CircularProgressIndicator(
            value: value?.clamp(0, 1).toDouble() ?? 0,
            strokeWidth: size * 0.1,
            strokeCap: StrokeCap.round,
            color: color,
            backgroundColor: trackColor ?? color.withValues(alpha: 0.18),
          ),
        ),
        Padding(
          padding: EdgeInsets.all(size * 0.16),
          child: FittedBox(
            child: Text(
              label,
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.w800,
                fontSize: 18,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ),
        ),
      ],
    ),
  );
}

/// iOS-style segmented control: a sliding thumb on a tinted track.
class AppSegmented<T> extends StatelessWidget {
  const AppSegmented({
    super.key,
    required this.segments,
    required this.selected,
    required this.onChanged,
  });
  final Map<T, String> segments;
  final T selected;
  final ValueChanged<T> onChanged;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final keys = segments.keys.toList();
    final index = math.max(0, keys.indexOf(selected));
    final reduced =
        AppEffects.reducedOf(context) ||
        MediaQuery.disableAnimationsOf(context);
    return Container(
      height: 40,
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: dark ? scheme.surfaceContainerHighest : const Color(0xFFE4E7EC),
        borderRadius: BorderRadius.circular(12),
      ),
      child: LayoutBuilder(
        builder: (context, box) {
          final w = box.maxWidth / keys.length;
          return Stack(
            children: [
              AnimatedPositioned(
                duration: reduced
                    ? Duration.zero
                    : const Duration(milliseconds: 260),
                curve: Curves.easeOutCubic,
                left: w * index,
                width: w,
                top: 0,
                bottom: 0,
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    color: dark ? scheme.surfaceContainer : Colors.white,
                    borderRadius: BorderRadius.circular(9),
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x1F000000),
                        blurRadius: 6,
                        offset: Offset(0, 2),
                      ),
                    ],
                  ),
                ),
              ),
              Row(
                children: [
                  for (final k in keys)
                    Expanded(
                      child: Semantics(
                        button: true,
                        selected: k == selected,
                        child: InkWell(
                          key: Key('segment-$k'),
                          borderRadius: BorderRadius.circular(9),
                          onTap: () {
                            if (k != selected) HapticFeedback.selectionClick();
                            onChanged(k);
                          },
                          child: Center(
                            child: Text(
                              segments[k]!,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: Theme.of(context).textTheme.labelLarge
                                  ?.copyWith(
                                    fontWeight: k == selected
                                        ? FontWeight.w700
                                        : FontWeight.w500,
                                  ),
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          );
        },
      ),
    );
  }
}

/// A person's initials on a soft brand circle (lists of students, staff, accounts).
class InitialsAvatar extends StatelessWidget {
  const InitialsAvatar(this.name, {super.key, this.size = 40});
  final String name;
  final double size;

  @override
  Widget build(BuildContext context) {
    final c = brandVivid(context);
    final parts = name.trim().split(RegExp(r'\s+')).where((p) => p.isNotEmpty);
    final initials = parts.isEmpty
        ? '?'
        : (parts.length == 1
                  ? parts.first.characters.first
                  : parts.first.characters.first + parts.last.characters.first)
              .toUpperCase();
    return ExcludeSemantics(
      child: Container(
        width: size,
        height: size,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: c.withValues(alpha: 0.13),
        ),
        child: Text(
          initials,
          style: TextStyle(
            color: c,
            fontWeight: FontWeight.w700,
            fontSize: size * 0.38,
          ),
        ),
      ),
    );
  }
}

/// A row in a grouped menu (iOS Settings style): coloured icon tile, title, optional
/// count and a chevron.
class MenuRow extends StatelessWidget {
  const MenuRow({
    super.key,
    required this.icon,
    required this.title,
    required this.onTap,
    this.subtitle,
    this.count = 0,
    this.countColor,
  });
  final IconData icon;
  final String title;
  final String? subtitle;
  final VoidCallback onTap;

  /// Shown as a pill on the right (e.g. waiting items); 0 hides it.
  final int count;
  final Color? countColor;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    final accent = brandVivid(context);
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: accent.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: accent, size: 19),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: t.bodyLarge?.copyWith(height: 1.25)),
                  if (subtitle != null)
                    Text(
                      subtitle!,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: t.bodySmall,
                    ),
                ],
              ),
            ),
            if (count > 0) ...[
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: countColor ?? StatusColors.danger,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  count > 99 ? '99+' : '$count',
                  style: t.labelMedium?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
            const SizedBox(width: 4),
            Icon(Icons.chevron_right, color: scheme.outline, size: 20),
          ],
        ),
      ),
    );
  }
}
