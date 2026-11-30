import 'dart:async';

import 'package:flutter/material.dart';

import '../../api/api_client.dart' show Loaded;
import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/skeleton.dart';
import '../../widgets/ui.dart';
import 'accountant_portal.dart' show accountsSummary;
import 'fee_collect_screens.dart' show feeCollections, openFeeCollectForm;
import 'feature_screens.dart' show portalLoad, RollCallScreen;

/// Digits (and a leading +) of a phone number, for tel: and sms: links.
String _dial(String phone) => phone.replaceAll(RegExp(r'[^\d+]'), '');

/// Call and SMS buttons for a phone number.
class _ContactButtons extends StatelessWidget {
  const _ContactButtons({required this.phone, this.email, required this.id});
  final String phone;
  final String? email;
  final String id;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        IconButton.filledTonal(
          key: Key('call-$id'),
          tooltip: l.callGuardian,
          icon: const Icon(Icons.call_outlined, size: 20),
          onPressed: () => openExternal(context, 'tel:${_dial(phone)}'),
        ),
        IconButton.filledTonal(
          key: Key('sms-$id'),
          tooltip: l.smsGuardian,
          icon: const Icon(Icons.sms_outlined, size: 20),
          onPressed: () => openExternal(context, 'sms:${_dial(phone)}'),
        ),
      ],
    );
  }
}

/// iOS-style search field (rounded, filled, no outline).
class _SearchField extends StatelessWidget {
  const _SearchField({
    required this.controller,
    required this.hint,
    required this.onChanged,
    this.fieldKey,
  });
  final TextEditingController controller;
  final String hint;
  final ValueChanged<String> onChanged;
  final Key? fieldKey;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final none = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide.none,
    );
    return TextField(
      key: fieldKey,
      controller: controller,
      textInputAction: TextInputAction.search,
      onChanged: onChanged,
      onSubmitted: onChanged,
      decoration: InputDecoration(
        hintText: hint,
        isDense: true,
        prefixIcon: const Icon(Icons.search, size: 20),
        filled: true,
        fillColor: dark
            ? scheme.surfaceContainerHighest
            : const Color(0xFFE4E7EC),
        border: none,
        enabledBorder: none,
        focusedBorder: none.copyWith(
          borderSide: BorderSide(color: scheme.primary, width: 1.5),
        ),
      ),
    );
  }
}

// ---- People ----------------------------------------------------------------

/// Students and staff, one search away: the admin's phone book.
class PeopleView extends StatefulWidget {
  const PeopleView({super.key, this.showStaff = true});

  /// Staff list too (needs the staff module).
  final bool showStaff;

  @override
  State<PeopleView> createState() => _PeopleViewState();
}

class _PeopleViewState extends State<PeopleView> {
  String _tab = 'students';

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Column(
      children: [
        if (widget.showStaff)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: AppSegmented<String>(
              segments: {'students': l.statStudents, 'staff': l.statStaff},
              selected: _tab,
              onChanged: (v) => setState(() => _tab = v),
            ),
          ),
        Expanded(
          child: _tab == 'students' || !widget.showStaff
              ? const StudentDirectory(key: Key('students-directory'))
              : const StaffDirectory(key: Key('staff-directory')),
        ),
      ],
    );
  }
}

/// Searchable, paged list of active students, with class filter chips.
/// A tap opens the profile, or calls [onPick] when given (e.g. choosing who pays a fee).
class StudentDirectory extends StatefulWidget {
  const StudentDirectory({super.key, this.onPick});
  final ValueChanged<AdminStudentRow>? onPick;

  @override
  State<StudentDirectory> createState() => _StudentDirectoryState();
}

class _StudentDirectoryState extends State<StudentDirectory> {
  final _search = TextEditingController();
  Timer? _debounce;
  String _q = '';
  int? _section;
  final _students = <AdminStudentRow>[];
  List<(int, String)> _sections = const [];
  int _total = 0;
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

