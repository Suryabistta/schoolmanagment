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

/// Leave requests. Parents: their child's requests. Staff: their own, plus ones they can decide.
class LeaveScreen extends StatefulWidget {
  const LeaveScreen({super.key, this.studentId, this.isStaff = false});
  final int? studentId;
  final bool isStaff;

  @override
  State<LeaveScreen> createState() => _LeaveScreenState();
}

class _LeaveScreenState extends State<LeaveScreen> {
  int _reload = 0;

  /// From the server: "Request leave" and "Withdraw" show only when this account may use
  /// them (the school can switch leave requests from the app off; waiting ones are still
  /// decided here).
  bool _canRequest = false;

  Future<Loaded<LeaveOverview>> _load() async {
    final r = await portalLoad(
      context,
      (c) => c.leave(student: widget.studentId),
    );
    if (mounted && r.data.canRequest != _canRequest) {
      setState(() => _canRequest = r.data.canRequest);
    }
    return r;
  }

  void _refresh() => setState(() => _reload++);

  /// Runs [action]; true when it went through (the list reloads).
  Future<bool> _run(
    Future<void> Function(ApiClient c) action,
    String done,
  ) async {
    final messenger = ScaffoldMessenger.of(context);
    try {
      await action(context.read<AppState>().client!);
      messenger.showSnackBar(SnackBar(content: Text(done)));
      _refresh();
      return true;
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
      }
      return false;
    }
  }

  Future<void> _request() async {
    final l = AppLocalizations.of(context);
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _LeaveForm(studentId: widget.studentId),
    );
    if (ok == true) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(l.leaveRequested)));
      }
      _refresh();
    }
  }

  /// Asks (with an optional note), then decides. False if cancelled or it failed.
  Future<bool> _decide(LeaveItem item, {required bool approve}) async {
    final l = AppLocalizations.of(context);
    final note = await confirmAction(
      context,
      title: approve
          ? l.leaveApproveConfirm(item.name, item.days)
          : l.leaveRejectConfirm(item.name, item.days),
      message: item.reason,
      confirmLabel: approve ? l.approve : l.reject,
      noteLabel: l.leaveNoteOptional,
      destructive: !approve,
    );
    if (note == null || !mounted) return false;
    return _run(
      (c) => c.decideLeave(
        item.id,
        approve: approve,
        note: note.isEmpty ? null : note,
      ),
      approve ? l.leaveApproved : l.leaveRejected,
    );
  }

  Future<void> _withdraw(LeaveItem item) async {
    final l = AppLocalizations.of(context);
    final ok = await confirmAction(
      context,
      title: l.leaveWithdrawConfirm,
      confirmLabel: l.leaveWithdraw,
      destructive: true,
    );
    if (ok == null || !mounted) return;
    await _run((c) => c.cancelLeave(item.id), l.leaveCancelled);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.leaveTitle),
      body: LoadView<LeaveOverview>(
        key: ValueKey(_reload),
        load: _load,
        builder: (context, data) => LazyList(
          padding: const EdgeInsets.only(bottom: 96),
          rows: [
            if (data.toReview.isNotEmpty) ...[
              (_) => SectionHeader(l.leaveToReview),
              (_) => Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 4),
                child: Text(
                  l.swipeHint,
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
              for (final item in data.toReview)
                (_) => SwipeRow(
                  key: Key('swipe-leave-${item.id}'),
                  id: 'leave-${item.id}',
                  start: SwipeSide(
                    label: l.approve,
                    icon: Icons.check,
                    color: StatusColors.success,
                    onSwipe: () => _decide(item, approve: true),
                  ),
                  end: SwipeSide(
                    label: l.reject,
                    icon: Icons.close,
                    color: StatusColors.danger,
                    onSwipe: () => _decide(item, approve: false),
                  ),
                  child: _LeaveCard(
                    item: item,
                    actions: [
                      OutlinedButton(
                        key: Key('reject-${item.id}'),
                        onPressed: () => _decide(item, approve: false),
                        child: Text(l.reject),
                      ),
                      FilledButton(
                        key: Key('approve-${item.id}'),
                        onPressed: () => _decide(item, approve: true),
                        child: Text(l.approve),
                      ),
                    ],
                  ),
                ),
            ],
            (_) => SectionHeader(widget.isStaff ? l.myLeave : l.leaveRequests),
            if (data.mine.isEmpty)
              (_) => EmptyState(
                icon: Icons.event_busy_outlined,
                title: l.leaveNone,
                compact: true,
              )
            else
              for (final item in data.mine)
                (_) => _LeaveCard(
                  item: item,
                  actions: [
                    if (item.isPending && data.canRequest)
                      TextButton(
                        key: Key('withdraw-${item.id}'),
                        onPressed: () => _withdraw(item),
                        child: Text(l.leaveWithdraw),
                      ),
                  ],
                ),
          ],
        ),
      ),
      bottomNavigationBar: _canRequest
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
                child: AppButton(
                  key: const Key('request-leave'),
                  primary: true,
                  icon: Icons.add,
                  label: l.requestLeave,
                  onPressed: _request,
                ),
              ),
            )
          : null,
    );
  }
}

