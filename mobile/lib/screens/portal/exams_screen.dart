import 'package:flutter/material.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/documents.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

/// Published exam routines for the child's class, upcoming first, with admit cards.
class ExamsScreen extends StatelessWidget {
  const ExamsScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.examsTitle),
      body: LoadView<List<ExamRoutineTerm>>(
        load: () => portalLoad(context, (c) => c.exams(student: studentId)),
        builder: (context, terms) {
          if (terms.isEmpty) {
            return EmptyState(
              icon: Icons.event_note_outlined,
              title: l.noExams,
              message: l.noExamsHint,
            );
          }
          return ListView(
            padding: listPadding(context, top: 4),
            children: [for (final t in terms) _TermSection(t)],
          );
        },
      ),
    );
  }
}

class _TermSection extends StatelessWidget {
  const _TermSection(this.term);
  final ExamRoutineTerm term;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final today = DateUtils.dateOnly(DateTime.now());
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SectionHeader(
          term.name,
          actionLabel: term.finished ? null : l.admitCard,
          onAction: term.finished || term.admitCardUrl == null
              ? null
              : () => showDocumentActions(
                  context,
                  url: term.admitCardUrl!,
                  title: '${l.admitCard} · ${term.name}',
                  fileName: 'admit-card-${term.name}',
                ),
        ),
        if (term.finished)
          Padding(
            padding: const EdgeInsets.only(left: 20, bottom: 4),
            child: Align(
              alignment: Alignment.centerLeft,
              child: StatusPill(
                l.examFinished,
                color: Theme.of(context).colorScheme.onSurfaceVariant,
              ),
            ),
          ),
        for (final p in term.papers) _PaperCard(p, today: today),
      ],
    );
  }
}

class _PaperCard extends StatelessWidget {
  const _PaperCard(this.p, {required this.today});
  final ExamPaper p;
  final DateTime today;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final days = p.date?.difference(today).inDays;
    final past = days != null && days < 0;
    final hasDate = (p.dateBs ?? '').isNotEmpty;
    final pill = days == 0
        ? StatusPill(l.examToday, color: StatusColors.danger)
        : days == 1
        ? StatusPill(l.examTomorrow, color: StatusColors.warning)
        : null;
    // Large system fonts: the "Today / Tomorrow" pill moves under the paper's details
    // instead of squeezing them into a sliver.
    final largeText = MediaQuery.textScalerOf(context).scale(10) > 13;
    return Opacity(
      opacity: past ? 0.55 : 1,
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(
          children: [
            // Calendar-style BS date chip: grows a little with the font, then shrinks its
            // text to fit rather than wrapping or overflowing.
            Container(
              constraints: const BoxConstraints(minWidth: 54, maxWidth: 72),
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
              decoration: BoxDecoration(
                color: scheme.primary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(12),
              ),
              child: FittedBox(
                fit: BoxFit.scaleDown,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      hasDate ? bsText(context, p.dateBs, pattern: 'd') : '–',
                      style: t.titleLarge?.copyWith(
                        color: scheme.primary,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      hasDate ? bsText(context, p.dateBs, pattern: 'MMMM') : '',
                      style: t.labelSmall?.copyWith(color: scheme.primary),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(p.subject, style: t.titleSmall),
                  Text(
                    [
                          p.day,
                          [p.startsAt, p.endsAt].whereType<String>().join('–'),
                          if (p.room != null) l.roomNumber(p.room!),
                        ]
                        .whereType<String>()
                        .where((x) => x.isNotEmpty)
                        .join(' · '),
                    style: t.bodySmall,
                  ),
                  if (pill != null && largeText) ...[
                    const SizedBox(height: 6),
                    pill,
                  ],
                ],
              ),
            ),
            if (pill != null && !largeText) ...[
              const SizedBox(width: 8),
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 120),
                child: pill,
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Home-screen countdown to the next paper. Tapping opens the full routine.
class ExamCountdownCard extends StatelessWidget {
  const ExamCountdownCard({super.key, required this.exam, this.studentId});
  final NextExam exam;
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final urgent = exam.daysLeft <= 1;
    final accent = urgent ? StatusColors.danger : scheme.primary;
    final p = exam.paper;
    return AppCard(
      key: const Key('exam-countdown'),
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => ExamsScreen(studentId: studentId),
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 64,
            height: 64,
            alignment: Alignment.center,
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: accent.withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            // Large system fonts shrink inside the circle instead of overflowing it.
            child: FittedBox(
              fit: BoxFit.scaleDown,
              child: exam.daysLeft == 0
                  ? Text(
                      l.examCountdownToday,
                      style: t.titleSmall?.copyWith(
                        color: accent,
                        fontWeight: FontWeight.w800,
                      ),
                    )
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          '${exam.daysLeft}',
                          style: t.headlineSmall?.copyWith(
                            color: accent,
                            fontWeight: FontWeight.w800,
                            height: 1,
                          ),
                        ),
                        Text(
                          l.examCountdownDays(exam.daysLeft),
                          style: t.labelSmall?.copyWith(color: accent),
                        ),
                      ],
                    ),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${l.nextExamLabel} · ${exam.term}',
                  style: t.labelMedium?.copyWith(
                    color: scheme.onSurfaceVariant,
                  ),
                ),
                const SizedBox(height: 2),
                Text(p.subject, style: t.titleMedium),
                Text(
                  [
                    if (p.dateBs != null) bsText(context, p.dateBs),
                    p.startsAt,
                  ].whereType<String>().join(' · '),
                  style: t.bodySmall,
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right),
        ],
      ),
    );
  }
}
