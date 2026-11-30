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
import '../gallery_screens.dart' show PhotoViewer;
import 'feature_screens.dart' show portalLoad;
import 'more_screens.dart' show pickMessagePhoto;

/// Picks one photo (camera or gallery): (file name, bytes), or null when cancelled.
typedef HomeworkPhotoPicker =
    Future<(String, List<int>)?> Function(BuildContext context);

void _open(BuildContext context, Widget screen) =>
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

/// The status pill of a child's submission: Submitted (blue) or Seen ✓ (green); nothing
/// before it is sent.
Widget? homeworkSubmissionPill(AppLocalizations l, String? status) =>
    switch (status) {
      'submitted' => StatusPill(
        l.hwSubmitStatusSubmitted,
        icon: Icons.upload_outlined,
        color: StatusColors.info,
      ),
      'seen' => StatusPill(l.hwSubmitStatusSeen, color: StatusColors.success),
      _ => null,
    };

/// What a homework card offers under it: parents and students send photos of the finished
/// work; teachers and admins open the class's submissions. Null for other roles.
Widget? homeworkSubmissionAction(
  BuildContext context, {
  required String role,
  required int homeworkId,
  int? studentId,
  String? status,
}) {
  final l = AppLocalizations.of(context);
  final family = role == 'guardian' || role == 'student';
  if (!family && role != 'teacher' && role != 'admin') return null;
  final (label, icon) = family
      ? switch (status) {
          null => (l.hwSubmitHomework, Icons.add_a_photo_outlined),
          'not_submitted' => (l.hwSubmitButton, Icons.add_a_photo_outlined),
          _ => (l.hwSubmitViewButton, Icons.photo_library_outlined),
        }
      : (l.hwSubmitSubmissions, Icons.fact_check_outlined);
  return Align(
    alignment: AlignmentDirectional.centerStart,
    child: TextButton.icon(
      key: Key('hws-open-$homeworkId'),
      style: TextButton.styleFrom(
        padding: EdgeInsets.zero,
        visualDensity: VisualDensity.compact,
      ),
      onPressed: () => _open(
        context,
        family
            ? HomeworkSubmissionScreen(
                homeworkId: homeworkId,
                studentId: studentId,
              )
            : HomeworkSubmissionsScreen(homeworkId: homeworkId),
      ),
      icon: Icon(icon, size: 18),
      label: Text(label),
    ),
  );
}

/// Opens the photos full screen (swipe between them, pinch to zoom).
void _showPhotos(
  BuildContext context,
  List<String> photos,
  int index, {
  String? caption,
}) => _open(
  context,
  PhotoViewer(
    items: [
      for (final p in photos)
        AlbumItem(type: 'image', url: p, caption: caption),
    ],
    initial: index,
  ),
);

/// Square thumbnails of a submission's photos; each opens full screen.
class _Thumbnails extends StatelessWidget {
  const _Thumbnails(this.photos, {this.caption, this.size = 84});
  final List<String> photos;
  final String? caption;
  final double size;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final decode = (size * MediaQuery.devicePixelRatioOf(context)).round();
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: [
        for (var i = 0; i < photos.length; i++)
          Semantics(
            button: true,
            label: l.hwSubmitPhotoNumber(i + 1),
            child: InkWell(
              key: Key('hws-photo-$i'),
              borderRadius: BorderRadius.circular(12),
              onTap: () => _showPhotos(context, photos, i, caption: caption),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: NetImage(
                  photos[i],
                  width: size,
                  height: size,
                  cacheWidth: decode,
                ),
              ),
            ),
          ),
      ],
    );
  }
}

// ---- Parents and students ---------------------------------------------------

/// Send photos of finished homework (1–3 and a note), see whether the teacher has seen it
/// and read their comment. Sending again replaces the photos until the teacher has seen them.
class HomeworkSubmissionScreen extends StatefulWidget {
  const HomeworkSubmissionScreen({
    super.key,
    required this.homeworkId,
    this.studentId,
    this.pickPhoto,
  });
  final int homeworkId;

  /// Parents: which child (null = the first).
  final int? studentId;

  /// Default: the camera/gallery sheet of the messages screen (shrinks the photo).
  final HomeworkPhotoPicker? pickPhoto;

  @override
  State<HomeworkSubmissionScreen> createState() =>
      _HomeworkSubmissionScreenState();
}

