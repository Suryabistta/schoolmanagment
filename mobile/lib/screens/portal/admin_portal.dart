import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../api/api_client.dart' show Loaded;
import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/charts.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import '../school_pages_screen.dart';
import 'accounts_screens.dart';
import 'admin_screens.dart';
import 'engagement_screens.dart'
    show EventRepliesScreen, MeetingsScreen, SlipsAdminScreen;
import 'feature_screens.dart';
import 'fee_collect_screens.dart' show FeeCollectScreen;
import 'gate_screen.dart';
import 'homework_timetable_screens.dart';
import 'leave_screen.dart';
import 'more_screens.dart';
import 'portal_widgets.dart';
import 'sms_screens.dart' show SmsComposeScreen;
import 'staff_checkin.dart';
import 'widget_feed.dart';

/// School administrator: run the school from the phone. Home (today's figures and what
/// needs attention), People (students and staff), Inbox (decisions and follow-ups),
/// Menu (every feature), Profile. Setting things up stays in the web admin panel.
class AdminPortal extends StatefulWidget {
  const AdminPortal({super.key, required this.account});
  final PortalAccount account;

  @override
  State<AdminPortal> createState() => _AdminPortalState();
}

class _AdminPortalState extends State<AdminPortal> {
  /// The last admin home, shared by the tabs (inbox badge, which areas the school uses).
  AdminHome? _home;

