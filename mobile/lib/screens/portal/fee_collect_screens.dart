import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart' show ApiException;
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/documents.dart';
import '../../widgets/ui.dart';
import 'admin_screens.dart' show StudentDirectory;
import 'feature_screens.dart' show portalLoad;

/// Fee collection from the phone (accountants and school admins): pick the student, see what
/// they owe today, take the money, confirm it's you, share the receipt PDF. Never offline:
/// every receipt is numbered and checked by the server (`POST /portal/accounts/collect/{id}`).

/// Goes up by one after each fee collected, so screens showing dues or the day's takings
/// (a student's profile, the accountant's home) reload.
final feeCollections = ValueNotifier<int>(0);

/// A random (version 4) UUID naming one collection. The same id goes with every retry, so
/// the server answers a retry with the receipt it already saved instead of a second one.
String newRequestId([Random? random]) {
  final r = random ?? Random.secure();
  final b = List<int>.generate(16, (_) => r.nextInt(256));
  b[6] = (b[6] & 0x0f) | 0x40;
  b[8] = (b[8] & 0x3f) | 0x80;
  final h = b.map((x) => x.toRadixString(16).padLeft(2, '0')).join();
  return '${h.substring(0, 8)}-${h.substring(8, 12)}-${h.substring(12, 16)}-'
      '${h.substring(16, 20)}-${h.substring(20)}';
}

/// Typed rupees ("1,500.50", Nepali digits too) as paisa, like the server's `Money::parse`;
/// null when it is not an amount.
int? parseRupees(String text) {
  final ascii = text.replaceAllMapped(
    RegExp('[०-९]'),
    (m) => '${m[0]!.codeUnitAt(0) - 0x0966}',
  );
  final m = RegExp(
    r'^(\d{1,10})(?:\.(\d{1,2}))?$',
  ).firstMatch(ascii.replaceAll(RegExp(r'[,\s]'), ''));
  if (m == null) return null;
  return int.parse(m[1]!) * 100 + int.parse((m[2] ?? '0').padRight(2, '0'));
}

/// Paisa as the amount field shows it: 510000 → "5100", 510050 → "5100.50".
String rupeesText(int paisa) => paisa % 100 == 0
    ? '${paisa ~/ 100}'
    : '${paisa ~/ 100}.${(paisa % 100).toString().padLeft(2, '0')}';

/// Opens the collection form for one student (from their profile).
Future<void> openFeeCollectForm(
  BuildContext context, {
  required int studentId,
  required String name,
}) => Navigator.of(context).push(
  MaterialPageRoute<void>(
    builder: (_) =>
        FeeCollectFormScreen(studentId: studentId, studentName: name),
  ),
);

String _methodName(AppLocalizations l, FeeCollectMethod m) => switch (m.value) {
  'cash' => l.feeCollectMethodCash,
  'qr' => l.feeCollectMethodQr,
  'bank' => l.feeCollectMethodBank,
  'cheque' => l.feeCollectMethodCheque,
  _ => m.shortLabel ?? m.label,
};

String _referenceLabel(AppLocalizations l, String method) => switch (method) {
  'bank' => l.feeCollectReferenceBank,
  'cheque' => l.feeCollectReferenceCheque,
  'qr' => l.feeCollectReferenceQr,
  _ => l.paymentReferenceLabel,
};

