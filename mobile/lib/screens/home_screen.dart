import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';
import '../widgets/ui.dart';
import 'notifications_screen.dart';

/// School logo (or a monogram) at a fixed size.
class SchoolLogo extends StatelessWidget {
  const SchoolLogo({
    super.key,
    required this.school,
    this.size = 52,
    this.onBrand = false,
  });
  final School school;
  final double size;

  /// True when drawn on a brand-coloured surface.
  final bool onBrand;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      width: size,
      height: size,
      padding: EdgeInsets.all(size * 0.1),
      decoration: BoxDecoration(
        color: onBrand ? Colors.white : scheme.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(size * 0.28),
      ),
      child: school.logoUrl != null
          ? NetImage(
              school.logoUrl,
              fit: BoxFit.contain,
              cacheWidth: (size * 3).round(),
            )
          : Icon(Icons.school, color: scheme.primary, size: size * 0.5),
    );
  }
}

/// Logo, name and tagline. Used on About.
class SchoolHeader extends StatelessWidget {
  const SchoolHeader({super.key, required this.school});
  final School school;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          SchoolLogo(school: school),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  school.name,
                  style: t.titleMedium,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if (school.tagline != null && school.tagline!.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    school.tagline!,
                    style: t.bodySmall,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onSeeAll});

  /// Switches the shell to a module tab/screen, e.g. 'notices', or opens 'portal'.
  final ValueChanged<String> onSeeAll;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final school = app.school!;
    final l = AppLocalizations.of(context);

    return AppScaffold(
      title: Text(l.tabHome),
      actions: const [NotificationsButton()],
      body: LoadView<HomeData>(
        load: () => app.client!.home(),
        builder: (context, home) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context, top: 4),
          children: [
            _Hero(school: school),
            _PortalCard(onTap: () => onSeeAll('portal')),
            if (school.has('notices')) ...[
              SectionHeader(
                l.latestNotices,
                actionLabel: l.seeAll,
                onAction: () => onSeeAll('notices'),
              ),
              if (home.notices.isEmpty)
                EmptyState(
                  icon: Icons.campaign_outlined,
                  title: l.noCurrentNotices,
                  compact: true,
                )
              else
                for (final n in home.notices) NoticeTile(n),
            ],
            if (school.has('events')) ...[
              SectionHeader(
                l.upcomingEvents,
                actionLabel: l.seeAll,
                onAction: () => onSeeAll('events'),
              ),
              if (home.events.isEmpty)
                EmptyState(
                  icon: Icons.event_outlined,
                  title: l.noUpcomingEvents,
                  compact: true,
                )
              else
                for (final e in home.events) EventTile(e),
            ],
            if (school.has('news')) ...[
              SectionHeader(
                l.tabNews,
                actionLabel: l.seeAll,
                onAction: () => onSeeAll('news'),
              ),
              if (home.news.isEmpty)
                EmptyState(
                  icon: Icons.newspaper_outlined,
                  title: l.noNewsYet,
                  compact: true,
                )
              else
                for (final a in home.news) NewsTile(a),
            ],
          ],
        ),
      ),
    );
  }
}

/// Brand-coloured welcome card with the school identity.
class _Hero extends StatelessWidget {
  const _Hero({required this.school});
  final School school;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 6),
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          color: scheme.primary,
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          children: [
            SchoolLogo(school: school, size: 56, onBrand: true),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    school.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: t.titleLarge?.copyWith(
                      color: scheme.onPrimary,
                      fontSize: 19,
                    ),
                  ),
                  if (school.tagline != null && school.tagline!.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      school.tagline!,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: t.bodyMedium?.copyWith(
                        color: scheme.onPrimary.withValues(alpha: 0.85),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PortalCard extends StatelessWidget {
  const _PortalCard({required this.onTap});
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      onTap: onTap,
      child: Row(
        children: [
          const IconBadge(Icons.badge_outlined, size: 44),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.portal, style: t.titleSmall),
                const SizedBox(height: 2),
                Text(l.portalTagline, style: t.bodySmall),
              ],
            ),
          ),
          Icon(
            Icons.chevron_right,
            color: Theme.of(context).colorScheme.outline,
          ),
        ],
      ),
    );
  }
}
