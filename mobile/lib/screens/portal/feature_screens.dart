import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/charts.dart';
import '../../widgets/common.dart';
import '../../widgets/documents.dart';
import '../../widgets/ui.dart';
import '../detail_screens.dart' show openEvent;
import 'engagement_screens.dart' show rsvpLabel;

/// Loads portal data. A rejected token (401) is reported by the client itself, which signs
/// only that account out of the phone (see [AppState.sessionExpired]).
Future<Loaded<T>> portalLoad<T>(
  BuildContext context,
  Future<Loaded<T>> Function(ApiClient c) load,
) => load(context.read<AppState>().client!);

Color attendanceColor(String? status) => switch (status) {
  'present' => StatusColors.success,
  'absent' => StatusColors.danger,
  'late' => StatusColors.warning,
  'leave' => StatusColors.info,
  _ => Colors.grey,
};

String attendanceLabel(AppLocalizations l, String? status) => switch (status) {
  'present' => l.statusPresent,
  'absent' => l.statusAbsent,
  'late' => l.statusLate,
  'leave' => l.statusLeave,
  _ => l.notMarked,
};

/// Gate pass kind in the user's language (the server sends `day_outpass`, `homepass` …).
String passTypeLabel(AppLocalizations l, String type) => switch (type) {
  'day_outpass' => l.passTypeDay,
  'homepass' => l.passTypeHome,
  'medical' => l.passTypeMedical,
  'emergency' => l.passTypeEmergency,
  _ => type,
};

/// Gate pass status in the user's language; same words as leave where they mean the same.
String passStatusLabel(AppLocalizations l, String status) => switch (status) {
  'pending' => l.leaveStatusPending,
  'approved' => l.leaveStatusApproved,
  'rejected' => l.leaveStatusRejected,
  'departed' => l.passStatusDeparted,
  'returned' => l.passStatusReturned,
  _ => status,
};

/// "◀ Mangsir 2083 ▶" header for month-based screens.
class MonthBar extends StatelessWidget {
  const MonthBar({super.key, required this.month, required this.onChanged});
  final BsMonth month;
  final ValueChanged<BsMonth> onChanged;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(8, 4, 8, 4),
      child: Row(
        children: [
          IconButton(
            tooltip: l.previousMonth,
            icon: const Icon(Icons.chevron_left),
            onPressed: () => onChanged(month.previous),
          ),
          Expanded(
            child: Text(
              '${month.name} ${month.year}',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
          ),
          IconButton(
            tooltip: l.nextMonth,
            icon: const Icon(Icons.chevron_right),
            onPressed: () => onChanged(month.next),
          ),
        ],
      ),
    );
  }
}

// ---- Attendance (parent) ------------------------------------------------------

