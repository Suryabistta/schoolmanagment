import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/swipe.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

String _digits(String p) => p.replaceAll(RegExp(r'[^\d+]'), '');

/// "Student: …\nAmount: …\nMethod: …" for the approve / reject question.
String paymentDetails(AppLocalizations l, CollectedPayment p) => [
  if ((p.student ?? '').isNotEmpty) '${l.paymentStudentLabel}: ${p.student}',
  '${l.paymentAmountLabel}: ${p.amount}',
  if ((p.method ?? '').isNotEmpty) '${l.paymentMethodLabel}: ${p.method}',
  if ((p.reference ?? '').isNotEmpty)
    '${l.paymentReferenceLabel}: ${p.reference}',
  if ((p.receiptNo ?? '').isNotEmpty)
    '${l.paymentReceiptLabel}: ${p.receiptNo}',
].join('\n');

/// Students with overdue fees, biggest first: call or text the guardian in one tap.
class DefaultersScreen extends StatefulWidget {
  const DefaultersScreen({super.key, this.classId, this.className});
  final int? classId;
  final String? className;

  @override
  State<DefaultersScreen> createState() => _DefaultersScreenState();
}

class _DefaultersScreenState extends State<DefaultersScreen> {
  String _q = '';

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(
        widget.className == null
            ? l.defaultersTitle
            : '${l.defaultersTitle} · ${widget.className}',
      ),
      body: LoadView<DefaultersList>(
        load: () =>
            portalLoad(context, (c) => c.defaulters(classId: widget.classId)),
        builder: (context, list) {
          if (list.students.isEmpty) {
            return EmptyState(
              icon: Icons.verified_outlined,
              title: l.noDefaulters,
              message: l.noDefaultersHint,
            );
          }
          final q = _q.toLowerCase();
          final shown = q.isEmpty
              ? list.students
              : list.students
                    .where(
                      (d) =>
                          d.name.toLowerCase().contains(q) ||
                          (d.className ?? '').toLowerCase().contains(q),
                    )
                    .toList();
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              AppCard(
                child: Row(
                  children: [
                    const IconBadge(
                      Icons.warning_amber_outlined,
                      color: StatusColors.danger,
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            list.total,
                            style: Theme.of(context).textTheme.titleLarge
                                ?.copyWith(fontWeight: FontWeight.w800),
                          ),
                          Text(
                            l.studentsCount(list.count),
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                child: TextField(
                  key: const Key('defaulter-search'),
                  decoration: InputDecoration(
                    hintText: l.searchStudent,
                    prefixIcon: const Icon(Icons.search),
                    isDense: true,
                  ),
                  onChanged: (v) => setState(() => _q = v.trim()),
                ),
              ),
              for (final d in shown) _DefaulterCard(d),
            ],
          );
        },
      ),
    );
  }
}

