import 'dart:ui' show ImageFilter;

import 'package:flutter/material.dart';

import '../theme/glass_theme.dart';

/// Frosted surface: translucent white, 1px light border, rounded. Blurs what is behind it only when
/// [blur] is true and effects are not reduced (blur is costly on low-end Android, so use it sparingly).
class GlassSurface extends StatelessWidget {
  const GlassSurface({super.key, required this.child, this.blur = false, this.borderRadius, this.padding, this.border = true});

  final Widget child;
  final bool blur;
  final BorderRadius? borderRadius;
  final EdgeInsetsGeometry? padding;
  final bool border;

  @override
  Widget build(BuildContext context) {
    final g = GlassTheme.of(context);
    final radius = borderRadius ?? BorderRadius.circular(g.radius);
    Widget content = DecoratedBox(
      decoration: BoxDecoration(
        color: g.surface,
        borderRadius: radius,
        border: border ? Border.all(color: g.border) : null,
      ),
      child: padding == null ? child : Padding(padding: padding!, child: child),
    );
    if (blur && !g.reduced) {
      content = BackdropFilter(filter: ImageFilter.blur(sigmaX: g.blur, sigmaY: g.blur), child: content);
    }
    return ClipRRect(borderRadius: radius, child: content);
  }
}

/// Card on glass. List items keep [blur] off; a single header card per screen may turn it on.
class GlassCard extends StatelessWidget {
  const GlassCard({super.key, required this.child, this.onTap, this.padding = const EdgeInsets.all(16), this.margin = const EdgeInsets.symmetric(horizontal: 12, vertical: 6), this.blur = false});

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry margin;
  final bool blur;

  @override
  Widget build(BuildContext context) {
    final radius = BorderRadius.circular(GlassTheme.of(context).radius);
    return Padding(
      padding: margin,
      child: GlassSurface(
        blur: blur,
        borderRadius: radius,
        child: Material(
          type: MaterialType.transparency,
          child: InkWell(onTap: onTap, borderRadius: radius, child: Padding(padding: padding, child: child)),
        ),
      ),
    );
  }
}

/// Full-screen gradient backdrop behind every screen.
class GradientBackground extends StatelessWidget {
  const GradientBackground({super.key, required this.child});
  final Widget child;

  @override
  Widget build(BuildContext context) =>
      DecoratedBox(decoration: BoxDecoration(gradient: GlassTheme.of(context).backgroundGradient), child: child);
}

/// Frosted app bar (blur layer 1 of a screen).
class GlassAppBar extends StatelessWidget implements PreferredSizeWidget {
  const GlassAppBar({super.key, required this.title, this.leading, this.actions, this.bottom});

  final Widget title;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? bottom;

  @override
  Size get preferredSize => Size.fromHeight(kToolbarHeight + (bottom?.preferredSize.height ?? 0));

  @override
  Widget build(BuildContext context) => AppBar(
        leading: leading,
        title: title,
        actions: actions,
        bottom: bottom,
        backgroundColor: Colors.transparent,
        flexibleSpace: GlassSurface(blur: true, borderRadius: BorderRadius.zero, border: false, child: const SizedBox.expand()),
        shape: Border(bottom: BorderSide(color: GlassTheme.of(context).border)),
      );
}

/// Frosted bottom navigation (blur layer 2), floating with rounded corners.
class GlassBottomNav extends StatelessWidget {
  const GlassBottomNav({super.key, required this.selectedIndex, required this.onSelected, required this.destinations});

  final int selectedIndex;
  final ValueChanged<int> onSelected;
  final List<NavigationDestination> destinations;

  @override
  Widget build(BuildContext context) => SafeArea(
        minimum: const EdgeInsets.fromLTRB(12, 0, 12, 12),
        child: GlassSurface(
          blur: true,
          child: NavigationBar(
            height: 68,
            selectedIndex: selectedIndex,
            onDestinationSelected: onSelected,
            destinations: destinations,
          ),
        ),
      );
}

/// Pill button. [primary] is the solid crimson call to action; otherwise a frosted outline.
class GlassButton extends StatelessWidget {
  const GlassButton({super.key, required this.label, required this.onPressed, this.icon, this.primary = false, this.loading = false});

  final String label;
  final VoidCallback? onPressed;
  final IconData? icon;
  final bool primary;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    final child = loading
        ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
        : Row(mainAxisSize: MainAxisSize.min, children: [
            if (icon != null) ...[Icon(icon, size: 20), const SizedBox(width: 8)],
            Flexible(child: Text(label, textAlign: TextAlign.center)),
          ]);
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(14));
    if (primary) {
      return FilledButton(onPressed: loading ? null : onPressed, style: FilledButton.styleFrom(shape: shape), child: child);
    }
    final g = GlassTheme.of(context);
    return OutlinedButton(
      onPressed: loading ? null : onPressed,
      style: OutlinedButton.styleFrom(backgroundColor: g.surface, foregroundColor: Colors.white, side: BorderSide(color: g.border), shape: shape),
      child: child,
    );
  }
}

/// Scaffold with the gradient backdrop, a glass app bar and an optional glass bottom nav.
class GlassScaffold extends StatelessWidget {
  const GlassScaffold({super.key, this.title, this.leading, this.actions, this.appBarBottom, required this.body, this.bottomNavigationBar});

  final Widget? title;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? appBarBottom;
  final Widget body;
  final Widget? bottomNavigationBar;

  @override
  Widget build(BuildContext context) => GradientBackground(
        child: Scaffold(
          backgroundColor: Colors.transparent,
          extendBody: bottomNavigationBar != null,
          appBar: title == null ? null : GlassAppBar(title: title!, leading: leading, actions: actions, bottom: appBarBottom),
          body: body,
          bottomNavigationBar: bottomNavigationBar,
        ),
      );
}

/// Scrollable page whose content sits on one frosted card (the screen's optional third blur layer).
class GlassPage extends StatelessWidget {
  const GlassPage({super.key, required this.children, this.blur = true});
  final List<Widget> children;
  final bool blur;

  @override
  Widget build(BuildContext context) => ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(vertical: 8),
        children: [
          GlassCard(blur: blur, child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children)),
          const SizedBox(height: 16),
        ],
      );
}

/// Menu-style page: rows (ListTiles, switches) grouped on one non-blurred glass card.
class GlassList extends StatelessWidget {
  const GlassList({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(vertical: 8),
        children: [
          GlassCard(padding: const EdgeInsets.symmetric(vertical: 8), child: Column(children: children)),
          const SizedBox(height: 16),
        ],
      );
}
