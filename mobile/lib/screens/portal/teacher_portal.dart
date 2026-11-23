import 'gate_screen.dart';
import 'homework_timetable_screens.dart';
import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart';
import 'leave_screen.dart';
import 'more_screens.dart';
import 'portal_widgets.dart';

/// Teacher portal: today, attendance, homework, profile.
class TeacherPortal extends StatelessWidget {
  const TeacherPortal({super.key, required this.account});
  final PortalAccount account;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PortalShell(
      tabs: [
        PortalTab(
          label: l.tabToday,
          icon: Icons.today_outlined,
          selectedIcon: Icons.today,
          build: (context, data) => PortalList(
            children: [
              GreetingCard(user: account, data: data),
              QuickActions(
                actions: [
                  if (data.has('attendance'))
                    QuickAction(
                      Icons.event_busy_outlined,
                      l.leaveTitle,
                      () => const LeaveScreen(isStaff: true),
                    ),
                  if (data.has('payroll'))
                    QuickAction(
                      Icons.payments_outlined,
                      l.payslipsTitle,
                      () => const PayslipsScreen(),
                    ),
                  if (data.has('exams'))
                    QuickAction(
                      Icons.edit_note,
                      l.marksTitle,
                      () => const MarksEntryScreen(),
                    ),
                  QuickAction(
                    Icons.chat_bubble_outline,
                    l.messagesTitle,
                    () => const MessagesScreen(isTeacher: true),
                    badge: data.unreadMessages,
                  ),
                  if (data.has('push'))
                    QuickAction(
                      Icons.campaign_outlined,
                      l.classNoticeTitle,
                      () => const ClassNoticeScreen(),
                    ),
                  QuickAction(
                    Icons.calendar_month_outlined,
                    l.calendarTitle,
                    () => const CalendarScreen(),
                  ),
                  if (data.has('outpass'))
                    QuickAction(
                      Icons.door_front_door_outlined,
                      l.gateTitle,
                      () => const GateScreen(),
                    ),
                  if (data.has('notices'))
                    QuickAction(
                      Icons.campaign_outlined,
                      l.tabNotices,
                      () => const PortalNoticesScreen(),
                    ),
                ],
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
                child: Row(
                  children: [
                    Expanded(
                      child: StatTile(
                        label: l.periodsToday,
                        value: '${data.todayRoutine.length}',
                        icon: Icons.schedule,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: StatTile(
                        label: l.homeworkSetToday,
                        value: '${data.stats['homework_assigned'] ?? 0}',
                        icon: Icons.menu_book_outlined,
                        color: StatusColors.warning,
                      ),
                    ),
                  ],
                ),
              ),
              SectionHeader(
                l.teachingToday,
                actionLabel: data.has('timetable') ? l.fullWeek : null,
                onAction: data.has('timetable')
                    ? () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => const TimetableScreen(mine: true),
                        ),
                      )
                    : null,
              ),
              ...routineSection(context, data, showClass: true),
            ],
          ),
        ),
        PortalTab(
          label: l.tabAttendance,
          icon: Icons.fact_check_outlined,
          selectedIcon: Icons.fact_check,
          build: (context, data) => data.has('attendance')
              ? const RollCallSectionsView()
              : PortalList(
                  children: [
                    EmptyState(
                      icon: Icons.fact_check_outlined,
                      title: l.attendanceOffTitle,
                      message: l.attendanceOffBody,
                    ),
                  ],
                ),
        ),
        PortalTab(
          label: l.tabHomework,
          icon: Icons.menu_book_outlined,
          selectedIcon: Icons.menu_book,
          build: (context, data) => PortalList(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                child: AppButton(
                  key: const Key('assign-homework'),
                  primary: true,
                  icon: Icons.add,
                  label: l.assignHomework,
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => const AssignHomeworkScreen(),
                    ),
                  ),
                ),
              ),
              ...homeworkSection(context, data, expanded: true),
            ],
          ),
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          build: (context, data) => PortalProfileTab(
            user: account,
            data: data,
            roleLabel: l.roleTeacher,
            services: const [],
          ),
        ),
      ],
    );
  }
}
