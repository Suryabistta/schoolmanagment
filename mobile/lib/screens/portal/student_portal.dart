import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../theme/app_theme.dart';
import '../../widgets/ui.dart';
import 'engagement_screens.dart';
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
  /// (the first seven show). A parent checks attendance and fees, writes to the teacher,
  /// sees results and asks for leave.
  static const _parentOrder = [
    'attendance',
    'fees',
    'messages',
    'results',
    'leave',
    'forms',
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
      // What "Forms & meetings" holds (each its own module).
      final slips = data.has('permission_slips');
      final meetings = data.has('meetings');
      final eventReplies = data.has('event_replies');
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
        if (!widget.isStudent && data.has('chat'))
          'messages': QuickAction(
            Icons.chat_bubble_outline,
            l.messagesTitle,
            () => const MessagesScreen(),
            badge: data.unreadMessages,
          ),
        if (data.has('leave') && !widget.isStudent)
          'leave': QuickAction(
            Icons.event_busy_outlined,
            l.leaveTitle,
            () => LeaveScreen(studentId: id),
          ),
        // Permission slips, parent–teacher meetings and event replies: the ones the school uses.
        if (!widget.isStudent && (slips || meetings || eventReplies))
          'forms': QuickAction(
            Icons.assignment_outlined,
            l.slipHubTitle,
            () => FormsMeetingsScreen(
              slips: slips,
              meetings: meetings,
              events: eventReplies,
            ),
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
          largeTitle: true,
          build: (context, data) => PortalList(
            children: [
              GreetingHeader(user: account, data: data),
              // One child: the card below says who; several: pick whose day to show.
              if (data.children.length > 1)
                ChildSwitcher(data: data, onSelected: pick),
              ...noChild(data),
              if (data.student != null) ...[
                _ChildHero(data: data),
                QuickActions(actions: actions(data)),
                if (data.nextExam != null)
                  ExamCountdownCard(
                    exam: data.nextExam!,
                    studentId: data.student?.id,
                  ),
                SectionHeader(l.todayRoutine),
                ...routineSection(context, data, limit: 3),
                SectionHeader(l.tabHomework),
                ...homeworkSection(context, data, limit: 2),
                if (data.has('notices'))
                  _LatestNotices(
                    key: ValueKey('notices-${data.student!.id}'),
                    studentId: data.student!.id,
                  ),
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
            (id) => HomeworkList(
              key: ValueKey('homework-$id'),
              studentId: id,
              photoSubmissions: data.has('homework_submissions'),
            ),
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
            roleLabel: widget.isStudent ? l.roleStudent : l.roleGuardian,
          ),
        ),
      ],
    );
  }
}

/// A parent's two daily questions, answered at the top on the child's card: is my child in
/// school, and is anything owed? Same sentences as the home-screen widget; each row opens
/// the detail. The ring is this month's attendance.
class _ChildHero extends StatelessWidget {
  const _ChildHero({required this.data});
  final PortalData data;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final child = data.student;
    if (child == null) return const SizedBox.shrink();
    final first = child.name.split(' ').first;
    final soft = Colors.white.withValues(alpha: 0.8);
    void open(Widget screen) => Navigator.of(
      context,
    ).push(MaterialPageRoute<void>(builder: (_) => screen));

