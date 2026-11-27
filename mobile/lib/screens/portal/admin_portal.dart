import 'gate_screen.dart';
import 'accounts_screens.dart';
import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart';
import 'leave_screen.dart';
import 'more_screens.dart';
import 'portal_widgets.dart';

/// Administrator portal: a read-only campus overview plus profile.
/// Day-to-day management stays in the web admin panel.
class AdminPortal extends StatelessWidget {
  const AdminPortal({super.key, required this.account});
  final PortalAccount account;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PortalShell(
      tabs: [
        PortalTab(
          label: l.tabOverview,
          icon: Icons.insights_outlined,
          selectedIcon: Icons.insights,
          build: (context, data) {
            String n(String key) => '${data.stats[key] ?? 0}';
            final has = data.stats.containsKey;
            final tiles = [
              StatTile(
                label: l.statStudents,
                value: n('total_students'),
                icon: Icons.groups_outlined,
              ),
              StatTile(
                label: l.statStaff,
                value: n('total_teachers'),
                icon: Icons.badge_outlined,
              ),
              StatTile(
                label: l.statClasses,
                value: n('total_classes'),
                icon: Icons.class_outlined,
              ),
              if (has('pending_outpasses'))
                StatTile(
                  label: l.statOutpasses,
                  value: n('pending_outpasses'),
                  icon: Icons.door_front_door_outlined,
                ),
              if (has('homework_assigned'))
                StatTile(
                  label: l.homeworkSetToday,
                  value: n('homework_assigned'),
                  icon: Icons.menu_book_outlined,
                ),
            ];
            return PortalList(
              children: [
                GreetingCard(user: account, data: data),
                // Daily jobs first; occasional ones end up behind "More".
                QuickActions(
                  actions: [
                    if (data.has('attendance'))
                      QuickAction(
                        Icons.fact_check_outlined,
                        l.rollCallTitle,
                        () => Scaffold(
                          appBar: AppBar(title: Text(l.rollCallTitle)),
                          body: const RollCallSectionsView(),
                        ),
                      ),
                    if (data.has('fees')) ...[
                      QuickAction(
                        Icons.today_outlined,
                        l.collectionTitle,
                        () => const CollectionScreen(),
                      ),
                      QuickAction(
                        Icons.warning_amber_outlined,
                        l.defaultersTitle,
                        () => const DefaultersScreen(),
                      ),
                    ],
                    QuickAction(
                      Icons.chat_bubble_outline,
                      l.messagesTitle,
                      () => const MessagesScreen(),
                      badge: data.unreadMessages,
                    ),
                    if (data.has('attendance'))
                      QuickAction(
                        Icons.event_busy_outlined,
                        l.leaveTitle,
                        () => const LeaveScreen(isStaff: true),
                      ),
                    if (data.has('push'))
                      QuickAction(
                        Icons.notification_add_outlined,
                        l.classNoticeTitle,
                        () => const ClassNoticeScreen(),
                      ),
                    if (data.has('notices'))
                      QuickAction(
                        Icons.campaign_outlined,
                        l.tabNotices,
                        () => const PortalNoticesScreen(),
                      ),
                    if (data.has('outpass'))
                      QuickAction(
                        Icons.door_front_door_outlined,
                        l.gateTitle,
                        () => const GateScreen(),
                      ),
                    QuickAction(
                      Icons.calendar_month_outlined,
                      l.calendarTitle,
                      () => const CalendarScreen(),
                    ),
                    if (data.has('exams'))
                      QuickAction(
                        Icons.edit_note,
                        l.marksTitle,
                        () => const MarksEntryScreen(),
                      ),
                    if (data.has('payroll'))
                      QuickAction(
                        Icons.payments_outlined,
                        l.payslipsTitle,
                        () => const PayslipsScreen(),
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                StatGrid(tiles: tiles),
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 0),
                  child: Text(
                    l.adminWebHint,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
              ],
            );
          },
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          build: (context, data) => PortalProfileTab(
            user: account,
            data: data,
            roleLabel: l.roleAdmin,
          ),
        ),
      ],
    );
  }
}
