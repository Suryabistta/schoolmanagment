import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';
import '../widgets/ui.dart';
import 'about_screen.dart';
import 'detail_screens.dart';
import 'form_screens.dart';
import 'gallery_screens.dart';
import 'list_screens.dart';
import 'portal/portal_widgets.dart' show QuickAction, QuickActions;
import 'school_logo.dart';

/// The school's public profile for a signed-in user (opened from Profile): a branded
/// header with one-tap contact, the pages to explore, and what is new right now — the
/// latest notices, upcoming events and news, straight from the school's website.
class SchoolPagesScreen extends StatelessWidget {
  const SchoolPagesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final school = app.school!;
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.schoolSite),
      body: LoadView<HomeData>(
        load: () => app.client!.home(),
        builder: (context, h) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context, top: 4),
          children: [
            _SchoolHero(school: school),
            QuickActions(actions: _pages(context, school)),
            if (h.notices.isNotEmpty) ...[
              SectionHeader(
                l.tabNotices,
                actionLabel: l.viewAll,
                onAction: () => _push(context, const NoticesScreen()),
              ),
              for (final n in h.notices.take(3)) NoticeTile(n),
            ],
            if (h.events.isNotEmpty) ...[
              SectionHeader(
                l.tabEvents,
                actionLabel: l.viewAll,
                onAction: () => _push(context, const EventsScreen()),
              ),
              for (final e in h.events.take(3)) EventTile(e),
            ],
            if (h.news.isNotEmpty) ...[
              SectionHeader(
                l.tabNews,
                actionLabel: l.viewAll,
                onAction: () => _push(context, const NewsScreen()),
              ),
              SizedBox(
                // Picture + date + up to three lines of title, at any system font size.
                height: 152 + 80 * MediaQuery.textScalerOf(context).scale(1),
                child: ListView.separated(
                  key: const Key('news-carousel'),
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: h.news.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 12),
                  itemBuilder: (context, i) => _NewsCard(h.news[i]),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

void _push(BuildContext context, Widget screen) =>
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

/// The school's pages, only those its modules switch on.
List<QuickAction> _pages(BuildContext context, School school) {
  final l = AppLocalizations.of(context);
  return [
    if (school.has('notices'))
      QuickAction(
        Icons.campaign_outlined,
        l.tabNotices,
        () => const NoticesScreen(),
      ),
    if (school.has('news'))
      QuickAction(
        Icons.newspaper_outlined,
        l.tabNews,
        () => const NewsScreen(),
      ),
    if (school.has('events'))
      QuickAction(
        Icons.event_outlined,
        l.tabEvents,
        () => const EventsScreen(),
      ),
    if (school.has('gallery'))
      QuickAction(
        Icons.photo_library_outlined,
        l.gallery,
        () => const GalleryScreen(),
      ),
    if (school.has('admissions'))
      QuickAction(
        Icons.how_to_reg_outlined,
        l.admissions,
        () => const AdmissionScreen(),
      ),
    QuickAction(
      Icons.mail_outline,
      l.contactSchool,
      () => const ContactScreen(),
    ),
    QuickAction(Icons.info_outline, l.aboutContact, () => const AboutScreen()),
  ];
}

/// Logo, name, tagline and founding year on the school's colour, with call / email /
/// map / website one tap away.
class _SchoolHero extends StatelessWidget {
  const _SchoolHero({required this.school});
  final School school;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final c = school.contact;
    final soft = Colors.white.withValues(alpha: 0.8);
    final phone = c.phone ?? c.admissionPhone;
    final actions = <(IconData, String, String, Key)>[
      if (phone != null)
        (
          Icons.call_outlined,
          l.call,
          'tel:${phone.replaceAll(RegExp(r'[^\d+]'), '')}',
          const Key('school-call'),
        ),
      if (c.email != null)
        (
          Icons.mail_outline,
          l.email,
          'mailto:${c.email}',
          const Key('school-email'),
        ),
      if (c.address != null)
        (
          Icons.place_outlined,
          l.openInMaps,
          'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('${school.name}, ${c.address}')}',
          const Key('school-map'),
        ),
      if (school.websiteUrl != null)
        (
          Icons.public,
          l.openSchoolWebsite,
          school.websiteUrl!,
          const Key('school-web'),
        ),
    ];
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 2, 16, 4),
      child: BrandPanel(
        key: const Key('school-hero'),
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                  ),
                  child: SchoolLogo(school: school, size: 52),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        school.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: t.titleLarge?.copyWith(color: Colors.white),
                      ),
                      if (school.tagline != null)
                        Text(
                          school.tagline!,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: t.bodyMedium?.copyWith(color: soft),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            if (school.establishedYear != null || c.officeHours != null) ...[
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (school.establishedYear != null)
                    _HeroChip(
                      Icons.history_edu,
                      l.established('${school.establishedYear}'),
                    ),
                  if (c.officeHours != null)
                    _HeroChip(Icons.schedule, c.officeHours!),
                ],
              ),
            ],
            if (actions.isNotEmpty) ...[
              const SizedBox(height: 16),
              Row(
                children: [
                  for (final a in actions)
                    Expanded(
                      child: _HeroAction(
                        key: a.$4,
                        icon: a.$1,
                        label: a.$2,
                        onTap: () => openExternal(context, a.$3),
                      ),
                    ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _HeroChip extends StatelessWidget {
  const _HeroChip(this.icon, this.label);
  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.14),
      borderRadius: BorderRadius.circular(20),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: Colors.white),
        const SizedBox(width: 5),
        Flexible(
          child: Text(
            label,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(
              context,
            ).textTheme.labelMedium?.copyWith(color: Colors.white),
          ),
        ),
      ],
    ),
  );
}

/// A round frosted button with a short label under it (call, email, map, website).
class _HeroAction extends StatelessWidget {
  const _HeroAction({
    super.key,
    required this.icon,
    required this.label,
    required this.onTap,
  });
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    label: label,
    excludeSemantics: true,
    child: InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Column(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.16),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: Colors.white, size: 22),
            ),
            const SizedBox(height: 6),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

/// A news story as a card in the carousel: picture (or the school's colour), date, title.
class _NewsCard extends StatelessWidget {
  const _NewsCard(this.article);
  final NewsArticle article;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final t = Theme.of(context).textTheme;
    final a = article;
    return SizedBox(
      width: 250,
      child: Card(
        child: InkWell(
          onTap: () => openArticle(context, a.slug),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(
                height: 128,
                width: double.infinity,
                child: a.imageUrl == null
                    ? DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                            colors: [
                              brandVivid(context),
                              AppBrand.of(context).deep,
                            ],
                          ),
                        ),
                        child: const Center(
                          child: Icon(
                            Icons.newspaper_outlined,
                            color: Colors.white70,
                            size: 40,
                          ),
                        ),
                      )
                    : NetImage(a.imageUrl, height: 128, cacheWidth: 500),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 0),
                child: Text(
                  app.date(a.publishedAt),
                  style: t.labelSmall?.copyWith(
                    color: brandVivid(context),
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              // Takes what is left: a long title is cut short, never overflows.
              Flexible(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 2, 12, 10),
                  child: Text(
                    a.title,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: t.titleSmall,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
