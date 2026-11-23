import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/ui.dart';
import 'exams_screen.dart';
import 'feature_screens.dart';
import 'homework_timetable_screens.dart';
import 'id_card_screen.dart';
import 'leave_screen.dart';
import 'more_screens.dart';
import 'portal_widgets.dart';

/// Parent portal: today, routine, homework, profile — for one child at a time.
class GuardianPortal extends StatefulWidget {
  const GuardianPortal({
    super.key,
    required this.account,
    this.isStudent = false,
  });
  final PortalAccount account;

  /// A student signed in themselves (no child switcher, no leave requests).
  final bool isStudent;

  @override
  State<GuardianPortal> createState() => _GuardianPortalState();
}

class _GuardianPortalState extends State<GuardianPortal> {
  int? _childId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final account = widget.account;
    void pick(int id) => setState(() => _childId = id);

    List<QuickAction> actions(PortalData data) {
      final id = data.student?.id;
      return [
        if (data.has('attendance'))
          QuickAction(
            Icons.fact_check_outlined,
            l.attendanceTitle,
            () => AttendanceScreen(studentId: id),
            color: StatusColors.success,
          ),
        if (data.has('fees'))
          QuickAction(
            Icons.receipt_long_outlined,
            l.feesTitle,
            () => FeesScreen(studentId: id),
            color: StatusColors.warning,
          ),
        if (data.has('exams'))
          QuickAction(
            Icons.grading_outlined,
            l.resultsTitle,
            () => ResultsScreen(studentId: id),
            color: StatusColors.info,
          ),
        if (data.has('notices'))
          QuickAction(
            Icons.campaign_outlined,
            l.tabNotices,
            () => PortalNoticesScreen(studentId: id),
          ),
        if (!widget.isStudent)
          QuickAction(
            Icons.chat_bubble_outline,
            l.messagesTitle,
            () => const MessagesScreen(),
            badge: data.unreadMessages,
          ),
        if (data.has('attendance') && !widget.isStudent)
          QuickAction(
            Icons.event_busy_outlined,
            l.leaveTitle,
            () => LeaveScreen(studentId: id),
          ),
        QuickAction(
          Icons.calendar_month_outlined,
          l.calendarTitle,
          () => const CalendarScreen(),
        ),
        if (data.has('transport'))
          QuickAction(
            Icons.directions_bus_outlined,
            l.transportTitle,
            () => TransportScreen(studentId: id),
          ),
        if (data.has('exams'))
          QuickAction(
            Icons.event_note_outlined,
            l.examsTitle,
            () => ExamsScreen(studentId: id),
          ),
        QuickAction(
          Icons.badge_outlined,
          l.idCardTitle,
          () => IdCardScreen(studentId: id),
          color: StatusColors.info,
        ),
        if (data.has('library'))
          QuickAction(
            Icons.local_library_outlined,
            l.libraryTitle,
            () => LibraryScreen(studentId: id),
          ),
        if (data.has('hostel'))
          QuickAction(
            Icons.bed_outlined,
            l.hostelTitle,
            () => HostelScreen(studentId: id),
          ),
        if (data.has('outpass'))
          QuickAction(
            Icons.door_front_door_outlined,
            l.gatePassesTitle,
            () => GatePassesScreen(studentId: id),
          ),
      ];
    }

    List<Widget> noChild(PortalData data) => data.student == null
        ? [
            EmptyState(
              icon: Icons.child_care,
              title: l.noChildrenTitle,
              message: l.noChildrenBody,
            ),
          ]
        : const [];

    return PortalShell(
      studentId: _childId,
      tabs: [
        PortalTab(
          label: l.tabToday,
          icon: Icons.today_outlined,
          selectedIcon: Icons.today,
          build: (context, data) => PortalList(
            children: [
              GreetingCard(user: account, data: data),
              ChildSwitcher(data: data, onSelected: pick),
              ...noChild(data),
              if (data.student != null) ...[
                if (data.nextExam != null)
                  ExamCountdownCard(
                    exam: data.nextExam!,
                    studentId: data.student?.id,
                  ),
                QuickActions(actions: actions(data)),
                SectionHeader(l.todayRoutine),
                ...routineSection(context, data, limit: 3),
                SectionHeader(l.tabHomework),
                ...homeworkSection(context, data, limit: 2),
              ],
            ],
          ),
        ),
        PortalTab(
          label: l.tabRoutine,
          icon: Icons.schedule_outlined,
          selectedIcon: Icons.schedule,
          build: (context, data) => PortalList(
            children: [
              ChildSwitcher(data: data, onSelected: pick),
              ...noChild(data),
              if (data.student != null) ...[
                SectionHeader(
                  l.todayRoutine,
                  actionLabel: l.fullWeek,
                  onAction: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          TimetableScreen(studentId: data.student?.id),
                    ),
                  ),
                ),
                ...routineSection(context, data),
              ],
            ],
          ),
        ),
        PortalTab(
          label: l.tabHomework,
          icon: Icons.menu_book_outlined,
          selectedIcon: Icons.menu_book,
          build: (context, data) => PortalList(
            children: [
              ChildSwitcher(data: data, onSelected: pick),
              ...noChild(data),
              if (data.student != null) ...[
                SectionHeader(
                  l.tabHomework,
                  actionLabel: l.seeAll,
                  onAction: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          HomeworkScreen(studentId: data.student?.id),
                    ),
                  ),
                ),
                ...homeworkSection(context, data, expanded: true),
              ],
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
            roleLabel: widget.isStudent ? l.roleStudent : l.roleGuardian,
            services: const [],
          ),
        ),
      ],
    );
  }
}
