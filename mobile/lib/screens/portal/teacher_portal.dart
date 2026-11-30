import 'admin_screens.dart' show StudentDirectory;
import 'gate_screen.dart';
import 'homework_timetable_screens.dart';
import 'package:flutter/material.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/ui.dart';
import 'engagement_screens.dart' show MeetingsScreen;
import 'feature_screens.dart';
import 'leave_screen.dart';
import 'more_screens.dart';
import 'portal_widgets.dart';
import 'sms_screens.dart' show SmsComposeScreen;
import 'staff_checkin.dart';
import 'widget_feed.dart';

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
          largeTitle: true,
          build: (context, data) => PortalList(
            children: [
              GreetingHeader(user: account, data: data),
              // Their own check-in for the day (only when the school has switched it on).
              if (data.has('staff_checkin')) const StaffCheckInCard(),
              // What still needs doing today comes first.
              if (data.has('attendance')) _AttendanceDue(data: data),
              // Daily jobs first; occasional ones end up behind "More".
              QuickActions(
                actions: [
                  if (data.has('chat'))
                    QuickAction(
                      Icons.chat_bubble_outline,
                      l.messagesTitle,
                      () => const MessagesScreen(isTeacher: true),
                      badge: data.unreadMessages,
                    ),
                  // Their own classes' students (no parents' details: that stays with the office).
                  QuickAction(
                    Icons.school_outlined,
                    l.statStudents,
                    () => AppScaffold(
                      title: Text(l.statStudents),
                      body: const StudentDirectory(),
                    ),
                  ),
                  if (data.has('push'))
                    QuickAction(
                      Icons.notification_add_outlined,
                      l.classNoticeTitle,
                      () => const ClassNoticeScreen(),
                    ),
                  // Class teachers: SMS to their own sections' parents.
                  if (data.canSendSms)
                    QuickAction(
                      Icons.sms_outlined,
                      l.smsTitle,
                      () => const SmsComposeScreen(),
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
                  if (data.has('leave'))
                    QuickAction(
                      Icons.event_busy_outlined,
                      l.leaveTitle,
                      () => const LeaveScreen(isStaff: true),
                    ),
                  // Parent–teacher meetings for their own classes.
                  if (data.has('meetings'))
                    QuickAction(
                      Icons.groups_outlined,
                      l.ptmShort,
                      () => const MeetingsScreen(),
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
          largeTitle: true,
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
  const _AttendanceDue({required this.data});

  /// The portal overview: with the roll call it fills the home-screen widget.
  final PortalData data;

  @override
  State<_AttendanceDue> createState() => _AttendanceDueState();
}

class _AttendanceDueState extends State<_AttendanceDue> {
  late Future<Loaded<RollCallSections>> _sections = _load();

  Future<Loaded<RollCallSections>> _load() async {
    final r = await portalLoad(context, (c) => c.rollCallSections());
    // The home-screen widget: next class and messages, and the registers still to take.
    if (mounted) {
      await updateTeacherWidget(context, widget.data, registers: r.data);
    }
    return r;
  }

  @override
  void didUpdateWidget(_AttendanceDue old) {
    super.didUpdateWidget(old);
    // The portal reloaded (pull to refresh, back online): so may the roll call.
    if (!identical(old.data, widget.data)) _sections = _load();
  }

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