    final status = data.todayAttendance;
    final due = data.feesDue;
    final month = data.attendanceMonth;
    final details = [
      if (child.classLabel.isNotEmpty) child.classLabel,
      if (child.rollNo != null) l.rollNumber(child.rollNo!),
    ].join(' · ');
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 2, 16, 4),
      child: BrandPanel(
        key: const Key('child-hero'),
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Row(
              children: [
                ExcludeSemantics(
                  child: CircleAvatar(
                    radius: 26,
                    backgroundColor: Colors.white,
                    child: Text(
                      first.isEmpty
                          ? '?'
                          : first.characters.first.toUpperCase(),
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        color: AppBrand.of(context).deep,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        child.name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: t.titleLarge?.copyWith(color: Colors.white),
                      ),
                      if (details.isNotEmpty)
                        Text(
                          details,
                          style: t.bodyMedium?.copyWith(color: soft),
                        ),
                    ],
                  ),
                ),
                if (month != null && month.percent != null) ...[
                  const SizedBox(width: 8),
                  Semantics(
                    label:
                        '${l.attendanceInMonth(month.month)}: ${month.percent!.round()}%',
                    excludeSemantics: true,
                    child: Column(
                      children: [
                        RingProgress(
                          key: const Key('child-month-ring'),
                          value: month.percent! / 100,
                          label: '${month.percent!.round()}%',
                          size: 58,
                        ),
                        const SizedBox(height: 4),
                        Text(
                          month.month,
                          style: t.labelSmall?.copyWith(color: soft),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
            const SizedBox(height: 14),
            if (data.has('attendance'))
              _HeroRow(
                key: const Key('today-attendance'),
                icon: switch (status) {
                  'present' => Icons.check_circle,
                  'absent' => Icons.cancel,
                  'late' => Icons.schedule,
                  'leave' => Icons.event_busy,
                  _ => Icons.radio_button_unchecked,
                },
                color: status == null ? null : attendanceColor(status),
                text: switch (status) {
                  'present' => l.widgetPresent(first),
                  'absent' => l.widgetAbsent(first),
                  'late' => l.widgetLate(first),
                  'leave' => l.widgetLeave(first),
                  _ => data.isSaturday ? l.widgetDayOff : l.widgetNotMarked,
                },
                onTap: () => open(AttendanceScreen(studentId: child.id)),
              ),
            if (data.has('attendance') && data.has('fees'))
              const SizedBox(height: 8),
            if (data.has('fees'))
              _HeroRow(
                key: const Key('today-fees'),
                icon: due == null ? Icons.verified : Icons.receipt_long,
                color: due == null
                    ? StatusColors.success
                    : (data.feesOverdue
                          ? StatusColors.danger
                          : StatusColors.warning),
                text: due == null
                    ? l.widgetNoFees
                    : (data.feesOverdue
                          ? l.widgetFeesOverdue(due)
                          : l.widgetFeesDue(due)),
                onTap: () => open(FeesScreen(studentId: child.id)),
              ),
          ],
        ),
      ),
    );
  }
}

/// One answer on the child's card: a status dot, the sentence, and a chevron to the detail.
class _HeroRow extends StatelessWidget {
  const _HeroRow({
    super.key,
    required this.icon,
    required this.color,
    required this.text,
    required this.onTap,
  });
  final IconData icon;

  /// The status colour, or null for "not known yet".
  final Color? color;
  final String text;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white.withValues(alpha: 0.12),
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(10, 10, 6, 10),
          child: Row(
            children: [
              Container(
                width: 30,
                height: 30,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: color ?? Colors.white.withValues(alpha: 0.2),
                ),
                child: Icon(icon, size: 18, color: Colors.white),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  text,
                  style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              Icon(
                Icons.chevron_right,
                color: Colors.white.withValues(alpha: 0.7),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The two newest notices for the child's class (or everyone), with "See all".
/// Shows nothing while loading or offline, so it never pushes the day's content around.
class _LatestNotices extends StatefulWidget {
  const _LatestNotices({super.key, required this.studentId});
  final int studentId;

  @override
  State<_LatestNotices> createState() => _LatestNoticesState();
}

class _LatestNoticesState extends State<_LatestNotices> {
  late final Future<List<PortalNotice>> _notices = portalLoad(
    context,
    (c) => c.portalNotices(student: widget.studentId),
  ).then((r) => r.data);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return FutureBuilder<List<PortalNotice>>(
      future: _notices,
      builder: (context, snap) {
        final notices = snap.data ?? const <PortalNotice>[];
        if (notices.isEmpty) return const SizedBox.shrink();
        return Column(
          key: const Key('latest-notices'),
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SectionHeader(
              l.tabNotices,
              actionLabel: l.viewAll,
              onAction: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) =>
                      PortalNoticesScreen(studentId: widget.studentId),
                ),
              ),
            ),
            for (final n in notices.take(2)) PortalNoticeTile(n),
          ],
        );
      },
    );
  }
}