/// Collect fee, step 1: who is paying (name or admission number search).
class FeeCollectScreen extends StatelessWidget {
  const FeeCollectScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.feeCollectTitle),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 8),
            child: Align(
              alignment: Alignment.centerLeft,
              child: Text(
                l.feeCollectPickStudent,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ),
          ),
          Expanded(
            child: StudentDirectory(
              key: const Key('collect-students'),
              onPick: (s) => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => FeeCollectFormScreen(
                    studentId: s.id,
                    studentName: s.name,
                    fromPicker: true,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Collect fee, step 2: the student's dues today, the amount and how it was paid.
class FeeCollectFormScreen extends StatefulWidget {
  const FeeCollectFormScreen({
    super.key,
    required this.studentId,
    required this.studentName,
    this.fromPicker = false,
  });
  final int studentId;
  final String studentName;

  /// Opened from the student picker ("Collect another" goes back to it).
  final bool fromPicker;

  @override
  State<FeeCollectFormScreen> createState() => _FeeCollectFormScreenState();
}

class _FeeCollectFormScreenState extends State<FeeCollectFormScreen> {
  /// Reloads the dues (e.g. after the server said the cash day is closed).
  final _reload = ValueNotifier<int>(0);

  /// One collection, one id: kept across reloads and retries until a receipt comes back.
  final _requestId = newRequestId();

  @override
  void dispose() {
    _reload.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.feeCollectTitle),
      body: LoadView<FeeCollectDues>(
        load: () =>
            portalLoad(context, (c) => c.feeCollectDues(widget.studentId)),
        reload: _reload,
        builder: (context, d) => _CollectForm(
          dues: d,
          requestId: _requestId,
          fromPicker: widget.fromPicker,
          onReload: () => _reload.value++,
        ),
      ),
    );
  }
}

class _CollectForm extends StatefulWidget {
  const _CollectForm({
    required this.dues,
    required this.requestId,
    required this.fromPicker,
    required this.onReload,
  });
  final FeeCollectDues dues;
  final String requestId;
  final bool fromPicker;
  final VoidCallback onReload;

  @override
  State<_CollectForm> createState() => _CollectFormState();
}

class _CollectFormState extends State<_CollectForm> {
  final _amount = TextEditingController();
  final _reference = TextEditingController();
  final _tendered = TextEditingController();
  late String _method;
  bool _keepAdvance = false;
  bool _waiveFine = false;
  bool _amountEdited = false;
  bool _tried = false;
  bool _sending = false;

  /// The last try never got an answer: the payment may be saved. A retry is safe.
  bool _unsure = false;

  /// The server's 422 messages, by field.
  Map<String, String> _serverErrors = const {};

  FeeCollectDues get d => widget.dues;

  @override
  void initState() {
    super.initState();
    _method = _firstMethod();
    _amount.text = d.totalDue > 0 ? rupeesText(d.totalDue) : '';
  }

  @override
  void didUpdateWidget(covariant _CollectForm old) {
    super.didUpdateWidget(old);
    if (!d.methods.any((m) => m.value == _method) ||
        (_method == 'cash' && d.cashHandedOver && !old.dues.cashHandedOver)) {
      _method = _firstMethod();
    }
    if (!_amountEdited && old.dues.totalDue != d.totalDue) {
      _amount.text = _dueNow > 0 ? rupeesText(_dueNow) : '';
    }
  }

  @override
  void dispose() {
    _amount.dispose();
    _reference.dispose();
    _tendered.dispose();
    super.dispose();
  }

  /// Cash, unless today's cash is already handed over.
  String _firstMethod() {
    final values = [for (final m in d.methods) m.value];
    if (values.contains('cash') && !d.cashHandedOver) return 'cash';
    return values.firstWhere(
      (v) => v != 'cash',
      orElse: () => values.firstOrNull ?? 'cash',
    );
  }

  int get _dueNow => _waiveFine ? d.totalDue - d.fines : d.totalDue;
  int? get _amountPaisa => parseRupees(_amount.text);
  int? get _tenderedPaisa =>
      _tendered.text.trim().isEmpty ? null : parseRupees(_tendered.text);
  FeeCollectMethod? get _methodInfo =>
      d.methods.where((m) => m.value == _method).firstOrNull;
  bool get _isCash => _method == 'cash';
  bool get _needsReference => _methodInfo?.needsReference ?? !_isCash;
  bool get _cashBlocked => _isCash && d.cashHandedOver;
  int get _excess => max(0, (_amountPaisa ?? 0) - _dueNow);

  /// Change to give back, when the cash handed over covers the amount.
  int get _change {
    final amount = _amountPaisa, tendered = _tenderedPaisa;
    if (!_isCash || amount == null || tendered == null) return 0;
    return max(0, tendered - amount);
  }

  bool get _valid {
    final amount = _amountPaisa;
    if (amount == null || amount <= 0 || _cashBlocked) return false;
    if (_needsReference && _reference.text.trim().isEmpty) return false;
    if (_isCash && _tendered.text.trim().isNotEmpty) {
      final tendered = _tenderedPaisa;
      if (tendered == null || tendered < amount) return false;
    }
    return _excess == 0 || _keepAdvance;
  }

  String? _amountError(AppLocalizations l) {
    if (_serverErrors['amount'] != null) return _serverErrors['amount'];
    final amount = _amountPaisa;
    return _tried && (amount == null || amount <= 0)
        ? l.feeCollectAmountInvalid
        : null;
  }

  String? _referenceError(AppLocalizations l) =>
      _serverErrors['reference'] ??
      (_tried && _reference.text.trim().isEmpty
          ? l.feeCollectReferenceRequired
          : null);

  String? _tenderedError(AppLocalizations l) {
    if (_serverErrors['tendered'] != null) return _serverErrors['tendered'];
    if (!_tried || _tendered.text.trim().isEmpty) return null;
    final tendered = _tenderedPaisa;
    if (tendered == null) return l.feeCollectAmountInvalid;
    final amount = _amountPaisa;
    return amount != null && tendered < amount
        ? l.feeCollectTenderedTooLittle
        : null;
  }

  /// A server message for something that has no field of its own (e.g. the cash day closed).
  String? get _otherError => _serverErrors.entries
      .where((e) => !const {'amount', 'reference', 'tendered'}.contains(e.key))
      .map((e) => e.value)
      .firstOrNull;

  void _edited(String field) {
    setState(() {
      if (field == 'amount') _amountEdited = true;
      _serverErrors = {..._serverErrors}..remove(field);
    });
  }

  void _setAmount(int paisa) {
    _amount.text = rupeesText(paisa);
    _edited('amount');
  }

  Future<void> _submit() async {
    final l = AppLocalizations.of(context);
    final app = context.read<AppState>();
    final messenger = ScaffoldMessenger.of(context);
    setState(() {
      _tried = true;
      _serverErrors = const {};
    });
    if (!_valid) return;
    final amount = _amountPaisa!;
    final reference = _needsReference ? _reference.text.trim() : null;
    final tendered = _isCash ? _tenderedPaisa : null;
    final method = _methodInfo;
    final ok = await confirmAction(
      context,
      title: l.feeCollectConfirmTitle(formatPaisa(amount), d.studentName),
      message: [
        '${l.paymentStudentLabel}: ${d.studentName}',
        '${l.paymentAmountLabel}: ${formatPaisa(amount)}',
        if (method != null) '${l.paymentMethodLabel}: ${method.label}',
        if (reference != null) '${l.paymentReferenceLabel}: $reference',
        if (_change > 0) l.feeCollectChangeLine(formatPaisa(_change)),
        if (_excess > 0) l.feeCollectAdvanceKept(formatPaisa(_excess)),
      ].join('\n'),
      confirmLabel: l.feeCollectSubmitPlain,
    );
    if (ok == null || !mounted) return;
    if (!await app.confirmIdentity(l.feeCollectConfirmIdentity)) return;
    if (!mounted) return;
    setState(() => _sending = true);
    try {
      final receipt = await app.client!.collectFee(
        d.studentId,
        requestId: widget.requestId,
        amount: rupeesText(amount),
        method: _method,
        reference: reference,
        tendered: tendered == null ? null : rupeesText(tendered),
        keepAdvance: _excess > 0 && _keepAdvance,
        waiveFine: _waiveFine,
      );
      feeCollections.value++;
      if (!mounted) return;
      setState(() {
        _sending = false;
        _unsure = false;
      });
      await _showReceipt(receipt);
    } on ApiException catch (e) {
      if (!mounted) return;
      final unsure = e.isOffline || (e.status ?? 0) >= 500;
      setState(() {
        _sending = false;
        _unsure = unsure;
        _serverErrors = {
          for (final k in e.errors.keys)
            if (e.fieldError(k) != null) k: e.fieldError(k)!,
        };
      });
      // The dues or the cash day changed meanwhile: show them as they are now.
      if (e.errors.containsKey('method') ||
          e.errors.containsKey('keep_advance')) {
        widget.onReload();
      }
      if (!unsure && e.errors.isEmpty) {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _sending = false;
        _unsure = true;
      });
    }
  }

  Future<void> _showReceipt(FeeCollectReceipt receipt) async {
    final another = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      isDismissible: false,
      enableDrag: false,
      useSafeArea: true,
      builder: (_) => FeeReceiptSheet(receipt: receipt),
    );
    if (!mounted) return;
    final nav = Navigator.of(context);
    if (another == true) {
      if (widget.fromPicker) {
        nav.pop();
      } else {
        nav.pushReplacement(
          MaterialPageRoute<void>(builder: (_) => const FeeCollectScreen()),
        );
      }
      return;
    }
    nav.pop();
    if (widget.fromPicker) nav.pop();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final amount = _amountPaisa;
    final method = _methodInfo;
    final oldest = d.dues.firstOrNull;
    final chips = <(Key, String, int)>[
      if (_dueNow > 0)
        (
          const Key('collect-chip-all'),
          l.feeCollectChipAll(formatPaisa(_dueNow)),
          _dueNow,
        ),
      if (oldest != null && d.dues.length > 1)
        (
          const Key('collect-chip-oldest'),
          l.feeCollectChipOldest(
            formatPaisa(_waiveFine ? oldest.due - oldest.fine : oldest.due),
          ),
          _waiveFine ? oldest.due - oldest.fine : oldest.due,
        ),
    ];
    // Rupees, in English or Nepali digits.
    final money = [FilteringTextInputFormatter.allow(RegExp('[0-9०-९.,]'))];
    return ListView(
      key: const Key('collect-form'),
      physics: const AlwaysScrollableScrollPhysics(),
      padding: listPadding(context, top: 4),
      children: [
        _DuesPanel(dues: d, dueNow: _dueNow, fineWaived: _waiveFine),
        if (d.pending.isNotEmpty) _PendingCard(d.pending),
        if (d.dues.isNotEmpty) ...[
          SectionHeader(l.feeCollectDuesTitle),
          AppCard(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Column(
              children: [
                for (var i = 0; i < d.dues.length; i++) ...[
                  if (i > 0) const Divider(indent: 16),
                  _DueRow(d.dues[i]),
                ],
              ],
            ),
          ),
        ],
        SectionHeader(l.feeCollectAmountTitle),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                key: const Key('collect-amount'),
                controller: _amount,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                inputFormatters: money,
                style: t.titleLarge?.copyWith(fontWeight: FontWeight.w700),
                decoration: InputDecoration(
                  labelText: l.feeCollectAmountLabel,
                  prefixText: 'रु ',
                  errorText: _amountError(l),
                  errorMaxLines: 3,
                ),
                onChanged: (_) => _edited('amount'),
              ),
              if (chips.isNotEmpty) ...[
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final c in chips)
                      ChoiceChip(
                        key: c.$1,
                        label: Text(
                          c.$2,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        selected: amount == c.$3,
                        onSelected: (_) => _setAmount(c.$3),
                      ),
                  ],
                ),
              ],
              if (d.canWaiveFine && d.fines > 0)
                SwitchListTile(
                  key: const Key('collect-waive-fine'),
                  contentPadding: EdgeInsets.zero,
                  title: Text(l.feeCollectWaiveFine(d.finesFormatted)),
                  value: _waiveFine,
                  onChanged: (v) => setState(() {
                    final wasAll = amount == _dueNow;
                    _waiveFine = v;
                    if (wasAll || !_amountEdited) {
                      _amount.text = _dueNow > 0 ? rupeesText(_dueNow) : '';
                    }
                  }),
                ),
              if (_excess > 0)
                SwitchListTile(
                  key: const Key('collect-keep-advance'),
                  contentPadding: EdgeInsets.zero,
                  title: Text(l.feeCollectKeepAdvance(formatPaisa(_excess))),
                  subtitle: Text(
                    l.feeCollectKeepAdvanceHint,
                    style: _tried && !_keepAdvance
                        ? t.bodySmall?.copyWith(
                            color: Theme.of(context).colorScheme.error,
                          )
                        : null,
                  ),
                  value: _keepAdvance,
                  onChanged: (v) => setState(() => _keepAdvance = v),
                ),
            ],
          ),
        ),
        SectionHeader(l.feeCollectMethodTitle),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (d.methods.isNotEmpty)
                AppSegmented<String>(
                  key: const Key('collect-method'),
                  segments: {
                    for (final m in d.methods) m.value: _methodName(l, m),
                  },
                  selected: _method,
                  onChanged: (v) => setState(() {
                    _method = v;
                    _serverErrors = {..._serverErrors}
                      ..remove('method')
                      ..remove('reference');
                  }),
                ),
              if (method != null) ...[
                const SizedBox(height: 8),
                Text(method.label, style: t.bodySmall),
              ],
              if (_cashBlocked)
                _Note(
                  key: const Key('collect-cash-closed'),
                  icon: Icons.lock_clock_outlined,
                  color: StatusColors.danger,
                  text: l.feeCollectCashHandedOver,
                )
              else if (method?.needsApproval ?? false)
                _Note(
                  key: const Key('collect-needs-approval'),
                  icon: Icons.hourglass_top,
                  color: StatusColors.warning,
                  text: l.feeCollectNeedsApproval,
                ),
              if (_needsReference) ...[
                const SizedBox(height: 12),
                TextField(
                  key: const Key('collect-reference'),
                  controller: _reference,
                  maxLength: 100,
                  textInputAction: TextInputAction.done,
                  decoration: InputDecoration(
                    labelText: _referenceLabel(l, _method),
                    errorText: _referenceError(l),
                    errorMaxLines: 3,
                    counterText: '',
                  ),
                  onChanged: (_) => _edited('reference'),
                ),
              ],
              if (_isCash && !_cashBlocked) ...[
                const SizedBox(height: 12),
                TextField(
                  key: const Key('collect-tendered'),
                  controller: _tendered,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  inputFormatters: money,
                  decoration: InputDecoration(
                    labelText: l.feeCollectTendered,
                    prefixText: 'रु ',
                    errorText: _tenderedError(l),
                    errorMaxLines: 3,
                  ),
                  onChanged: (_) => _edited('tendered'),
                ),
                if (_change > 0)
                  Padding(
                    key: const Key('collect-change'),
                    padding: const EdgeInsets.only(top: 12),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(l.feeCollectChange, style: t.bodyLarge),
                        ),
                        const SizedBox(width: 8),
                        Flexible(
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: Alignment.centerRight,
                            child: Text(
                              formatPaisa(_change),
                              style: t.titleLarge?.copyWith(
                                fontWeight: FontWeight.w800,
                                color: readableStatus(
                                  context,
                                  StatusColors.success,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ],
          ),
        ),
        if (_unsure)
          AppCard(
            key: const Key('collect-unsure'),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  Icons.wifi_off_rounded,
                  color: readableStatus(context, StatusColors.warning),
                ),
                const SizedBox(width: 12),
                Expanded(child: Text(l.feeCollectUnsure, style: t.bodyMedium)),
              ],
            ),
          ),
        if (_otherError != null)
          Padding(
            key: const Key('collect-error'),
            padding: const EdgeInsets.fromLTRB(20, 10, 20, 0),
            child: Text(
              _otherError!,
              style: t.bodyMedium?.copyWith(
                color: Theme.of(context).colorScheme.error,
              ),
            ),
          ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
          child: AppButton(
            key: const Key('collect-submit'),
            primary: true,
            loading: _sending,
            icon: _unsure ? Icons.refresh : Icons.check_rounded,
            label: _unsure
                ? l.feeCollectRetry
                : (amount != null && amount > 0
                      ? l.feeCollectSubmit(formatPaisa(amount))
                      : l.feeCollectSubmitPlain),
            onPressed: _cashBlocked ? null : _submit,
          ),
        ),
      ],
    );
  }
}

