import 'package:image_picker/image_picker.dart';
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show passStatusLabel, passTypeLabel, portalLoad;

String _snackError(BuildContext context, ApiException e) =>
    apiErrorText(context, e);

// ---- Marks entry (teachers, admins) -------------------------------------------

class MarksEntryScreen extends StatefulWidget {
  const MarksEntryScreen({super.key});

  @override
  State<MarksEntryScreen> createState() => _MarksEntryScreenState();
}

class _MarksEntryScreenState extends State<MarksEntryScreen> {
  int? _term;
  MarksSubject? _subject;
  MarkSheet? _sheet;
  bool _loading = false;
  bool _saving = false;
  bool _dirty = false;

  /// Any mark outside 0…full marks.
  bool get _invalid {
    final s = _sheet;
    if (s == null) return false;
    bool bad(double? v, double? full) =>
        v != null && (v < 0 || (full != null && v > full));
    return s.rows.any(
      (r) =>
          !r.absent &&
          (bad(r.theory, s.theoryFull) || bad(r.practical, s.practicalFull)),
    );
  }

  Future<void> _loadSheet() async {
    if (_term == null || _subject == null) return;
    setState(() => _loading = true);
    try {
      final r = await portalLoad(
        context,
        (c) => c.markSheet(_term!, _subject!.sectionId, _subject!.subjectId),
      );
      if (mounted) setState(() => _sheet = r.data);
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(_snackError(context, e))));
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _saving = true);
    try {
      final n = await context.read<AppState>().client!.saveMarks(
        _term!,
        _subject!.sectionId,
        _subject!.subjectId,
        _sheet!.rows,
      );
      _dirty = false;
      messenger.showSnackBar(SnackBar(content: Text(l.marksSaved(n))));
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(_snackError(context, e))),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final sheet = _sheet;
    return PopScope(
      canPop: !_dirty,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (await confirmDiscard(context) && context.mounted) {
          _dirty = false;
          Navigator.of(context).pop();
        }
      },
      child: AppScaffold(
        title: Text(l.marksTitle),
        body: LoadView<MarksOptions>(
          load: () => portalLoad(context, (c) => c.marksOptions()),
          builder: (context, o) {
            if (o.subjects.isEmpty) {
              return ListView(
                children: [
                  EmptyState(
                    icon: Icons.grading_outlined,
                    title: l.marksNoSubjects,
                  ),
                ],
              );
            }
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
              children: [
                DropdownButtonFormField<int>(
                  isExpanded: true,
                  key: const Key('marks-term'),
                  initialValue: _term,
                  decoration: InputDecoration(labelText: l.examTerm),
                  items: [
                    for (final t in o.terms)
                      DropdownMenuItem(
                        value: t.$1,
                        child: Text(t.$3 ? '${t.$2} (${l.published})' : t.$2),
                      ),
                  ],
                  onChanged: (v) => setState(() {
                    _term = v;
                    _sheet = null;
                    _loadSheet();
                  }),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<MarksSubject>(
                  key: const Key('marks-subject'),
                  initialValue: _subject,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: l.subject),
                  items: [
                    for (final s in o.subjects)
                      DropdownMenuItem(
                        value: s,
                        child: Text(s.name, overflow: TextOverflow.ellipsis),
                      ),
                  ],
                  onChanged: (v) => setState(() {
                    _subject = v;
                    _sheet = null;
                    _loadSheet();
                  }),
                ),
                if (_loading)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: Center(child: CircularProgressIndicator()),
                  ),
                if (sheet != null) ...[
                  const SizedBox(height: 12),
                  if (sheet.locked)
                    EmptyState(
                      icon: Icons.lock_outline,
                      title: l.marksLocked,
                      compact: true,
                    ),
                  Text(
                    l.fullMarks(
                      sheet.theoryFull.toStringAsFixed(0),
                      sheet.practicalFull?.toStringAsFixed(0) ?? '–',
                    ),
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                  for (final r in sheet.rows)
                    _MarkRowCard(
                      row: r,
                      sheet: sheet,
                      onChanged: () => setState(() => _dirty = true),
                    ),
                ],
              ],
            );
          },
        ),
        bottomNavigationBar:
            sheet != null && !sheet.locked && sheet.rows.isNotEmpty
            ? SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
                  child: AppButton(
                    key: const Key('marks-save'),
                    primary: true,
                    loading: _saving,
                    label: _invalid ? l.marksFixErrors : l.saveMarks,
                    onPressed: _invalid ? null : _save,
                  ),
                ),
              )
            : null,
      ),
    );
  }
}