class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key, this.studentId});
  final int? studentId;

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  BsMonth? _month;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.attendanceTitle),
      body: LoadView<ChildAttendance>(
        key: ValueKey(_month?.param),
        load: () => portalLoad(
          context,
          (c) => c.childAttendance(student: widget.studentId, month: _month),
        ),
        builder: (context, a) {
          final t = Theme.of(context).textTheme;
          return ListView(
            padding: listPadding(context),
            children: [
              MonthBar(
                month: a.month,
                onChanged: (m) => setState(() => _month = m),
              ),
              AppCard(
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(l.attendanceRate, style: t.bodySmall),
                          const SizedBox(height: 4),
                          Text(
                            a.percent == null
                                ? '–'
                                : '${a.percent!.toStringAsFixed(a.percent! % 1 == 0 ? 0 : 1)}%',
                            style: t.headlineMedium?.copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Flexible(
                      child: Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        alignment: WrapAlignment.end,
                        children: [
                          for (final s in [
                            'present',
                            'absent',
                            'late',
                            'leave',
                          ])
                            if ((a.counts[s] ?? 0) > 0 ||
                                s == 'present' ||
                                s == 'absent')
                              StatusPill(
                                '${attendanceLabel(l, s)} ${a.counts[s] ?? 0}',
                                color: attendanceColor(s),
                              ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              if (a.trend.where((m) => m.$2 != null).length >= 2) ...[
                SectionHeader(l.attendanceTrend),
                AppCard(
                  child: ColumnChart(
                    key: const Key('attendance-trend'),
                    max: 100,
                    target: 75,
                    targetLabel: '75%',
                    semanticsLabel: l.attendanceTrendSpoken(
                      a.trend
                          .map((m) => '${m.$1} ${m.$2?.round() ?? '–'}%')
                          .join(', '),
                    ),
                    points: [
                      for (final m in a.trend)
                        (
                          m.$1.length > 4 ? m.$1.substring(0, 4) : m.$1,
                          m.$2,
                          m.$2 == null ? '–' : '${m.$2!.round()}%',
                        ),
                    ],
                  ),
                ),
              ],
              if (a.days.isEmpty)
                EmptyState(
                  icon: Icons.event_available_outlined,
                  title: l.attendanceNone,
                  compact: true,
                )
              else
                AppCard(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Column(
                    children: [
                      for (var i = 0; i < a.days.length; i++) ...[
                        if (i > 0) const Divider(indent: 16),
                        _DayRow(day: a.days[i]),
                      ],
                    ],
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

class _DayRow extends StatelessWidget {
  const _DayRow({required this.day});
  final AttendanceDay day;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final Widget trailing = day.status != null
        ? StatusPill(
            attendanceLabel(l, day.status),
            color: attendanceColor(day.status),
          )
        : day.holiday != null
        ? StatusPill(
            day.holiday!,
            color: Theme.of(context).colorScheme.outline,
            icon: Icons.beach_access_outlined,
          )
        : Text(l.notMarked, style: t.bodySmall);
    return ListTile(
      dense: true,
      // The month bar above already says the month and year.
      title: Text(
        bsText(context, day.dateBs, pattern: 'd MMMM'),
        style: t.bodyMedium?.copyWith(fontWeight: FontWeight.w600),
      ),
      subtitle: Text(
        [day.dayName, if (day.remark != null) day.remark!].join(' · '),
      ),
      trailing: trailing,
    );
  }
}

// ---- Fees (parent) ------------------------------------------------------------

/// How a fee was paid, in the user's language, with its icon (the API sends the key).
(String, IconData)? paymentMethodLabel(AppLocalizations l, String? method) =>
    switch (method) {
      null || '' => null,
      'cash' => (l.methodCash, Icons.payments_outlined),
      'bank' => (l.methodBank, Icons.account_balance_outlined),
      'cheque' => (l.methodCheque, Icons.receipt_outlined),
      'qr' => (l.methodQr, Icons.qr_code_2),
      'esewa' => ('eSewa', Icons.account_balance_wallet_outlined),
      'khalti' => ('Khalti', Icons.account_balance_wallet_outlined),
      _ => (method, Icons.payments_outlined),
    };

/// A child's fees: what is due, the year so far, and recent receipts. Reloads in place
/// when the app comes back to the front, which is also how the parent returns from the
/// school's eSewa / Khalti page, so a payment shows without pulling to refresh.
class FeesScreen extends StatefulWidget {
  const FeesScreen({super.key, this.studentId});
  final int? studentId;

  @override
  State<FeesScreen> createState() => _FeesScreenState();
}

class _FeesScreenState extends State<FeesScreen> with WidgetsBindingObserver {
  final _reload = ValueNotifier(0);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _reload.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _reload.value++;
  }

  Future<void> _pay(String payUrl) async {
    final l = AppLocalizations.of(context);
    final app = context.read<AppState>();
    if (!await app.confirmIdentity(l.confirmPaymentReason) || !mounted) return;
    // The payment page sends the app to the background; coming back reloads the fees.
    await openExternal(context, payUrl, inApp: true);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final studentId = widget.studentId;
    return AppScaffold(
      title: Text(l.feesTitle),
      body: LoadView<ChildFees>(
        reload: _reload,
        load: () => portalLoad(context, (c) => c.childFees(student: studentId)),
        builder: (context, f) {
          final t = Theme.of(context).textTheme;
          final scheme = Theme.of(context).colorScheme;
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              AppCard(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l.totalDue, style: t.bodySmall),
                    const SizedBox(height: 4),
                    Text(
                      f.totalDueFormatted,
                      style: t.headlineMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                        color: f.totalDue > 0
                            ? scheme.onSurface
                            : StatusColors.success,
                      ),
                    ),
                    if (f.totalDue == 0) ...[
                      const SizedBox(height: 4),
                      Text(
                        l.noDues,
                        style: t.bodyMedium?.copyWith(
                          color: readableStatus(context, StatusColors.success),
                        ),
                      ),
                    ],
                    if (f.advance > 0) ...[
                      const SizedBox(height: 8),
                      Row(
                        key: const Key('fees-advance'),
                        children: [
                          Icon(
                            Icons.savings_outlined,
                            size: 18,
                            color: readableStatus(
                              context,
                              StatusColors.success,
                            ),
                          ),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              l.feesAdvanceHeld(f.advanceText),
                              style: t.bodyMedium,
                            ),
                          ),
                        ],
                      ),
                    ],
                    if (f.payUrl != null) ...[
                      const SizedBox(height: 16),
                      AppButton(
                        key: const Key('pay-online'),
                        primary: true,
                        icon: Icons.account_balance_wallet_outlined,
                        label: l.payOnline,
                        onPressed: () => _pay(f.payUrl!),
                      ),
                      const SizedBox(height: 6),
                      Text(l.payOnlineHint, style: t.bodySmall),
                    ],
                  ],
                ),
              ),
              if (f.yearBilled > 0)
                AppCard(
                  child: Meter(
                    key: const Key('fees-meter'),
                    fraction: f.yearPaid / f.yearBilled,
                    label: l.feesPaidThisYear,
                    valueText: l.feesPaidOf(
                      f.yearPaidFormatted,
                      f.yearBilledFormatted,
                    ),
                  ),
                ),
              if (f.dues.isNotEmpty) ...[
                SectionHeader(l.feesDue),
                for (final d in f.dues)
                  AppCard(
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(d.period, style: t.titleSmall),
                              const SizedBox(height: 2),
                              Text(
                                [
                                  d.invoiceNo,
                                  if (d.dueOnBs != null)
                                    l.dueOn(bsText(context, d.dueOnBs)),
                                ].join(' · '),
                                style: t.bodySmall,
                              ),
                              if (d.fine > 0)
                                Text(
                                  l.includesLateFine,
                                  style: t.bodySmall?.copyWith(
                                    color: readableStatus(
                                      context,
                                      StatusColors.danger,
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(d.dueFormatted, style: t.titleSmall),
                            if (d.isOverdue) ...[
                              const SizedBox(height: 4),
                              StatusPill(l.overdue, color: StatusColors.danger),
                            ],
                          ],
                        ),
                      ],
                    ),
                  ),
              ],
              if (f.payments.isNotEmpty) ...[
                SectionHeader(l.recentPayments),
                AppCard(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Column(
                    children: [
                      for (var i = 0; i < f.payments.length; i++) ...[
                        if (i > 0) const Divider(indent: 16),
                        ListTile(
                          key: Key('receipt-$i'),
                          dense: true,
                          title: Wrap(
                            spacing: 8,
                            runSpacing: 4,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            children: [
                              Text(
                                f.payments[i].amountFormatted,
                                style: t.titleSmall,
                              ),
                              // Sandbox payment: never mistaken for real money.
                              if (f.payments[i].isTest)
                                StatusPill(
                                  l.receiptTest,
                                  key: Key('receipt-test-$i'),
                                  icon: Icons.science_outlined,
                                  color: StatusColors.warning,
                                ),
                            ],
                          ),
                          subtitle: _ReceiptDetails(f.payments[i]),
                          trailing: f.payments[i].isPending
                              ? StatusPill(
                                  l.awaitingApproval,
                                  color: StatusColors.warning,
                                )
                              : f.payments[i].pdfUrl != null
                              ? IconButton(
                                  key: Key('receipt-pdf-$i'),
                                  tooltip: l.downloadReceipt,
                                  icon: const Icon(
                                    Icons.picture_as_pdf_outlined,
                                  ),
                                  onPressed: () => showDocumentActions(
                                    context,
                                    url: f.payments[i].pdfUrl!,
                                    title: l.downloadReceipt,
                                    fileName:
                                        'receipt-${f.payments[i].receiptNo}',
                                  ),
                                )
                              : const Icon(
                                  Icons.check_circle,
                                  color: StatusColors.success,
                                ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}

/// "RC-0099 · 10 Kartik 2083", how it was paid, and any extra kept as advance.
class _ReceiptDetails extends StatelessWidget {
  const _ReceiptDetails(this.r);
  final FeeReceipt r;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final method = paymentMethodLabel(l, r.method);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          [
            r.receiptNo,
            if (r.paidOnBs != null) bsText(context, r.paidOnBs),
          ].where((s) => s.isNotEmpty).join(' · '),
        ),
        if (method != null)
          Row(
            children: [
              Icon(method.$2, size: 14, color: t.bodySmall?.color),
              const SizedBox(width: 4),
              Flexible(child: Text(method.$1, style: t.bodySmall)),
            ],
          ),
        if (r.excess > 0)
          Text(
            l.receiptExcess(formatPaisa(r.excess)),
            style: t.bodySmall?.copyWith(
              color: readableStatus(context, StatusColors.success),
            ),
          ),
      ],
    );
  }
}

// ---- Results (parent) ---------------------------------------------------------

class ResultsScreen extends StatelessWidget {
  const ResultsScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.resultsTitle),
      body: LoadView<List<TermResult>>(
        load: () =>
            portalLoad(context, (c) => c.childResults(student: studentId)),
        builder: (context, terms) => terms.isEmpty
            ? ListView(
                children: [
                  EmptyState(
                    icon: Icons.grading_outlined,
                    title: l.resultsNone,
                    message: l.resultsNoneHint,
                  ),
                ],
              )
            : ListView(
                padding: listPadding(context, top: 4),
                children: [
                  for (final r in terms.reversed) _TermCard(result: r),
                ],
              ),
      ),
    );
  }
}

class _TermCard extends StatelessWidget {
  const _TermCard({required this.result});
  final TermResult result;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final r = result;
    return AppCard(
      padding: EdgeInsets.zero,
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
          title: Text(r.term, style: t.titleSmall),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 6),
            // No grade yet (an elective still to choose): say why, not a red "Grade –".
            child: r.withheld
                ? _WithheldNote(result: r)
                : Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: [
                      StatusPill(
                        '${l.gpa} ${r.gpa?.toStringAsFixed(2) ?? '–'}',
                      ),
                      StatusPill(
                        '${l.grade} ${r.grade}',
                        color: r.passed
                            ? StatusColors.success
                            : StatusColors.danger,
                      ),
                      if (r.rank != null)
                        StatusPill(l.rankN(r.rank!), color: StatusColors.info),
                    ],
                  ),
          ),
          children: [
            if (r.subjects.any((s) => s.percent != null))
              BarList(
                key: const Key('results-bars'),
                max: 100,
                semanticsLabel: l.resultsBySubjectSpoken(
                  r.subjects
                      .map(
                        (s) =>
                            '${s.name} ${s.percent?.round() ?? '–'}% ${s.grade}',
                      )
                      .join(', '),
                ),
                rows: [
                  for (final s in r.subjects)
                    (
                      s.name,
                      s.percent,
                      s.absent
                          ? '${l.statusAbsent} · ${s.grade}'
                          : '${s.percent?.round() ?? '–'}% · ${s.grade}',
                      s.absent || !s.passed,
                    ),
                ],
              )
            else
              for (final s in r.subjects)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 6),
                  child: Row(
                    children: [
                      Expanded(child: Text(s.name, style: t.bodyMedium)),
                      if (s.absent)
                        Text(
                          l.statusAbsent,
                          style: t.bodySmall?.copyWith(
                            color: readableStatus(context, StatusColors.danger),
                          ),
                        ),
                      const SizedBox(width: 12),
                      SizedBox(
                        width: 40,
                        child: Text(
                          s.grade,
                          textAlign: TextAlign.right,
                          style: t.titleSmall?.copyWith(
                            color: s.passed
                                ? null
                                : readableStatus(context, StatusColors.danger),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
            if (r.remark != null) ...[
              const Divider(),
              InfoRow(l.remark, r.remark!),
            ],
            if (r.pdfUrl != null) ...[
              const SizedBox(height: 8),
              AppButton(
                icon: Icons.picture_as_pdf_outlined,
                label: l.downloadReportCard,
                onPressed: () => showDocumentActions(
                  context,
                  url: r.pdfUrl!,
                  title: l.downloadReportCard,
                  fileName: 'report-card-${r.term}',
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// "Result withheld: elective subject not chosen yet", and which groups are missing.
class _WithheldNote extends StatelessWidget {
  const _WithheldNote({required this.result});
  final TermResult result;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final color = readableStatus(context, StatusColors.warning);
    return Column(
      key: const Key('result-withheld'),
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.hourglass_top_outlined, size: 16, color: color),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                l.resultWithheld,
                style: t.bodyMedium?.copyWith(
                  color: color,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
        if (result.missingElectives.isNotEmpty) ...[
          const SizedBox(height: 2),
          Text(
            l.resultMissingElectives(result.missingElectives.join(', ')),
            style: t.bodySmall,
          ),
        ],
      ],
    );
  }
}

// ---- Calendar (everyone) ------------------------------------------------------

class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key});

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  BsMonth? _month;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.calendarTitle),
      body: LoadView<SchoolCalendar>(
        key: ValueKey(_month?.param),
        load: () => portalLoad(context, (c) => c.calendar(month: _month)),
        builder: (context, cal) => ListView(
          padding: listPadding(context),
          children: [
            MonthBar(
              month: cal.month,
              onChanged: (m) => setState(() => _month = m),
            ),
            if (cal.entries.isEmpty)
              EmptyState(
                icon: Icons.event_outlined,
                title: l.calendarNone,
                compact: true,
              )
            else
              for (final e in cal.entries)
                AppCard(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  // An event opens its page (parents reply to it there).
                  onTap: e.kind == 'event' && e.slug != null
                      ? () => openEvent(context, e.slug!)
                      : null,
                  child: ListTile(
                    leading: IconBadge(
                      e.kind == 'event'
                          ? Icons.event_outlined
                          : Icons.beach_access_outlined,
                      color: e.kind == 'event'
                          ? StatusColors.info
                          : StatusColors.warning,
                    ),
                    title: Text(
                      e.title,
                      style: e.cancelled
                          ? const TextStyle(
                              decoration: TextDecoration.lineThrough,
                            )
                          : null,
                    ),
                    subtitle: Text(
                      [
                        bsText(context, e.dateBs),
                        e.kind == 'event' ? l.eventLabel : l.holidayLabel,
                        if (e.location != null) e.location!,
                        if (e.myReply != null)
                          '${l.rsvpYourReply}: ${rsvpLabel(l, e.myReply!)}',
                      ].join(' · '),
                    ),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

// ---- Notices for me / my child's class ----------------------------------------

class PortalNoticesScreen extends StatelessWidget {
  const PortalNoticesScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.tabNotices),
      body: LoadView<List<PortalNotice>>(
        load: () =>
            portalLoad(context, (c) => c.portalNotices(student: studentId)),
        builder: (context, notices) => notices.isEmpty
            ? ListView(
                children: [
                  EmptyState(
                    icon: Icons.campaign_outlined,
                    title: l.noNoticesFound,
                  ),
                ],
              )
            : LazyList(
                padding: listPadding(context, top: 4),
                rows: [for (final n in notices) (_) => PortalNoticeTile(n)],
              ),
      ),
    );
  }
}

/// One class or school notice: pinned/notice icon, who it is for, title and date.
/// Opens the whole notice in a sheet.
class PortalNoticeTile extends StatelessWidget {
  const PortalNoticeTile(this.notice, {super.key});
  final PortalNotice notice;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final n = notice;
    return AppCard(
      onTap: () => openPortalNotice(context, n),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          IconBadge(
            n.isPinned ? Icons.push_pin_outlined : Icons.campaign_outlined,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (n.audience != null) ...[
                  StatusPill(l.forClass(n.audience!), color: StatusColors.info),
                  const SizedBox(height: 6),
                ],
                Text(n.title, style: Theme.of(context).textTheme.titleSmall),
                if (n.publishedBs != null)
                  Text(
                    bsText(context, n.publishedBs),
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// The whole notice in a sheet: audience, title, date, attachment and text.
void openPortalNotice(BuildContext context, PortalNotice n) {
  final l = AppLocalizations.of(context);
  showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (ctx) => DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.7,
      maxChildSize: 0.95,
      builder: (ctx, scroll) => ListView(
        controller: scroll,
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        children: [
          if (n.audience != null)
            Align(
              alignment: Alignment.centerLeft,
              child: StatusPill(
                l.forClass(n.audience!),
                color: StatusColors.info,
              ),
            ),
          const SizedBox(height: 8),
          Text(n.title, style: Theme.of(ctx).textTheme.titleLarge),
          if (n.publishedBs != null)
            Text(
              bsText(ctx, n.publishedBs),
              style: Theme.of(ctx).textTheme.bodySmall,
            ),
          const SizedBox(height: 16),
          if (n.attachmentUrl != null) ...[
            AppButton(
              icon: Icons.attach_file,
              label: l.openAttachment,
              onPressed: () => openExternal(ctx, n.attachmentUrl),
            ),
            const SizedBox(height: 16),
          ],
          HtmlContent(n.contentHtml),
        ],
      ),
    ),
  );
}

// ---- Roll call (teachers, admins) ---------------------------------------------

/// Body of the teacher's Attendance tab: the sections they can mark today.
class RollCallSectionsView extends StatelessWidget {
  const RollCallSectionsView({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return LoadView<RollCallSections>(
      load: () => portalLoad(context, (c) => c.rollCallSections()),
      builder: (context, r) => ListView(
        padding: listPadding(context, top: 4),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 4),
            child: Text(
              bsText(context, r.dateBs),
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ),
          if (r.holiday != null)
            EmptyState(
              icon: Icons.beach_access_outlined,
              title: l.holidayNoAttendance(r.holiday!),
              compact: true,
            ),
          if (r.sections.isEmpty)
            EmptyState(icon: Icons.fact_check_outlined, title: l.rollCallNone)
          else if (r.holiday == null)
            for (final s in r.sections)
              AppCard(
                padding: const EdgeInsets.symmetric(vertical: 4),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) =>
                        RollCallScreen(sectionId: s.id, title: s.name),
                  ),
                ),
                child: ListTile(
                  leading: IconBadge(
                    s.marked >= s.students && s.students > 0
                        ? Icons.task_alt
                        : Icons.fact_check_outlined,
                    color: s.marked >= s.students && s.students > 0
                        ? StatusColors.success
                        : null,
                  ),
                  title: Text(s.name),
                  subtitle: Text(l.markedCount(s.marked, s.students)),
                  trailing: const Icon(Icons.chevron_right),
                ),
              ),
        ],
      ),
    );
  }
}

class RollCallScreen extends StatefulWidget {
  const RollCallScreen({
    super.key,
    required this.sectionId,
    required this.title,
  });
  final int sectionId;
  final String title;

  @override
  State<RollCallScreen> createState() => _RollCallScreenState();
}

class _RollCallScreenState extends State<RollCallScreen> {
  RollCall? _roll;
  bool _saving = false;

  /// Marks changed here and not saved on the server yet (also kept as a draft on the phone).
  bool _dirty = false;

  /// The marks on screen came from a draft left from earlier.
  bool _draftRestored = false;

  /// The last save failed for lack of network: offer to save once it is back.
  bool _waitingForNetwork = false;

  late final AppState _app;

  /// Drafts belong to the account that opened the screen.
  String? _scope;
  int _seenReconnects = 0;

  @override
  void initState() {
    super.initState();
    _app = context.read<AppState>();
    final a = _app.account;
    _scope = a == null ? null : AppState.cacheScopeOf(a);
    _seenReconnects = _app.reconnects;
    _app.addListener(_onAppChanged);
  }

  @override
  void dispose() {
    _app.removeListener(_onAppChanged);
    super.dispose();
  }

  /// Network came back after a failed save: ask whether to save now.
  void _onAppChanged() {
    if (_app.reconnects == _seenReconnects) return;
    _seenReconnects = _app.reconnects;
    if (_waitingForNetwork) Future.microtask(_offerSaveOnline);
  }

  Map<int, String> _statuses(RollCall roll) => {
    for (final s in roll.students)
      if (s.status != null) s.enrollmentId: s.status!,
  };

  /// Puts back marks from a draft of this account, section and day.
  void _restoreDraft(RollCall roll) {
    final scope = _scope;
    if (scope == null) return;
    final draft = _app.drafts.rollCall(scope, widget.sectionId, roll.date);
    if (draft == null) return;
    var changed = false;
    if (!roll.locked && roll.holiday == null) {
      for (final s in roll.students) {
        final v = draft.statuses[s.enrollmentId];
        if (v != null && v != s.status) {
          s.status = v;
          changed = true;
        }
      }
    }
    _dirty = changed;
    _draftRestored = changed;
    // Nothing left to restore (already saved, or the day is locked now): forget it.
    if (!changed) _deleteDraft(roll);
  }

  void _keepDraft() {
    final roll = _roll;
    final scope = _scope;
    if (roll == null || scope == null) return;
    _app.drafts.saveRollCall(
      scope,
      widget.sectionId,
      roll.date,
      _statuses(roll),
    );
  }

  Future<void> _deleteDraft(RollCall roll) async {
    final scope = _scope;
    if (scope != null) {
      await _app.drafts.deleteRollCall(scope, widget.sectionId, roll.date);
    }
  }

  void _mark(void Function() change) {
    setState(() {
      change();
      _dirty = true;
    });
    _keepDraft();
  }

  Future<void> _save() async {
    final roll = _roll;
    if (roll == null || _saving) return;
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final nav = Navigator.of(context);
    // An earlier "no internet" note is out of date now.
    messenger.hideCurrentSnackBar();
    setState(() => _saving = true);
    try {
      final alerted = await _app.client!.saveRollCall(
        widget.sectionId,
        roll.date,
        _statuses(roll),
      );
      await _deleteDraft(roll);
      _dirty = false;
      _waitingForNetwork = false;
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            alerted > 0 ? l.attendanceSavedAlerted(alerted) : l.attendanceSaved,
          ),
        ),
      );
      if (mounted) nav.pop();
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.isOffline) {
        // The draft stays on the phone; saved when the network is back.
        setState(() => _waitingForNetwork = true);
        messenger.showSnackBar(
          SnackBar(
            key: const Key('roll-call-offline'),
            duration: const Duration(seconds: 6),
            content: Text(l.rollCallKeptOffline),
            action: SnackBarAction(label: l.retry, onPressed: _save),
          ),
        );
      } else {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _offerSaveOnline() async {
    if (!mounted || !_waitingForNetwork || _saving) return;
    final l = AppLocalizations.of(context);
    final yes = await showDialog<bool>(
      context: context,
      builder: (d) => AlertDialog(
        icon: const Icon(Icons.cloud_done_outlined, size: 36),
        title: Text(l.backOnline),
        content: Text(l.rollCallBackOnline(widget.title)),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(d, false),
            child: Text(l.later),
          ),
          FilledButton(
            key: const Key('roll-call-save-now'),
            onPressed: () => Navigator.pop(d, true),
            child: Text(l.saveNow),
          ),
        ],
      ),
    );
    if (yes == true && mounted) await _save();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final roll = _roll;
    final unmarked = roll?.students.where((s) => s.status == null).length ?? 0;
    final canEdit = roll != null && !roll.locked && roll.holiday == null;
    return PopScope(
      canPop: !_dirty,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (await confirmDiscard(context) && context.mounted) {
          final r = _roll;
          if (r != null) await _deleteDraft(r);
          _dirty = false;
          if (context.mounted) Navigator.of(context).pop();
        }
      },
      child: AppScaffold(
        title: Text(widget.title),
        actions: [
          if (canEdit)
            TextButton(
              onPressed: () => _mark(() {
                for (final s in roll.students) {
                  s.status ??= 'present';
                }
              }),
              child: Text(l.markAllPresent),
            ),
        ],
        body: LoadView<RollCall>(
          load: () async {
            final r = await portalLoad(
              context,
              (c) => c.rollCall(widget.sectionId),
            );
            _roll = r.data;
            _restoreDraft(r.data);
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (mounted) setState(() {});
            });
            return r;
          },
          builder: (context, _) {
            final r = _roll!;
            return LazyList(
              padding: listPadding(context, top: 4),
              rows: [
                (_) => Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 4),
                  child: Text(
                    bsText(context, r.dateBs),
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
                if (_waitingForNetwork)
                  (_) => _RollCallNote(
                    key: const Key('roll-call-waiting'),
                    icon: Icons.cloud_off,
                    color: StatusColors.warning,
                    text: l.rollCallKeptOffline,
                  )
                else if (_draftRestored && _dirty)
                  (_) => _RollCallNote(
                    key: const Key('roll-call-draft-restored'),
                    icon: Icons.restore,
                    color: StatusColors.info,
                    text: l.draftRestored,
                  ),
                if (r.locked)
                  (_) => EmptyState(
                    icon: Icons.lock_outline,
                    title: l.attendanceLocked,
                    compact: true,
                  ),
                if (r.holiday != null)
                  (_) => EmptyState(
                    icon: Icons.beach_access_outlined,
                    title: l.holidayNoAttendance(r.holiday!),
                    compact: true,
                  ),
                if (r.students.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.groups_outlined,
                    title: l.rollCallNoStudents,
                  ),
                for (final s in r.students)
                  (_) => AppCard(
                    padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            CircleAvatar(
                              radius: 14,
                              child: Text(
                                '${s.rollNo ?? '–'}',
                                style: const TextStyle(fontSize: 12),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                s.name,
                                style: Theme.of(context).textTheme.titleSmall,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          children: [
                            for (final status in [
                              'present',
                              'absent',
                              'late',
                              'leave',
                            ])
                              ChoiceChip(
                                key: Key('roll-${s.enrollmentId}-$status'),
                                label: Text(attendanceLabel(l, status)),
                                selected: s.status == status,
                                selectedColor: attendanceColor(status),
                                labelStyle: TextStyle(
                                  color: s.status == status
                                      ? Colors.white
                                      : null,
                                  fontWeight: FontWeight.w600,
                                ),
                                onSelected: canEdit
                                    ? (_) => _mark(() => s.status = status)
                                    : null,
                              ),
                          ],
                        ),
                      ],
                    ),
                  ),
              ],
            );
          },
        ),
        bottomNavigationBar: canEdit && roll.students.isNotEmpty
            ? SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
                  child: AppButton(
                    key: const Key('save-roll-call'),
                    primary: true,
                    loading: _saving,
                    label: unmarked > 0
                        ? l.unmarkedLeft(unmarked)
                        : l.saveAttendance,
                    onPressed: unmarked > 0 ? null : _save,
                  ),
                ),
              )
            : null,
      ),
    );
  }
}