  void _searchChanged(String v) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      if (v.trim() != _q) _restart(q: v.trim());
    });
  }

  Future<void> _restart({String? q, int? section, bool clearSection = false}) {
    _generation++;
    setState(() {
      _q = q ?? _q;
      _section = clearSection ? null : (section ?? _section);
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
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await portalLoad(
        context,
        (c) => c.adminStudents(q: _q, section: _section, page: _page + 1),
      );
      if (!mounted || generation != _generation) return;
      setState(() {
        _page = r.data.page;
        _students.addAll(r.data.students);
        _hasMore = r.data.hasMore;
        _total = r.data.total;
        if (r.data.sections.isNotEmpty) _sections = r.data.sections;
      });
    } catch (e) {
      if (mounted && generation == _generation) setState(() => _error = e);
    } finally {
      if (mounted && generation == _generation) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 6),
          child: _SearchField(
            fieldKey: const Key('student-search'),
            controller: _search,
            hint: l.searchNameOrAdmission,
            onChanged: _searchChanged,
          ),
        ),
        if (_sections.isNotEmpty)
          SizedBox(
            height: 44,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              children: [
                ChoiceChip(
                  label: Text(l.allClasses),
                  selected: _section == null,
                  onSelected: (_) => _restart(clearSection: true),
                ),
                for (final s in _sections) ...[
                  const SizedBox(width: 6),
                  ChoiceChip(
                    key: Key('section-${s.$1}'),
                    label: Text(s.$2),
                    selected: _section == s.$1,
                    onSelected: (_) => _restart(section: s.$1),
                  ),
                ],
              ],
            ),
          ),
        Expanded(
          child: _students.isEmpty && _loading
              ? const SkeletonList(cards: 5)
              : _students.isEmpty && _error != null
              ? ErrorView(error: _error!, onRetry: _restart)
              : RefreshIndicator(
                  onRefresh: _restart,
                  child: ListView.builder(
                    key: const Key('students-list'),
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: listPadding(context, top: 4),
                    itemCount: _students.length + 2,
                    itemBuilder: (context, i) {
                      if (i == 0) {
                        return Padding(
                          padding: const EdgeInsets.fromLTRB(20, 4, 20, 6),
                          child: Text(
                            l.studentsCount(_total),
                            style: t.labelMedium?.copyWith(
                              color: Theme.of(
                                context,
                              ).colorScheme.onSurfaceVariant,
                            ),
                          ),
                        );
                      }
                      final k = i - 1;
                      if (k < _students.length) {
                        if (k >= _students.length - 5 &&
                            _hasMore &&
                            !_loading) {
                          WidgetsBinding.instance.addPostFrameCallback(
                            (_) => _next(),
                          );
                        }
                        return _StudentTile(
                          _students[k],
                          onPick: widget.onPick,
                        );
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
                          ? EmptyState(
                              icon: Icons.person_search_outlined,
                              title: l.noStudentsFound,
                              compact: true,
                            )
                          : const SizedBox(height: 16);
                    },
                  ),
                ),
        ),
      ],
    );
  }
}

class _StudentTile extends StatelessWidget {
  const _StudentTile(this.s, {this.onPick});
  final AdminStudentRow s;
  final ValueChanged<AdminStudentRow>? onPick;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final details = [
      s.className,
      if (s.rollNo != null) '${l.idCardRoll} ${s.rollNo}',
      s.admissionNo,
    ].whereType<String>().join(' · ');
    return AppCard(
      key: Key('student-${s.id}'),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      padding: const EdgeInsets.fromLTRB(12, 10, 8, 10),
      onTap: onPick != null
          ? () => onPick!(s)
          : () => Navigator.of(context).push(
              MaterialPageRoute<void>(
                builder: (_) => StudentProfileScreen(id: s.id, name: s.name),
              ),
            ),
      child: Row(
        children: [
          InitialsAvatar(s.name, size: 42),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  s.name,
                  style: Theme.of(context).textTheme.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (details.isNotEmpty)
                  Text(
                    details,
                    style: Theme.of(context).textTheme.bodySmall,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
              ],
            ),
          ),
          Icon(
            Icons.chevron_right,
            color: Theme.of(context).colorScheme.outline,
          ),
        ],
      ),
    );
  }
}

/// Everyone on the staff with a one-tap call or SMS.
class StaffDirectory extends StatefulWidget {
  const StaffDirectory({super.key});

  @override
  State<StaffDirectory> createState() => _StaffDirectoryState();
}