class _HomeworkSubmissionScreenState extends State<HomeworkSubmissionScreen> {
  final _reload = ValueNotifier<int>(0);
  final _note = TextEditingController();
  final _picked = <(String, List<int>)>[];
  bool _sending = false;

  @override
  void dispose() {
    _reload.dispose();
    _note.dispose();
    super.dispose();
  }

  Future<void> _add(int max) async {
    if (_picked.length >= max) return;
    final photo = await (widget.pickPhoto ?? pickMessagePhoto)(context);
    if (photo != null && mounted) setState(() => _picked.add(photo));
  }

  Future<void> _send() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    if (_picked.isEmpty) {
      messenger.showSnackBar(SnackBar(content: Text(l.hwSubmitNeedPhoto)));
      return;
    }
    setState(() => _sending = true);
    try {
      await context.read<AppState>().client!.submitHomework(
        widget.homeworkId,
        student: widget.studentId,
        photos: List.of(_picked),
        note: _note.text,
      );
      if (!mounted) return;
      HapticFeedback.lightImpact();
      setState(() {
        _picked.clear();
        _note.clear();
      });
      messenger.showSnackBar(SnackBar(content: Text(l.hwSubmitSent)));
      _reload.value++;
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.hwSubmitTitle),
      body: LoadView<HomeworkSubmissionStatus>(
        reload: _reload,
        load: () => portalLoad(
          context,
          (c) => c.homeworkSubmission(
            widget.homeworkId,
            student: widget.studentId,
          ),
        ),
        builder: (context, s) => ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context, top: 8),
          children: [
            _HomeworkHeader(s.homework, status: s.status),
            if (s.submission case final sub?) ...[
              if (sub.seen) _SeenBanner(sub),
              _SubmissionCard(sub),
            ],
            if (s.canSubmit) _form(context, s),
          ],
        ),
      ),
    );
  }

  Widget _form(BuildContext context, HomeworkSubmissionStatus s) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final again = s.submission != null;
    const tile = 84.0;
    return AppCard(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l.hwSubmitPhotosHint(s.maxPhotos), style: t.bodyMedium),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (var i = 0; i < _picked.length; i++)
                Stack(
                  key: Key('hws-picked-$i'),
                  clipBehavior: Clip.none,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: Image.memory(
                        Uint8List.fromList(_picked[i].$2),
                        width: tile,
                        height: tile,
                        fit: BoxFit.cover,
                        cacheWidth: 300,
                        semanticLabel: l.hwSubmitPhotoNumber(i + 1),
                        errorBuilder: (_, _, _) => Container(
                          width: tile,
                          height: tile,
                          color: scheme.surfaceContainerHighest,
                          child: Icon(
                            Icons.image_outlined,
                            color: scheme.outline,
                          ),
                        ),
                      ),
                    ),
                    PositionedDirectional(
                      top: -8,
                      end: -8,
                      child: IconButton.filledTonal(
                        key: Key('hws-remove-$i'),
                        tooltip: l.hwSubmitRemovePhoto,
                        visualDensity: VisualDensity.compact,
                        iconSize: 16,
                        onPressed: _sending
                            ? null
                            : () => setState(() => _picked.removeAt(i)),
                        icon: const Icon(Icons.close),
                      ),
                    ),
                  ],
                ),
              if (_picked.length < s.maxPhotos)
                Semantics(
                  button: true,
                  label: l.hwSubmitAddPhoto,
                  child: InkWell(
                    key: const Key('hws-add-photo'),
                    borderRadius: BorderRadius.circular(12),
                    onTap: _sending ? null : () => _add(s.maxPhotos),
                    child: Container(
                      width: tile,
                      height: tile,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: scheme.outlineVariant),
                        color: scheme.primary.withValues(alpha: 0.05),
                      ),
                      child: ExcludeSemantics(
                        child: Icon(
                          Icons.add_a_photo_outlined,
                          color: scheme.primary,
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 16),
          TextField(
            key: const Key('hws-note'),
            controller: _note,
            enabled: !_sending,
            minLines: 2,
            maxLines: 4,
            maxLength: 500,
            textCapitalization: TextCapitalization.sentences,
            decoration: InputDecoration(labelText: l.hwSubmitNoteLabel),
          ),
          if (again) ...[
            Text(l.hwSubmitReplaceHint, style: t.bodySmall),
            const SizedBox(height: 8),
          ],
          AppButton(
            key: const Key('hws-send'),
            primary: true,
            icon: Icons.send_outlined,
            label: again ? l.hwSubmitReplace : l.hwSubmitSend,
            loading: _sending,
            onPressed: _send,
          ),
        ],
      ),
    );
  }
}

