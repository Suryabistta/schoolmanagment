import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../widgets/ui.dart';
import 'about_screen.dart';
import 'form_screens.dart';
import 'gallery_screens.dart';
import 'list_screens.dart';
import 'school_logo.dart';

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
          AppGroup(children: _schoolPageRows(context)),
        ],
      ),
    );
  }
}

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

/// The school's public pages, only those its modules switch on.
List<Widget> _schoolPageRows(BuildContext context) {
  final school = context.watch<AppState>().school!;
  final l = AppLocalizations.of(context);
  return [
    if (school.has('notices'))
      _pageRow(
        context,
        Icons.campaign_outlined,
        l.tabNotices,
        const NoticesScreen(),
      ),
    if (school.has('news'))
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