class _MarkRowCard extends StatelessWidget {
  const _MarkRowCard({
    required this.row,
    required this.sheet,
    required this.onChanged,
  });
  final MarkRow row;
  final MarkSheet sheet;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    String fmt(double? v) =>
        v == null ? '' : (v % 1 == 0 ? v.toStringAsFixed(0) : '$v');
    Widget field(
      String label,
      double? value,
      double full,
      ValueChanged<double?> set,
      String key,
    ) => Expanded(
      child: TextFormField(
        key: Key(key),
        initialValue: fmt(value),
        enabled: !sheet.locked && !row.absent,
        keyboardType: const TextInputType.numberWithOptions(decimal: true),
        autovalidateMode: AutovalidateMode.onUserInteraction,
        validator: (v) {
          final n = double.tryParse((v ?? '').trim());
          if ((v ?? '').trim().isNotEmpty && (n == null || n < 0 || n > full)) {
            return l.marksOutOfRange(fmt(full));
          }
          return null;
        },
        textInputAction: TextInputAction.next,
        decoration: InputDecoration(
          labelText: '$label / ${fmt(full)}',
          isDense: true,
        ),
        onChanged: (v) {
          set(v.trim().isEmpty ? null : double.tryParse(v.trim()));
          onChanged();
        },
      ),
    );
    return AppCard(
      margin: const EdgeInsets.symmetric(vertical: 4),
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 13,
                child: Text(
                  '${row.rollNo ?? '–'}',
                  style: const TextStyle(fontSize: 11),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  row.name,
                  style: Theme.of(context).textTheme.titleSmall,
                ),
              ),
              FilterChip(
                key: Key('absent-${row.enrollmentId}'),
                label: Text(l.statusAbsent),
                selected: row.absent,
                onSelected: sheet.locked
                    ? null
                    : (v) {
                        row.absent = v;
                        onChanged();
                      },
              ),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              field(
                l.theory,
                row.theory,
                sheet.theoryFull,
                (v) => row.theory = v,
                'theory-${row.enrollmentId}',
              ),
              if (sheet.practicalFull != null) ...[
                const SizedBox(width: 10),
                field(
                  l.practical,
                  row.practical,
                  sheet.practicalFull!,
                  (v) => row.practical = v,
                  'practical-${row.enrollmentId}',
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

// ---- Hostel & gate passes (parents) -------------------------------------------

class HostelScreen extends StatelessWidget {
  const HostelScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.hostelTitle),
      body: LoadView<ChildHostel>(
        load: () =>
            portalLoad(context, (c) => c.childHostel(student: studentId)),
        builder: (context, h) => !h.allocated
            ? ListView(
                children: [
                  EmptyState(icon: Icons.bed_outlined, title: l.hostelNone),
                ],
              )
            : ListView(
                padding: listPadding(context, top: 4),
                children: [
                  AppCard(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      children: [
                        InfoRow(l.hostelBuilding, h.building ?? '–'),
                        InfoRow(l.hostelRoom, h.room ?? '–'),
                        InfoRow(l.hostelBed, h.bed ?? '–'),
                        if (h.fee != null) InfoRow(l.monthlyFare, h.fee!),
                      ],
                    ),
                  ),
                  if (h.wardenPhone != null)
                    AppGroup(
                      title: l.contacts,
                      children: [
                        ListTile(
                          leading: const Icon(Icons.call_outlined),
                          title: Text(h.wardenName ?? l.warden),
                          subtitle: Text('${l.warden} · ${h.wardenPhone}'),
                          onTap: () => openExternal(
                            context,
                            'tel:${h.wardenPhone!.replaceAll(RegExp(r'[^\d+]'), '')}',
                          ),
                        ),
                      ],
                    ),
                ],
              ),
      ),
    );
  }
}

