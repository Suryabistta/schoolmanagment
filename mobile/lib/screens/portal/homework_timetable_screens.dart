import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;
import 'homework_submission_screens.dart'
    show homeworkSubmissionAction, homeworkSubmissionPill;

/// A child's class homework on its own page.
class HomeworkScreen extends StatelessWidget {
  const HomeworkScreen({
    super.key,
    this.studentId,
    this.photoSubmissions = false,
  });
  final int? studentId;
  final bool photoSubmissions;

  @override
  Widget build(BuildContext context) => AppScaffold(
    title: Text(AppLocalizations.of(context).homeworkScreenTitle),
    body: HomeworkList(
      studentId: studentId,
      photoSubmissions: photoSubmissions,
    ),
  );
}

/// A child's class homework: still-due first (soonest on top), then past.
/// Also the parent's Homework tab, so the full list is one tap away, not two.
class HomeworkList extends StatelessWidget {
  const HomeworkList({
    super.key,
    this.studentId,
    this.photoSubmissions = false,
  });
  final int? studentId;

  /// The school takes photos of finished homework ('homework_submissions'): each card
  /// offers to send them. Without it the status and teacher's comment still show.
  final bool photoSubmissions;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return LoadView<List<HomeworkItem>>(
      load: () => portalLoad(context, (c) => c.homework(student: studentId)),
      builder: (context, items) {
        if (items.isEmpty) {
          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              EmptyState(
                icon: Icons.menu_book_outlined,
                title: l.noHomework,
                message: l.noHomeworkHint,
              ),
            ],
          );
        }
        final today = DateUtils.dateOnly(DateTime.now());
        bool isDue(HomeworkItem h) =>
            h.dueOn == null || !h.dueOn!.isBefore(today);
        final due = items.where(isDue).toList()
          ..sort((a, b) => (a.dueOn ?? today).compareTo(b.dueOn ?? today));
        final past = items.where((h) => !isDue(h)).toList();
        return LazyList(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context, top: 4),
          rows: [
            if (due.isNotEmpty) ...[
              (_) => SectionHeader(l.upcoming),
              for (final h in due)
                (_) => _HomeworkCard(
                  h,
                  today: today,
                  studentId: studentId,
                  photoSubmissions: photoSubmissions,
                ),
            ],
            if (past.isNotEmpty) ...[
              (_) => SectionHeader(l.past),
              for (final h in past)
                (_) => _HomeworkCard(
                  h,
                  today: today,
                  studentId: studentId,
                  photoSubmissions: photoSubmissions,
                ),
            ],
          ],
        );
      },
    );
  }
}

class _HomeworkCard extends StatelessWidget {
  const _HomeworkCard(
    this.h, {
    required this.today,
    this.studentId,
    required this.photoSubmissions,
  });
  final HomeworkItem h;
  final DateTime today;
  final int? studentId;
  final bool photoSubmissions;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final days = h.dueOn?.difference(today).inDays;
    final (String? dueLabel, Color dueColor) = switch (days) {
      null => (
        h.dueBs == null ? null : l.dueOn(bsText(context, h.dueBs)),
        StatusColors.info,
      ),
      < 0 => (l.dueOn(bsText(context, h.dueBs)), muted),
      0 => (l.dueToday, StatusColors.danger),
      1 => (l.dueTomorrow, StatusColors.warning),
      _ => (l.dueOn(bsText(context, h.dueBs)), StatusColors.info),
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
                    ?homeworkSubmissionPill(l, h.submissionStatus),
                  ],
                ),
                if (h.teacherComment != null) ...[
                  const SizedBox(height: 6),
                  Text(
                    '${l.hwSubmitTeacherComment}: ${h.teacherComment}',
                    style: t.bodySmall,
                  ),
                ],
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
                // Parents and students: send photos of the finished work.
                if (photoSubmissions && h.submissionStatus != null)
                  ?homeworkSubmissionAction(
                    context,
                    role: 'guardian',
                    homeworkId: h.id,
                    studentId: studentId,
                    status: h.submissionStatus,
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// The weekly timetable on its own page (a child's, or a teacher's own with [mine]).
class TimetableScreen extends StatelessWidget {
  const TimetableScreen({super.key, this.studentId, this.mine = false});
  final int? studentId;

  /// A teacher's own week: each period shows the class instead of the teacher.
  final bool mine;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(mine ? l.myTimetable : l.timetableScreenTitle),
      body: WeekTimetable(studentId: studentId, mine: mine),
    );
  }
}

/// The weekly class routine, one school day (Sunday–Friday) at a time, opening on today.
/// Also the parent's Routine tab, so the whole week is one tap away, not two.
class WeekTimetable extends StatefulWidget {
  const WeekTimetable({super.key, this.studentId, this.mine = false});
  final int? studentId;
  final bool mine;

  @override
  State<WeekTimetable> createState() => _WeekTimetableState();
}

class _WeekTimetableState extends State<WeekTimetable> {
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
    return LoadView<List<TimetableSlot>>(
      load: () => portalLoad(
        context,
        (c) => c.timetable(student: widget.studentId, mine: widget.mine),
      ),
      builder: (context, slots) {
        if (slots.isEmpty) {
          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              EmptyState(
                icon: Icons.calendar_view_week_outlined,
                title: l.noTimetable,
                message: l.noTimetableHint,
              ),
            ],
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
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: listPadding(context, top: 4),
                children: [
                  if (ofDay.isEmpty)
                    EmptyState(
                      icon: Icons.event_available_outlined,
                      title: l.noClassesThisDay,
                      compact: true,
                    )
                  else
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