  Future<Loaded<AdminHome>> _loadHome(BuildContext context) async {
    final r = await portalLoad(context, (c) => c.adminHome());
    // The same figures on the home-screen widget.
    if (context.mounted) await updateAdminWidget(context, r.data);
    if (mounted) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) setState(() => _home = r.data);
      });
    }
    return r;
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final account = widget.account;
    return PortalShell(
      tabs: [
        PortalTab(
          label: l.tabHome,
          icon: Icons.space_dashboard_outlined,
          selectedIcon: Icons.space_dashboard,
          largeTitle: true,
          build: (context, data) => LoadView<AdminHome>(
            load: () => _loadHome(context),
            builder: (context, h) =>
                _AdminHomeTab(account: account, data: data, home: h),
          ),
        ),
        PortalTab(
          label: l.tabPeople,
          icon: Icons.people_alt_outlined,
          selectedIcon: Icons.people_alt,
          build: (context, data) =>
              PeopleView(showStaff: _home?.uses('staff') ?? true),
        ),
        PortalTab(
          label: l.tabInbox,
          icon: Icons.inbox_outlined,
          selectedIcon: Icons.inbox,
          largeTitle: true,
          badge: (data) => _home?.waiting ?? data.unreadMessages,
          build: (context, data) => LoadView<AdminHome>(
            load: () => _loadHome(context),
            builder: (context, h) => _InboxTab(data: data, home: h),
          ),
        ),
        PortalTab(
          label: l.tabMenu,
          icon: Icons.grid_view_outlined,
          selectedIcon: Icons.grid_view_rounded,
          largeTitle: true,
          build: (context, data) => _MenuTab(data: data, home: _home),
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          largeTitle: true,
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

void _push(BuildContext context, Widget screen) =>
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

/// What each "needs attention" item is called and where it leads.
({IconData icon, String label, Widget Function() screen})? _attention(
  AppLocalizations l,
  AttentionItem a,
) => switch (a.key) {
  'deposits' => (
    icon: Icons.account_balance_outlined,
    label: l.attnDeposits,
    screen: () => const CollectionScreen(),
  ),
  'leave' => (
    icon: Icons.event_busy_outlined,
    label: l.attnLeave,
    screen: () => const LeaveScreen(isStaff: true),
  ),
  'registers' => (
    icon: Icons.fact_check_outlined,
    label: l.attnRegisters,
    screen: () => const SchoolAttendanceScreen(),
  ),
  'marks' => (
    icon: Icons.edit_note,
    label: l.attnMarks,
    screen: () => const MarksEntryScreen(),
  ),
  'messages' => (
    icon: Icons.chat_bubble_outline,
    label: l.attnMessages,
    screen: () => const MessagesScreen(),
  ),
  'admissions' => (
    icon: Icons.how_to_reg_outlined,
    label: l.attnAdmissions,
    screen: () => const InquiriesScreen(type: 'admission'),
  ),
  'contact' => (
    icon: Icons.mail_outline,
    label: l.attnContact,
    screen: () => const InquiriesScreen(type: 'contact'),
  ),
  _ => null,
};

/// Whether the school uses what [a] is about: unread parent messages need the chat module
/// (the server leaves them out then, too).
bool _usesAttention(PortalData? data, AttentionItem a) =>
    a.key != 'messages' || (data?.has('chat') ?? true);

// ---- Home ------------------------------------------------------------------

class _AdminHomeTab extends StatelessWidget {
  const _AdminHomeTab({
    required this.account,
    required this.data,
    required this.home,
  });
  final PortalAccount account;
  final PortalData data;
  final AdminHome home;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final h = home;
    final waiting = [
      for (final a in h.attention)
        if (a.count > 0 && _usesAttention(data, a)) a,
    ];
    final kpis = _kpis(context);
    return PortalList(
      children: [
        GreetingHeader(user: account, data: data),
        if (data.has('staff_checkin')) const StaffCheckInCard(),
        _TodayPanel(home: h),
        if (waiting.isNotEmpty) ...[
          SectionHeader(l.adminNeedsAttention),
          AppGroup(
            indent: 62,
            children: [
              for (final a in waiting)
                if (_attention(l, a) case final item?)
                  MenuRow(
                    key: Key('attention-${a.key}'),
                    icon: item.icon,
                    title: item.label,
                    count: a.count,
                    countColor: a.key == 'registers'
                        ? StatusColors.warning
                        : null,
                    onTap: () => _push(context, item.screen()),
                  ),
            ],
          ),
        ],
        QuickActions(title: l.adminShortcuts, actions: _shortcuts(context)),
        if (kpis.isNotEmpty) ...[
          SectionHeader(l.adminAtAGlance),
          StatGrid(tiles: kpis),
        ],
        ..._charts(context),
      ],
    );
  }

  List<QuickAction> _shortcuts(BuildContext context) {
    final l = AppLocalizations.of(context);
    return [
      if (data.has('attendance'))
        QuickAction(
          Icons.fact_check_outlined,
          l.rollCallTitle,
          () => Scaffold(
            appBar: AppBar(title: Text(l.rollCallTitle)),
            body: const RollCallSectionsView(),
          ),
        ),
      if (data.has('notices'))
        QuickAction(
          Icons.campaign_outlined,
          l.postNoticeTitle,
          () => const PostNoticeScreen(),
        ),
      if (data.has('push'))
        QuickAction(
          Icons.notification_add_outlined,
          l.classNoticeTitle,
          () => const ClassNoticeScreen(),
        ),
      if (data.has('chat'))
        QuickAction(
          Icons.chat_bubble_outline,
          l.messagesTitle,
          () => const MessagesScreen(),
          badge: data.unreadMessages,
        ),
      if (data.has('fees')) ...[
        QuickAction(
          Icons.point_of_sale_outlined,
          l.feeCollectTitle,
          () => const FeeCollectScreen(),
        ),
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
      if (data.has('leave'))
        QuickAction(
          Icons.event_busy_outlined,
          l.leaveTitle,
          () => const LeaveScreen(isStaff: true),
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
    ];
  }

  List<Widget> _kpis(BuildContext context) {
    final l = AppLocalizations.of(context);
    final h = home;
    final att = h.attendance;
    final dues = h.dues;
    String pct(double v) => v.toStringAsFixed(v == v.roundToDouble() ? 0 : 1);
    return [
      if (h.studentsActive != null)
        KpiCard(
          key: const Key('kpi-students'),
          label: l.statStudents,
          value: '${h.studentsActive}',
          icon: Icons.school_outlined,
          caption: [
            if (h.admittedThisYear != null && h.admittedThisYear! > 0)
              l.adminAdmitted(h.admittedThisYear!),
            l.adminGirlsBoys(h.girls, h.boys),
          ].join('\n'),
          onTap: () => _push(
            context,
            AppScaffold(
              title: Text(l.statStudents),
              body: const StudentDirectory(),
            ),
          ),
        ),
      if (att != null)
        KpiCard(
          key: const Key('kpi-attendance'),
          label: l.adminAttendanceToday,
          value: att.percent == null ? '–' : '${pct(att.percent!)}%',
          icon: Icons.fact_check_outlined,
          caption: att.change == null
              ? (att.holiday ??
                    l.adminSectionsMarked(att.sectionsMarked, att.sections))
              : l.adminChange(
                  '${att.change! > 0 ? '+' : ''}${pct(att.change!)}',
                ),
          captionColor: att.change == null
              ? null
              : (att.change! < 0 ? StatusColors.warning : StatusColors.success),
          trend: att.trend.length > 1 ? att.trend : null,
          onTap: () => _push(context, const SchoolAttendanceScreen()),
        ),
      if (h.feesToday != null)
        KpiCard(
          key: const Key('kpi-fees'),
          label: l.collectedToday,
          value: h.feesToday!,
          icon: Icons.payments_outlined,
          caption: h.feesMonth == null || h.feesMonthLabel.isEmpty
              ? l.adminReceipts(h.feeReceipts)
              : l.adminMonthTotal(h.feesMonth!, h.feesMonthLabel),
          trend: h.feeTrend == null || h.feeTrend!.values.length < 2
              ? null
              : h.feeTrend!.values
                    .skip(h.feeTrend!.values.length - 14)
                    .toList(),
          onTap: () => _push(context, const CollectionScreen()),
        ),
      if (dues != null)
        KpiCard(
          key: const Key('kpi-dues'),
          label: l.outstandingDues,
          value: dues.outstanding,
          icon: Icons.account_balance_wallet_outlined,
          caption: l.adminPastDue(dues.overdue),
          captionColor: StatusColors.danger,
          progress: dues.collectedPercent == null
              ? null
              : dues.collectedPercent! / 100,
          onTap: () => _push(context, const DefaultersScreen()),
        ),
    ];
  }

  List<Widget> _charts(BuildContext context) {
    final l = AppLocalizations.of(context);
    final att = home.attendanceTrend;
    final fees = home.feeTrend;
    final rupees = NumberFormat.decimalPattern('en_IN');
    final t = Theme.of(context).textTheme;
    Widget figure(String text) => Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Text(
        text,
        style: t.titleLarge?.copyWith(fontWeight: FontWeight.w800),
      ),
    );
    return [
      if (att != null && att.values.isNotEmpty) ...[
        SectionHeader(l.adminAttendanceChart),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              figure(
                l.adminAverage(
                  (att.values.reduce((a, b) => a + b) / att.values.length)
                      .toStringAsFixed(1),
                ),
              ),
              ColumnChart(
                key: const Key('admin-attendance-chart'),
                max: 100,
                semanticsLabel: l.adminChartSpoken(
                  l.adminAttendanceChart,
                  [
                    for (var i = 0; i < att.values.length; i++)
                      '${att.labels.elementAtOrNull(i) ?? ''}: ${att.values[i].toStringAsFixed(1)}%',
                  ].join(', '),
                ),
                points: [
                  for (var i = 0; i < att.values.length; i++)
                    (
                      att.labels.elementAtOrNull(i) ?? '',
                      att.values[i],
                      '${att.values[i].toStringAsFixed(1)}%',
                    ),
                ],
              ),
            ],
          ),
        ),
      ],
      if (fees != null && fees.values.any((v) => v > 0)) ...[
        SectionHeader(l.adminFeesChart),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (fees.total != null) figure(fees.total!),
              ColumnChart(
                key: const Key('admin-fees-chart'),
                max: fees.values.reduce((a, b) => a > b ? a : b),
                semanticsLabel: l.adminChartSpoken(
                  l.adminFeesChart,
                  [
                    for (var i = 0; i < fees.values.length; i++)
                      if (fees.values[i] > 0)
                        '${fees.labels.elementAtOrNull(i) ?? ''}: ${rupees.format(fees.values[i])}',
                  ].join(', '),
                ),
                points: [
                  for (var i = 0; i < fees.values.length; i++)
                    (
                      (fees.labels.elementAtOrNull(i) ?? '').split(' ').first,
                      fees.values[i],
                      rupees.format(fees.values[i]),
                    ),
                ],
              ),
            ],
          ),
        ),
      ],
    ];
  }
}

