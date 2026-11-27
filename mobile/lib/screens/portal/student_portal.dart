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

  /// Quick actions, most used first, so the everyday ones are never behind "More"
  /// (the first five show). A parent checks attendance and fees, writes to the teacher,
  /// sees results and asks for leave.
  static const _parentOrder = [
    'attendance',
    'fees',
    'messages',
    'results',
    'leave',
    'notices',
    'exams',
    'calendar',
    'transport',
    'idCard',
    'library',
    'hostel',
    'outpass',
  ];

  /// A student looks up the exam routine and results, the notices, their attendance and
  /// the ID card.
  static const _studentOrder = [
    'exams',
    'results',
    'notices',
    'attendance',
    'idCard',
    'library',
    'calendar',
    'fees',
    'transport',
    'hostel',
    'outpass',
  ];

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final account = widget.account;
    void pick(int id) => setState(() => _childId = id);

    List<QuickAction> actions(PortalData data) {
      final id = data.student?.id;
      final byKey = <String, QuickAction>{
        if (data.has('attendance'))
          'attendance': QuickAction(
            Icons.fact_check_outlined,
            l.attendanceTitle,
            () => AttendanceScreen(studentId: id),
          ),
        if (data.has('fees'))
          'fees': QuickAction(
            Icons.receipt_long_outlined,
            l.feesTitle,
            () => FeesScreen(studentId: id),
          ),
        if (data.has('exams'))
          'results': QuickAction(
            Icons.grading_outlined,
            l.resultsTitle,
            () => ResultsScreen(studentId: id),
          ),
        if (data.has('notices'))
          'notices': QuickAction(
            Icons.campaign_outlined,
            l.tabNotices,
            () => PortalNoticesScreen(studentId: id),
          ),
        if (!widget.isStudent)
          'messages': QuickAction(
            Icons.chat_bubble_outline,
            l.messagesTitle,
            () => const MessagesScreen(),
            badge: data.unreadMessages,
          ),
        if (data.has('attendance') && !widget.isStudent)
          'leave': QuickAction(
            Icons.event_busy_outlined,
            l.leaveTitle,
            () => LeaveScreen(studentId: id),
          ),
        'calendar': QuickAction(
          Icons.calendar_month_outlined,
          l.calendarTitle,
          () => const CalendarScreen(),
        ),
        if (data.has('transport'))
          'transport': QuickAction(
            Icons.directions_bus_outlined,
            l.transportTitle,
            () => TransportScreen(studentId: id),
          ),
        if (data.has('exams'))
          'exams': QuickAction(
            Icons.event_note_outlined,
            l.examsTitle,
            () => ExamsScreen(studentId: id),
          ),
        'idCard': QuickAction(
          Icons.badge_outlined,
          l.idCardTitle,
          () => IdCardScreen(studentId: id),
        ),
        if (data.has('library'))
          'library': QuickAction(
            Icons.local_library_outlined,
            l.libraryTitle,
            () => LibraryScreen(studentId: id),
          ),
        if (data.has('hostel'))
          'hostel': QuickAction(
            Icons.bed_outlined,
            l.hostelTitle,
            () => HostelScreen(studentId: id),
          ),
        if (data.has('outpass'))
          'outpass': QuickAction(
            Icons.door_front_door_outlined,
            l.gatePassesTitle,
            () => GatePassesScreen(studentId: id),
          ),
      };
      return [
        for (final key in widget.isStudent ? _studentOrder : _parentOrder)
          ?byKey[key],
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

    /// A tab about one child: the child picker on top, [body] below (or "no child linked").
    Widget childTab(PortalData data, Widget Function(int id) body) {
      final id = data.student?.id;
      return Column(
        children: [
          ChildSwitcher(data: data, onSelected: pick),
          Expanded(
            child: id == null ? PortalList(children: noChild(data)) : body(id),
          ),
        ],
      );
    }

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
                _TodayCard(data: data),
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
          // The whole week, opening on today (a new child reloads it).
          build: (context, data) => childTab(
            data,
            (id) => WeekTimetable(key: ValueKey('week-$id'), studentId: id),
          ),
        ),
        PortalTab(
          label: l.tabHomework,
          icon: Icons.menu_book_outlined,
          selectedIcon: Icons.menu_book,
          // Every homework, due first: no "See all" step.
          build: (context, data) => childTab(
            data,
            (id) => HomeworkList(key: ValueKey('homework-$id'), studentId: id),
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
          ),
        ),
      ],
    );
  }
}

/// A parent's two daily questions, answered at the top: is my child in school, and is
/// anything owed? Same sentences as the home-screen widget; each row opens the detail.
class _TodayCard extends StatelessWidget {
  const _TodayCard({required this.data});
  final PortalData data;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final child = data.student;
    if (child == null) return const SizedBox.shrink();
    final first = child.name.split(' ').first;
    void open(Widget screen) => Navigator.of(
      context,
    ).push(MaterialPageRoute<void>(builder: (_) => screen));

    Widget row(
      Key key,
      IconData icon,
      Color color,
      String text,
      Widget screen,
    ) => ListTile(
      key: key,
      leading: IconBadge(icon, color: color, size: 36),
      title: Text(text),
      trailing: const Icon(Icons.chevron_right),
      onTap: () => open(screen),
    );

    final status = data.todayAttendance;
    final due = data.feesDue;
    final rows = [
      if (data.has('attendance'))
        row(
          const Key('today-attendance'),
          Icons.fact_check_outlined,
          status == null
              ? Theme.of(context).colorScheme.outline
              : attendanceColor(status),
          switch (status) {
            'present' => l.widgetPresent(first),
            'absent' => l.widgetAbsent(first),
            'late' => l.widgetLate(first),
            'leave' => l.widgetLeave(first),
            _ => data.isSaturday ? l.widgetDayOff : l.widgetNotMarked,
          },
          AttendanceScreen(studentId: child.id),
        ),
      if (data.has('fees'))
        row(
          const Key('today-fees'),
          Icons.receipt_long_outlined,
          due == null
              ? StatusColors.success
              : (data.feesOverdue ? StatusColors.danger : StatusColors.warning),
          due == null
              ? l.widgetNoFees
              : (data.feesOverdue
                    ? l.widgetFeesOverdue(due)
                    : l.widgetFeesDue(due)),
          FeesScreen(studentId: child.id),
        ),
    ];
    if (rows.isEmpty) return const SizedBox.shrink();
    return AppCard(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Column(
        children: [
          for (var i = 0; i < rows.length; i++) ...[
            if (i > 0) const Divider(indent: 68),
            rows[i],
          ],
        ],
      ),
    );
  }
}