class GatePassesScreen extends StatelessWidget {
  const GatePassesScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.gatePassesTitle),
      body: LoadView<List<GatePass>>(
        load: () =>
            portalLoad(context, (c) => c.gatePasses(student: studentId)),
        builder: (context, passes) => passes.isEmpty
            ? ListView(
                children: [
                  EmptyState(
                    icon: Icons.door_front_door_outlined,
                    title: l.gatePassesNone,
                  ),
                ],
              )
            : ListView(
                padding: listPadding(context, top: 4),
                children: [
                  for (final p in passes)
                    AppCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  p.reason,
                                  style: Theme.of(context).textTheme.titleSmall,
                                ),
                              ),
                              StatusPill(
                                passStatusLabel(l, p.status),
                                color: p.status == 'returned'
                                    ? StatusColors.success
                                    : (p.status == 'departed'
                                          ? StatusColors.warning
                                          : StatusColors.info),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            passTypeLabel(l, p.type),
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                          if (p.departure != null)
                            InfoRow(l.leftAt, bsText(context, p.departure)),
                          if (p.expectedReturn != null)
                            InfoRow(
                              l.dueBack,
                              bsText(context, p.expectedReturn),
                            ),
                          if (p.returned != null)
                            InfoRow(l.cameBack, bsText(context, p.returned)),
                        ],
                      ),
                    ),
                ],
              ),
      ),
    );
  }
}

// ---- Messages (parents ↔ teachers) --------------------------------------------

class MessagesScreen extends StatefulWidget {
  const MessagesScreen({super.key, this.isTeacher = false});

  /// Teachers can start a conversation with any parent of their own students.
  final bool isTeacher;

  @override
  State<MessagesScreen> createState() => _MessagesScreenState();
}

class _MessagesScreenState extends State<MessagesScreen> {
  int _reload = 0;

