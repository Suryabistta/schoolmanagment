import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

String _targetLabel(AppLocalizations l, String target) => switch (target) {
  'all_guardians' => l.smsTargetAllGuardians,
  'class' => l.smsTargetClass,
  'sections' => l.smsTargetSections,
  'all_staff' => l.smsTargetStaff,
  _ => target,
};

String _purposeLabel(AppLocalizations l, String purpose) => switch (purpose) {
  'emergency' => l.smsPurposeEmergency,
  'fee_due' => l.smsPurposeFeeDue,
  'custom' => l.smsPurposeCustom,
  _ => l.smsPurposeAnnouncement,
};

/// Send an SMS from the phone, with the web composer's rules: school admins text all
/// parents, a whole class, chosen sections or all staff; class teachers the parents of
/// their own sections. The counter under the message shows the SMS parts as it is typed
/// (Nepali text: 70 characters per SMS). Before anything is sent the server states the
/// recipients (repeated numbers removed) and the credits, and the sender confirms.
class SmsComposeScreen extends StatefulWidget {
  const SmsComposeScreen({super.key});

  @override
  State<SmsComposeScreen> createState() => _SmsComposeScreenState();
}

class _SmsComposeScreenState extends State<SmsComposeScreen> {
  final _message = TextEditingController();
  String? _target;
  int? _classId;
  final _sections = <int>{};
  String _purpose = 'announcement';
  bool _busy = false;

  @override
  void dispose() {
    _message.dispose();
    super.dispose();
  }

  String get _text => _message.text.trim();

  bool get _dirty => _text.isNotEmpty;

  List<int> get _sectionIds => _sections.toList()..sort();

  /// How many numbers the choice reaches, from the options: exact for a whole group or one
  /// section; for several sections at most their sum (a parent of two may be counted twice).
  ({int count, bool exact})? _reach(SmsOptions o) {
    final target = o.targets.where((t) => t.value == _target).firstOrNull;
    if (target == null) return null;
    if (target.recipients != null) {
      return (count: target.recipients!, exact: true);
    }
    if (_target == 'class') {
      final c = o.classes.where((c) => c.id == _classId).firstOrNull;
      return c?.recipients == null
          ? null
          : (count: c!.recipients!, exact: true);
    }
    final chosen = o.sections.where((s) => _sections.contains(s.id)).toList();
    if (chosen.isEmpty) return null;
    return (
      count: chosen.fold(0, (n, s) => n + s.recipients),
      exact: chosen.length == 1,
    );
  }