/// Today on one brand panel: the attendance ring, how many are present and how many
/// classes are done, then today's collection and what is waiting. Opens school attendance.
class _TodayPanel extends StatelessWidget {
  const _TodayPanel({required this.home});
  final AdminHome home;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final att = home.attendance;
    final soft = Colors.white.withValues(alpha: 0.78);
    final share = att?.percent == null ? null : att!.percent! / 100;
    Widget stat(String label, String value) => Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: t.labelMedium?.copyWith(color: soft),
          ),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: t.titleLarge?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
    final panel = BrandPanel(
      key: const Key('today-panel'),
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (att != null)
            Row(
              children: [
                RingProgress(
                  value: share,
                  label: share == null
                      ? '–'
                      : '${att.percent!.toStringAsFixed(att.percent! >= 99.95 ? 0 : 1)}%',
                  size: 72,
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l.adminAttendanceToday.toUpperCase(),
                        style: t.labelSmall?.copyWith(
                          color: soft,
                          letterSpacing: 0.8,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        att.holiday ??
                            (att.marked == 0
                                ? l.adminNotTakenYet
                                : l.adminPresentOf(att.present, att.marked)),
                        style: t.titleMedium?.copyWith(color: Colors.white),
                      ),
                      if (att.holiday == null)
                        Text(
                          l.adminSectionsMarked(
                            att.sectionsMarked,
                            att.sections,
                          ),
                          style: t.bodySmall?.copyWith(color: soft),
                        ),
                    ],
                  ),
                ),
                Icon(Icons.chevron_right, color: soft),
              ],
            ),
          if (att != null) ...[
            const SizedBox(height: 14),
            Divider(color: Colors.white.withValues(alpha: 0.16), height: 1),
            const SizedBox(height: 12),
          ],
          Row(
            children: [
              if (home.feesToday != null)
                stat(l.collectedToday, home.feesToday!),
              stat(l.adminNeedsAttention, '${home.waiting}'),
            ],
          ),
        ],
      ),
    );
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 2, 16, 4),
      child: att == null
          ? panel
          : Semantics(
              button: true,
              child: GestureDetector(
                onTap: () => _push(context, const SchoolAttendanceScreen()),
                child: panel,
              ),
            ),
    );
  }
}