/// The student and what they owe today, on the school's colour.
class _DuesPanel extends StatelessWidget {
  const _DuesPanel({
    required this.dues,
    required this.dueNow,
    required this.fineWaived,
  });
  final FeeCollectDues dues;
  final int dueNow;
  final bool fineWaived;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    const white = Colors.white;
    final soft = Colors.white.withValues(alpha: 0.8);
    final details = [
      dues.className,
      if (dues.rollNo != null) '${l.idCardRoll} ${dues.rollNo}',
      dues.admissionNo,
    ].whereType<String>().join(' · ');
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 4),
      child: BrandPanel(
        key: const Key('collect-dues-panel'),
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              dues.studentName,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: t.titleMedium?.copyWith(
                color: white,
                fontWeight: FontWeight.w700,
              ),
            ),
            if (details.isNotEmpty)
              Text(details, style: t.bodySmall?.copyWith(color: soft)),
            const SizedBox(height: 14),
            Text(
              l.feeCollectDueToday,
              style: t.labelMedium?.copyWith(color: soft),
            ),
            FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: Text(
                dueNow > 0 ? formatPaisa(dueNow) : l.nothingOwed,
                key: const Key('collect-due-total'),
                style: t.headlineMedium?.copyWith(
                  color: white,
                  fontWeight: FontWeight.w800,
                  fontFeatures: const [FontFeature.tabularFigures()],
                ),
              ),
            ),
            if (dues.fines > 0 && !fineWaived)
              Text(
                l.feeCollectIncludesFine(dues.finesFormatted),
                style: t.bodySmall?.copyWith(color: soft),
              ),
            if (dues.totalDue == 0)
              Text(
                l.feeCollectNothingDueHint,
                style: t.bodySmall?.copyWith(color: soft),
              ),
            if (dues.advance > 0) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.savings_outlined, size: 18, color: white),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      l.feesAdvanceHeld(dues.advanceFormatted),
                      style: t.bodyMedium?.copyWith(color: white),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Money already handed in for this student and waiting for approval: check it first.
