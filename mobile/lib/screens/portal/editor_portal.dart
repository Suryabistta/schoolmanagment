import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../school_pages_screen.dart';
import 'admin_screens.dart' show InquiriesScreen, PostNoticeScreen;
import 'feature_screens.dart' show CalendarScreen, PortalNoticesScreen;
import 'portal_widgets.dart';

/// Content editor: the website's notices and the inquiries that come in through it, as on
/// the web (no student, staff or fee data). Home (shortcuts) and Profile.
class EditorPortal extends StatelessWidget {
  const EditorPortal({super.key, required this.account});
  final PortalAccount account;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PortalShell(
      tabs: [
        PortalTab(
          label: l.tabHome,
          icon: Icons.space_dashboard_outlined,
          selectedIcon: Icons.space_dashboard,
          largeTitle: true,
          build: (context, data) => PortalList(
            children: [
              GreetingHeader(user: account, data: data),
              QuickActions(
                title: l.editorShortcuts,
                actions: [
                  if (data.has('notices')) ...[
                    QuickAction(
                      Icons.campaign_outlined,
                      l.postNoticeTitle,
                      () => const PostNoticeScreen(),
                    ),
                    QuickAction(
                      Icons.article_outlined,
                      l.tabNotices,
                      () => const PortalNoticesScreen(),
                    ),
                  ],
                  if (data.has('admissions'))
                    QuickAction(
                      Icons.how_to_reg_outlined,
                      l.admissionInquiriesTitle,
                      () => const InquiriesScreen(type: 'admission'),
                    ),
                  QuickAction(
                    Icons.mail_outline,
                    l.contactMessagesTitle,
                    () => const InquiriesScreen(type: 'contact'),
                  ),
                  QuickAction(
                    Icons.calendar_month_outlined,
                    l.calendarTitle,
                    () => const CalendarScreen(),
                  ),
                  QuickAction(
                    Icons.public,
                    l.schoolSite,
                    () => const SchoolPagesScreen(),
                  ),
                ],
              ),
            ],
          ),
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          largeTitle: true,
          build: (context, data) => PortalProfileTab(
            user: account,
            data: data,
            roleLabel: l.editorRole,
          ),
        ),
      ],
    );
  }
}