// ---- Inbox -----------------------------------------------------------------

/// The inbox on its own screen, for a tap on the home-screen widget.
class AdminInboxScreen extends StatelessWidget {
  const AdminInboxScreen({super.key});

  @override
  Widget build(BuildContext context) => AppScaffold(
    body: LoadView<AdminHome>(
      load: () => portalLoad(context, (c) => c.adminHome()),
      builder: (context, h) => _InboxTab(home: h),
    ),
  );
}

class _InboxTab extends StatelessWidget {
  const _InboxTab({this.data, required this.home});
  final PortalData? data;
  final AdminHome home;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    MenuRow? row(String key) {
      final a = home.attention.where((a) => a.key == key).firstOrNull;
      if (a == null || !_usesAttention(data, a)) return null;
      final item = _attention(l, a);
      if (item == null) return null;
      return MenuRow(
        key: Key('inbox-${a.key}'),
        icon: item.icon,
        title: item.label,
        count: a.count,
        countColor: key == 'registers' ? StatusColors.warning : null,
        onTap: () => _push(context, item.screen()),
      );
    }

    final decide = [
      for (final k in ['deposits', 'leave', 'marks']) ?row(k),
    ];
    final follow = [
      for (final k in ['messages', 'admissions', 'contact']) ?row(k),
    ];
    final today = [?row('registers')];
    return PortalList(
      children: [
        LargeTitle(l.tabInbox),
        if (home.waiting == 0)
          EmptyState(
            icon: Icons.task_alt,
            title: l.inboxEmptyTitle,
            message: l.inboxEmptyBody,
            compact: true,
          ),
        if (decide.isNotEmpty)
          AppGroup(title: l.inboxDecide, indent: 62, children: decide),
        if (follow.isNotEmpty)
          AppGroup(title: l.inboxFollowUp, indent: 62, children: follow),
        if (today.isNotEmpty)
          AppGroup(title: l.tabToday, indent: 62, children: today),
      ],
    );
  }
}

// ---- Menu ------------------------------------------------------------------