/// A one-line note above the register (draft restored, waiting for the network).
class _RollCallNote extends StatelessWidget {
  const _RollCallNote({
    super.key,
    required this.icon,
    required this.color,
    required this.text,
  });
  final IconData icon;
  final Color color;
  final String text;

  @override
  Widget build(BuildContext context) {
    final c = readableStatus(context, color);
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 4, 16, 8),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Icon(icon, size: 18, color: c),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              text,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(color: c),
            ),
          ),
        ],
      ),
    );
  }
}

// ---- Transport (parent) -------------------------------------------------------

class TransportScreen extends StatelessWidget {
  const TransportScreen({super.key, this.studentId});
  final int? studentId;

  static String _tel(String p) => 'tel:${p.replaceAll(RegExp(r'[^\d+]'), '')}';

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.transportTitle),
      body: LoadView<ChildTransport>(
        load: () =>
            portalLoad(context, (c) => c.childTransport(student: studentId)),
        builder: (context, t) {
          if (!t.assigned) {
            return ListView(
              children: [
                EmptyState(
                  icon: Icons.directions_bus_outlined,
                  title: l.transportNone,
                  message: l.transportNoneHint,
                ),
              ],
            );
          }
          final text = Theme.of(context).textTheme;
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              AppCard(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const IconBadge(Icons.directions_bus, size: 44),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(t.routeName ?? '', style: text.titleMedium),
                              if (t.routeFrom != null || t.routeTo != null)
                                Text(
                                  [
                                    t.routeFrom,
                                    t.routeTo,
                                  ].whereType<String>().join(' → '),
                                  style: text.bodySmall,
                                ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    if (t.stopName != null) ...[
                      const SizedBox(height: 16),
                      const Divider(),
                      InfoRow(l.busStop, t.stopName!),
                      if (t.pickupTime != null)
                        InfoRow(l.pickupTime, t.pickupTime!),
                      if (t.dropTime != null) InfoRow(l.dropTime, t.dropTime!),
                      if (t.fare != null) InfoRow(l.monthlyFare, t.fare!),
                    ],
                    if (t.busNo != null) InfoRow(l.busNumber, t.busNo!),
                  ],
                ),
              ),
              if (t.driverPhone != null || t.helperPhone != null)
                AppGroup(
                  title: l.contacts,
                  children: [
                    if (t.driverPhone != null)
                      ListTile(
                        leading: const Icon(Icons.call_outlined),
                        title: Text(t.driverName ?? l.driver),
                        subtitle: Text('${l.driver} · ${t.driverPhone}'),
                        onTap: () =>
                            openExternal(context, _tel(t.driverPhone!)),
                      ),
                    if (t.helperPhone != null)
                      ListTile(
                        leading: const Icon(Icons.call_outlined),
                        title: Text(t.helperName ?? l.helper),
                        subtitle: Text('${l.helper} · ${t.helperPhone}'),
                        onTap: () =>
                            openExternal(context, _tel(t.helperPhone!)),
                      ),
                  ],
                ),
            ],
          );
        },
      ),
    );
  }
}

