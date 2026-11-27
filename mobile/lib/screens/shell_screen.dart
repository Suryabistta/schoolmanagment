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

/// The public school pages for guests (not signed in). Signed-in users reach the same
/// pages from Profile through [SchoolPagesScreen], so they only ever see one tab bar.
class _ShellScreenState extends State<ShellScreen> {
  int _index = 0;

  void _openPortal() => Navigator.of(
    context,
  ).push(MaterialPageRoute(builder: (_) => const PortalScreen()));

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

/// One row that opens a page.
Widget _pageRow(
  BuildContext context,
  IconData icon,
  String title,
  Widget screen,
) => ListTile(
  leading: IconBadge(icon, size: 36),
  title: Text(title),
  trailing: const Icon(Icons.chevron_right),
  onTap: () =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen)),
);

/// The school's public pages, only those its modules switch on. [withFeeds] adds
/// notices and news, which guests already have as tabs.
List<Widget> _schoolPageRows(BuildContext context, {bool withFeeds = false}) {
  final school = context.watch<AppState>().school!;
  final l = AppLocalizations.of(context);
  return [
    if (withFeeds && school.has('notices'))
      _pageRow(
        context,
        Icons.campaign_outlined,
        l.tabNotices,
        const NoticesScreen(),
      ),
    if (withFeeds && school.has('news'))
      _pageRow(
        context,
        Icons.newspaper_outlined,
        l.tabNews,
        const NewsScreen(),
      ),
    if (school.has('events'))
      _pageRow(
        context,
        Icons.event_outlined,
        l.tabEvents,
        const EventsScreen(),
      ),
    if (school.has('gallery'))
      _pageRow(
        context,
        Icons.photo_library_outlined,
        l.gallery,
        const GalleryScreen(),
      ),
    if (school.has('admissions'))
      _pageRow(
        context,
        Icons.how_to_reg_outlined,
        l.admissionInquiry,
        const AdmissionScreen(),
      ),
    _pageRow(
      context,
      Icons.mail_outline,
      l.contactSchool,
      const ContactScreen(),
    ),
    _pageRow(
      context,
      Icons.info_outline,
      l.aboutContactDetails,
      const AboutScreen(),
    ),
  ];
}

/// Guests' More tab: the rest of the school's pages, and settings.
class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.tabMore),
      body: ListView(
        padding: listPadding(context),
        children: [
          AppGroup(title: l.schoolSection, children: _schoolPageRows(context)),
          AppGroup(
            children: [
              _pageRow(
                context,
                Icons.settings_outlined,
                l.settings,
                const SettingsScreen(),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// The school's public pages for a signed-in user (opened from Profile): one plain list,
/// no second tab bar.
class SchoolPagesScreen extends StatelessWidget {
  const SchoolPagesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school!;
    return AppScaffold(
      title: Text(AppLocalizations.of(context).schoolSite),
      body: ListView(
        padding: listPadding(context),
        children: [
          SchoolHeader(school: school),
          AppGroup(children: _schoolPageRows(context, withFeeds: true)),
        ],
      ),
    );
  }
}
