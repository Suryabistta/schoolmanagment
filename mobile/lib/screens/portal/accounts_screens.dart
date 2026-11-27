import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/skeleton.dart';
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
/// The server searches (name or admission number) and sends 50 at a time; the next 50
/// load as the list nears its end.
class DefaultersScreen extends StatefulWidget {
  const DefaultersScreen({super.key, this.classId, this.className});
  final int? classId;
  final String? className;

  @override
  State<DefaultersScreen> createState() => _DefaultersScreenState();
}

class _DefaultersScreenState extends State<DefaultersScreen> {
  final _search = TextEditingController();
  Timer? _debounce;

  /// The search the list belongs to.
  String _q = '';

  /// Last page received: its total and count cover every match.
  DefaultersList? _summary;
  final _students = <Defaulter>[];
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  Object? _error;

  /// Bumped for each new search, so a late answer to an older one is dropped.
  int _generation = 0;

  @override
  void initState() {
    super.initState();
    _next();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _searchChanged(String v, {bool now = false}) {
    _debounce?.cancel();
    void go() {
      final q = v.trim();
      if (q != _q) _restart(q);
    }

    now ? go() : _debounce = Timer(const Duration(milliseconds: 400), go);
  }

  Future<void> _restart([String? q]) {
    _generation++;
    setState(() {
      _q = q ?? _q;
      _students.clear();
      _page = 0;
      _hasMore = true;
      _loading = false;
      _error = null;
    });
    return _next();
  }

  Future<void> _next() async {
    if (_loading || !_hasMore) return;
    final generation = _generation;
    final q = _q;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await portalLoad(
        context,
        (c) => c.defaulters(classId: widget.classId, q: q, page: _page + 1),
      );
      if (!mounted || generation != _generation) return;
      final list = r.data;
      setState(() {
        _summary = list;
        _page = list.page;
        // An older server ignores the search and sends everyone at once: filter here.
        _students.addAll(list.paged ? list.students : list.matching(q));
        _hasMore = list.hasMore;
      });
    } catch (e) {
      if (mounted && generation == _generation) setState(() => _error = e);
    } finally {
      if (mounted && generation == _generation) {
        setState(() => _loading = false);
      }
    }
  }

  /// Matches of the current search: the server's count, or what was filtered here.
  int get _count => _summary == null
      ? 0
      : (_summary!.paged || _q.isEmpty ? _summary!.count : _students.length);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final summary = _summary;
    final Widget body;
    if (summary == null && _loading) {
      body = const SkeletonList(cards: 4);
    } else if (summary == null) {
      body = ErrorView(error: _error ?? 'error', onRetry: _restart);
    } else if (summary.count == 0 && _q.isEmpty) {
      body = ListView(
        children: [
          EmptyState(
            icon: Icons.verified_outlined,
            title: l.noDefaulters,
            message: l.noDefaultersHint,
          ),
        ],
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _restart,
        child: ListView.builder(
          key: const Key('defaulters-list'),
          padding: listPadding(context, top: 4),
          physics: const AlwaysScrollableScrollPhysics(),
          itemCount: _students.length + 2,
          itemBuilder: (context, i) {
            if (i == 0) return _DefaultersSummary(summary.total, _count);
            final k = i - 1;
            if (k < _students.length) {
              if (k >= _students.length - 5 && _hasMore && !_loading) {
                WidgetsBinding.instance.addPostFrameCallback((_) => _next());
              }
              return _DefaulterCard(_students[k]);
            }
            if (_error != null) {
              return TextButton(
                onPressed: _next,
                child: Text(l.loadMoreFailed),
              );
            }
            if (_loading || _hasMore) {
              return const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              );
            }
            return _students.isEmpty
                ? EmptyView(l.defaultersNoMatch(_q))
                : const SizedBox(height: 24);
          },
        ),
      );
    }
    return AppScaffold(
      title: Text(
        widget.className == null
            ? l.defaultersTitle
            : '${l.defaultersTitle} · ${widget.className}',
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
            child: TextField(
              key: const Key('defaulter-search'),
              controller: _search,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: l.searchNameOrAdmission,
                prefixIcon: const Icon(Icons.search),
                isDense: true,
              ),
              onChanged: _searchChanged,
              onSubmitted: (v) => _searchChanged(v, now: true),
            ),
          ),
          Expanded(child: body),
        ],
      ),
    );
  }
}

/// "Rs. 8,000.00 · 2 students" on top of the list.
class _DefaultersSummary extends StatelessWidget {
  const _DefaultersSummary(this.total, this.count);
  final String total;
  final int count;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      key: const Key('defaulters-summary'),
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
                  total,
                  style: t.titleLarge?.copyWith(fontWeight: FontWeight.w800),
                ),
                Text(l.studentsCount(count), style: t.bodySmall),
              ],
            ),
          ),
        ],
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
        builder: (context, d) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            (_) => Padding(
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
            (_) => AppCard(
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
              (_) => SectionHeader(l.pendingApprovals),
              for (final p in d.pending)
                (_) => SwipeRow(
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
            (_) => SectionHeader(l.recentPayments),
            if (d.payments.isEmpty)
              (_) => EmptyState(
                icon: Icons.receipt_long_outlined,
                title: l.noCollection,
                compact: true,
              )
            else
              for (final p in d.payments) (_) => AppCard(child: _PaymentRow(p)),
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