  Future<void> _open(int id) async {
    await Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => ChatScreen(conversationId: id)));
    if (mounted) setState(() => _reload++);
  }

  Future<void> _pickParent() async {
    final picked = await Navigator.of(context).push<(int, int, String, String)>(
      MaterialPageRoute(builder: (_) => const _ContactPicker()),
    );
    if (picked == null || !mounted) return;
    await _start(
      picked.$1,
      picked.$3,
      guardianId: picked.$2,
      guardianName: picked.$4,
    );
  }

  Future<void> _start(
    int studentId,
    String student, {
    int? guardianId,
    String? guardianName,
    int? teacherId,
    String? teacherName,
  }) async {
    final l = AppLocalizations.of(context);
    final draft = await showDialog<(String, (String, List<int>)?)>(
      context: context,
      builder: (_) => _ComposeDialog(
        title: guardianName != null
            ? l.messageToParent(guardianName, student)
            : teacherName != null
            ? l.writeToTeacher(teacherName, student)
            : l.messageAbout(student),
      ),
    );
    if (draft == null || (draft.$1.isEmpty && draft.$2 == null) || !mounted) {
      return;
    }
    try {
      final id = await context.read<AppState>().client!.startConversation(
        studentId,
        draft.$1,
        guardian: guardianId,
        teacher: teacherId,
        photo: draft.$2,
      );
      if (mounted) await _open(id);
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(_snackError(context, e))));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.messagesTitle),
      bottomNavigationBar: widget.isTeacher
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
                child: AppButton(
                  key: const Key('new-message'),
                  primary: true,
                  icon: Icons.edit_outlined,
                  label: l.newMessage,
                  onPressed: _pickParent,
                ),
              ),
            )
          : null,
      body: LoadView<MessageInbox>(
        key: ValueKey(_reload),
        load: () => portalLoad(context, (c) => c.inbox()),
        builder: (context, inbox) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            if (!widget.isTeacher &&
                inbox.quietFrom != null &&
                inbox.canStart.isNotEmpty)
              (_) => Padding(
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 8),
                child: Text(
                  l.quietHoursNote(inbox.quietFrom!, inbox.quietTo ?? ''),
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
            for (final s in inbox.canStart)
              for (final t
                  in (inbox.teachers[s.$1]?.isNotEmpty ?? false)
                      ? inbox.teachers[s.$1]!
                      : [if (s.$3 != null) (0, s.$3!, '')])
                if (!inbox.conversations.any(
                  (c) => c.student == s.$2 && c.withName == t.$2,
                ))
                  (_) => AppCard(
                    key: Key('start-${s.$1}-${t.$1}'),
                    onTap: () => _start(
                      s.$1,
                      s.$2,
                      teacherId: t.$1 == 0 ? null : t.$1,
                      teacherName: t.$2,
                    ),
                    child: Row(
                      children: [
                        const IconBadge(Icons.edit_outlined),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(l.writeToTeacher(t.$2, s.$2)),
                              if (t.$3.isNotEmpty)
                                Text(
                                  t.$3,
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
            for (final s in inbox.canStart)
              if (s.$3 == null && (inbox.teachers[s.$1]?.isEmpty ?? true))
                (_) => AppCard(
                  child: Row(
                    children: [
                      const IconBadge(Icons.info_outline),
                      const SizedBox(width: 12),
                      Expanded(child: Text(l.noClassTeacher(s.$2))),
                    ],
                  ),
                ),
            if (inbox.conversations.isEmpty && inbox.canStart.isEmpty)
              (_) => EmptyState(
                icon: Icons.chat_bubble_outline,
                title: l.messagesNone,
              ),
            for (final c in inbox.conversations)
              (_) => AppCard(
                padding: const EdgeInsets.symmetric(vertical: 4),
                onTap: () => _open(c.id),
                child: ListTile(
                  leading: CircleAvatar(
                    child: Text(c.withName.isNotEmpty ? c.withName[0] : '?'),
                  ),
                  title: Text(
                    c.withName,
                    style: TextStyle(
                      fontWeight: c.unread > 0
                          ? FontWeight.w700
                          : FontWeight.w500,
                    ),
                  ),
                  subtitle: Text(
                    [c.student, if (c.preview != null) c.preview!].join(' · '),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  trailing: c.unread > 0
                      ? Badge(label: Text('${c.unread}'))
                      : (c.lastBs != null
                            ? Text(
                                bsText(context, c.lastBs),
                                style: Theme.of(context).textTheme.bodySmall,
                              )
                            : null),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Message box that owns its controller, so it is disposed only after the dialog has closed.
class _ComposeDialog extends StatefulWidget {
  const _ComposeDialog({required this.title});
  final String title;

  @override
  State<_ComposeDialog> createState() => _ComposeDialogState();
}

class _ComposeDialogState extends State<_ComposeDialog> {
  final _controller = TextEditingController();
  (String, List<int>)? _photo;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _pick() async {
    final p = await pickMessagePhoto(context);
    if (p != null && mounted) setState(() => _photo = p);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(widget.title),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          TextField(
            key: const Key('compose-message'),
            controller: _controller,
            maxLines: 4,
            maxLength: 2000,
            autofocus: true,
          ),
          TextButton.icon(
            key: const Key('compose-photo'),
            onPressed: _pick,
            icon: Icon(
              _photo == null
                  ? Icons.add_a_photo_outlined
                  : Icons.check_circle_outline,
            ),
            label: Text(_photo == null ? l.addPhoto : l.photoAttached),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.cancel),
        ),
        FilledButton(
          onPressed: () =>
              Navigator.pop(context, (_controller.text.trim(), _photo)),
          child: Text(l.send),
        ),
      ],
    );
  }
}

/// Pick a photo from the camera or gallery. Returns (file name, bytes), or null when cancelled.
Future<(String, List<int>)?> pickMessagePhoto(BuildContext context) async {
  final l = AppLocalizations.of(context);
  final source = await showModalBottomSheet<ImageSource>(
    context: context,
    builder: (_) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ListTile(
            leading: const Icon(Icons.photo_camera_outlined),
            title: Text(l.takePhoto),
            onTap: () => Navigator.pop(context, ImageSource.camera),
          ),
          ListTile(
            leading: const Icon(Icons.photo_library_outlined),
            title: Text(l.chooseFromGallery),
            onTap: () => Navigator.pop(context, ImageSource.gallery),
          ),
        ],
      ),
    ),
  );
  if (source == null) return null;
  final file = await ImagePicker().pickImage(
    source: source,
    maxWidth: 1600,
    imageQuality: 80,
  );
  if (file == null) return null;
  return (file.name, await file.readAsBytes());
}

/// Teachers: pick a parent of one of their students. Pops (studentId, guardianId, student, guardian).
class _ContactPicker extends StatefulWidget {
  const _ContactPicker();

  @override
  State<_ContactPicker> createState() => _ContactPickerState();
}

class _ContactPickerState extends State<_ContactPicker> {
  String _q = '';

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.chooseParent),
      body: LoadView<List<MessageContact>>(
        load: () => portalLoad(context, (c) => c.messageContacts()),
        builder: (context, contacts) {
          final shown = contacts
              .where(
                (c) =>
                    _q.isEmpty ||
                    c.student.toLowerCase().contains(_q) ||
                    c.guardians.any((g) => g.$2.toLowerCase().contains(_q)),
              )
              .toList();
          // The search stays on top; only the rows on screen are built.
          return Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
                child: TextField(
                  key: const Key('contact-search'),
                  decoration: InputDecoration(
                    hintText: l.searchStudentOrParent,
                    prefixIcon: const Icon(Icons.search),
                    isDense: true,
                  ),
                  onChanged: (v) => setState(() => _q = v.trim().toLowerCase()),
                ),
              ),
              Expanded(
                child: LazyList(
                  padding: listPadding(context),
                  rows: [
                    if (shown.isEmpty)
                      (_) => EmptyState(
                        icon: Icons.person_search_outlined,
                        title: l.noParentsFound,
                        compact: true,
                      ),
                    for (final c in shown)
                      (_) => AppCard(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            ListTile(
                              dense: true,
                              title: Text(
                                c.student,
                                style: Theme.of(context).textTheme.titleSmall,
                              ),
                              subtitle: Text(c.className),
                            ),
                            for (final g in c.guardians)
                              ListTile(
                                key: Key('parent-${c.studentId}-${g.$1}'),
                                leading: const Icon(Icons.person_outline),
                                title: Text(g.$2),
                                subtitle: Text(g.$3),
                                trailing: const Icon(Icons.chevron_right),
                                onTap: () => Navigator.of(
                                  context,
                                ).pop((c.studentId, g.$1, c.student, g.$2)),
                              ),
                          ],
                        ),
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
}

class ChatScreen extends StatefulWidget {
  const ChatScreen({super.key, required this.conversationId});
  final int conversationId;

  /// How often an open chat checks for new messages.
  static const refreshEvery = Duration(seconds: 15);

  @override
  State<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends State<ChatScreen> {
  final _text = TextEditingController();
  ChatThread? _thread;
  Object? _error;
  bool _sending = false;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _fetch();
    _timer = Timer.periodic(
      ChatScreen.refreshEvery,
      (_) => _fetch(quiet: true),
    );
  }

  @override
  void dispose() {
    _timer?.cancel();
    _text.dispose();
    super.dispose();
  }

  /// [quiet]: background refresh — keeps what is on screen if it fails.
  Future<void> _fetch({bool quiet = false}) async {
    try {
      final r = await portalLoad(
        context,
        (c) => c.thread(widget.conversationId),
      );
      if (mounted) {
        setState(() {
          _thread = r.data;
          _error = null;
        });
      }
    } catch (e) {
      if (mounted && !quiet) setState(() => _error = e);
    }
  }

  Future<void> _attach() async {
    final photo = await pickMessagePhoto(context);
    if (photo != null && mounted) await _send(photo: photo);
  }

  Future<void> _send({(String, List<int>)? photo}) async {
    final body = _text.text.trim();
    if (body.isEmpty && photo == null) return;
    setState(() => _sending = true);
    try {
      await context.read<AppState>().client!.reply(
        widget.conversationId,
        body,
        photo: photo,
      );
      _text.clear();
      await _fetch(quiet: true);
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(_snackError(context, e))));
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final t = _thread;
    if (t == null) {
      return AppScaffold(
        title: Text(l.messagesTitle),
        body: _error != null
            ? ErrorView(error: _error!, onRetry: _fetch)
            : const Center(child: CircularProgressIndicator()),
      );
    }
    return AppScaffold(
      title: Text(t.withName),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: Text(
              l.aboutStudent(t.student),
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _fetch,
              child: LazyList(
                reverse: true,
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 8,
                ),
                rows: [
                  for (final m in t.messages.reversed)
                    (context) => Align(
                      alignment: m.mine
                          ? Alignment.centerRight
                          : Alignment.centerLeft,
                      child: Container(
                        constraints: const BoxConstraints(maxWidth: 320),
                        margin: const EdgeInsets.symmetric(vertical: 4),
                        padding: const EdgeInsets.fromLTRB(12, 8, 12, 6),
                        decoration: BoxDecoration(
                          color: m.mine ? scheme.primary : scheme.surface,
                          borderRadius: BorderRadius.circular(14),
                          border: m.mine
                              ? null
                              : Border.all(color: scheme.outlineVariant),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (!m.mine)
                              Text(
                                m.from,
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: scheme.onSurfaceVariant,
                                ),
                              ),
                            if (m.photoUrl != null)
                              Padding(
                                padding: const EdgeInsets.only(bottom: 4),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(10),
                                  child: Image.network(
                                    m.photoUrl!,
                                    key: const Key('message-photo'),
                                    width: 220,
                                    // Decoded at its shown width, not the camera's.
                                    cacheWidth:
                                        (220 *
                                                MediaQuery.devicePixelRatioOf(
                                                  context,
                                                ))
                                            .round(),
                                    fit: BoxFit.cover,
                                    errorBuilder: (_, _, _) =>
                                        const Icon(Icons.broken_image_outlined),
                                  ),
                                ),
                              ),
                            if (m.body.isNotEmpty)
                              Text(
                                m.body,
                                style: TextStyle(
                                  color: m.mine
                                      ? scheme.onPrimary
                                      : scheme.onSurface,
                                ),
                              ),
                            const SizedBox(height: 2),
                            Text(
                              bsText(context, m.sentBs),
                              style: TextStyle(
                                fontSize: 11,
                                color: m.mine
                                    ? scheme.onPrimary.withValues(alpha: 0.75)
                                    : scheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
          if (t.canReply)
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 4, 12, 8),
                child: Row(
                  children: [
                    IconButton(
                      key: const Key('attach-photo'),
                      tooltip: AppLocalizations.of(context).addPhoto,
                      onPressed: _sending ? null : _attach,
                      icon: const Icon(Icons.add_a_photo_outlined),
                    ),
                    Expanded(
                      child: TextField(
                        key: const Key('reply'),
                        controller: _text,
                        minLines: 1,
                        maxLines: 4,
                        maxLength: 2000,
                        decoration: InputDecoration(
                          hintText: l.writeMessage,
                          counterText: '',
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.filled(
                      key: const Key('send-reply'),
                      tooltip: l.send,
                      onPressed: _sending ? null : () => _send(),
                      icon: const Icon(Icons.send),
                    ),
                  ],
                ),
              ),
            )
          else
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Icon(
                      Icons.lock_outline,
                      size: 16,
                      color: scheme.onSurfaceVariant,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        t.closed
                            ? l.conversationClosed
                            : l.readOnlyConversation,
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Teachers/admins: send a short push notice to the parents of one class section.
class ClassNoticeScreen extends StatefulWidget {
  const ClassNoticeScreen({super.key});

  @override
  State<ClassNoticeScreen> createState() => _ClassNoticeScreenState();
}

class _ClassNoticeScreenState extends State<ClassNoticeScreen> {
  final _title = TextEditingController();
  final _body = TextEditingController();
  int? _section;
  List<(int, String)> _sections = const [];
  bool _sending = false;
  int _reload = 0;

  @override
  void dispose() {
    _title.dispose();
    _body.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    if (_section == null ||
        _title.text.trim().isEmpty ||
        _body.text.trim().isEmpty) {
      messenger.showSnackBar(SnackBar(content: Text(l.classNoticeIncomplete)));
      return;
    }
    final section = _sections
        .firstWhere((x) => x.$1 == _section, orElse: () => (0, ''))
        .$2;
    final ok = await confirmAction(
      context,
      title: l.classNoticeConfirm(section),
      message: '${_title.text.trim()}\n\n${_body.text.trim()}',
      confirmLabel: l.send,
    );
    if (ok == null || !mounted) return;
    setState(() => _sending = true);
    try {
      await context.read<AppState>().client!.broadcast(
        _section!,
        _title.text.trim(),
        _body.text.trim(),
      );
      _title.clear();
      _body.clear();
      messenger.showSnackBar(SnackBar(content: Text(l.classNoticeSent)));
      setState(() => _reload++);
    } on ApiException catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(content: Text(_snackError(context, e))),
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
      title: Text(l.classNoticeTitle),
      body: LoadView<BroadcastOptions>(
        key: ValueKey(_reload),
        load: () => portalLoad(context, (c) => c.broadcastOptions()),
        builder: (context, o) {
          _sections = o.sections;
          return o.sections.isEmpty
              ? EmptyState(
                  icon: Icons.groups_outlined,
                  title: l.classNoticeNoSections,
                )
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Text(
                      l.classNoticeHelp(o.remaining),
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    const SizedBox(height: 16),
                    DropdownButtonFormField<int>(
                      isExpanded: true,
                      key: const Key('notice-section'),
                      initialValue: _section,
                      decoration: InputDecoration(
                        labelText: l.classNoticeSection,
                      ),
                      items: [
                        for (final s in o.sections)
                          DropdownMenuItem(value: s.$1, child: Text(s.$2)),
                      ],
                      onChanged: (v) => setState(() => _section = v),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      key: const Key('notice-title'),
                      controller: _title,
                      maxLength: 65,
                      decoration: InputDecoration(
                        labelText: l.classNoticeTitleField,
                      ),
                    ),
                    TextField(
                      key: const Key('notice-body'),
                      controller: _body,
                      maxLines: 4,
                      maxLength: 240,
                      decoration: InputDecoration(labelText: l.classNoticeBody),
                    ),
                    const SizedBox(height: 12),
                    AppButton(
                      key: const Key('notice-send'),
                      primary: true,
                      icon: Icons.send,
                      label: l.send,
                      loading: _sending,
                      onPressed: o.remaining > 0 ? _send : null,
                    ),
                  ],
                );
        },
      ),
    );
  }
}
