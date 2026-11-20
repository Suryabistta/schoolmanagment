import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/glass.dart';
import '../theme/glass_theme.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';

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
          if (school.logoUrl != null)
            Padding(
              padding: const EdgeInsets.only(right: 14),
              child: SizedBox(
                width: 52,
                height: 52,
                child: NetImage(school.logoUrl, fit: BoxFit.contain, cacheWidth: 156),
              ),
            )
          else
            Container(
              width: 52,
              height: 52,
              margin: const EdgeInsets.only(right: 14),
              decoration: BoxDecoration(
                color: GlassTheme.accent.withValues(alpha: 0.15),
                shape: BoxShape.circle,
                border: Border.all(color: GlassTheme.accent.withValues(alpha: 0.4)),
              ),
              child: const Icon(Icons.school, color: GlassTheme.accent, size: 28),
            ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        school.name,
                        style: t.titleMedium?.copyWith(fontWeight: FontWeight.bold, color: Colors.white),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: 6),
                    const Icon(Icons.verified, size: 16, color: Color(0xFF10B981)),
                  ],
                ),
                const SizedBox(height: 3),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(4),
                      ),
                      child: const Text('Session 2081 BS', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Colors.white70)),
                    ),
                    const SizedBox(width: 8),
                    const Icon(Icons.fiber_manual_record, size: 7, color: Color(0xFF10B981)),
                    const SizedBox(width: 4),
                    const Text('Campus Active', style: TextStyle(fontSize: 11, color: Color(0xFF10B981), fontWeight: FontWeight.w500)),
                  ],
                ),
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

  /// Switches the shell to a module tab/screen, e.g. 'notices'.
  final ValueChanged<String> onSeeAll;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final school = app.school!;
    final l = AppLocalizations.of(context);

    return GlassScaffold(
      title: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.15),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.school, size: 18, color: GlassTheme.accent),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  school.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, letterSpacing: -0.2),
                ),
                if (school.tagline != null && school.tagline!.isNotEmpty)
                  Text(
                    school.tagline!,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 10, color: Colors.white70),
                  ),
              ],
            ),
          ),
        ],
      ),
      actions: [
        IconButton(
          tooltip: 'Push Notifications & Alerts',
          icon: Stack(
            clipBehavior: Clip.none,
            children: [
              const Icon(Icons.notifications_active_outlined, color: Colors.white, size: 22),
              Positioned(
                right: -2,
                top: -2,
                child: Container(
                  padding: const EdgeInsets.all(3),
                  decoration: const BoxDecoration(
                    color: GlassTheme.crimson,
                    shape: BoxShape.circle,
                  ),
                  child: const Text(
                    '3',
                    style: TextStyle(fontSize: 9, fontWeight: FontWeight.w900, color: Colors.white),
                  ),
                ),
              ),
            ],
          ),
          onPressed: () => _openNotificationsSheet(context, app),
        ),
        const SizedBox(width: 6),
      ],
      body: LoadView<HomeData>(
        load: () => app.client!.home(),
        builder: (context, home) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.only(top: 8, bottom: 96),
          children: [
            GlassCard(blur: true, padding: EdgeInsets.zero, child: SchoolHeader(school: school)),
            GlassCard(
              blur: false,
              margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              onTap: () => onSeeAll('portal'),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: GlassTheme.accent.withValues(alpha: 0.2),
                      shape: BoxShape.circle,
                      border: Border.all(color: GlassTheme.accent.withValues(alpha: 0.6)),
                    ),
                    child: const Icon(Icons.school_outlined, color: GlassTheme.accent),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('School Portal & Hub', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                        SizedBox(height: 2),
                        Text('Student routine, homework & teacher desk', style: TextStyle(fontSize: 11, color: Colors.white70)),
                      ],
                    ),
                  ),
                  const Icon(Icons.arrow_forward_ios, size: 13, color: Colors.white60),
                ],
              ),
            ),
            if (school.has('notices')) ...[
              _Section(title: l.latestNotices, onSeeAll: () => onSeeAll('notices')),
              if (home.notices.isEmpty) EmptyView(l.noCurrentNotices),
              for (final n in home.notices) NoticeTile(n),
            ],
            if (school.has('events')) ...[
              _Section(title: l.upcomingEvents, onSeeAll: () => onSeeAll('events')),
              if (home.events.isEmpty) EmptyView(l.noUpcomingEvents),
              for (final e in home.events) EventTile(e),
            ],
            if (school.has('news')) ...[
              _Section(title: l.tabNews, onSeeAll: () => onSeeAll('news')),
              if (home.news.isEmpty) EmptyView(l.noNewsYet),
              for (final a in home.news) NewsTile(a),
            ],
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({required this.title, required this.onSeeAll});
  final String title;
  final VoidCallback onSeeAll;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 16, 8, 0),
        child: Row(children: [
          Expanded(child: Text(title, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700))),
          TextButton(onPressed: onSeeAll, child: Text(AppLocalizations.of(context).seeAll)),
        ]),
      );
}

