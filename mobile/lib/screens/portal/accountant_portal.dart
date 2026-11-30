import '../../widgets/charts.dart';
import 'accounts_screens.dart';
import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'admin_screens.dart' show StudentDirectory;
import 'fee_collect_screens.dart' show FeeCollectScreen, feeCollections;
import 'feature_screens.dart'
    show portalLoad, PayslipsScreen, PortalNoticesScreen, CalendarScreen;
import 'leave_screen.dart';
import 'portal_widgets.dart';
import 'staff_checkin.dart';

/// Accountant: today's and this month's collections, dues, approvals waiting, recent receipts.
class AccountantPortal extends StatelessWidget {
  const AccountantPortal({super.key, required this.account});
  final PortalAccount account;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PortalShell(
      tabs: [
        PortalTab(
          label: l.feesTitle,
          icon: Icons.account_balance_wallet_outlined,
          selectedIcon: Icons.account_balance_wallet,
          largeTitle: true,
          build: (context, data) => LoadView<AccountsOverview>(
            load: () => portalLoad(context, (c) => c.accounts()),
            // Today's figures move once a fee is collected from the phone.
            reload: feeCollections,
            builder: (context, a) => PortalList(
              children: [
                GreetingHeader(user: account, data: data),
                if (data.has('staff_checkin')) const StaffCheckInCard(),
                // What the server already lets an accountant do: the counter, dues, their
                // own leave and payslips, the school's notices and calendar.
                QuickActions(
                  actions: [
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
                    if (data.has('leave'))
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
                    if (data.has('notices'))
                      QuickAction(
                        Icons.campaign_outlined,
                        l.tabNotices,
                        () => const PortalNoticesScreen(),
                      ),
                    QuickAction(
                      Icons.calendar_month_outlined,
                      l.calendarTitle,
                      () => const CalendarScreen(),
                    ),
                  ],
                ),
                ...accountsSummary(context, a),
              ],
            ),
          ),
        ),
        PortalTab(
          label: l.statStudents,
          icon: Icons.school_outlined,
          selectedIcon: Icons.school,
          // Look a student up and see what they owe (read-only, no parents' details).
          build: (context, data) =>
              const StudentDirectory(key: Key('accountant-students')),
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          largeTitle: true,
          build: (context, data) => PortalProfileTab(
            user: account,
            data: data,
            roleLabel: l.roleAccountant,
          ),
        ),
      ],
    );
  }
}

/// The fee dashboard: what came in today and this month, what is owed and waiting, the last
/// 14 days, dues by class and recent receipts. Shared by the accountant's home and the
/// admin's fee summary.
List<Widget> accountsSummary(BuildContext context, AccountsOverview a) {
  final l = AppLocalizations.of(context);
  return [
    // Tiles open the detail behind each number (collection, defaulters).
    // One per row: rupee amounts are the point of this screen, kept full size.
    StatGrid(
      columns: 1,
      tiles: [
        StatTile(
          key: const Key('open-collection'),
          label: l.collectedToday,
          onTap: () => Navigator.of(context).push(
            MaterialPageRoute<void>(builder: (_) => const CollectionScreen()),
          ),
          value: a.today,
          icon: Icons.today,
          color: StatusColors.success,
        ),
        StatTile(
          label: l.collectedMonth(a.month),
          value: a.thisMonth,
          icon: Icons.calendar_month,
        ),
        StatTile(
          key: const Key('open-defaulters'),
          label: l.outstandingDues,
          onTap: () => Navigator.of(context).push(
            MaterialPageRoute<void>(builder: (_) => const DefaultersScreen()),
          ),
          value: a.outstanding,
          icon: Icons.warning_amber_outlined,
          color: StatusColors.warning,
        ),
        StatTile(
          label: l.awaitingApproval,
          onTap: () => Navigator.of(context).push(
            MaterialPageRoute<void>(builder: (_) => const CollectionScreen()),
          ),
          value: '${a.pendingApproval}',
          icon: Icons.hourglass_top,
        ),
      ],
    ),
    if (a.daily.any((d) => d.$2 > 0)) ...[
      SectionHeader(l.last14Days),
      AppCard(
        child: ColumnChart(
          key: const Key('daily-collection'),
          max: a.daily
              .map((d) => d.$2)
              .reduce((x, y) => x > y ? x : y)
              .toDouble(),
          semanticsLabel: l.last14DaysSpoken(
            a.daily.map((d) => '${d.$1}: ${d.$3}').join(', '),
          ),
          points: [
            for (final d in a.daily)
              (
                d.$1.length >= 2 ? d.$1.substring(d.$1.length - 2) : d.$1,
                d.$2.toDouble(),
                d.$3,
              ),
          ],
        ),
      ),
    ],
    if (a.byClass.isNotEmpty) ...[
      SectionHeader(l.duesByClass),
      AppCard(
        child: Column(
          children: [
            for (final c in a.byClass)
              InkWell(
                key: Key('dues-class-${c.$4}'),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) =>
                        DefaultersScreen(classId: c.$4, className: c.$1),
                  ),
                ),
                child: InfoRow('${c.$1} · ${l.studentsCount(c.$3)}', c.$2),
              ),
          ],
        ),
      ),
    ],
    SectionHeader(l.recentPayments),
    if (a.recent.isEmpty)
      EmptyState(
        icon: Icons.receipt_long_outlined,
        title: l.noPaymentsYet,
        compact: true,
      ),
    for (final p in a.recent)
      AppCard(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: ListTile(
          dense: true,
          title: Text('${p['student'] ?? ''}'),
          subtitle: Text(
            [
              p['receipt_no'],
              p['method'],
              if (p['paid_bs'] is String)
                bsText(context, p['paid_bs'] as String),
            ].whereType<String>().join(' · '),
          ),
          trailing: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${p['amount'] ?? ''}',
                style: Theme.of(context).textTheme.titleSmall,
              ),
              if (p['pending'] == true)
                Text(
                  l.awaitingApproval,
                  style: Theme.of(context).textTheme.labelSmall?.copyWith(
                    color: readableStatus(context, StatusColors.warning),
                  ),
                ),
            ],
          ),
        ),
      ),
  ];
}
