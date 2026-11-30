import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show attendanceColor, attendanceLabel, portalLoad;

/// Today's check-in at the top of a staff home tab: the status and the one button that
/// applies (Check in, later Check out). The school's clock decides the time; no location is
/// sent. Shown only when the school has switched check-in from the phone on
/// ('staff_checkin'); shows nothing while loading, without a linked staff record, or on a
/// holiday with nothing marked.
class StaffCheckInCard extends StatefulWidget {
  const StaffCheckInCard({super.key});

  @override
  State<StaffCheckInCard> createState() => _StaffCheckInCardState();
}

class _StaffCheckInCardState extends State<StaffCheckInCard> {
  StaffCheckInState? _state;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final r = await portalLoad(context, (c) => c.checkInState());
      if (mounted) setState(() => _state = r.data);
    } on Object {
      // Not available (module off, offline, not staff): the card stays hidden.
    }
  }

  Future<void> _act({required bool checkOut}) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    if (checkOut) {
      final ok = await confirmAction(
        context,
        title: l.checkInOutConfirm,
        message: l.checkInOutConfirmBody,
        confirmLabel: l.checkInOutButton,
      );
      if (ok == null || !mounted) return;
    }
    setState(() => _busy = true);
    try {
      final client = context.read<AppState>().client!;
      final s = checkOut ? await client.checkOut() : await client.checkIn();
      if (!mounted) return;
      HapticFeedback.mediumImpact();
      setState(() => _state = s);
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            checkOut
                ? l.checkInOutDone(s.checkOut ?? '')
                : l.checkInAt(s.checkIn ?? ''),
          ),
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      messenger.showSnackBar(SnackBar(content: Text(apiErrorText(context, e))));
      await _load();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = _state;
    if (s == null || !s.linked || (s.holiday != null && s.status == null)) {
      return const SizedBox.shrink();
    }
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final status = s.status;
    final color = status == null
        ? brandVivid(context)
        : attendanceColor(status);
    final line = switch (s) {
      StaffCheckInState(status: null) => l.checkInNotYet(s.lateAfter ?? ''),
      StaffCheckInState(byOffice: true) => l.checkInByOffice,
      StaffCheckInState(checkIn: final i?, checkOut: final o?) =>
        l.checkInInOut(i, o),
      _ => l.checkInAt(s.checkIn ?? ''),
    };
    return AppCard(
      key: const Key('check-in-card'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconBadge(
                status == null ? Icons.badge_outlined : Icons.how_to_reg,
                color: color,
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l.checkInTitle, style: t.titleSmall),
                    const SizedBox(height: 2),
                    Text(line, style: t.bodySmall),
                    if (status != null) ...[
                      const SizedBox(height: 6),
                      StatusPill(attendanceLabel(l, status), color: color),
                    ],
                  ],
                ),
              ),
            ],
          ),
          if (s.canCheckIn || s.canCheckOut) ...[
            const SizedBox(height: 12),
            AppButton(
              key: Key(s.canCheckIn ? 'check-in' : 'check-out'),
              primary: s.canCheckIn,
              icon: s.canCheckIn ? Icons.login : Icons.logout,
              label: s.canCheckIn ? l.checkInButton : l.checkInOutButton,
              loading: _busy,
              onPressed: () => _act(checkOut: !s.canCheckIn),
            ),
          ],
          if (s.canCheckIn) ...[
            const SizedBox(height: 8),
            Text(
              l.checkInPrivacy,
              textAlign: TextAlign.center,
              style: t.bodySmall,
            ),
          ],
        ],
      ),
    );
  }
}

/// School admins: today's staff attendance. Who has checked in (and when), who is late,
/// on leave, absent, and who has not come yet (first, so the office can follow up).
class StaffAttendanceScreen extends StatelessWidget {
  const StaffAttendanceScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.checkInStaffTitle),
      body: LoadView<StaffDay>(
        load: () => portalLoad(context, (c) => c.staffAttendance()),
        builder: (context, d) {
          final groups = [
            ('not_yet', l.checkInStaffNotYet),
            ('late', l.statusLate),
            ('present', l.checkInStaffArrived),
            ('leave', l.checkInStaffOnLeave),
            ('absent', l.statusAbsent),
          ];
          return LazyList(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: listPadding(context, top: 8),
            rows: [
              (_) => _DayHeader(day: d),
              (_) => StatGrid(
                tiles: [
                  StatTile(
                    label: l.checkInStaffArrived,
                    value: '${d.checkedIn}',
                    icon: Icons.how_to_reg,
                    color: StatusColors.success,
                  ),
                  StatTile(
                    label: l.statusLate,
                    value: '${d.late}',
                    icon: Icons.schedule,
                    color: StatusColors.warning,
                  ),
                  StatTile(
                    label: l.checkInStaffNotYet,
                    value: '${d.notYet}',
                    icon: Icons.hourglass_empty,
                    color: StatusColors.danger,
                  ),
                  StatTile(
                    label: l.checkInStaffOnLeave,
                    value: '${d.onLeave}',
                    icon: Icons.beach_access_outlined,
                    color: StatusColors.info,
                  ),
                ],
              ),
              if (d.staff.isEmpty)
                (_) => EmptyState(
                  icon: Icons.badge_outlined,
                  title: l.checkInStaffNone,
                  compact: true,
                ),
              for (final (state, label) in groups)
                if (d.staff.where((r) => r.state == state).toList()
                    case final rows when rows.isNotEmpty) ...[
                  (_) => SectionHeader('$label (${rows.length})'),
                  (_) =>
                      AppGroup(children: [for (final r in rows) _StaffRow(r)]),
                ],
            ],
          );
        },
      ),
    );
  }
}

class _DayHeader extends StatelessWidget {
  const _DayHeader({required this.day});
  final StaffDay day;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final share = day.total == 0 ? null : day.checkedIn / day.total;
    return AppCard(
      child: Row(
        children: [
          RingProgress(
            value: share,
            label: share == null ? '–' : '${(share * 100).round()}%',
            size: 60,
            color: brandVivid(context),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  l.checkInStaffOf(day.checkedIn, day.total),
                  style: t.titleSmall,
                ),
                Text(
                  [
                    if (day.dateBs != null) bsText(context, day.dateBs),
                    if (day.lateAfter != null)
                      l.checkInStaffLateAfter(day.lateAfter!),
                  ].join(' · '),
                  style: t.bodySmall,
                ),
                if (day.holiday != null) ...[
                  const SizedBox(height: 6),
                  StatusPill(
                    l.checkInStaffHoliday(day.holiday!),
                    color: StatusColors.info,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _StaffRow extends StatelessWidget {
  const _StaffRow(this.r);
  final StaffDayRow r;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final times = switch ((r.checkIn, r.checkOut)) {
      (final i?, final o?) => l.checkInInOut(i, o),
      (final i?, null) => l.checkInAt(i),
      _ => null,
    };
    final sub = [
      if (r.designation != null) r.designation!,
      ?times,
      if (r.source == 'web' && r.state != 'not_yet') l.checkInByOffice,
    ].join(' · ');
    return ListTile(
      key: Key('staff-day-${r.id}'),
      leading: InitialsAvatar(r.name, size: 36),
      title: Text(r.name),
      subtitle: sub.isEmpty ? null : Text(sub),
    );
  }
}