// ---- Library (parent) ---------------------------------------------------------

class LibraryScreen extends StatelessWidget {
  const LibraryScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.libraryTitle),
      body: LoadView<ChildLibrary>(
        load: () =>
            portalLoad(context, (c) => c.childLibrary(student: studentId)),
        builder: (context, lib) => ListView(
          padding: listPadding(context, top: 4),
          children: [
            SectionHeader(l.borrowedBooks),
            if (lib.borrowed.isEmpty)
              EmptyState(
                icon: Icons.local_library_outlined,
                title: l.noBorrowedBooks,
                compact: true,
              )
            else
              for (final b in lib.borrowed) _LoanCard(loan: b),
            if (lib.returned.isNotEmpty) ...[
              SectionHeader(l.returnedBooks),
              for (final b in lib.returned) _LoanCard(loan: b),
            ],
          ],
        ),
      ),
    );
  }
}

class _LoanCard extends StatelessWidget {
  const _LoanCard({required this.loan});
  final LibraryLoan loan;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const IconBadge(Icons.menu_book_outlined),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(loan.title, style: t.titleSmall),
                if (loan.author != null) Text(loan.author!, style: t.bodySmall),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    if (loan.returnedBs != null)
                      StatusPill(
                        l.returnedOn(bsText(context, loan.returnedBs)),
                        color: StatusColors.success,
                      )
                    else if (loan.dueBs != null)
                      StatusPill(
                        l.dueOn(bsText(context, loan.dueBs)),
                        color: loan.overdueDays > 0
                            ? StatusColors.danger
                            : StatusColors.info,
                      ),
                    if (loan.overdueDays > 0)
                      StatusPill(
                        l.overdueDays(loan.overdueDays),
                        color: StatusColors.danger,
                      ),
                    if (loan.fine != null && !loan.finePaid)
                      StatusPill(
                        l.fineAmount(loan.fine!),
                        color: StatusColors.warning,
                      ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ---- Payslips (staff) ---------------------------------------------------------

class PayslipsScreen extends StatelessWidget {
  const PayslipsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.payslipsTitle),
      body: LoadView<MyPayslips>(
        load: () => portalLoad(context, (c) => c.payslips()),
        builder: (context, data) {
          if (!data.linked) {
            return ListView(
              children: [
                EmptyState(icon: Icons.link_off, title: l.staffNotLinked),
              ],
            );
          }
          if (data.payslips.isEmpty) {
            return ListView(
              children: [
                EmptyState(
                  icon: Icons.payments_outlined,
                  title: l.payslipsNone,
                ),
              ],
            );
          }
          final t = Theme.of(context).textTheme;
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              for (final p in data.payslips)
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Theme(
                    data: Theme.of(
                      context,
                    ).copyWith(dividerColor: Colors.transparent),
                    child: ExpansionTile(
                      tilePadding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 4,
                      ),
                      childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                      title: Text(p.month, style: t.titleSmall),
                      subtitle: Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Wrap(
                          spacing: 8,
                          runSpacing: 4,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Text(
                              p.net,
                              style: t.titleMedium?.copyWith(
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            StatusPill(
                              p.paid ? l.paid : l.leaveStatusPending,
                              color: p.paid
                                  ? StatusColors.success
                                  : StatusColors.warning,
                            ),
                          ],
                        ),
                      ),
                      children: [
                        ..._payslipRows(l, p, data.breakdown),
                        const Divider(),
                        InfoRow(l.netPay, p.net),
                        if (p.schoolSsf != null)
                          InfoRow(l.payslipSchoolSsf, p.schoolSsf!),
                        if (p.paidBs != null)
                          InfoRow(l.paidOn, bsText(context, p.paidBs)),
                        if (p.tdsAdjusted)
                          Padding(
                            key: Key('payslip-tds-${p.month}'),
                            padding: const EdgeInsets.only(top: 6),
                            child: Text(
                              l.payslipTdsAdjusted,
                              style: t.bodySmall,
                            ),
                          ),
                        if (p.pdfUrl != null) ...[
                          const SizedBox(height: 8),
                          AppButton(
                            key: Key('payslip-pdf-${p.month}'),
                            icon: Icons.picture_as_pdf_outlined,
                            label: l.downloadPayslip,
                            onPressed: () => showDocumentActions(
                              context,
                              url: p.pdfUrl!,
                              title: '${l.downloadPayslip} · ${p.month}',
                              fileName: 'payslip-${p.month}',
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

/// A payslip's own figures: each allowance under Allowances, each deduction under
/// Deductions. Older servers send no lines: then the payslip's own breakdown, else the
/// one breakdown for all ([fallback]).
List<Widget> _payslipRows(
  AppLocalizations l,
  Payslip p,
  Map<String, String> fallback,
) {
  if (p.lines.isNotEmpty) {
    final earnings = p.lines.where(
      (x) => !x.isDeduction && x.key != 'basic_salary',
    );
    final deductions = p.lines.where((x) => x.isDeduction);
    return [
      InfoRow(l.basicSalary, p.basic),
      InfoRow(l.allowances, p.allowances),
      for (final x in earnings) InfoRow('  ${x.label}', x.formatted),
      if (p.gross != null) InfoRow(l.grossPay, p.gross!),
      InfoRow(l.deductions, '- ${p.deductions}'),
      for (final x in deductions) InfoRow('  ${x.label}', '- ${x.formatted}'),
    ];
  }
  final breakdown = p.breakdown.isNotEmpty ? p.breakdown : fallback;
  return [
    InfoRow(l.basicSalary, p.basic),
    InfoRow(l.allowances, p.allowances),
    for (final e in breakdown.entries) InfoRow('  ${e.key}', e.value),
    if (p.gross != null) InfoRow(l.grossPay, p.gross!),
    InfoRow(l.deductions, '- ${p.deductions}'),
  ];
}

// ---- Assign homework (teachers) -----------------------------------------------

class AssignHomeworkScreen extends StatefulWidget {
  const AssignHomeworkScreen({super.key});

  @override
  State<AssignHomeworkScreen> createState() => _AssignHomeworkScreenState();
}

class _AssignHomeworkScreenState extends State<AssignHomeworkScreen> {
  int? _section;
  int? _subject;
  DateTime _due = DateTime.now().add(const Duration(days: 1));
  final _title = TextEditingController();
  final _description = TextEditingController();
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final l = AppLocalizations.of(context);
    if (_section == null ||
        _subject == null ||
        _title.text.trim().isEmpty ||
        _description.text.trim().isEmpty) {
      setState(() => _error = l.homeworkFormIncomplete);
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    try {
      await context.read<AppState>().client!.assignHomework(
        section: _section!,
        subject: _subject!,
        title: _title.text.trim(),
        description: _description.text.trim(),
        dueOn:
            '${_due.year}-${_due.month.toString().padLeft(2, '0')}-${_due.day.toString().padLeft(2, '0')}',
      );
      messenger.showSnackBar(SnackBar(content: Text(l.homeworkAssigned)));
      nav.pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = apiErrorText(context, e));
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final dirty = _title.text.isNotEmpty || _description.text.isNotEmpty;
    return PopScope(
      canPop: !dirty || _sending,
      onPopInvokedWithResult: (didPop, _) async {
        if (!didPop && await confirmDiscard(context) && context.mounted) {
          _title.clear();
          _description.clear();
          Navigator.of(context).pop();
        }
      },
      child: AppScaffold(
        title: Text(l.assignHomework),
        body: LoadView<List<HomeworkSectionOption>>(
          load: () => portalLoad(context, (c) => c.homeworkOptions()),
          builder: (context, sections) {
            if (sections.isEmpty) {
              return ListView(
                children: [
                  EmptyState(icon: Icons.class_outlined, title: l.rollCallNone),
                ],
              );
            }
            final subjects =
                sections.where((s) => s.id == _section).firstOrNull?.subjects ??
                const <int, String>{};
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
              children: [
                DropdownButtonFormField<int>(
                  isExpanded: true,
                  key: const Key('hw-section'),
                  initialValue: _section,
                  decoration: InputDecoration(labelText: l.classSection),
                  items: [
                    for (final s in sections)
                      DropdownMenuItem(value: s.id, child: Text(s.name)),
                  ],
                  onChanged: (v) => setState(() {
                    _section = v;
                    _subject = null;
                  }),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  isExpanded: true,
                  key: ValueKey('hw-subject-$_section'),
                  initialValue: _subject,
                  decoration: InputDecoration(labelText: l.subject),
                  items: [
                    for (final e in subjects.entries)
                      DropdownMenuItem(value: e.key, child: Text(e.value)),
                  ],
                  onChanged: _section == null
                      ? null
                      : (v) => setState(() => _subject = v),
                ),
                const SizedBox(height: 12),
                TextField(
                  key: const Key('hw-title'),
                  controller: _title,
                  onChanged: (_) => setState(() {}),
                  maxLength: 200,
                  decoration: InputDecoration(labelText: l.homeworkTitle),
                ),
                TextField(
                  key: const Key('hw-description'),
                  controller: _description,
                  onChanged: (_) => setState(() {}),
                  maxLines: 4,
                  maxLength: 5000,
                  decoration: InputDecoration(labelText: l.homeworkDetails),
                ),
                OutlinedButton.icon(
                  icon: const Icon(Icons.event),
                  label: Text(l.dueOn(bsWithAd(context, _due))),
                  onPressed: () async {
                    final d = await pickBsDate(
                      context,
                      first: DateTime.now(),
                      last: DateTime.now().add(const Duration(days: 60)),
                      initial: _due,
                    );
                    if (d != null) setState(() => _due = d);
                  },
                ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      _error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ),
                const SizedBox(height: 16),
                AppButton(
                  key: const Key('hw-send'),
                  primary: true,
                  label: l.assignHomework,
                  loading: _sending,
                  onPressed: _send,
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
