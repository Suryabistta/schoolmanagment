import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/glass.dart';
import '../theme/glass_theme.dart';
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
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const PortalScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school!;
    final l = AppLocalizations.of(context);
    final tabs = [
      _Tab('home', l.tabHome, Icons.home_outlined),
      const _Tab('portal', 'Portal', Icons.school_outlined),
      if (school.has('notices')) _Tab('notices', l.tabNotices, Icons.campaign_outlined),
      if (school.has('news')) _Tab('news', l.tabNews, Icons.newspaper_outlined),
      _Tab('more', l.tabMore, Icons.menu),
    ];
    final index = _index.clamp(0, tabs.length - 1);

    Widget page(String id) => switch (id) {
          'notices' => const NoticesScreen(),
          'events' => const EventsScreen(),
          'news' => const NewsScreen(),
          'more' => const MoreScreen(),
          _ => HomeScreen(onSeeAll: (m) {
              if (m == 'portal') {
                _openPortal();
                return;
              }
              final i = tabs.indexWhere((t) => t.id == m);
              if (i >= 0) setState(() => _index = i);
            }),
        };

    return GlassScaffold(
      // IndexedStack keeps tabs alive (no refetch when switching), but only builds visited ones.
      body: IndexedStack(index: index, children: [
        for (var i = 0; i < tabs.length; i++)
          _Lazy(
            active: i == index,
            child: () => tabs[i].id == 'portal' ? const SizedBox.shrink() : page(tabs[i].id),
          ),
      ]),
      bottomNavigationBar: GlassBottomNav(
        selectedIndex: index,
        onSelected: (i) {
          if (tabs[i].id == 'portal') {
            _openPortal();
            return;
          }
          setState(() => _index = i);
        },
        destinations: [for (final t in tabs) NavigationDestination(icon: Icon(t.icon), label: t.label)],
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

class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school!;
    final l = AppLocalizations.of(context);
    void go(Widget w) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => w));
    return GlassScaffold(
      title: Text(l.tabMore),
      body: GlassList(children: [
        ListTile(
          leading: const Icon(Icons.dashboard_customize_outlined, color: GlassTheme.accent),
          title: const Text('School Portal & Hub', style: TextStyle(fontWeight: FontWeight.bold)),
          subtitle: const Text('Routine, homework & staff desk', style: TextStyle(fontSize: 12, color: Colors.white70)),
          trailing: const Icon(Icons.chevron_right, color: Colors.white54),
          onTap: () => go(const PortalScreen()),
        ),
        const Divider(),
        if (school.has('gallery'))
          ListTile(leading: const Icon(Icons.photo_library_outlined), title: Text(l.gallery), onTap: () => go(const GalleryScreen())),
        if (school.has('admissions'))
          ListTile(leading: const Icon(Icons.how_to_reg_outlined), title: Text(l.admissionInquiry), onTap: () => go(const AdmissionScreen())),
        ListTile(leading: const Icon(Icons.mail_outline), title: Text(l.contactSchool), onTap: () => go(const ContactScreen())),
        ListTile(leading: const Icon(Icons.info_outline), title: Text(l.aboutContactDetails), onTap: () => go(const AboutScreen())),
        const Divider(),
        ListTile(leading: const Icon(Icons.settings_outlined), title: Text(l.settings), onTap: () => go(const SettingsScreen())),
      ]),
    );
  }
}