class _PendingCard extends StatelessWidget {
  const _PendingCard(this.pending);
  final List<CollectedPayment> pending;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      key: const Key('collect-pending'),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const IconBadge(Icons.hourglass_top, color: StatusColors.warning),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.feeCollectPendingTitle, style: t.titleSmall),
                for (final p in pending)
                  Text(
                    [
                      p.amount,
                      p.method,
                      p.receiptNo,
                      if (p.paidBs != null) bsText(context, p.paidBs),
                    ].whereType<String>().join(' · '),
                    style: t.bodyMedium,
                  ),
                const SizedBox(height: 2),
                Text(l.feeCollectPendingHint, style: t.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _DueRow extends StatelessWidget {
  const _DueRow(this.due);
  final FeeCollectDue due;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final details = [
      due.invoiceNo,
      if (due.dueOnBs != null) l.dueOn(bsText(context, due.dueOnBs)),
    ].whereType<String>().join(' · ');
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 3,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(due.period, style: t.titleSmall),
                if (details.isNotEmpty) Text(details, style: t.bodySmall),
                if (due.fineFormatted != null)
                  Text(
                    l.feeCollectIncludesFine(due.fineFormatted!),
                    style: t.bodySmall?.copyWith(
                      color: readableStatus(context, StatusColors.danger),
                    ),
                  ),
                if (due.isLibraryFine) ...[
                  const SizedBox(height: 4),
                  StatusPill(
                    l.feeCollectLibraryFine,
                    icon: Icons.menu_book_outlined,
                    color: StatusColors.info,
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            flex: 2,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerRight,
                  child: Text(due.dueFormatted, style: t.titleSmall),
                ),
                if (due.isOverdue) ...[
                  const SizedBox(height: 4),
                  StatusPill(l.overdue, color: StatusColors.danger),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// A line of context under the payment method (approval needed, cash day closed).
class _Note extends StatelessWidget {
  const _Note({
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
    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: c),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              text,
              style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: c),
            ),
          ),
        ],
      ),
    );
  }
}