class _StaffDirectoryState extends State<StaffDirectory> {
  final _search = TextEditingController();
  String _q = '';

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  bool _matches(AdminStaff s) {
    final q = _q.toLowerCase();
    if (q.isEmpty) return true;
    return [
      s.name,
      s.designation,
      s.department,
      s.phone,
    ].whereType<String>().any((v) => v.toLowerCase().contains(q));
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 6),
          child: _SearchField(
            fieldKey: const Key('staff-search'),
            controller: _search,
            hint: l.searchStaff,
            onChanged: (v) => setState(() => _q = v.trim()),
          ),
        ),
        Expanded(
          // The whole staff comes at once (a few dozen people), so search filters here.
          child: LoadView<List<AdminStaff>>(
            load: () => portalLoad(context, (c) => c.adminStaff()),
            builder: (context, staff) {
              final shown = staff.where(_matches).toList();
              return ListView.builder(
                key: const Key('staff-list'),
                physics: const AlwaysScrollableScrollPhysics(),
                padding: listPadding(context, top: 4),
                itemCount: shown.isEmpty ? 1 : shown.length,
                itemBuilder: (context, i) => shown.isEmpty
                    ? EmptyState(
                        icon: Icons.person_search_outlined,
                        title: l.noStaffFound,
                        compact: true,
                      )
                    : _StaffTile(shown[i]),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _StaffTile extends StatelessWidget {
  const _StaffTile(this.s);
  final AdminStaff s;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final role = [s.designation, s.department].whereType<String>().join(' · ');
    return AppCard(
      key: Key('staff-${s.id}'),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      padding: const EdgeInsets.fromLTRB(12, 8, 6, 8),
      child: Row(
        children: [
          InitialsAvatar(s.name, size: 42),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  s.name,
                  style: t.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (role.isNotEmpty)
                  Text(
                    role,
                    style: t.bodySmall,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                if (s.status == 'on_leave' && s.statusLabel.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  StatusPill(s.statusLabel, color: StatusColors.info),
                ],
              ],
            ),
          ),
          if (s.phone != null)
            _ContactButtons(
              phone: s.phone!,
              email: s.email,
              id: 'staff-${s.id}',
            ),
        ],
      ),
    );
  }
}

// ---- Student profile ---------------------------------------------------------

/// A student's card for the office: class, guardians to call, attendance and dues.
class StudentProfileScreen extends StatelessWidget {
  const StudentProfileScreen({super.key, required this.id, required this.name});
  final int id;
  final String name;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(name),
      body: LoadView<AdminStudent>(
        load: () => portalLoad(context, (c) => c.adminStudent(id)),
        // The dues change once a fee is collected from here.
        reload: feeCollections,
        builder: (context, s) {
          final t = Theme.of(context).textTheme;
          final att = s.attendance;
          final details = <(String, String?)>[
            (l.admissionNoLabel, s.admissionNo),
            (
              l.dateOfBirth,
              s.dateOfBirthBs == null
                  ? null
                  : bsText(context, s.dateOfBirthBs!),
            ),
            (l.bloodGroup, s.bloodGroup),
            (
              l.admittedOn,
              s.admittedOnBs == null ? null : bsText(context, s.admittedOnBs!),
            ),
            (l.addressLabel, s.address),
          ].where((d) => d.$2 != null && d.$2!.isNotEmpty).toList();
          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: listPadding(context, top: 8),
            children: [
              // Who: avatar, name, class.
              Column(
                children: [
                  InitialsAvatar(s.name, size: 76),
                  const SizedBox(height: 10),
                  Text(
                    s.name,
                    style: t.titleLarge,
                    textAlign: TextAlign.center,
                  ),
                  if (s.nameNp != null)
                    Text(
                      s.nameNp!,
                      style: t.bodyMedium,
                      textAlign: TextAlign.center,
                    ),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    alignment: WrapAlignment.center,
                    children: [
                      if (s.className != null)
                        StatusPill(
                          s.rollNo == null
                              ? s.className!
                              : '${s.className} · ${l.idCardRoll} ${s.rollNo}',
                          icon: Icons.class_outlined,
                        ),
                      if (s.status != 'active' && s.statusLabel.isNotEmpty)
                        StatusPill(s.statusLabel, color: StatusColors.warning),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 8),
              // How they're doing: attendance and dues side by side.
              if (att != null || s.feesDue != null)
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                  child: IntrinsicHeight(
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (att != null)
                          Expanded(
                            child: KpiCard(
                              key: const Key('student-attendance'),
                              label: l.attendanceThisYear,
                              value: att.percent == null
                                  ? '–'
                                  : '${att.percent!.toStringAsFixed(1)}%',
                              icon: Icons.fact_check_outlined,
                              caption: att.days == 0
                                  ? null
                                  : '${l.statusAbsent} ${att.absent} · ${l.statusLate} ${att.late}',
                              captionColor: att.absent > 0
                                  ? StatusColors.warning
                                  : null,
                              progress: att.percent == null
                                  ? null
                                  : att.percent! / 100,
                            ),
                          ),
                        if (att != null && s.feesDue != null)
                          const SizedBox(width: 10),
                        if (s.feesDue != null)
                          Expanded(
                            child: KpiCard(
                              key: const Key('student-fees'),
                              onTap: () => openFeeCollectForm(
                                context,
                                studentId: s.id,
                                name: s.name,
                              ),
                              label: l.feesDue,
                              value: s.feeInvoices == 0
                                  ? l.nothingOwed
                                  : s.feesDue!,
                              icon: Icons.receipt_long_outlined,
                              caption: s.feeInvoices == 0
                                  ? null
                                  : (s.feesOverdue
                                        ? l.overdue
                                        : l.invoicesCount(s.feeInvoices)),
                              captionColor: s.feesOverdue
                                  ? StatusColors.danger
                                  : (s.feeInvoices == 0
                                        ? null
                                        : StatusColors.warning),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
              // Dues are only sent to those who may collect them (accountants, admins).
              if (s.feesDue != null)
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
                  child: AppButton(
                    key: const Key('student-collect'),
                    primary: s.feeInvoices > 0,
                    icon: Icons.point_of_sale_outlined,
                    label: l.feeCollectTitle,
                    onPressed: () => openFeeCollectForm(
                      context,
                      studentId: s.id,
                      name: s.name,
                    ),
                  ),
                ),
              if (s.guardians.isNotEmpty) ...[
                SectionHeader(l.guardiansTitle),
                AppCard(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Column(
                    children: [
                      for (var i = 0; i < s.guardians.length; i++) ...[
                        if (i > 0) const Divider(indent: 68),
                        _GuardianRow(s.guardians[i], index: i),
                      ],
                    ],
                  ),
                ),
              ],
              if (details.isNotEmpty) ...[
                SectionHeader(l.detailsTitle),
                AppCard(
                  child: Column(
                    children: [for (final d in details) InfoRow(d.$1, d.$2!)],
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

class _GuardianRow extends StatelessWidget {
  const _GuardianRow(this.g, {required this.index});
  final AdminGuardian g;
  final int index;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final sub = [
      g.relation,
      if (g.isPrimary) l.primaryContact,
      g.phone,
    ].whereType<String>().join(' · ');
    return Padding(
      padding: const EdgeInsets.fromLTRB(14, 8, 8, 8),
      child: Row(
        children: [
          InitialsAvatar(g.name, size: 40),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(g.name, style: t.titleSmall),
                if (sub.isNotEmpty) Text(sub, style: t.bodySmall),
              ],
            ),
          ),
          if (g.phone != null)
            _ContactButtons(
              phone: g.phone!,
              email: g.email,
              id: 'guardian-$index',
            ),
        ],
      ),
    );
  }
}

// ---- School attendance -----------------------------------------------------

/// The whole school's attendance for a day: totals on top, then every class, the ones
/// still to be taken first. Tapping a class opens its register.
class SchoolAttendanceScreen extends StatefulWidget {
  const SchoolAttendanceScreen({super.key});

  @override
  State<SchoolAttendanceScreen> createState() => _SchoolAttendanceScreenState();
}

class _SchoolAttendanceScreenState extends State<SchoolAttendanceScreen> {
  DateTime _day = DateUtils.dateOnly(DateTime.now());
  int _reload = 0;

  bool get _isToday => DateUtils.isSameDay(_day, DateTime.now());

  void _move(int days) => setState(() {
    _day = _day.add(Duration(days: days));
  });

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.schoolAttendanceTitle),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(8, 0, 8, 4),
            child: Row(
              children: [
                IconButton(
                  tooltip: MaterialLocalizations.of(
                    context,
                  ).previousPageTooltip,
                  icon: const Icon(Icons.chevron_left),
                  onPressed: () => _move(-1),
                ),
                Expanded(
                  child: Text(
                    bsDateLabel(context, _day),
                    textAlign: TextAlign.center,
                    style: Theme.of(context).textTheme.titleSmall,
                  ),
                ),
                IconButton(
                  tooltip: MaterialLocalizations.of(context).nextPageTooltip,
                  icon: const Icon(Icons.chevron_right),
                  onPressed: _isToday ? null : () => _move(1),
                ),
              ],
            ),
          ),
          Expanded(
            child: LoadView<SchoolAttendance>(
              key: ValueKey('${_day.toIso8601String()}|$_reload'),
              load: () => portalLoad(
                context,
                (c) => c.schoolAttendance(date: _isToday ? null : _day),
              ),
              builder: (context, a) {
                final pending = a.sections
                    .where((s) => !s.isMarked && s.students > 0)
                    .toList();
                final done = a.sections
                    .where((s) => s.isMarked || s.students == 0)
                    .toList();
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: listPadding(context, top: 4),
                  children: [
                    if (a.holiday != null)
                      EmptyState(
                        icon: Icons.wb_sunny_outlined,
                        title: a.holiday!,
                        compact: true,
                      )
                    else ...[
                      _AttendanceTotals(a),
                      if (pending.isNotEmpty) ...[
                        SectionHeader(l.attnRegisters),
                        for (final s in pending)
                          _SectionRow(
                            s,
                            onBack: () => setState(() => _reload++),
                          ),
                      ],
                      if (done.isNotEmpty) ...[
                        SectionHeader(l.tabAttendance),
                        for (final s in done)
                          _SectionRow(
                            s,
                            onBack: () => setState(() => _reload++),
                          ),
                      ],
                    ],
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _AttendanceTotals extends StatelessWidget {
  const _AttendanceTotals(this.a);
  final SchoolAttendance a;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final x = a.totals;
    final share = x.share;
    final marked = a.sections.where((s) => s.isMarked).length;
    Widget count(String label, int n, Color c) => Expanded(
      child: Column(
        children: [
          Text(
            '$n',
            style: t.titleLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: t.labelMedium?.copyWith(color: c),
          ),
        ],
      ),
    );
    final soft = Colors.white.withValues(alpha: 0.78);
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 4),
      child: BrandPanel(
        key: const Key('attendance-totals'),
        child: Column(
          children: [
            Row(
              children: [
                RingProgress(
                  value: share,
                  label: share == null
                      ? '–'
                      : '${(share * 100).toStringAsFixed(1)}%',
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        x.marked == 0
                            ? l.adminNotTakenYet
                            : l.adminPresentOf(x.present + x.late, x.marked),
                        style: t.titleMedium?.copyWith(color: Colors.white),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        l.adminSectionsMarked(marked, a.sections.length),
                        style: t.bodyMedium?.copyWith(color: soft),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                count(l.statusPresent, x.present, soft),
                count(l.statusAbsent, x.absent, soft),
                count(l.statusLate, x.late, soft),
                count(l.statusLeave, x.leave, soft),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _SectionRow extends StatelessWidget {
  const _SectionRow(this.s, {required this.onBack});
  final SectionAttendance s;
  final VoidCallback onBack;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final share = s.share;
    return AppCard(
      key: Key('section-attendance-${s.id}'),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      padding: const EdgeInsets.fromLTRB(14, 12, 10, 12),
      onTap: () async {
        await Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => RollCallScreen(sectionId: s.id, title: s.name),
          ),
        );
        onBack();
      },
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(s.name, style: t.titleSmall),
                const SizedBox(height: 6),
                if (!s.isMarked)
                  StatusPill(
                    s.marked == 0
                        ? l.notMarked
                        : l.markedCount(s.marked, s.students),
                    color: StatusColors.warning,
                    icon: Icons.schedule,
                  )
                else
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: [
                      StatusPill(
                        '${l.statusPresent} ${s.present}',
                        color: StatusColors.success,
                      ),
                      if (s.absent > 0)
                        StatusPill(
                          '${l.statusAbsent} ${s.absent}',
                          color: StatusColors.danger,
                        ),
                      if (s.late > 0)
                        StatusPill(
                          '${l.statusLate} ${s.late}',
                          color: StatusColors.warning,
                        ),
                      if (s.leave > 0)
                        StatusPill(
                          '${l.statusLeave} ${s.leave}',
                          color: StatusColors.info,
                        ),
                    ],
                  ),
              ],
            ),
          ),
          if (share != null)
            Padding(
              padding: const EdgeInsets.only(left: 8),
              child: Text(
                '${(share * 100).round()}%',
                style: t.titleMedium?.copyWith(fontWeight: FontWeight.w800),
              ),
            ),
          Icon(
            Icons.chevron_right,
            color: Theme.of(context).colorScheme.outline,
          ),
        ],
      ),
    );
  }
}

// ---- Inquiries ---------------------------------------------------------------

String inquiryStatusLabel(AppLocalizations l, String status) =>
    switch (status) {
      'new' => l.inquiryStatusNew,
      'contacted' => l.inquiryStatusContacted,
      'under_review' => l.inquiryStatusUnderReview,
      'closed' => l.inquiryStatusClosed,
      _ => status,
    };

Color _inquiryColor(String status) => switch (status) {
  'new' => StatusColors.info,
  'contacted' => StatusColors.warning,
  'under_review' => StatusColors.warning,
  _ => Colors.blueGrey,
};

/// Admission inquiries or contact messages from the school website: call back, then mark
/// how far it got.
class InquiriesScreen extends StatefulWidget {
  const InquiriesScreen({super.key, required this.type});

  /// 'admission' or 'contact'.
  final String type;

  @override
  State<InquiriesScreen> createState() => _InquiriesScreenState();
}

class _InquiriesScreenState extends State<InquiriesScreen> {
  String _status = 'open';
  int _reload = 0;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final filters = {
      'open': l.inquiryOpen,
      'new': l.inquiryStatusNew,
      'closed': l.inquiryStatusClosed,
      'all': l.inquiryAll,
    };
    return AppScaffold(
      title: Text(
        widget.type == 'admission'
            ? l.admissionInquiriesTitle
            : l.contactMessagesTitle,
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: AppSegmented<String>(
              segments: filters,
              selected: _status,
              onChanged: (v) => setState(() => _status = v),
            ),
          ),
          Expanded(
            child: PagedList<Inquiry>(
              key: ValueKey('${widget.type}|$_status|$_reload'),
              padding: listPadding(context, top: 4),
              emptyText: l.inquiryNone,
              load: (page) async {
                final r = await portalLoad(
                  context,
                  (c) => c.inquiries(
                    type: widget.type,
                    status: _status,
                    page: page,
                  ),
                );
                return Loaded(
                  Paginated(
                    items: r.data.items,
                    currentPage: r.data.page,
                    lastPage: r.data.lastPage,
                    total: r.data.items.length,
                  ),
                  fromCache: r.fromCache,
                  savedAt: r.savedAt,
                );
              },
              itemBuilder: (context, i) =>
                  _InquiryCard(i, onChanged: () => setState(() => _reload++)),
            ),
          ),
        ],
      ),
    );
  }
}

class _InquiryCard extends StatelessWidget {
  const _InquiryCard(this.i, {required this.onChanged});
  final Inquiry i;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final about = i.type == 'admission'
        ? [
            i.studentName,
            if (i.applyingGrade != null) l.applyingFor(i.applyingGrade!),
          ].whereType<String>().join(' · ')
        : (i.subject ?? '');
    return AppCard(
      key: Key('inquiry-${i.id}'),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      onTap: () async {
        final changed = await showModalBottomSheet<bool>(
          context: context,
          isScrollControlled: true,
          builder: (_) => _InquirySheet(i),
        );
        if (changed == true) onChanged();
      },
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  i.name,
                  style: t.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              StatusPill(
                inquiryStatusLabel(l, i.status),
                color: _inquiryColor(i.status),
              ),
            ],
          ),
          if (about.isNotEmpty)
            Text(
              about,
              style: t.bodyMedium,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          if (i.message != null) ...[
            const SizedBox(height: 4),
            Text(
              i.message!,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: t.bodySmall,
            ),
          ],
          const SizedBox(height: 6),
          Text(
            [
              i.reference,
              if (i.createdBs != null) bsText(context, i.createdBs!),
            ].whereType<String>().join(' · '),
            style: t.labelSmall?.copyWith(
              color: Theme.of(context).colorScheme.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }
}

/// The whole inquiry, call/email buttons, and the status with a note for the office.
class _InquirySheet extends StatefulWidget {
  const _InquirySheet(this.i);
  final Inquiry i;

  @override
  State<_InquirySheet> createState() => _InquirySheetState();
}

class _InquirySheetState extends State<_InquirySheet> {
  late String _status = widget.i.status;
  late final _notes = TextEditingController(text: widget.i.adminNotes ?? '');
  bool _saving = false;

  @override
  void dispose() {
    _notes.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _saving = true);
    try {
      await portalLoad(context, (c) async {
        await c.updateInquiry(
          widget.i,
          status: _status,
          notes: _notes.text.trim(),
        );
        return Loaded(null);
      });
      if (!mounted) return;
      Navigator.pop(context, true);
      messenger.showSnackBar(SnackBar(content: Text(l.inquirySaved)));
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      messenger.showSnackBar(SnackBar(content: Text(errorText(context, e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final i = widget.i;
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          0,
          20,
          16 + MediaQuery.viewInsetsOf(context).bottom,
        ),
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(i.name, style: t.titleLarge),
              if (i.type == 'admission' && i.studentName != null)
                Text(
                  [
                    i.studentName,
                    if (i.applyingGrade != null)
                      l.applyingFor(i.applyingGrade!),
                  ].whereType<String>().join(' · '),
                  style: t.bodyMedium,
                ),
              if (i.subject != null && i.type == 'contact')
                Text(i.subject!, style: t.titleSmall),
              if (i.message != null) ...[
                const SizedBox(height: 10),
                Text(i.message!, style: t.bodyMedium),
              ],
              const SizedBox(height: 14),
              Row(
                children: [
                  if (i.phone != null)
                    Expanded(
                      child: FilledButton.icon(
                        key: const Key('inquiry-call'),
                        icon: const Icon(Icons.call_outlined, size: 18),
                        label: Text(l.callGuardian),
                        onPressed: () =>
                            openExternal(context, 'tel:${_dial(i.phone!)}'),
                      ),
                    ),
                  if (i.phone != null && i.email != null)
                    const SizedBox(width: 10),
                  if (i.email != null)
                    Expanded(
                      child: OutlinedButton.icon(
                        icon: const Icon(Icons.mail_outline, size: 18),
                        label: Text(l.email),
                        onPressed: () =>
                            openExternal(context, 'mailto:${i.email}'),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 18),
              Text(l.inquiryStatus, style: t.labelLarge),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final s in [
                    'new',
                    'contacted',
                    'under_review',
                    'closed',
                  ])
                    ChoiceChip(
                      key: Key('inquiry-status-$s'),
                      label: Text(inquiryStatusLabel(l, s)),
                      selected: _status == s,
                      onSelected: (_) => setState(() => _status = s),
                    ),
                ],
              ),
              const SizedBox(height: 14),
              TextField(
                key: const Key('inquiry-notes'),
                controller: _notes,
                minLines: 2,
                maxLines: 5,
                maxLength: 5000,
                decoration: InputDecoration(labelText: l.inquiryNotes),
              ),
              const SizedBox(height: 8),
              AppButton(
                key: const Key('inquiry-save'),
                primary: true,
                loading: _saving,
                label: l.saveLabel,
                onPressed: _save,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ---- Post a notice -----------------------------------------------------------

/// Publish a notice from the phone: to everyone, a class or one section.
class PostNoticeScreen extends StatefulWidget {
  const PostNoticeScreen({super.key});

  @override
  State<PostNoticeScreen> createState() => _PostNoticeScreenState();
}

class _PostNoticeScreenState extends State<PostNoticeScreen> {
  final _form = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _body = TextEditingController();
  String? _audience;
  int? _category;
  bool _pinned = false;
  DateTime? _expires;
  bool _sending = false;

  @override
  void dispose() {
    _title.dispose();
    _body.dispose();
    super.dispose();
  }

  bool get _dirty =>
      _title.text.trim().isNotEmpty || _body.text.trim().isNotEmpty;

  Future<void> _publish() async {
    final l = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    final ok = await confirmAction(
      context,
      title: l.noticeConfirm,
      confirmLabel: l.noticePublish,
    );
    if (ok == null || !mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    final nav = Navigator.of(context);
    setState(() => _sending = true);
    try {
      await portalLoad(context, (c) async {
        await c.postNotice(
          title: _title.text.trim(),
          description: _body.text,
          audience: _audience,
          categoryId: _category,
          pinned: _pinned,
          expiresOn: _expires,
        );
        return Loaded(null);
      });
      if (!mounted) return;
      nav.pop(true);
      messenger.showSnackBar(SnackBar(content: Text(l.noticePublished)));
    } catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      messenger.showSnackBar(SnackBar(content: Text(errorText(context, e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PopScope(
      canPop: !_dirty || _sending,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final nav = Navigator.of(context);
        if (await confirmDiscard(context)) nav.pop();
      },
      child: AppScaffold(
        title: Text(l.postNoticeTitle),
        body: LoadView<NoticeOptions>(
          load: () => portalLoad(context, (c) => c.noticeOptions()),
          builder: (context, o) => Form(
            key: _form,
            child: ListView(
              padding: listPadding(context, top: 8),
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
                  child: Text(
                    l.noticeHelp,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
                AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      TextFormField(
                        key: const Key('notice-title'),
                        controller: _title,
                        maxLength: 255,
                        textCapitalization: TextCapitalization.sentences,
                        decoration: InputDecoration(
                          labelText: l.classNoticeTitleField,
                        ),
                        validator: (v) => (v ?? '').trim().isEmpty
                            ? l.noticeTitleRequired
                            : null,
                        onChanged: (_) => setState(() {}),
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        key: const Key('notice-body'),
                        controller: _body,
                        minLines: 5,
                        maxLines: 12,
                        maxLength: 20000,
                        textCapitalization: TextCapitalization.sentences,
                        decoration: InputDecoration(
                          labelText: l.noticeBodyField,
                          alignLabelWithHint: true,
                        ),
                        onChanged: (_) => setState(() {}),
                      ),
                    ],
                  ),
                ),
                AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      DropdownButtonFormField<String?>(
                        key: const Key('notice-audience'),
                        initialValue: _audience,
                        isExpanded: true,
                        decoration: InputDecoration(
                          labelText: l.noticeAudience,
                        ),
                        items: [
                          DropdownMenuItem(
                            value: null,
                            child: Text(l.noticeEveryone),
                          ),
                          for (final a in o.audiences)
                            DropdownMenuItem(
                              value: a.$1,
                              child: Text(
                                a.$2,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                        ],
                        onChanged: (v) => setState(() => _audience = v),
                      ),
                      if (o.categories.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        DropdownButtonFormField<int?>(
                          key: const Key('notice-category'),
                          initialValue: _category,
                          isExpanded: true,
                          decoration: InputDecoration(
                            labelText: l.noticeCategory,
                          ),
                          items: [
                            DropdownMenuItem(
                              value: null,
                              child: Text(l.noticeNoCategory),
                            ),
                            for (final c in o.categories)
                              DropdownMenuItem(value: c.$1, child: Text(c.$2)),
                          ],
                          onChanged: (v) => setState(() => _category = v),
                        ),
                      ],
                      const SizedBox(height: 4),
                      SwitchListTile(
                        key: const Key('notice-pinned'),
                        contentPadding: EdgeInsets.zero,
                        title: Text(l.noticePin),
                        value: _pinned,
                        onChanged: (v) => setState(() => _pinned = v),
                      ),
                      ListTile(
                        key: const Key('notice-expires'),
                        contentPadding: EdgeInsets.zero,
                        title: Text(l.noticeExpires),
                        subtitle: Text(
                          _expires == null
                              ? l.noticeNoExpiry
                              : bsDateLabel(context, _expires!),
                        ),
                        trailing: _expires == null
                            ? const Icon(Icons.event_outlined)
                            : IconButton(
                                tooltip: MaterialLocalizations.of(
                                  context,
                                ).deleteButtonTooltip,
                                icon: const Icon(Icons.close),
                                onPressed: () =>
                                    setState(() => _expires = null),
                              ),
                        onTap: () async {
                          final now = DateUtils.dateOnly(DateTime.now());
                          final d = await pickBsDate(
                            context,
                            initial:
                                _expires ?? now.add(const Duration(days: 7)),
                            first: now,
                            last: now.add(const Duration(days: 365)),
                          );
                          if (d != null) setState(() => _expires = d);
                        },
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: AppButton(
                    key: const Key('notice-publish'),
                    primary: true,
                    icon: Icons.campaign_outlined,
                    loading: _sending,
                    label: l.noticePublish,
                    onPressed: _publish,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// ---- Fee summary -------------------------------------------------------------

/// The accountant's fee dashboard, for the admin: today, this month, dues by class.
class FeeSummaryScreen extends StatelessWidget {
  const FeeSummaryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.feeSummaryTitle),
      body: LoadView<AccountsOverview>(
        load: () => portalLoad(context, (c) => c.accounts()),
        builder: (context, a) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context, top: 4),
          children: accountsSummary(context, a),
        ),
      ),
    );
  }
}
