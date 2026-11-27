import 'gate_screen.dart';
import 'homework_timetable_screens.dart';
import 'package:flutter/material.dart';

import '../../api/api_client.dart';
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
              // What still needs doing today comes first.
              if (data.has('attendance')) const _AttendanceDue(),
              // Daily jobs first; occasional ones end up behind "More".
              QuickActions(
                actions: [
                  QuickAction(
                    Icons.chat_bubble_outline,
                    l.messagesTitle,
                    () => const MessagesScreen(isTeacher: true),
                    badge: data.unreadMessages,
                  ),
                  if (data.has('push'))
                    QuickAction(
                      Icons.notification_add_outlined,
                      l.classNoticeTitle,
                      () => const ClassNoticeScreen(),
                    ),
                  if (data.has('exams'))
                    QuickAction(
                      Icons.edit_note,
                      l.marksTitle,
                      () => const MarksEntryScreen(),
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
                  if (data.has('attendance'))
                    QuickAction(
                      Icons.event_busy_outlined,
                      l.leaveTitle,
                      () => const LeaveScreen(isStaff: true),
                    ),
                  QuickAction(
                    Icons.calendar_month_outlined,
                    l.calendarTitle,
                    () => const CalendarScreen(),
                  ),
                  if (data.has('payroll'))
                    QuickAction(
                      Icons.payments_outlined,
                      l.payslipsTitle,
                      () => const PayslipsScreen(),
                    ),
                ],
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
          ),
        ),
      ],
    );
  }
}

/// One card per class whose roll call is not finished today; taps straight into it.
/// Shows nothing while loading, on a holiday, or once every class is marked.
class _AttendanceDue extends StatefulWidget {
  const _AttendanceDue();

  @override
  State<_AttendanceDue> createState() => _AttendanceDueState();
}

class _AttendanceDueState extends State<_AttendanceDue> {
  late Future<Loaded<RollCallSections>> _sections = _load();

  Future<Loaded<RollCallSections>> _load() =>
      portalLoad(context, (c) => c.rollCallSections());

  Future<void> _open(RollCallSection s) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => RollCallScreen(sectionId: s.id, title: s.name),
      ),
    );
    // Back from the roll call: drop the card once that class is done.
    if (mounted) setState(() => _sections = _load());
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return FutureBuilder<Loaded<RollCallSections>>(
      future: _sections,
      builder: (context, snap) {
        final r = snap.data?.data;
        if (r == null || r.holiday != null) return const SizedBox.shrink();
        final due = r.sections
            .where((s) => s.students > 0 && s.marked < s.students)
            .toList();
        return Column(
          children: [
            for (final s in due)
              AppCard(
                key: Key('attendance-due-${s.id}'),
                padding: const EdgeInsets.symmetric(vertical: 4),
                onTap: () => _open(s),
                child: ListTile(
                  leading: const IconBadge(
                    Icons.fact_check_outlined,
                    color: StatusColors.warning,
                  ),
                  title: Text(l.attendanceDueFor(s.name)),
                  subtitle: Text(l.markedCount(s.marked, s.students)),
                  trailing: const Icon(Icons.chevron_right),
                ),
              ),
          ],
        );
      },
    );
  }
}