/// Subject, title, class and due date of the homework, with the submission's status.
class _HomeworkHeader extends StatelessWidget {
  const _HomeworkHeader(this.h, {this.status, this.trailing});
  final HomeworkSummary h;
  final String? status;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final pill = homeworkSubmissionPill(l, status);
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              if (h.subject != null) StatusPill(h.subject!),
              if (h.dueBs != null)
                StatusPill(
                  l.dueOn(bsText(context, h.dueBs)),
                  color: StatusColors.warning,
                  icon: Icons.schedule,
                ),
              ?pill,
            ],
          ),
          const SizedBox(height: 10),
          Text(h.title, style: t.titleMedium),
          if (h.classLabel != null) ...[
            const SizedBox(height: 2),
            Text(h.classLabel!, style: t.bodySmall),
          ],
          if (trailing != null) ...[const SizedBox(height: 12), trailing!],
        ],
      ),
    );
  }
}

class _SeenBanner extends StatelessWidget {
  const _SeenBanner(this.sub);
  final HomeworkSubmission sub;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      key: const Key('hws-seen-banner'),
      color: StatusColors.success.withValues(alpha: 0.08),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const IconBadge(Icons.task_alt, color: StatusColors.success),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.hwSubmitSeenTitle, style: t.titleSmall),
                Text(
                  [
                    if (sub.seenBy != null) sub.seenBy!,
                    if (sub.seenBs != null) bsText(context, sub.seenBs),
                  ].join(' · '),
                  style: t.bodySmall,
                ),
                if (sub.teacherComment != null) ...[
                  const SizedBox(height: 10),
                  Text(l.hwSubmitTeacherComment, style: t.labelMedium),
                  const SizedBox(height: 2),
                  Text(sub.teacherComment!, style: t.bodyMedium),
                ],
                const SizedBox(height: 6),
                Text(l.hwSubmitSeenHint, style: t.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// What was sent: when and by whom, the photos and the note.
class _SubmissionCard extends StatelessWidget {
  const _SubmissionCard(this.sub);
  final HomeworkSubmission sub;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (sub.submittedBs != null)
            Text(
              l.hwSubmitSentBy(
                bsText(context, sub.submittedBs),
                sub.submittedByName ?? '',
              ),
              style: t.bodySmall,
            ),
          if (sub.isLate) ...[
            const SizedBox(height: 6),
            StatusPill(l.hwSubmitLate, color: StatusColors.warning),
          ],
          const SizedBox(height: 10),
          _Thumbnails(sub.photos),
          if (sub.note != null) ...[
            const SizedBox(height: 10),
            Text(l.hwSubmitNote, style: t.labelMedium),
            const SizedBox(height: 2),
            Text(sub.note!, style: t.bodyMedium),
          ],
        ],
      ),
    );
  }
}

// ---- Teachers and admins ----------------------------------------------------

/// One homework's photo submissions: how many of the class have sent it, each submission
/// (photos full screen, "Mark seen" with a comment) and who has not sent it yet.
class HomeworkSubmissionsScreen extends StatefulWidget {
  const HomeworkSubmissionsScreen({super.key, required this.homeworkId});
  final int homeworkId;

  @override
  State<HomeworkSubmissionsScreen> createState() =>
      _HomeworkSubmissionsScreenState();
}

class _HomeworkSubmissionsScreenState extends State<HomeworkSubmissionsScreen> {
  final _reload = ValueNotifier<int>(0);
  bool _missing = false;

  @override
  void dispose() {
    _reload.dispose();
    super.dispose();
  }

