import '../../widgets/charts.dart';
import 'accounts_screens.dart';
import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;
import 'portal_widgets.dart';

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
          build: (context, data) => LoadView<AccountsOverview>(
            load: () => portalLoad(context, (c) => c.accounts()),
            builder: (context, a) => PortalList(
              children: [
                GreetingCard(user: account, data: data),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
                  child: GridView(
                    gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 2,
                      mainAxisSpacing: 12,
                      crossAxisSpacing: 12,
                      mainAxisExtent: StatTile.heightFor(context),
                    ),
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    children: [
                      StatTile(
                        label: l.collectedToday,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => const CollectionScreen(),
                          ),
                        ),
                        value: a.today,
                        icon: Icons.today,
                        color: StatusColors.success,
                      ),
                      StatTile(
                        label: l.collectedMonth(a.month),
                        value: a.thisMonth,
                        icon: Icons.calendar_month,
                        color: StatusColors.info,
                      ),
                      StatTile(
                        label: l.outstandingDues,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => const DefaultersScreen(),
                          ),
                        ),
                        value: a.outstanding,
                        icon: Icons.warning_amber_outlined,
                        color: StatusColors.warning,
                      ),
                      StatTile(
                        label: l.awaitingApproval,
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => const CollectionScreen(),
                          ),
                        ),
                        value: '${a.pendingApproval}',
                        icon: Icons.hourglass_top,
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          key: const Key('open-defaulters'),
                          icon: const Icon(Icons.warning_amber_outlined),
                          label: Text(l.defaultersTitle),
                          onPressed: () => Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const DefaultersScreen(),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          key: const Key('open-collection'),
                          icon: const Icon(Icons.today_outlined),
                          label: Text(l.collectionTitle),
                          onPressed: () => Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const CollectionScreen(),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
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
                            d.$1.length >= 2
                                ? d.$1.substring(d.$1.length - 2)
                                : d.$1,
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
                                builder: (_) => DefaultersScreen(
                                  classId: c.$4,
                                  className: c.$1,
                                ),
                              ),
                            ),
                            child: InfoRow(
                              '${c.$1} · ${l.studentsCount(c.$3)}',
                              c.$2,
                            ),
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
                          p['paid_bs'],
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
                              style: Theme.of(context).textTheme.labelSmall
                                  ?.copyWith(
                                    color: readableStatus(
                                      context,
                                      StatusColors.warning,
                                    ),
                                  ),
                            ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
        PortalTab(
          label: l.tabProfile,
          icon: Icons.person_outline,
          selectedIcon: Icons.person,
          build: (context, data) => PortalProfileTab(
            user: account,
            data: data,
            roleLabel: l.roleAccountant,
            services: const [],
          ),
        ),
      ],
    );
  }
}