void _openNotificationsSheet(BuildContext context, AppState app) {
  showModalBottomSheet<void>(
    context: context,
    backgroundColor: Colors.transparent,
    isScrollControlled: true,
    builder: (ctx) => Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(ctx).size.height * 0.75,
      ),
      decoration: const BoxDecoration(
        color: Color(0xFF1E293B),
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        border: Border(top: BorderSide(color: Colors.white24, width: 1)),
      ),
      child: SafeArea(
        top: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 10),
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: Colors.white30,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 16, 12),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: GlassTheme.crimson.withValues(alpha: 0.2),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.notifications_active, color: GlassTheme.accent, size: 20),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Push Notifications', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 16)),
                        SizedBox(height: 2),
                        Text('Instant alerts from school administration', style: TextStyle(color: Colors.white70, fontSize: 11)),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFF10B981).withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFF10B981).withValues(alpha: 0.4)),
                    ),
                    child: const Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.circle, color: Color(0xFF10B981), size: 7),
                        SizedBox(width: 4),
                        Text('Live', style: TextStyle(color: Color(0xFF10B981), fontSize: 10, fontWeight: FontWeight.bold)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const Divider(color: Colors.white12, height: 1),
            Flexible(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                children: [
                  _alertCard(
                    icon: Icons.directions_bus,
                    iconColor: Colors.amber,
                    badge: 'Bus Alert',
                    badgeColor: Colors.amber,
                    title: 'School Bus #04 Delay',
                    subtitle: 'Due to road expansion at Ring Road, Bus #4 is running ~12 mins behind schedule.',
                    time: '15m ago',
                  ),
                  const SizedBox(height: 10),
                  _alertCard(
                    icon: Icons.assignment_outlined,
                    iconColor: GlassTheme.accent,
                    badge: 'Examination',
                    badgeColor: GlassTheme.accent,
                    title: 'Terminal Exam Routine Published',
                    subtitle: 'First Terminal Examination schedule for Grades 1 to 10 is now available on the portal.',
                    time: '2h ago',
                  ),
                  const SizedBox(height: 10),
                  _alertCard(
                    icon: Icons.celebration_outlined,
                    iconColor: const Color(0xFF10B981),
                    badge: 'Calendar',
                    badgeColor: const Color(0xFF10B981),
                    title: 'Holiday Notice: Chhath Puja',
                    subtitle: 'School remains closed on Monday in observance of Chhath festival. Regular classes resume Tuesday.',
                    time: 'Yesterday',
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
              child: SizedBox(
                width: double.infinity,
                child: OutlinedButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Colors.white,
                    side: const BorderSide(color: Colors.white24),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  child: const Text('Close Alerts'),
                ),
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

Widget _alertCard({
  required IconData icon,
  required Color iconColor,
  required String badge,
  required Color badgeColor,
  required String title,
  required String subtitle,
  required String time,
}) {
  return Container(
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.06),
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: Colors.white12),
    ),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 38,
          height: 38,
          decoration: BoxDecoration(
            color: iconColor.withValues(alpha: 0.15),
            shape: BoxShape.circle,
          ),
          child: Icon(icon, color: iconColor, size: 20),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: badgeColor.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      badge,
                      style: TextStyle(color: badgeColor, fontSize: 10, fontWeight: FontWeight.bold),
                    ),
                  ),
                  const Spacer(),
                  Text(time, style: const TextStyle(color: Colors.white54, fontSize: 10)),
                ],
              ),
              const SizedBox(height: 6),
              Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
              const SizedBox(height: 2),
              Text(subtitle, style: const TextStyle(color: Colors.white70, fontSize: 11, height: 1.3)),
            ],
          ),
        ),
      ],
    ),
  );
}