  Future<void> _markSeen(HomeworkSubmission sub) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final comment = await confirmAction(
      context,
      title: l.hwSubmitMarkSeenTitle(sub.studentName ?? ''),
      message: l.hwSubmitMarkSeenBody,
      confirmLabel: l.hwSubmitMarkSeen,
      noteLabel: l.hwSubmitCommentLabel,
    );
    if (comment == null || !mounted) return;
    try {
      await context.read<AppState>().client!.markHomeworkSeen(
        sub.id,
        comment: comment,
      );
      messenger.showSnackBar(SnackBar(content: Text(l.hwSubmitMarkedSeen)));
      _reload.value++;
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(apiErrorText(context, e))),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.hwSubmitSubmissions),
      body: LoadView<HomeworkSubmissionList>(
        reload: _reload,
        load: () => portalLoad(
          context,
          (c) => c.homeworkSubmissions(widget.homeworkId),
        ),
        builder: (context, data) {
          final missing = data.notSubmitted;
          return LazyList(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: listPadding(context, top: 8),
            rows: [
              (_) => _HomeworkHeader(
                data.homework,
                trailing: _Progress(data: data),
              ),
              (_) => Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                child: AppSegmented<bool>(
                  segments: {
                    false: l.hwSubmitTabSubmitted(data.submissions.length),
                    true: l.hwSubmitTabMissing(missing.length),
                  },
                  selected: _missing,
                  onChanged: (v) => setState(() => _missing = v),
                ),
              ),
              if (!_missing) ...[
                if (data.submissions.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.hourglass_empty,
                    title: l.hwSubmitNoneYet,
                    compact: true,
                  ),
                for (final sub in data.submissions)
                  (_) => _ReviewCard(sub, onMarkSeen: () => _markSeen(sub)),
              ] else ...[
                if (missing.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.task_alt,
                    title: l.hwSubmitAllIn,
                    compact: true,
                  )
                else
                  (_) => AppGroup(
                    children: [
                      for (final s in missing)
                        ListTile(
                          key: Key('hws-missing-${s.$1}'),
                          leading: InitialsAvatar(s.$2, size: 36),
                          title: Text(s.$2),
                          subtitle: s.$3 == null
                              ? null
                              : Text(l.rollNumber(s.$3!)),
                        ),
                    ],
                  ),
              ],
            ],
          );
        },
      ),
    );
  }
}

/// "12 of 30 submitted · 5 seen" with a ring.
class _Progress extends StatelessWidget {
  const _Progress({required this.data});
  final HomeworkSubmissionList data;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final accent = brandVivid(context);
    final share = data.classSize == 0 ? null : data.submitted / data.classSize;
    return Row(
      children: [
        RingProgress(
          value: share,
          label: share == null ? '–' : '${(share * 100).round()}%',
          size: 56,
          color: accent,
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                l.hwSubmitCounts(data.submitted, data.classSize),
                style: t.titleSmall,
              ),
              Text(l.hwSubmitSeenCount(data.seen), style: t.bodySmall),
            ],
          ),
        ),
      ],
    );
  }
}

/// One student's submission for the teacher: photos, note, and "Mark seen" (or the comment
/// once seen).
class _ReviewCard extends StatelessWidget {
  const _ReviewCard(this.sub, {required this.onMarkSeen});
  final HomeworkSubmission sub;
  final VoidCallback onMarkSeen;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final name = sub.studentName ?? '';
    return AppCard(
      key: Key('hws-submission-${sub.id}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              InitialsAvatar(name, size: 36),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(name, style: t.titleSmall),
                    Text(
                      [
                        if (sub.rollNo != null) l.rollNumber(sub.rollNo!),
                        if (sub.submittedBs != null)
                          bsText(context, sub.submittedBs),
                      ].join(' · '),
                      style: t.bodySmall,
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              sub.seen
                  ? StatusPill(
                      l.hwSubmitStatusSeen,
                      color: StatusColors.success,
                    )
                  : StatusPill(l.hwSubmitNew, color: StatusColors.info),
              if (sub.isLate)
                StatusPill(l.hwSubmitLate, color: StatusColors.warning),
            ],
          ),
          const SizedBox(height: 10),
          _Thumbnails(sub.photos, caption: name, size: 72),
          if (sub.note != null) ...[
            const SizedBox(height: 10),
            Text(sub.note!, style: t.bodyMedium),
          ],
          if (sub.seen && sub.teacherComment != null) ...[
            const SizedBox(height: 10),
            Text(l.hwSubmitTeacherComment, style: t.labelMedium),
            Text(sub.teacherComment!, style: t.bodyMedium),
          ],
          if (!sub.seen) ...[
            const SizedBox(height: 12),
            AppButton(
              key: Key('hws-mark-seen-${sub.id}'),
              icon: Icons.done,
              label: l.hwSubmitMarkSeen,
              onPressed: onMarkSeen,
            ),
          ],
        ],
      ),
    );
  }
}
