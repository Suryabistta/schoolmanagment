import 'dart:math' as math;

import 'dart:ui' show ImageFilter;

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
    required this.body,
    this.bottomNavigationBar,
  });

  final Widget? title;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? appBarBottom;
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
    this.margin = const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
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

/// Frosted-glass bottom navigation; solid when visual effects are reduced.
class AppBottomNav extends StatelessWidget {
  const AppBottomNav({
    super.key,
    required this.selectedIndex,
    required this.onSelected,
    required this.destinations,
  });

  final int selectedIndex;
  final ValueChanged<int> onSelected;
  final List<NavigationDestination> destinations;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final reduced = AppEffects.reducedOf(context);
    final dark = Theme.of(context).brightness == Brightness.dark;

    final bar = DecoratedBox(
      decoration: BoxDecoration(
        color: reduced
            ? scheme.surface
            : scheme.surface.withValues(alpha: dark ? 0.72 : 0.75),
        border: Border(
          top: BorderSide(
            color: reduced
                ? scheme.outlineVariant
                : (dark ? Colors.white : Colors.black).withValues(alpha: 0.08),
          ),
        ),
      ),
      child: NavigationBar(
        backgroundColor: Colors.transparent,
        selectedIndex: selectedIndex,
        onDestinationSelected: (i) {
          if (i != selectedIndex) HapticFeedback.selectionClick();
          onSelected(i);
        },
        destinations: destinations,
      ),
    );

    if (reduced) return bar;
    return ClipRect(
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 20, sigmaY: 20),
        child: bar,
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
  const AppGroup({super.key, required this.children, this.title});
  final List<Widget> children;
  final String? title;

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
              if (i > 0) const Divider(indent: 72),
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
    padding: EdgeInsets.fromLTRB(20, 20, onAction != null ? 8 : 20, 6),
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