Color _statusColor(String s) => switch (s) {
  'approved' => StatusColors.success,
  'rejected' => StatusColors.danger,
  'pending' => StatusColors.warning,
  _ => Colors.grey,
};

class _LeaveCard extends StatelessWidget {
  const _LeaveCard({required this.item, this.actions = const []});
  final LeaveItem item;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final label = switch (item.status) {
      'approved' => l.leaveStatusApproved,
      'rejected' => l.leaveStatusRejected,
      'cancelled' => l.leaveStatusCancelled,
      _ => l.leaveStatusPending,
    };
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(item.name, style: t.titleSmall)),
              StatusPill(label, color: _statusColor(item.status)),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '${bsText(context, item.fromBs)}${item.days > 1 ? ' → ${bsText(context, item.toBs)}' : ''} · ${l.daysCount(item.days)}',
            style: t.bodySmall,
          ),
          const SizedBox(height: 8),
          _ExpandableText(item.reason),
          if (item.reviewedBy != null) ...[
            const SizedBox(height: 6),
            Text(
              [
                item.reviewedBy!,
                if (item.reviewNote != null) '“${item.reviewNote}”',
              ].join(' · '),
              style: t.bodySmall,
            ),
          ],
          if (actions.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              alignment: WrapAlignment.end,
              spacing: 8,
              runSpacing: 4,
              children: actions,
            ),
          ],
        ],
      ),
    );
  }
}

class _LeaveForm extends StatefulWidget {
  const _LeaveForm({this.studentId});
  final int? studentId;

  @override
  State<_LeaveForm> createState() => _LeaveFormState();
}

class _LeaveFormState extends State<_LeaveForm> {
  DateTimeRange? _range;
  final _reason = TextEditingController();
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  static String _ymd(DateTime d) =>
      '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

  Future<void> _pick() async {
    final now = DateTime.now();
    final r = await pickBsRange(
      context,
      first: now.subtract(const Duration(days: 7)),
      last: now.add(const Duration(days: 180)),
      initial: _range,
    );
    if (r != null) setState(() => _range = r);
  }

  Future<void> _send() async {
    final l = AppLocalizations.of(context);
    if (_range == null || _reason.text.trim().isEmpty) {
      setState(() => _error = l.leaveFormIncomplete);
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    try {
      await context.read<AppState>().client!.requestLeave(
        student: widget.studentId,
        from: _ymd(_range!.start),
        to: _ymd(_range!.end),
        reason: _reason.text.trim(),
      );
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
    return Padding(
      padding: EdgeInsets.fromLTRB(
        20,
        0,
        20,
        20 + MediaQuery.viewInsetsOf(context).bottom,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l.requestLeave, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 16),
          OutlinedButton.icon(
            key: const Key('leave-dates'),
            icon: const Icon(Icons.date_range),
            label: Text(
              _range == null
                  ? l.leaveChooseDates
                  : '${bsDateLabel(context, _range!.start)} – ${bsDateLabel(context, _range!.end)}',
            ),
            onPressed: _pick,
          ),
          const SizedBox(height: 12),
          TextField(
            key: const Key('leave-reason'),
            controller: _reason,
            maxLength: 500,
            maxLines: 3,
            decoration: InputDecoration(labelText: l.leaveReason),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ),
          AppButton(
            key: const Key('leave-send'),
            primary: true,
            label: l.sendRequest,
            loading: _sending,
            onPressed: _send,
          ),
        ],
      ),
    );
  }
}

/// Long text clipped to three lines; tap to show all of it.
class _ExpandableText extends StatefulWidget {
  const _ExpandableText(this.text);
  final String text;

  @override
  State<_ExpandableText> createState() => _ExpandableTextState();
}

class _ExpandableTextState extends State<_ExpandableText> {
  bool _open = false;

  void _toggle() => setState(() => _open = !_open);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final text = Text(
      widget.text,
      maxLines: _open ? null : 3,
      overflow: _open ? null : TextOverflow.ellipsis,
    );
    return LayoutBuilder(
      builder: (context, box) {
        // Only text that is actually cut off is a button ("Show more" / "Show less").
        final painter = TextPainter(
          text: TextSpan(
            text: widget.text,
            style: DefaultTextStyle.of(context).style,
          ),
          maxLines: 3,
          textDirection: Directionality.of(context),
          textScaler: MediaQuery.textScalerOf(context),
        )..layout(maxWidth: box.maxWidth);
        final long = painter.didExceedMaxLines;
        painter.dispose();
        if (!long) return text;
        return Semantics(
          container: true,
          button: true,
          expanded: _open,
          onTapHint: _open ? l.showLess : l.showMore,
          child: GestureDetector(onTap: _toggle, child: text),
        );
      },
    );
  }
}
