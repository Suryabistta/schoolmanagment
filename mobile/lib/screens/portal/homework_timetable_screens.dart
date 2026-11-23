import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

/// A child's class homework: still-due first (soonest on top), then past.
class HomeworkScreen extends StatelessWidget {
  const HomeworkScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.homeworkScreenTitle),
      body: LoadView<List<HomeworkItem>>(
        load: () => portalLoad(context, (c) => c.homework(student: studentId)),
        builder: (context, items) {
          if (items.isEmpty) {
            return EmptyState(
              icon: Icons.menu_book_outlined,
              title: l.noHomework,
              message: l.noHomeworkHint,
            );
          }
          final today = DateUtils.dateOnly(DateTime.now());
          bool isDue(HomeworkItem h) =>
              h.dueOn == null || !h.dueOn!.isBefore(today);
          final due = items.where(isDue).toList()
            ..sort((a, b) => (a.dueOn ?? today).compareTo(b.dueOn ?? today));
          final past = items.where((h) => !isDue(h)).toList();
          return ListView(
            padding: listPadding(context, top: 4),
            children: [
              if (due.isNotEmpty) ...[
                SectionHeader(l.upcoming),
                for (final h in due) _HomeworkCard(h, today: today),
              ],
              if (past.isNotEmpty) ...[
                SectionHeader(l.past),
                for (final h in past) _HomeworkCard(h, today: today),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _HomeworkCard extends StatelessWidget {
  const _HomeworkCard(this.h, {required this.today});
  final HomeworkItem h;
  final DateTime today;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final days = h.dueOn?.difference(today).inDays;
    final (String? dueLabel, Color dueColor) = switch (days) {
      null => (h.dueBs == null ? null : l.dueOn(h.dueBs!), StatusColors.info),
      < 0 => (l.dueOn(h.dueBs ?? ''), muted),
      0 => (l.dueToday, StatusColors.danger),
      1 => (l.dueTomorrow, StatusColors.warning),
      _ => (l.dueOn(h.dueBs ?? ''), StatusColors.info),
    };
    return AppCard(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          IconBadge(
            Icons.menu_book_outlined,
            color: days != null && days < 0 ? muted : null,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(h.subject, style: t.labelMedium),
                const SizedBox(height: 2),
                Text(h.title, style: t.titleSmall),
                if (h.description != null && h.description!.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(h.description!, style: t.bodySmall),
                ],
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    if (dueLabel != null) StatusPill(dueLabel, color: dueColor),
                    if (h.teacher != null)
                      StatusPill(
                        h.teacher!,
                        icon: Icons.person_outline,
                        color: muted,
                      ),
                  ],
                ),
                if (h.attachmentUrl != null)
                  Align(
                    alignment: Alignment.centerLeft,
                    child: TextButton.icon(
                      style: TextButton.styleFrom(
                        padding: EdgeInsets.zero,
                        visualDensity: VisualDensity.compact,
                      ),
                      onPressed: () => openExternal(context, h.attachmentUrl),
                      icon: const Icon(Icons.attach_file, size: 18),
                      label: Text(l.openHomeworkFile),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// A child's weekly class routine, one school day (Sunday–Friday) at a time.
class TimetableScreen extends StatefulWidget {
  const TimetableScreen({super.key, this.studentId, this.mine = false});
  final int? studentId;

  /// A teacher's own week: each period shows the class instead of the teacher.
  final bool mine;

  @override
  State<TimetableScreen> createState() => _TimetableScreenState();
}

class _TimetableScreenState extends State<TimetableScreen> {
  /// 1 = Sunday … 6 = Friday (Nepal's school week). Saturday opens on Sunday.
  late int _day = _todayIndex();

  static int _todayIndex() {
    final d = DateTime.now().weekday % 7 + 1; // Sun=1 … Sat=7
    return d == 7 ? 1 : d;
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final days = [l.daySun, l.dayMon, l.dayTue, l.dayWed, l.dayThu, l.dayFri];
    return AppScaffold(
      title: Text(widget.mine ? l.myTimetable : l.timetableScreenTitle),
      body: LoadView<List<TimetableSlot>>(
        load: () => portalLoad(
          context,
          (c) => c.timetable(student: widget.studentId, mine: widget.mine),
        ),
        builder: (context, slots) {
          if (slots.isEmpty) {
            return EmptyState(
              icon: Icons.calendar_view_week_outlined,
              title: l.noTimetable,
              message: l.noTimetableHint,
            );
          }
          final today = _todayIndex();
          final ofDay = slots.where((s) => s.day == _day).toList()
            ..sort((a, b) => a.period.compareTo(b.period));
          return Column(
            children: [
              SizedBox(
                height: 52,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                  children: [
                    for (var i = 1; i <= 6; i++)
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          key: Key('timetable-day-$i'),
                          label: Text(days[i - 1]),
                          selected: _day == i,
                          avatar: i == today && _day != i
                              ? const Icon(Icons.circle, size: 8)
                              : null,
                          onSelected: (_) => setState(() => _day = i),
                        ),
                      ),
                  ],
                ),
              ),
              Expanded(
                child: ofDay.isEmpty
                    ? EmptyState(
                        icon: Icons.event_available_outlined,
                        title: l.noClassesThisDay,
                        compact: true,
                      )
                    : ListView(
                        padding: listPadding(context, top: 4),
                        children: [
                          for (final s in ofDay)
                            _PeriodCard(
                              s,
                              now: _day == today ? _now() : null,
                              showClass: widget.mine,
                            ),
                        ],
                      ),
              ),
            ],
          );
        },
      ),
    );
  }

  static String _now() {
    final n = TimeOfDay.now();
    return '${n.hour.toString().padLeft(2, '0')}:${n.minute.toString().padLeft(2, '0')}';
  }
}

class _PeriodCard extends StatelessWidget {
  const _PeriodCard(this.s, {this.now, this.showClass = false});
  final TimetableSlot s;
  final bool showClass;

  /// Current time "HH:mm" when showing today, to highlight the running period.
  final String? now;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final current =
        now != null &&
        s.startsAt != null &&
        s.endsAt != null &&
        s.startsAt!.compareTo(now!) <= 0 &&
        now!.compareTo(s.endsAt!) < 0;
    final title = switch (s.type) {
      'break' => l.breakTime,
      'assembly' => l.assemblyTime,
      _ => s.subject ?? l.periodNumber(s.period),
    };
    final time = [s.startsAt, s.endsAt].whereType<String>().join(' – ');
    return AppCard(
      color: current ? scheme.primary.withValues(alpha: 0.08) : null,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          SizedBox(
            width: 52,
            child: Text(
              s.startsAt ?? '${s.period}',
              style: t.titleSmall?.copyWith(
                color: current ? scheme.primary : null,
              ),
            ),
          ),
          Container(
            width: 3,
            height: 36,
            margin: const EdgeInsets.only(right: 12),
            decoration: BoxDecoration(
              color: s.isBreak || s.type == 'assembly'
                  ? scheme.outlineVariant
                  : scheme.primary,
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: s.isBreak
                      ? t.bodyMedium?.copyWith(color: scheme.onSurfaceVariant)
                      : t.titleSmall,
                ),
                Text(
                  [
                    time,
                    showClass ? s.classLabel : s.teacher,
                    if (s.room != null && s.room!.isNotEmpty)
                      l.roomNumber(s.room!),
                  ].whereType<String>().where((x) => x.isNotEmpty).join(' · '),
                  style: t.bodySmall,
                ),
              ],
            ),
          ),
          if (current) StatusPill(l.nowLabel),
        ],
      ),
    );
  }
}
