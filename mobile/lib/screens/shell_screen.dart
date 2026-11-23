import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../app_state.dart';
import 'about_screen.dart';
import 'form_screens.dart';
import 'gallery_screens.dart';
import 'home_screen.dart';
import 'list_screens.dart';
import 'portal_screen.dart';
import 'settings_screen.dart';

/// Bottom navigation built only from the school's enabled modules.
class ShellScreen extends StatefulWidget {
  const ShellScreen({super.key});

  @override
  State<ShellScreen> createState() => _ShellScreenState();
}

class _Tab {
  const _Tab(this.id, this.label, this.icon);
  final String id;
  final String label;
  final IconData icon;
}

class _ShellScreenState extends State<ShellScreen> {
  int _index = 0;

  void _openPortal() {
    // Opened from the signed-in portal: go back to it instead of stacking another.
    if (Navigator.of(context).canPop()) {
      Navigator.of(context).pop();
      return;
    }
    Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => const PortalScreen()));
  }

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school!;
    final l = AppLocalizations.of(context);
    final tabs = [
      _Tab('home', l.tabHome, Icons.home_outlined),
      _Tab('portal', l.tabPortal, Icons.badge_outlined),
      if (school.has('notices'))
        _Tab('notices', l.tabNotices, Icons.campaign_outlined),
      if (school.has('news')) _Tab('news', l.tabNews, Icons.newspaper_outlined),
      _Tab('more', l.tabMore, Icons.menu),
    ];
    final index = _index.clamp(0, tabs.length - 1);

    Widget page(String id) => switch (id) {
      'notices' => const NoticesScreen(),
      'events' => const EventsScreen(),
      'news' => const NewsScreen(),
      'more' => const MoreScreen(),
      _ => HomeScreen(
        onSeeAll: (m) {
          if (m == 'portal') {
            _openPortal();
            return;
          }
          final i = tabs.indexWhere((t) => t.id == m);
          if (i >= 0) {
            setState(() => _index = i);
          } else if (m == 'events') {
            Navigator.of(
              context,
            ).push(MaterialPageRoute(builder: (_) => const EventsScreen()));
          }
        },
      ),
    };

    return AppScaffold(
      // IndexedStack keeps tabs alive (no refetch when switching), but only builds visited ones.
      body: IndexedStack(
        index: index,
        children: [
          for (var i = 0; i < tabs.length; i++)
            _Lazy(
              active: i == index,
              child: () => tabs[i].id == 'portal'
                  ? const SizedBox.shrink()
                  : page(tabs[i].id),
            ),
        ],
      ),
      bottomNavigationBar: AppBottomNav(
        selectedIndex: index,
        onSelected: (i) {
          if (tabs[i].id == 'portal') {
            _openPortal();
            return;
          }
          setState(() => _index = i);
        },
        destinations: [
          for (final t in tabs)
            NavigationDestination(
              icon: Icon(t.icon),
              selectedIcon: Icon(_filled(t.icon)),
              label: t.label,
            ),
        ],
      ),
    );
  }
}

class _Lazy extends StatefulWidget {
  const _Lazy({required this.active, required this.child});
  final bool active;
  final Widget Function() child;

  @override
  State<_Lazy> createState() => _LazyState();
}

class _LazyState extends State<_Lazy> {
  bool _built = false;

  @override
  Widget build(BuildContext context) {
    if (widget.active) _built = true;
    return _built ? widget.child() : const SizedBox.shrink();
  }
}

IconData _filled(IconData outlined) => switch (outlined) {
  Icons.home_outlined => Icons.home,
  Icons.badge_outlined => Icons.badge,
  Icons.campaign_outlined => Icons.campaign,
  Icons.newspaper_outlined => Icons.newspaper,
  _ => outlined,
};

class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school!;
    final l = AppLocalizations.of(context);
    void go(Widget w) =>
        Navigator.of(context).push(MaterialPageRoute(builder: (_) => w));
    Widget row(
      IconData icon,
      String title,
      Widget screen, {
      String? subtitle,
    }) => ListTile(
      leading: IconBadge(icon, size: 36),
      title: Text(title),
      subtitle: subtitle == null ? null : Text(subtitle),
      trailing: const Icon(Icons.chevron_right),
      onTap: () => go(screen),
    );
    return AppScaffold(
      title: Text(l.tabMore),
      body: ListView(
        padding: listPadding(context),
        children: [
          AppGroup(
            children: [
              row(
                Icons.badge_outlined,
                l.portal,
                const PortalScreen(),
                subtitle: l.portalTagline,
              ),
            ],
          ),
          AppGroup(
            title: l.schoolSection,
            children: [
              if (school.has('events'))
                row(Icons.event_outlined, l.tabEvents, const EventsScreen()),
              if (school.has('gallery'))
                row(
                  Icons.photo_library_outlined,
                  l.gallery,
                  const GalleryScreen(),
                ),
              if (school.has('admissions'))
                row(
                  Icons.how_to_reg_outlined,
                  l.admissionInquiry,
                  const AdmissionScreen(),
                ),
              row(Icons.mail_outline, l.contactSchool, const ContactScreen()),
              row(
                Icons.info_outline,
                l.aboutContactDetails,
                const AboutScreen(),
              ),
            ],
          ),
          AppGroup(
            children: [
              row(Icons.settings_outlined, l.settings, const SettingsScreen()),
            ],
          ),
        ],
      ),
    );
  }
}