class _DefaulterCard extends StatelessWidget {
  const _DefaulterCard(this.d);
  final Defaulter d;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final school = context.read<AppState>().school?.name ?? '';
    final late = d.daysOverdue > 30;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(d.name, style: t.titleSmall),
                    Text(
                      [
                        d.className,
                        if (d.rollNo != null) '${l.idCardRoll} ${d.rollNo}',
                      ].whereType<String>().join(' · '),
                      style: t.bodySmall,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              // Long amounts at large font sizes shrink instead of overflowing.
              Flexible(
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.topRight,
                  child: Text(
                    d.due,
                    style: t.titleMedium?.copyWith(
                      color: readableStatus(context, StatusColors.danger),
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              StatusPill(
                l.overdueSince(d.daysOverdue),
                color: late ? StatusColors.danger : StatusColors.warning,
              ),
              if (d.guardian != null)
                StatusPill(
                  d.guardian!,
                  icon: Icons.person_outline,
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
            ],
          ),
          if (d.guardianPhone != null) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    key: Key('call-${d.studentId}'),
                    icon: const Icon(Icons.call_outlined, size: 18),
                    label: Text(l.callGuardian),
                    onPressed: () => openExternal(
                      context,
                      'tel:${_digits(d.guardianPhone!)}',
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    key: Key('sms-${d.studentId}'),
                    icon: const Icon(Icons.sms_outlined, size: 18),
                    label: Text(l.smsGuardian),
                    onPressed: () => openExternal(
                      context,
                      Uri(
                        scheme: 'sms',
                        path: _digits(d.guardianPhone!),
                        queryParameters: {
                          'body': l.feeReminderSms(d.name, d.due, school),
                        },
                      ).toString(),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

/// One day's collection: total, split by method, receipts, and deposits awaiting approval.
class CollectionScreen extends StatefulWidget {
  const CollectionScreen({super.key});

  @override
  State<CollectionScreen> createState() => _CollectionScreenState();
}

class _CollectionScreenState extends State<CollectionScreen> {
  DateTime _day = DateUtils.dateOnly(DateTime.now());
  int _reload = 0;

  bool get _isToday => DateUtils.isSameDay(_day, DateTime.now());

  void _shift(int days) =>
      setState(() => _day = _day.add(Duration(days: days)));

  /// Approve or reject a deposit. Always asks first, showing whose money, how much and the
  /// bank reference (a swipe is easy to make by mistake); approving then also needs the
  /// fingerprint when the app lock is on. True when done, so a swiped row can go.
  Future<bool> _decide(CollectedPayment p, bool approve) async {
    final app = context.read<AppState>();
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final ok = await confirmAction(
      context,
      title: approve
          ? l.approvePaymentConfirm(p.amount, p.student ?? '')
          : l.rejectPaymentConfirm(p.amount, p.student ?? ''),
      message: paymentDetails(l, p),
      confirmLabel: approve ? l.approve : l.reject,
      destructive: !approve,
    );
    if (ok == null) return false;
    if (approve && !await app.confirmIdentity(l.confirmApprovePayment)) {
      return false;
    }
    try {
      await app.client!.decidePayment(p.id, approve: approve);
      messenger.showSnackBar(
        SnackBar(
          content: Text(approve ? l.paymentApproved : l.paymentRejected),
        ),
      );
      if (mounted) setState(() => _reload++);
      return true;
    } catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(
              e is ApiException
                  ? apiErrorText(context, e)
                  : errorText(context, e),
            ),
          ),
        );
      }
      return false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(l.collectionTitle),
      body: LoadView<DayCollection>(
        key: ValueKey('$_day/$_reload'),
        load: () => portalLoad(
          context,
          (c) => c.collections(date: _isToday ? null : _day),
        ),
        builder: (context, d) => ListView(
          padding: listPadding(context, top: 4),
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8),
              child: Row(
                children: [
                  IconButton(
                    key: const Key('collection-prev'),
                    tooltip: l.previousDay,
                    icon: const Icon(Icons.chevron_left),
                    onPressed: () => _shift(-1),
                  ),
                  Expanded(
                    child: Text(
                      bsText(context, d.dateBs),
                      textAlign: TextAlign.center,
                      style: t.titleMedium,
                    ),
                  ),
                  IconButton(
                    key: const Key('collection-next'),
                    tooltip: l.nextDay,
                    icon: const Icon(Icons.chevron_right),
                    onPressed: _isToday ? null : () => _shift(1),
                  ),
                ],
              ),
            ),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    d.total,
                    style: t.headlineSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: readableStatus(context, StatusColors.success),
                    ),
                  ),
                  Text(l.receiptsCount(d.receipts), style: t.bodySmall),
                  if (d.byMethod.isNotEmpty) ...[
                    const Divider(height: 20),
                    for (final m in d.byMethod)
                      InfoRow('${m.$1} · ${m.$3}', m.$2),
                  ],
                ],
              ),
            ),
            if (d.pending.isNotEmpty) ...[
              SectionHeader(l.pendingApprovals),
              for (final p in d.pending)
                SwipeRow(
                  key: Key('swipe-payment-${p.id}'),
                  id: 'payment-${p.id}',
                  start: d.canApprove
                      ? SwipeSide(
                          label: l.approve,
                          icon: Icons.check,
                          color: StatusColors.success,
                          onSwipe: () => _decide(p, true),
                        )
                      : null,
                  end: d.canApprove
                      ? SwipeSide(
                          label: l.reject,
                          icon: Icons.close,
                          color: StatusColors.danger,
                          onSwipe: () => _decide(p, false),
                        )
                      : null,
                  child: AppCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        _PaymentRow(p),
                        if (d.canApprove) ...[
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Expanded(
                                child: OutlinedButton(
                                  key: Key('reject-${p.id}'),
                                  onPressed: () => _decide(p, false),
                                  child: Text(l.reject),
                                ),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: FilledButton(
                                  key: Key('approve-${p.id}'),
                                  onPressed: () => _decide(p, true),
                                  child: Text(l.approve),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
            ],
            SectionHeader(l.recentPayments),
            if (d.payments.isEmpty)
              EmptyState(
                icon: Icons.receipt_long_outlined,
                title: l.noCollection,
                compact: true,
              )
            else
              for (final p in d.payments) AppCard(child: _PaymentRow(p)),
          ],
        ),
      ),
    );
  }
}

class _PaymentRow extends StatelessWidget {
  const _PaymentRow(this.p);
  final CollectedPayment p;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(p.student ?? '', style: t.titleSmall),
              Text(
                [
                  p.receiptNo,
                  p.method,
                  p.reference,
                ].whereType<String>().where((s) => s.isNotEmpty).join(' · '),
                style: t.bodySmall,
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        Flexible(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(p.amount, style: t.titleSmall),
              ),
              if (p.pending)
                Text(
                  l.awaitingApproval,
                  style: t.labelSmall?.copyWith(
                    color: readableStatus(context, StatusColors.warning),
                  ),
                )
              else if (p.approval == 'rejected')
                Text(
                  l.reject,
                  style: t.labelSmall?.copyWith(
                    color: readableStatus(context, StatusColors.danger),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}