/// Every feature the school uses, grouped like the web admin's sidebar.
class _MenuTab extends StatelessWidget {
  const _MenuTab({required this.data, required this.home});
  final PortalData data;
  final AdminHome? home;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    bool uses(String m) => home?.uses(m) ?? true;
    MenuRow item(
      String key,
      IconData icon,
      String title,
      Widget Function() screen,
    ) => MenuRow(
      key: Key('menu-$key'),
      icon: icon,
      title: title,
      onTap: () => _push(context, screen()),
    );
    final groups = <(String, List<MenuRow>)>[
      (
        l.menuDaily,
        [
          if (data.has('attendance')) ...[
            item(
              'attendance',
              Icons.insights_outlined,
              l.schoolAttendanceTitle,
              () => const SchoolAttendanceScreen(),
            ),
            item(
              'roll-call',
              Icons.fact_check_outlined,
              l.rollCallTitle,
              () => Scaffold(
                appBar: AppBar(title: Text(l.rollCallTitle)),
                body: const RollCallSectionsView(),
              ),
            ),
            // Waiting requests still reach the Inbox when leave requests are off.
            if (data.has('leave'))
              item(
                'leave',
                Icons.event_busy_outlined,
                l.leaveTitle,
                () => const LeaveScreen(isStaff: true),
              ),
            if (uses('staff'))
              item(
                'staff-attendance',
                Icons.badge_outlined,
                l.checkInStaffTitle,
                () => const StaffAttendanceScreen(),
              ),
          ],
          if (data.has('outpass'))
            item(
              'gate',
              Icons.door_front_door_outlined,
              l.gateTitle,
              () => const GateScreen(),
            ),
          item(
            'calendar',
            Icons.calendar_month_outlined,
            l.calendarTitle,
            () => const CalendarScreen(),
          ),
        ],
      ),
      if (data.has('fees'))
        (
          l.feesTitle,
          [
            item(
              'collect-fee',
              Icons.point_of_sale_outlined,
              l.feeCollectTitle,
              () => const FeeCollectScreen(),
            ),
            item(
              'fee-summary',
              Icons.account_balance_wallet_outlined,
              l.feeSummaryTitle,
              () => const FeeSummaryScreen(),
            ),
            item(
              'collection',
              Icons.today_outlined,
              l.collectionTitle,
              () => const CollectionScreen(),
            ),
            item(
              'defaulters',
              Icons.warning_amber_outlined,
              l.defaultersTitle,
              () => const DefaultersScreen(),
            ),
          ],
        ),
      (
        l.menuAcademics,
        [
          if (data.has('exams'))
            item(
              'marks',
              Icons.edit_note,
              l.marksTitle,
              () => const MarksEntryScreen(),
            ),
          if (data.has('homework'))
            item(
              'homework',
              Icons.menu_book_outlined,
              l.assignHomework,
              () => const AssignHomeworkScreen(),
            ),
          if (data.has('timetable'))
            item(
              'timetable',
              Icons.schedule_outlined,
              l.myTimetable,
              () => const TimetableScreen(mine: true),
            ),
        ],
      ),
      (
        l.menuCommunication,
        [
          if (data.has('chat'))
            item(
              'messages',
              Icons.chat_bubble_outline,
              l.messagesTitle,
              () => const MessagesScreen(),
            ),
          if (data.canSendSms)
            item(
              'sms',
              Icons.sms_outlined,
              l.smsTitle,
              () => const SmsComposeScreen(),
            ),
          if (data.has('notices')) ...[
            item(
              'post-notice',
              Icons.campaign_outlined,
              l.postNoticeTitle,
              () => const PostNoticeScreen(),
            ),
            item(
              'notices',
              Icons.article_outlined,
              l.tabNotices,
              () => const PortalNoticesScreen(),
            ),
          ],
          if (data.has('push'))
            item(
              'class-notice',
              Icons.notification_add_outlined,
              l.classNoticeTitle,
              () => const ClassNoticeScreen(),
            ),
          // Parent engagement: meetings, permission slips, event replies.
          if (data.has('meetings'))
            item(
              'meetings',
              Icons.groups_outlined,
              l.ptmTitle,
              () => const MeetingsScreen(),
            ),
          if (data.has('permission_slips'))
            item(
              'slips',
              Icons.assignment_outlined,
              l.slipTitle,
              () => const SlipsAdminScreen(),
            ),
          if (data.has('event_replies'))
            item(
              'event-replies',
              Icons.event_available_outlined,
              l.rsvpTitle,
              () => const EventRepliesScreen(),
            ),
          if (uses('admissions'))
            item(
              'admissions',
              Icons.how_to_reg_outlined,
              l.admissionInquiriesTitle,
              () => const InquiriesScreen(type: 'admission'),
            ),
          item(
            'contact',
            Icons.mail_outline,
            l.contactMessagesTitle,
            () => const InquiriesScreen(type: 'contact'),
          ),
        ],
      ),
      (
        l.menuWebsite,
        [
          item(
            'site',
            Icons.public,
            l.schoolSite,
            () => const SchoolPagesScreen(),
          ),
          if (data.has('payroll'))
            item(
              'payslips',
              Icons.payments_outlined,
              l.payslipsTitle,
              () => const PayslipsScreen(),
            ),
        ],
      ),
    ];
    return PortalList(
      children: [
        LargeTitle(l.tabMenu),
        for (final g in groups)
          if (g.$2.isNotEmpty)
            AppGroup(title: g.$1, indent: 62, children: g.$2),
        Padding(
          padding: const EdgeInsets.fromLTRB(24, 16, 24, 0),
          child: Text(
            l.adminSetupHint,
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.bodySmall,
          ),
        ),
      ],
    );
  }
}