/// Collect fee, done: a big tick, the receipt number, share the PDF, or collect another.
/// Pops true for "Collect another", false for "Done".
class FeeReceiptSheet extends StatelessWidget {
  const FeeReceiptSheet({super.key, required this.receipt});
  final FeeCollectReceipt receipt;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final color = receipt.pending ? StatusColors.warning : StatusColors.success;
    final who = [
      receipt.studentName,
      receipt.className,
    ].whereType<String>().where((s) => s.isNotEmpty).join(' · ');
    return SingleChildScrollView(
      key: const Key('collect-receipt'),
      padding: const EdgeInsets.fromLTRB(24, 28, 24, 16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(
            child: Container(
              width: 88,
              height: 88,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: color.withValues(alpha: 0.14),
              ),
              child: Icon(
                receipt.pending
                    ? Icons.hourglass_top_rounded
                    : Icons.check_rounded,
                size: 56,
                color: readableStatus(context, color),
                semanticLabel: receipt.pending
                    ? l.feeCollectSuccessPending
                    : l.feeCollectSuccess,
              ),
            ),
          ),
          const SizedBox(height: 14),
          Text(
            receipt.pending ? l.feeCollectSuccessPending : l.feeCollectSuccess,
            textAlign: TextAlign.center,
            style: t.titleLarge,
          ),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(
              receipt.amount,
              style: t.headlineMedium?.copyWith(
                fontWeight: FontWeight.w800,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ),
          Text(
            l.feeCollectReceiptNo(receipt.receiptNo),
            key: const Key('collect-receipt-no'),
            textAlign: TextAlign.center,
            style: t.titleSmall,
          ),
          if (who.isNotEmpty)
            Text(who, textAlign: TextAlign.center, style: t.bodySmall),
          if (receipt.change != null) ...[
            const SizedBox(height: 14),
            Center(
              child: StatusPill(
                l.feeCollectGiveChange(receipt.change!),
                icon: Icons.payments_outlined,
                color: StatusColors.success,
              ),
            ),
          ],
          if (receipt.pending) ...[
            const SizedBox(height: 10),
            Text(
              l.feeCollectNeedsApproval,
              textAlign: TextAlign.center,
              style: t.bodyMedium,
            ),
          ] else if (receipt.advanceKept != null) ...[
            const SizedBox(height: 10),
            Text(
              l.feeCollectAdvanceKept(receipt.advanceKept!),
              textAlign: TextAlign.center,
              style: t.bodyMedium,
            ),
          ],
          if (receipt.replayed) ...[
            const SizedBox(height: 10),
            Text(
              l.feeCollectAlreadySaved,
              key: const Key('collect-replayed'),
              textAlign: TextAlign.center,
              style: t.bodyMedium?.copyWith(
                color: readableStatus(context, StatusColors.info),
              ),
            ),
          ],
          const SizedBox(height: 24),
          if (receipt.pdfUrl != null) ...[
            AppButton(
              key: const Key('collect-share'),
              primary: true,
              icon: Icons.share_outlined,
              label: l.feeCollectShare,
              onPressed: () => showDocumentActions(
                context,
                url: receipt.pdfUrl!,
                title: l.feeCollectReceiptTitle,
                fileName: 'receipt-${receipt.receiptNo}',
              ),
            ),
            const SizedBox(height: 10),
          ],
          AppButton(
            key: const Key('collect-another'),
            icon: Icons.add_rounded,
            label: l.feeCollectAnother,
            onPressed: () => Navigator.pop(context, true),
          ),
          const SizedBox(height: 4),
          TextButton(
            key: const Key('collect-done'),
            onPressed: () => Navigator.pop(context, false),
            child: Text(l.feeCollectDone),
          ),
        ],
      ),
    );
  }
}