  Future<void> _review(SmsOptions o) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final nav = Navigator.of(context);
    final problem = switch (_target) {
      'class' when _classId == null => l.smsPickClass,
      'sections' when _sections.isEmpty => l.smsPickSection,
      _ when _text.isEmpty => l.smsMessageRequired,
      _ => null,
    };
    if (problem != null) {
      messenger.showSnackBar(SnackBar(content: Text(problem)));
      return;
    }
    final client = context.read<AppState>().client!;
    final target = _target!;
    final text = _text;
    setState(() => _busy = true);
    try {
      final estimate = await client.smsEstimate(
        target: target,
        classId: _classId,
        sectionIds: _sectionIds,
        message: text,
      );
      if (!mounted) return;
      setState(() => _busy = false);
      if (!estimate.canSend) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(o.gatewayReady ? l.smsOverLimit : l.smsNoGateway),
          ),
        );
        return;
      }
      final ok = await confirmAction(
        context,
        title: l.smsConfirmTitle(estimate.recipients),
        message: [
          l.smsConfirmBody(estimate.segments, estimate.credits),
          if (estimate.duplicates > 0) l.smsRepeatsDropped(estimate.duplicates),
          if (estimate.invalid > 0) l.smsInvalidSkipped(estimate.invalid),
          '',
          text,
        ].join('\n'),
        confirmLabel: l.smsSendNow,
      );
      if (ok == null || !mounted) return;
      setState(() => _busy = true);
      final sent = await client.sendSms(
        target: target,
        classId: _classId,
        sectionIds: _sectionIds,
        message: text,
        purpose: _purpose,
        estimate: estimate,
      );
      if (!mounted) return;
      _message.clear();
      messenger.showSnackBar(
        SnackBar(content: Text(l.smsQueued(sent.queued, sent.credits))),
      );
      // Sent: on to the history, where its delivery shows.
      nav.pushReplacement(
        MaterialPageRoute<void>(builder: (_) => const SmsHistoryScreen()),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      messenger.showSnackBar(SnackBar(content: Text(errorText(context, e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PopScope(
      canPop: !_dirty || _busy,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final nav = Navigator.of(context);
        if (await confirmDiscard(context)) nav.pop();
      },
      child: AppScaffold(
        title: Text(l.smsTitle),
        actions: [
          IconButton(
            key: const Key('sms-history'),
            tooltip: l.smsHistoryTitle,
            icon: const Icon(Icons.history),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const SmsHistoryScreen()),
            ),
          ),
        ],
        body: LoadView<SmsOptions>(
          load: () => portalLoad(context, (c) => c.smsOptions()),
          builder: (context, o) => _form(context, o),
        ),
      ),
    );
  }

  Widget _form(BuildContext context, SmsOptions o) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    if (o.targets.isEmpty) {
      return ListView(
        children: [
          EmptyState(icon: Icons.groups_outlined, title: l.smsNoClasses),
        ],
      );
    }
    _target ??= o.targets.first.value;
    if (!o.purposes.contains(_purpose)) _purpose = o.purposes.first;

    final count = o.parts.analyse(_text);
    final chars = _text.runes.length;
    final tooLong = chars > o.maxLength;
    final reach = _reach(o);
    String reachText(int n, bool exact) =>
        exact ? l.smsNumbers(n) : l.smsUpToNumbers(n);

    return ListView(
      padding: listPadding(context, top: 8),
      children: [
        if (!o.gatewayReady)
          AppCard(
            key: const Key('sms-no-gateway'),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const IconBadge(
                  Icons.sms_failed_outlined,
                  color: StatusColors.warning,
                ),
                const SizedBox(width: 12),
                Expanded(child: Text(l.smsNoGateway, style: t.bodyMedium)),
              ],
            ),
          ),
        if (o.testMode)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 4),
            child: Align(
              alignment: Alignment.centerLeft,
              child: StatusPill(
                l.smsTestMode,
                color: StatusColors.info,
                icon: Icons.science_outlined,
              ),
            ),
          ),

        // Who gets it.
        if (o.targets.length > 1)
          AppGroup(
            title: l.smsTo,
            children: [
              for (final target in o.targets)
                ListTile(
                  key: Key('sms-target-${target.value}'),
                  title: Text(_targetLabel(l, target.value)),
                  subtitle: target.recipients == null
                      ? null
                      : Text(l.smsNumbers(target.recipients!)),
                  selected: target.value == _target,
                  trailing: target.value == _target
                      ? Icon(Icons.check, color: scheme.primary)
                      : null,
                  onTap: () => setState(() => _target = target.value),
                ),
            ],
          ),
        if (_target == 'class')
          AppCard(
            child: DropdownButtonFormField<int>(
              key: const Key('sms-class'),
              initialValue: _classId,
              isExpanded: true,
              decoration: InputDecoration(labelText: l.smsClass),
              items: [
                for (final c in o.classes)
                  DropdownMenuItem(
                    value: c.id,
                    child: Text(
                      c.recipients == null
                          ? c.name
                          : '${c.name} · ${l.smsNumbers(c.recipients!)}',
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
              ],
              onChanged: (v) => setState(() => _classId = v),
            ),
          ),
        if (_target == 'sections') ...[
          SectionHeader(o.targets.length > 1 ? l.smsSections : l.smsTo),
          AppCard(
            child: o.sections.isEmpty
                ? Text(l.smsNoClasses, style: t.bodyMedium)
                : Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final s in o.sections)
                        FilterChip(
                          key: Key('sms-section-${s.id}'),
                          label: Text('${s.label} · ${s.recipients}'),
                          selected: _sections.contains(s.id),
                          onSelected: (on) => setState(
                            () => on
                                ? _sections.add(s.id)
                                : _sections.remove(s.id),
                          ),
                        ),
                    ],
                  ),
          ),
        ],

        // The message, with the live SMS count.
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                key: const Key('sms-message'),
                controller: _message,
                minLines: 4,
                maxLines: 8,
                textCapitalization: TextCapitalization.sentences,
                decoration: InputDecoration(
                  labelText: l.smsMessage,
                  alignLabelWithHint: true,
                  errorText: tooLong ? l.smsTooLong(o.maxLength) : null,
                ),
                onChanged: (_) => setState(() {}),
              ),
              const SizedBox(height: 8),
              Text(
                l.smsCounter(chars, o.maxLength, count.parts),
                key: const Key('sms-counter'),
                style: t.labelLarge?.copyWith(
                  color: tooLong ? scheme.error : null,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                count.unicode ? l.smsUnicodeHint : l.smsGsmHint,
                style: t.bodySmall?.copyWith(color: scheme.onSurfaceVariant),
              ),
            ],
          ),
        ),

        SectionHeader(l.smsPurpose),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final p in o.purposes)
                ChoiceChip(
                  key: Key('sms-purpose-$p'),
                  label: Text(_purposeLabel(l, p)),
                  selected: p == _purpose,
                  onSelected: (_) => setState(() => _purpose = p),
                ),
            ],
          ),
        ),

        const SizedBox(height: 8),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              InfoRow(
                l.smsRecipients,
                reach == null ? '–' : reachText(reach.count, reach.exact),
              ),
              InfoRow(
                l.smsEstimatedCredits,
                reach == null || count.parts == 0
                    ? '–'
                    : (reach.exact
                          ? '${reach.count * count.parts}'
                          : '≤ ${reach.count * count.parts}'),
              ),
              const SizedBox(height: 4),
              Text(l.smsLeftToday(o.left, o.limit), style: t.bodySmall),
              if (o.balance != null)
                Text(l.smsBalance(o.balance!), style: t.bodySmall),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          child: AppButton(
            key: const Key('sms-review'),
            primary: true,
            icon: Icons.send_outlined,
            loading: _busy,
            label: l.smsReview,
            onPressed: o.gatewayReady && !tooLong ? () => _review(o) : null,
          ),
        ),
      ],
    );
  }
}

/// Broadcasts sent so far (the school's for admins, a class teacher's own), with how many
/// went out, are still waiting or failed.
class SmsHistoryScreen extends StatelessWidget {
  const SmsHistoryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.smsHistoryTitle),
      body: LoadView<List<SmsBatch>>(
        load: () => portalLoad(context, (c) => c.smsHistory()),
        builder: (context, items) => items.isEmpty
            ? ListView(
                children: [
                  EmptyState(
                    icon: Icons.sms_outlined,
                    title: l.smsHistoryNone,
                    message: l.smsHistoryNoneHint,
                  ),
                ],
              )
            : ListView.builder(
                padding: listPadding(context, top: 4),
                itemCount: items.length,
                itemBuilder: (context, i) => _BatchCard(items[i]),
              ),
      ),
    );
  }
}

class _BatchCard extends StatelessWidget {
  const _BatchCard(this.batch);
  final SmsBatch batch;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final b = batch;
    final failed = b.failed + b.invalid;
    return AppCard(
      key: Key('sms-batch-${b.batchId}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 6,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              StatusPill(_purposeLabel(l, b.purpose)),
              if (b.createdBs.isNotEmpty)
                Text(bsText(context, b.createdBs), style: t.bodySmall),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            b.message,
            maxLines: 4,
            overflow: TextOverflow.ellipsis,
            style: t.bodyMedium,
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              StatusPill(
                l.smsSent(b.sent),
                color: StatusColors.success,
                icon: Icons.check,
              ),
              if (b.pending > 0)
                StatusPill(
                  l.smsWaiting(b.pending),
                  color: StatusColors.warning,
                  icon: Icons.schedule,
                ),
              if (failed > 0)
                StatusPill(
                  l.smsFailed(failed),
                  color: StatusColors.danger,
                  icon: Icons.error_outline,
                ),
              StatusPill(l.smsCredits(b.credits), color: StatusColors.info),
            ],
          ),
          if (b.sentBy != null) ...[
            const SizedBox(height: 6),
            Text(l.smsBy(b.sentBy!), style: t.bodySmall),
          ],
        ],
      ),
    );
  }
}
