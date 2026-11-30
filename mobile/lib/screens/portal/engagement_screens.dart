import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/api_client.dart';
import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

/// Parent engagement: permission slips, parent–teacher meetings and replies to school events.
/// Parents use one screen for all three ([FormsMeetingsScreen]); teachers open meetings
/// ([MeetingsScreen]); admins also publish slips and follow the answers.

ApiClient _client(BuildContext context) => context.read<AppState>().client!;

void _snack(ScaffoldMessengerState messenger, String text) =>
    messenger.showSnackBar(SnackBar(content: Text(text)));

String _hhmm(TimeOfDay t) =>
    '${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}';

String rsvpLabel(AppLocalizations l, String response) => switch (response) {
  'going' => l.rsvpGoing,
  'maybe' => l.rsvpMaybe,
  'not_going' => l.rsvpNotGoing,
  _ => response,
};

Color rsvpColor(String response) => switch (response) {
  'going' => StatusColors.success,
  'maybe' => StatusColors.warning,
  _ => Colors.grey,
};

String slipDecisionLabel(AppLocalizations l, String? decision) =>
    switch (decision) {
      'allow' => l.slipAllowed,
      'decline' => l.slipDeclined,
      _ => l.slipNotAnswered,
    };

Color slipDecisionColor(String? decision) => switch (decision) {
  'allow' => StatusColors.success,
  'decline' => StatusColors.danger,
  _ => StatusColors.warning,
};

/// A small icon and a line of text (when, where …) on a card.
class _IconLine extends StatelessWidget {
  const _IconLine(this.icon, this.text);
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 1),
            child: Icon(
              icon,
              size: 16,
              color: Theme.of(context).colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: t.bodyMedium)),
        ],
      ),
    );
  }
}

// ---- Parents: one place for forms, meetings and events --------------------------

class _ParentHub {
  const _ParentHub({
    required this.slips,
    required this.meetings,
    required this.events,
  });
  final List<PermissionSlip> slips;
  final PtmList meetings;
  final List<RsvpEvent> events;
}

/// "Forms & meetings": permission slips to answer, meeting times to book (and cancel),
/// and upcoming events to reply to. Each part only when the school uses it.
class FormsMeetingsScreen extends StatefulWidget {
  const FormsMeetingsScreen({
    super.key,
    this.slips = true,
    this.meetings = true,
    this.events = true,
  });

  /// The school uses permission slips (the permission_slips module).
  final bool slips;

  /// The school uses parent–teacher meetings (the meetings module).
  final bool meetings;

  /// The school takes event replies ('event_replies': the events module, with replies
  /// switched on in its settings).
  final bool events;

  @override
  State<FormsMeetingsScreen> createState() => _FormsMeetingsScreenState();
}

class _FormsMeetingsScreenState extends State<FormsMeetingsScreen> {
  int _reload = 0;

  void _refresh() => setState(() => _reload++);

  Future<Loaded<_ParentHub>> _load() async {
    final c = _client(context);
    final w = widget;
    // Only what the school uses is asked for (the others answer 404).
    final r = await Future.wait<Object>([
      w.slips ? c.slips() : Future.value(const Loaded(<PermissionSlip>[])),
      w.meetings ? c.meetings() : Future.value(const Loaded(PtmList())),
      w.events ? c.rsvpEvents() : Future.value(const Loaded(<RsvpEvent>[])),
    ]);
    return Loaded(
      _ParentHub(
        slips: (r[0] as Loaded<List<PermissionSlip>>).data,
        meetings: (r[1] as Loaded<PtmList>).data,
        events: (r[2] as Loaded<List<RsvpEvent>>).data,
      ),
    );
  }

  Future<void> _answer(PermissionSlip slip, SlipAnswer child) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _SlipAnswerSheet(slip: slip, answer: child),
    );
    if (ok == true && mounted) {
      _snack(messenger, l.slipSent);
      _refresh();
    }
  }

  Future<void> _book(PtmMeeting meeting, PtmChild child, int hours) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final time = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _SlotPickerSheet(
        meetingId: meeting.id,
        student: child,
        cancelHours: hours,
      ),
    );
    if (time != null && mounted) {
      _snack(messenger, l.ptmBooked(time));
      _refresh();
    }
  }

  Future<void> _cancel(PtmChild child) async {
    final l = AppLocalizations.of(context);
    final booking = child.booking;
    if (booking == null) return;
    final messenger = ScaffoldMessenger.of(context);
    final ok = await confirmAction(
      context,
      title: l.ptmCancelConfirm(child.name, booking.time),
      confirmLabel: l.ptmCancelBooking,
      destructive: true,
    );
    if (ok == null || !mounted) return;
    try {
      await _client(context).cancelMeetingBooking(booking.id);
      _snack(messenger, l.ptmCancelled);
      _refresh();
    } on ApiException catch (e) {
      if (mounted) _snack(messenger, apiErrorText(context, e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.slipHubTitle),
      body: LoadView<_ParentHub>(
        key: ValueKey(_reload),
        load: _load,
        builder: (context, hub) {
          final waiting = hub.slips.fold<int>(0, (n, s) => n + s.waiting);
          return LazyList(
            padding: listPadding(context, top: 4),
            rows: [
              if (widget.slips) ...[
                (_) => SectionHeader(
                  waiting > 0
                      ? '${l.slipTitle} · ${l.slipWaitingCount(waiting)}'
                      : l.slipTitle,
                ),
                if (hub.slips.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.assignment_outlined,
                    title: l.slipNone,
                    compact: true,
                  )
                else
                  for (final s in hub.slips)
                    (_) => _SlipCard(
                      key: Key('slip-${s.id}'),
                      slip: s,
                      onAnswer: (child) => _answer(s, child),
                    ),
              ],
              if (widget.meetings) ...[
                (_) => SectionHeader(l.ptmTitle),
                if (hub.meetings.meetings.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.groups_outlined,
                    title: l.ptmNone,
                    compact: true,
                  )
                else
                  for (final m in hub.meetings.meetings)
                    (_) => _ParentMeetingCard(
                      key: Key('ptm-${m.id}'),
                      meeting: m,
                      onBook: (child) =>
                          _book(m, child, hub.meetings.cancelHours),
                      onCancel: _cancel,
                    ),
              ],
              if (widget.events) ...[
                (_) => SectionHeader(l.rsvpUpcoming),
                if (hub.events.isEmpty)
                  (_) => EmptyState(
                    icon: Icons.event_outlined,
                    title: l.noUpcomingEvents,
                    compact: true,
                  )
                else
                  for (final e in hub.events)
                    (_) => _RsvpEventCard(key: Key('rsvp-${e.slug}'), event: e),
              ],
            ],
          );
        },
      ),
    );
  }
}

/// A slip with each of the parent's children and their answer.
class _SlipCard extends StatelessWidget {
  const _SlipCard({super.key, required this.slip, required this.onAnswer});
  final PermissionSlip slip;
  final ValueChanged<SlipAnswer> onAnswer;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final due = bsText(context, slip.dueBs);
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(slip.title, style: t.titleSmall),
          const SizedBox(height: 2),
          Text(
            [
              slip.isOpen ? l.slipAnswerBy(due) : l.slipClosedOn(due),
              ?slip.audience,
            ].join(' · '),
            style: t.bodySmall,
          ),
          if (!slip.requiresResponse || !slip.isOpen) ...[
            const SizedBox(height: 6),
            StatusPill(
              slip.isOpen ? l.slipInfoOnly : l.slipClosed,
              color: slip.isOpen ? StatusColors.info : Colors.grey,
            ),
          ],
          if (slip.details != null) ...[
            const SizedBox(height: 8),
            Text(slip.details!, maxLines: 6, overflow: TextOverflow.ellipsis),
          ],
          const Divider(height: 20),
          for (final c in slip.children)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Row(
                children: [
                  InitialsAvatar(c.name, size: 34),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(c.name, style: t.bodyLarge),
                        const SizedBox(height: 2),
                        // The button wraps under the status on narrow screens.
                        Wrap(
                          spacing: 8,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            StatusPill(
                              slipDecisionLabel(l, c.decision),
                              color: slipDecisionColor(c.decision),
                            ),
                            if (slip.isOpen)
                              TextButton(
                                key: Key(
                                  'slip-answer-${slip.id}-${c.studentId}',
                                ),
                                onPressed: () => onAnswer(c),
                                child: Text(
                                  c.decision == null
                                      ? l.slipAnswer
                                      : l.slipChange,
                                ),
                              ),
                          ],
                        ),
                        if (c.note != null)
                          Padding(
                            padding: const EdgeInsets.only(top: 2),
                            child: Text('“${c.note}”', style: t.bodySmall),
                          ),
                      ],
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

/// Allow / Decline for one child, with an optional note for the school.
class _SlipAnswerSheet extends StatefulWidget {
  const _SlipAnswerSheet({required this.slip, required this.answer});
  final PermissionSlip slip;
  final SlipAnswer answer;

  @override
  State<_SlipAnswerSheet> createState() => _SlipAnswerSheetState();
}

class _SlipAnswerSheetState extends State<_SlipAnswerSheet> {
  late String? _decision = widget.answer.decision;
  late final _note = TextEditingController(text: widget.answer.note);
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final l = AppLocalizations.of(context);
    final decision = _decision;
    if (decision == null) {
      setState(() => _error = l.slipChooseAnswer);
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    try {
      await _client(context).answerSlip(
        widget.slip.id,
        student: widget.answer.studentId,
        decision: decision,
        note: _note.text,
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
    final t = Theme.of(context).textTheme;
    Widget choice(String value, String label, IconData icon) => Expanded(
      child: AppButton(
        key: Key('slip-$value'),
        primary: _decision == value,
        icon: icon,
        label: label,
        onPressed: () => setState(() {
          _decision = value;
          _error = null;
        }),
      ),
    );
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
          Text(l.slipFor(widget.answer.name), style: t.titleLarge),
          const SizedBox(height: 4),
          Text(widget.slip.title, style: t.titleSmall),
          if (widget.slip.details != null) ...[
            const SizedBox(height: 8),
            Flexible(
              child: SingleChildScrollView(child: Text(widget.slip.details!)),
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              choice('allow', l.slipAllow, Icons.check),
              const SizedBox(width: 12),
              choice('decline', l.slipDecline, Icons.close),
            ],
          ),
          const SizedBox(height: 12),
          TextField(
            key: const Key('slip-note'),
            controller: _note,
            maxLength: 500,
            maxLines: 2,
            textCapitalization: TextCapitalization.sentences,
            decoration: InputDecoration(labelText: l.slipNote),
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
            key: const Key('slip-send'),
            primary: true,
            label: l.slipSend,
            loading: _sending,
            onPressed: _send,
          ),
        ],
      ),
    );
  }
}

/// A meeting the parent can book: when, where, and each child's time (or a button to book).
class _ParentMeetingCard extends StatelessWidget {
  const _ParentMeetingCard({
    super.key,
    required this.meeting,
    required this.onBook,
    required this.onCancel,
  });
  final PtmMeeting meeting;
  final ValueChanged<PtmChild> onBook;
  final ValueChanged<PtmChild> onCancel;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final m = meeting;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const IconBadge(Icons.groups_outlined),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(m.title, style: t.titleSmall),
                    if (m.teacher != null)
                      Text(l.ptmWithTeacher(m.teacher!), style: t.bodySmall),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          _IconLine(
            Icons.schedule,
            l.ptmWhen(bsText(context, m.dateBs), m.startsAt, m.endsAt),
          ),
          if (m.location != null) _IconLine(Icons.place_outlined, m.location!),
          _IconLine(
            Icons.event_available_outlined,
            l.ptmFreeSlots(m.freeSlots),
          ),
          const Divider(height: 20),
          for (final c in m.children)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Row(
                children: [
                  InitialsAvatar(c.name, size: 34),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(c.name, style: t.bodyLarge),
                        // The button wraps under the booking on narrow screens.
                        Wrap(
                          spacing: 8,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            if (c.booking != null)
                              StatusPill(
                                l.ptmBookedAt(c.booking!.time),
                                color: StatusColors.success,
                                icon: Icons.check,
                              ),
                            if (c.booking == null && m.freeSlots > 0)
                              TextButton(
                                key: Key('ptm-book-${m.id}-${c.studentId}'),
                                onPressed: () => onBook(c),
                                child: Text(l.ptmBook),
                              )
                            else if (c.booking != null && c.booking!.canCancel)
                              TextButton(
                                key: Key('ptm-cancel-${m.id}-${c.studentId}'),
                                onPressed: () => onCancel(c),
                                child: Text(l.ptmCancelBooking),
                              ),
                          ],
                        ),
                        if (c.booking != null && !c.booking!.canCancel)
                          Text(l.ptmCancelClosed, style: t.bodySmall),
                      ],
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

/// The meeting's times: free ones can be picked; taken and past ones cannot.
/// Pops with the booked time.
class _SlotPickerSheet extends StatefulWidget {
  const _SlotPickerSheet({
    required this.meetingId,
    required this.student,
    required this.cancelHours,
  });
  final int meetingId;
  final PtmChild student;
  final int cancelHours;

  @override
  State<_SlotPickerSheet> createState() => _SlotPickerSheetState();
}

class _SlotPickerSheetState extends State<_SlotPickerSheet> {
  late Future<Loaded<PtmMeeting>> _meeting = _load();
  String? _chosen;
  bool _sending = false;
  String? _error;

  Future<Loaded<PtmMeeting>> _load() =>
      _client(context).meeting(widget.meetingId);

  Future<void> _book() async {
    final time = _chosen;
    if (time == null) return;
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    try {
      await _client(context).bookMeeting(
        widget.meetingId,
        student: widget.student.studentId,
        slot: time,
      );
      nav.pop(time);
    } on ApiException catch (e) {
      if (!mounted) return;
      // Someone may just have taken it: show the times again as they are now.
      setState(() {
        _error = apiErrorText(context, e);
        _chosen = null;
        _meeting = _load();
      });
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: EdgeInsets.fromLTRB(
        20,
        0,
        20,
        20 + MediaQuery.paddingOf(context).bottom,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l.ptmChooseTime(widget.student.name), style: t.titleLarge),
          const SizedBox(height: 12),
          Flexible(
            child: FutureBuilder<Loaded<PtmMeeting>>(
              future: _meeting,
              builder: (context, snap) {
                if (snap.hasError) {
                  return Text(errorText(context, snap.error!));
                }
                final m = snap.data?.data;
                if (m == null) {
                  return const SizedBox(
                    height: 120,
                    child: Center(child: CircularProgressIndicator()),
                  );
                }
                final open = [
                  for (final s in m.slots)
                    if (!s.past) s,
                ];
                if (!open.any((s) => s.free)) {
                  return Text(l.ptmNoFreeTimes);
                }
                return SingleChildScrollView(
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final s in open)
                        ChoiceChip(
                          key: Key('ptm-slot-${s.time}'),
                          label: Text(s.time),
                          tooltip: s.free ? null : l.ptmTaken,
                          selected: _chosen == s.time,
                          onSelected: s.free
                              ? (_) => setState(() => _chosen = s.time)
                              : null,
                        ),
                    ],
                  ),
                );
              },
            ),
          ),
          const SizedBox(height: 12),
          Text(l.ptmCancelHint(widget.cancelHours), style: t.bodySmall),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ),
          const SizedBox(height: 12),
          AppButton(
            key: const Key('ptm-book-confirm'),
            primary: true,
            label: _chosen == null ? l.ptmBook : l.ptmBookTime(_chosen!),
            loading: _sending,
            onPressed: _chosen == null ? null : _book,
          ),
        ],
      ),
    );
  }
}

/// An upcoming event with the parent's reply buttons.
class _RsvpEventCard extends StatelessWidget {
  const _RsvpEventCard({super.key, required this.event});
  final RsvpEvent event;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final e = event;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const IconBadge(Icons.event_outlined, color: StatusColors.info),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(e.title, style: t.titleSmall),
                    Text(
                      [
                        bsText(context, e.dateBs),
                        ?e.time,
                        ?e.location,
                      ].join(' · '),
                      style: t.bodySmall,
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          RsvpReplyControl(event: e),
        ],
      ),
    );
  }
}

/// Going / Maybe / Not going for one event, saved straight away. Going asks how many
/// people come. Shows the reply only once replies are closed (cancelled or over).
class RsvpReplyControl extends StatefulWidget {
  const RsvpReplyControl({super.key, required this.event});
  final RsvpEvent event;

  @override
  State<RsvpReplyControl> createState() => _RsvpReplyControlState();
}

class _RsvpReplyControlState extends State<RsvpReplyControl> {
  late RsvpEvent _event = widget.event;
  bool _saving = false;

  @override
  void didUpdateWidget(RsvpReplyControl old) {
    super.didUpdateWidget(old);
    if (old.event != widget.event) _event = widget.event;
  }

  Future<void> _reply(String response) async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    int? attending;
    if (response == 'going') {
      attending = await showModalBottomSheet<int>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (_) => _PeopleSheet(initial: _event.myReply?.attending ?? 1),
      );
      if (attending == null || !mounted) return;
    } else if (response == 'maybe') {
      attending = _event.myReply?.attending;
    }
    setState(() => _saving = true);
    try {
      final saved = await _client(
        context,
      ).replyToEvent(_event.slug, response: response, attending: attending);
      if (!mounted) return;
      setState(
        () => _event = _event.withReply(
          saved.myReply ?? RsvpReply(response, attending: attending),
        ),
      );
      _snack(messenger, l.rsvpSaved);
    } on ApiException catch (e) {
      if (mounted) _snack(messenger, apiErrorText(context, e));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final e = _event;
    final mine = e.myReply;
    if (e.isCancelled) {
      return StatusPill(l.cancelled, color: StatusColors.danger);
    }
    if (!e.canReply) {
      return Text(
        mine == null
            ? l.rsvpClosed
            : '${l.rsvpYourReply}: ${rsvpLabel(l, mine.response)}',
        style: t.bodySmall,
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 8,
          runSpacing: 6,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            for (final r in const ['going', 'maybe', 'not_going'])
              ChoiceChip(
                key: Key('rsvp-${e.slug}-$r'),
                label: Text(rsvpLabel(l, r)),
                selected: mine?.response == r,
                onSelected: _saving ? null : (_) => _reply(r),
              ),
            if (_saving)
              const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
          ],
        ),
        if (mine != null &&
            mine.response == 'going' &&
            mine.attending != null) ...[
          const SizedBox(height: 4),
          TextButton.icon(
            key: Key('rsvp-${e.slug}-people'),
            icon: const Icon(Icons.people_outline, size: 18),
            label: Text(l.rsvpPeople(mine.attending!)),
            onPressed: _saving ? null : () => _reply('going'),
          ),
        ],
      ],
    );
  }
}

/// How many people come (1–10).
class _PeopleSheet extends StatefulWidget {
  const _PeopleSheet({required this.initial});
  final int initial;

  @override
  State<_PeopleSheet> createState() => _PeopleSheetState();
}

class _PeopleSheetState extends State<_PeopleSheet> {
  late int _count = widget.initial.clamp(1, 10);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return SingleChildScrollView(
      padding: EdgeInsets.fromLTRB(
        20,
        0,
        20,
        20 + MediaQuery.paddingOf(context).bottom,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l.rsvpHowMany, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (var i = 1; i <= 10; i++)
                ChoiceChip(
                  key: Key('rsvp-people-$i'),
                  label: Text('$i'),
                  selected: _count == i,
                  onSelected: (_) => setState(() => _count = i),
                ),
            ],
          ),
          const SizedBox(height: 16),
          AppButton(
            key: const Key('rsvp-save'),
            primary: true,
            label: l.rsvpSave,
            onPressed: () => Navigator.of(context).pop(_count),
          ),
        ],
      ),
    );
  }
}

/// On an event's page (signed-in parents): their reply. Shows nothing while loading,
/// offline, or when replies are not available (the event page has no portal features:
/// with 'event_replies' off the server answers 404, so this stays hidden).
class EventReplyPanel extends StatefulWidget {
  const EventReplyPanel({super.key, required this.slug});
  final String slug;

  @override
  State<EventReplyPanel> createState() => _EventReplyPanelState();
}

class _EventReplyPanelState extends State<EventReplyPanel> {
  late final Future<RsvpEvent?> _event = _client(context)
      .rsvpEvent(widget.slug)
      .then<RsvpEvent?>((r) => r.data)
      .catchError((Object _) => null);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return FutureBuilder<RsvpEvent?>(
      future: _event,
      builder: (context, snap) {
        final e = snap.data;
        if (e == null) return const SizedBox.shrink();
        return Padding(
          key: const Key('event-reply'),
          padding: const EdgeInsets.only(top: 8, bottom: 8),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                l.rsvpYourReply,
                style: Theme.of(context).textTheme.titleSmall,
              ),
              if (e.canReply)
                Padding(
                  padding: const EdgeInsets.only(top: 2, bottom: 8),
                  child: Text(
                    l.rsvpReplyHint,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
              RsvpReplyControl(event: e),
            ],
          ),
        );
      },
    );
  }
}

// ---- Teachers and admins: meetings ---------------------------------------------

/// Meeting days: a teacher's own, or (admins) every teacher's. Opens the schedule; the
/// button at the bottom opens a new one.
class MeetingsScreen extends StatefulWidget {
  const MeetingsScreen({super.key});

  @override
  State<MeetingsScreen> createState() => _MeetingsScreenState();
}

class _MeetingsScreenState extends State<MeetingsScreen> {
  int _reload = 0;

  Future<void> _new() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final ok = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => const NewMeetingScreen()));
    if (ok == true && mounted) {
      _snack(messenger, l.ptmCreated);
      setState(() => _reload++);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(l.ptmTitle),
      body: LoadView<PtmList>(
        key: ValueKey(_reload),
        load: () => portalLoad(context, (c) => c.meetings()),
        builder: (context, list) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            if (list.meetings.isEmpty)
              (_) =>
                  EmptyState(icon: Icons.groups_outlined, title: l.ptmStaffNone)
            else
              for (final m in list.meetings)
                (_) => AppCard(
                  key: Key('ptm-${m.id}'),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          MeetingScheduleScreen(id: m.id, title: m.title),
                    ),
                  ),
                  child: Row(
                    children: [
                      const IconBadge(Icons.groups_outlined),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(m.title, style: t.titleSmall),
                            Text(
                              l.ptmWhen(
                                bsText(context, m.dateBs),
                                m.startsAt,
                                m.endsAt,
                              ),
                              style: t.bodySmall,
                            ),
                            Text(
                              [
                                if (m.teacher != null)
                                  l.ptmWithTeacher(m.teacher!),
                                ...m.sections,
                              ].join(' · '),
                              style: t.bodySmall,
                            ),
                            const SizedBox(height: 6),
                            Wrap(
                              spacing: 6,
                              runSpacing: 4,
                              children: [
                                StatusPill(
                                  l.ptmBookedCount(m.booked, m.totalSlots),
                                  color: m.booked > 0
                                      ? StatusColors.success
                                      : null,
                                ),
                                if (m.isOver)
                                  StatusPill(l.ptmOver, color: Colors.grey),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const Icon(Icons.chevron_right),
                    ],
                  ),
                ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: AppButton(
            key: const Key('ptm-new'),
            primary: true,
            icon: Icons.add,
            label: l.ptmNew,
            onPressed: _new,
          ),
        ),
      ),
    );
  }
}

/// A meeting's day, slot by slot: who booked (student, class, parent; the parent's phone
/// only for admins) or free.
class MeetingScheduleScreen extends StatelessWidget {
  const MeetingScheduleScreen({
    super.key,
    required this.id,
    required this.title,
  });
  final int id;
  final String title;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(title),
      body: LoadView<PtmMeeting>(
        load: () => portalLoad(context, (c) => c.meeting(id)),
        builder: (context, m) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            (_) => AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (m.teacher != null)
                    Text(l.ptmWithTeacher(m.teacher!), style: t.titleSmall),
                  _IconLine(
                    Icons.schedule,
                    l.ptmWhen(bsText(context, m.dateBs), m.startsAt, m.endsAt),
                  ),
                  if (m.location != null)
                    _IconLine(Icons.place_outlined, m.location!),
                  if (m.sections.isNotEmpty)
                    _IconLine(Icons.class_outlined, m.sections.join(', ')),
                  const SizedBox(height: 8),
                  StatusPill(
                    l.ptmBookedCount(m.booked, m.totalSlots),
                    color: m.booked > 0 ? StatusColors.success : null,
                  ),
                ],
              ),
            ),
            (_) => AppGroup(
              indent: 76,
              children: [
                for (final s in m.slots)
                  Padding(
                    key: Key('ptm-slot-${s.time}'),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 10,
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        SizedBox(
                          width: 48,
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: Alignment.centerLeft,
                            child: Text(s.time, style: t.titleSmall),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: s.booking == null
                              ? Text(
                                  l.ptmFree,
                                  style: t.bodyMedium?.copyWith(
                                    color: Theme.of(
                                      context,
                                    ).colorScheme.onSurfaceVariant,
                                  ),
                                )
                              : Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      s.booking!.student,
                                      style: t.bodyLarge,
                                    ),
                                    Text(
                                      [
                                        ?s.booking!.className,
                                        if (s.booking!.rollNo != null)
                                          l.rollNumber(s.booking!.rollNo!),
                                      ].join(' · '),
                                      style: t.bodySmall,
                                    ),
                                    if (s.booking!.guardian != null)
                                      Text(
                                        [
                                          l.ptmParent(s.booking!.guardian!),
                                          ?s.booking!.phone,
                                        ].join(' · '),
                                        style: t.bodySmall,
                                      ),
                                  ],
                                ),
                        ),
                      ],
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

/// Open a meeting day: date, times, slot length, place and the classes it is for
/// (admins also choose the teacher). Pops true when it was opened.
class NewMeetingScreen extends StatefulWidget {
  const NewMeetingScreen({super.key});

  @override
  State<NewMeetingScreen> createState() => _NewMeetingScreenState();
}

class _NewMeetingScreenState extends State<NewMeetingScreen> {
  final _title = TextEditingController();
  final _location = TextEditingController();
  DateTime? _date;
  TimeOfDay _start = const TimeOfDay(hour: 10, minute: 0);
  TimeOfDay _end = const TimeOfDay(hour: 12, minute: 0);
  int? _slot;
  int? _teacher;
  final _sections = <int>{};
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _location.dispose();
    super.dispose();
  }

  Future<void> _pickTime(bool start) async {
    final t = await showTimePicker(
      context: context,
      initialTime: start ? _start : _end,
    );
    if (t != null) setState(() => start ? _start = t : _end = t);
  }

  Future<void> _create(PtmOptions o) async {
    final l = AppLocalizations.of(context);
    final date = _date;
    final error = switch (true) {
      _ when o.teachers.isNotEmpty && _teacher == null => l.ptmChooseTeacher,
      _ when date == null => l.ptmChooseDate,
      _ when _end.hour * 60 + _end.minute <= _start.hour * 60 + _start.minute =>
        l.ptmEndAfterStart,
      _ when _sections.isEmpty => l.ptmChooseSections,
      _ => null,
    };
    if (error != null || date == null) {
      setState(() => _error = error);
      return;
    }
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    try {
      await _client(context).createMeeting(
        date: date,
        start: _hhmm(_start),
        end: _hhmm(_end),
        slotMinutes: _slot ?? _defaultSlot(o),
        sections: _sections.toList(),
        teacher: _teacher,
        title: _title.text,
        location: _location.text,
      );
      nav.pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = apiErrorText(context, e));
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  static int _defaultSlot(PtmOptions o) =>
      o.slotMinutes.contains(10) ? 10 : o.slotMinutes.first;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(l.ptmNew),
      body: LoadView<PtmOptions>(
        load: () => portalLoad(context, (c) => c.meetingOptions()),
        builder: (context, o) => ListView(
          padding: listPadding(context, top: 8),
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
              child: Text(l.ptmNewHelp, style: t.bodySmall),
            ),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (o.teachers.isNotEmpty) ...[
                    DropdownButtonFormField<int>(
                      key: const Key('ptm-teacher'),
                      initialValue: _teacher,
                      isExpanded: true,
                      decoration: InputDecoration(labelText: l.ptmTeacher),
                      items: [
                        for (final teacher in o.teachers)
                          DropdownMenuItem(
                            value: teacher.$1,
                            child: Text(
                              teacher.$2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                      ],
                      onChanged: (v) => setState(() => _teacher = v),
                    ),
                    const SizedBox(height: 8),
                  ],
                  TextField(
                    key: const Key('ptm-title'),
                    controller: _title,
                    maxLength: 120,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: InputDecoration(labelText: l.ptmTitleField),
                  ),
                  TextField(
                    key: const Key('ptm-location'),
                    controller: _location,
                    maxLength: 255,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: InputDecoration(labelText: l.ptmLocation),
                  ),
                ],
              ),
            ),
            AppGroup(
              children: [
                ListTile(
                  key: const Key('ptm-date'),
                  leading: const Icon(Icons.event_outlined),
                  title: Text(l.ptmDate),
                  subtitle: _date == null
                      ? null
                      : Text(bsDateLabel(context, _date!)),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () async {
                    final now = DateUtils.dateOnly(DateTime.now());
                    final d = await pickBsDate(
                      context,
                      initial: _date ?? now.add(const Duration(days: 1)),
                      first: now,
                      last: now.add(const Duration(days: 365)),
                    );
                    if (d != null) setState(() => _date = d);
                  },
                ),
                ListTile(
                  key: const Key('ptm-start'),
                  leading: const Icon(Icons.schedule),
                  title: Text(l.ptmStart),
                  subtitle: Text(_hhmm(_start)),
                  onTap: () => _pickTime(true),
                ),
                ListTile(
                  key: const Key('ptm-end'),
                  leading: const Icon(Icons.schedule_outlined),
                  title: Text(l.ptmEnd),
                  subtitle: Text(_hhmm(_end)),
                  onTap: () => _pickTime(false),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
                  child: DropdownButtonFormField<int>(
                    key: const Key('ptm-slot-length'),
                    initialValue: _slot ?? _defaultSlot(o),
                    isExpanded: true,
                    decoration: InputDecoration(labelText: l.ptmSlotLength),
                    items: [
                      for (final m in o.slotMinutes)
                        DropdownMenuItem(
                          value: m,
                          child: Text(l.ptmMinutes(m)),
                        ),
                    ],
                    onChanged: (v) => setState(() => _slot = v),
                  ),
                ),
              ],
            ),
            SectionHeader(l.ptmSections),
            if (o.sections.isEmpty)
              EmptyState(
                icon: Icons.class_outlined,
                title: l.ptmNoSections,
                compact: true,
              )
            else
              AppCard(
                child: Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final s in o.sections)
                      FilterChip(
                        key: Key('ptm-section-${s.$1}'),
                        label: Text(s.$2),
                        selected: _sections.contains(s.$1),
                        onSelected: (on) => setState(
                          () =>
                              on ? _sections.add(s.$1) : _sections.remove(s.$1),
                        ),
                      ),
                  ],
                ),
              ),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 0),
                child: Text(
                  _error!,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
              ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
              child: AppButton(
                key: const Key('ptm-create'),
                primary: true,
                icon: Icons.event_available_outlined,
                label: l.ptmCreate,
                loading: _sending,
                onPressed: o.sections.isEmpty ? null : () => _create(o),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ---- Admins: permission slips ----------------------------------------------------

/// The latest permission slips with how many answered; opens the answers class by class.
class SlipsAdminScreen extends StatefulWidget {
  const SlipsAdminScreen({super.key});

  @override
  State<SlipsAdminScreen> createState() => _SlipsAdminScreenState();
}

class _SlipsAdminScreenState extends State<SlipsAdminScreen> {
  int _reload = 0;

  Future<void> _new() async {
    final l = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final ok = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => const NewSlipScreen()));
    if (ok == true && mounted) {
      _snack(messenger, l.slipPublished);
      setState(() => _reload++);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(l.slipTitle),
      body: LoadView<List<PermissionSlip>>(
        key: ValueKey(_reload),
        load: () => portalLoad(context, (c) => c.slips()),
        builder: (context, slips) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            if (slips.isEmpty)
              (_) => EmptyState(
                icon: Icons.assignment_outlined,
                title: l.slipAdminNone,
              )
            else
              for (final s in slips)
                (_) => AppCard(
                  key: Key('slip-${s.id}'),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          SlipResponsesScreen(id: s.id, title: s.title),
                    ),
                  ),
                  child: Row(
                    children: [
                      const IconBadge(Icons.assignment_outlined),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(s.title, style: t.titleSmall),
                            Text(
                              [
                                s.isOpen
                                    ? l.slipAnswerBy(bsText(context, s.dueBs))
                                    : l.slipClosedOn(bsText(context, s.dueBs)),
                                s.audience ?? l.noticeEveryone,
                              ].join(' · '),
                              style: t.bodySmall,
                            ),
                            if (s.counts != null) ...[
                              const SizedBox(height: 4),
                              Text(
                                l.slipCounts(
                                  s.counts!.allowed,
                                  s.counts!.declined,
                                  s.counts!.waiting,
                                ),
                                style: t.bodySmall,
                              ),
                            ],
                            const SizedBox(height: 6),
                            StatusPill(
                              s.isOpen
                                  ? (s.requiresResponse
                                        ? l.slipOpen
                                        : l.slipInfoOnly)
                                  : l.slipClosed,
                              color: s.isOpen
                                  ? StatusColors.success
                                  : Colors.grey,
                            ),
                          ],
                        ),
                      ),
                      const Icon(Icons.chevron_right),
                    ],
                  ),
                ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: AppButton(
            key: const Key('slip-new'),
            primary: true,
            icon: Icons.add,
            label: l.slipNew,
            onPressed: _new,
          ),
        ),
      ),
    );
  }
}

/// Every student a slip is for, section by section, with their answer (or none yet).
class SlipResponsesScreen extends StatelessWidget {
  const SlipResponsesScreen({super.key, required this.id, required this.title});
  final int id;
  final String title;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(title),
      body: LoadView<PermissionSlip>(
        load: () => portalLoad(context, (c) => c.slip(id)),
        builder: (context, s) {
          final c = s.counts ?? const SlipCounts();
          return LazyList(
            padding: listPadding(context, top: 4),
            rows: [
              (_) => AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      [
                        s.isOpen
                            ? l.slipAnswerBy(bsText(context, s.dueBs))
                            : l.slipClosedOn(bsText(context, s.dueBs)),
                        s.audience ?? l.noticeEveryone,
                      ].join(' · '),
                      style: t.bodySmall,
                    ),
                    if (s.details != null) ...[
                      const SizedBox(height: 8),
                      Text(
                        s.details!,
                        maxLines: 6,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                    const SizedBox(height: 10),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        StatusPill(
                          '${l.slipAllowed} ${c.allowed}',
                          color: StatusColors.success,
                        ),
                        StatusPill(
                          '${l.slipDeclined} ${c.declined}',
                          color: StatusColors.danger,
                        ),
                        StatusPill(
                          '${l.slipNotAnswered} ${c.waiting}',
                          color: StatusColors.warning,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              for (final section in s.sections) ...[
                (_) => SectionHeader(section.name),
                (_) => Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 4),
                  child: Text(
                    l.slipCounts(
                      section.counts.allowed,
                      section.counts.declined,
                      section.counts.waiting,
                    ),
                    style: t.bodySmall,
                  ),
                ),
                (_) => AppGroup(
                  indent: 62,
                  children: [for (final st in section.students) _AnswerRow(st)],
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _AnswerRow extends StatelessWidget {
  const _AnswerRow(this.answer);
  final SlipAnswer answer;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final a = answer;
    final info = [
      if (a.rollNo != null) l.rollNumber(a.rollNo!),
      if (a.answeredBy != null) l.slipAnsweredBy(a.answeredBy!),
    ].join(' · ');
    return Padding(
      key: Key('slip-student-${a.studentId}'),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          InitialsAvatar(a.name, size: 34),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(a.name, style: t.bodyLarge),
                if (info.isNotEmpty) Text(info, style: t.bodySmall),
                const SizedBox(height: 4),
                StatusPill(
                  slipDecisionLabel(l, a.decision),
                  color: slipDecisionColor(a.decision),
                ),
                if (a.note != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text('“${a.note}”', style: t.bodySmall),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Publish a permission slip: title, details, who it is for, the answer-by date and whether
/// parents must answer. Pops true when published.
class NewSlipScreen extends StatefulWidget {
  const NewSlipScreen({super.key});

  @override
  State<NewSlipScreen> createState() => _NewSlipScreenState();
}

class _NewSlipScreenState extends State<NewSlipScreen> {
  final _form = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _details = TextEditingController();
  String? _audience;
  DateTime? _due;
  bool _requiresResponse = true;
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _details.dispose();
    super.dispose();
  }

  bool get _dirty =>
      _title.text.trim().isNotEmpty || _details.text.trim().isNotEmpty;

  Future<void> _publish() async {
    final l = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    final due = _due;
    if (due == null) {
      setState(() => _error = l.slipChooseDue);
      return;
    }
    final ok = await confirmAction(
      context,
      title: l.slipPublishConfirm,
      confirmLabel: l.slipPublish,
    );
    if (ok == null || !mounted) return;
    setState(() {
      _sending = true;
      _error = null;
    });
    final nav = Navigator.of(context);
    try {
      await _client(context).createSlip(
        title: _title.text,
        details: _details.text,
        audience: _audience,
        dueOn: due,
        requiresResponse: _requiresResponse,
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
    return PopScope(
      canPop: !_dirty || _sending,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final nav = Navigator.of(context);
        if (await confirmDiscard(context)) nav.pop();
      },
      child: AppScaffold(
        title: Text(l.slipNew),
        body: LoadView<NoticeOptions>(
          load: () => portalLoad(context, (c) => c.slipOptions()),
          builder: (context, o) => Form(
            key: _form,
            child: ListView(
              padding: listPadding(context, top: 8),
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
                  child: Text(
                    l.slipNewHelp,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
                AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      TextFormField(
                        key: const Key('slip-title'),
                        controller: _title,
                        maxLength: 160,
                        textCapitalization: TextCapitalization.sentences,
                        decoration: InputDecoration(
                          labelText: l.slipTitleField,
                        ),
                        validator: (v) => (v ?? '').trim().isEmpty
                            ? l.noticeTitleRequired
                            : null,
                        onChanged: (_) => setState(() {}),
                      ),
                      TextFormField(
                        key: const Key('slip-details'),
                        controller: _details,
                        minLines: 3,
                        maxLines: 8,
                        maxLength: 5000,
                        textCapitalization: TextCapitalization.sentences,
                        decoration: InputDecoration(
                          labelText: l.slipDetailsField,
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
                        key: const Key('slip-audience'),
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
                      ListTile(
                        key: const Key('slip-due'),
                        contentPadding: EdgeInsets.zero,
                        title: Text(l.slipDueField),
                        subtitle: _due == null
                            ? null
                            : Text(bsDateLabel(context, _due!)),
                        trailing: const Icon(Icons.event_outlined),
                        onTap: () async {
                          final now = DateUtils.dateOnly(DateTime.now());
                          final d = await pickBsDate(
                            context,
                            initial: _due ?? now.add(const Duration(days: 7)),
                            first: now,
                            last: now.add(const Duration(days: 365)),
                          );
                          if (d != null) setState(() => _due = d);
                        },
                      ),
                      SwitchListTile(
                        key: const Key('slip-requires'),
                        contentPadding: EdgeInsets.zero,
                        title: Text(l.slipRequiresResponse),
                        subtitle: Text(l.slipRequiresResponseHint),
                        value: _requiresResponse,
                        onChanged: (v) => setState(() => _requiresResponse = v),
                      ),
                    ],
                  ),
                ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                    child: Text(
                      _error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: AppButton(
                    key: const Key('slip-publish'),
                    primary: true,
                    icon: Icons.send_outlined,
                    loading: _sending,
                    label: l.slipPublish,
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

// ---- Admins: event replies -------------------------------------------------------

/// Upcoming and recent events with how many families replied; opens who replied.
class EventRepliesScreen extends StatelessWidget {
  const EventRepliesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.rsvpTitle),
      body: LoadView<List<RsvpEvent>>(
        load: () => portalLoad(context, (c) => c.rsvpEvents()),
        builder: (context, events) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            if (events.isEmpty)
              (_) =>
                  EmptyState(icon: Icons.event_outlined, title: l.rsvpNoEvents)
            else
              for (final e in events)
                (_) => AppCard(
                  key: Key('rsvp-${e.slug}'),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => EventRepliesDetailScreen(
                        slug: e.slug,
                        title: e.title,
                      ),
                    ),
                  ),
                  child: Row(
                    children: [
                      const IconBadge(
                        Icons.event_outlined,
                        color: StatusColors.info,
                      ),
                      const SizedBox(width: 14),
                      Expanded(child: _EventCounts(event: e)),
                      const Icon(Icons.chevron_right),
                    ],
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

/// Title, date and the reply counts of one event.
class _EventCounts extends StatelessWidget {
  const _EventCounts({required this.event});
  final RsvpEvent event;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final e = event;
    final c = e.counts ?? const RsvpCounts();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          e.title,
          style: t.titleSmall?.copyWith(
            decoration: e.isCancelled ? TextDecoration.lineThrough : null,
          ),
        ),
        Text(
          [bsText(context, e.dateBs), ?e.time, ?e.location].join(' · '),
          style: t.bodySmall,
        ),
        const SizedBox(height: 6),
        Wrap(
          spacing: 6,
          runSpacing: 4,
          children: [
            StatusPill(
              '${l.rsvpGoing} ${c.going}',
              color: StatusColors.success,
            ),
            StatusPill(
              '${l.rsvpMaybe} ${c.maybe}',
              color: StatusColors.warning,
            ),
            StatusPill('${l.rsvpNotGoing} ${c.notGoing}', color: Colors.grey),
          ],
        ),
        const SizedBox(height: 4),
        Text(l.rsvpPeopleComing(c.attending), style: t.bodySmall),
      ],
    );
  }
}

/// Who replied to one event, newest first.
class EventRepliesDetailScreen extends StatelessWidget {
  const EventRepliesDetailScreen({
    super.key,
    required this.slug,
    required this.title,
  });
  final String slug;
  final String title;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(title),
      body: LoadView<RsvpEvent>(
        load: () => portalLoad(context, (c) => c.rsvpEvent(slug)),
        builder: (context, e) => LazyList(
          padding: listPadding(context, top: 4),
          rows: [
            (_) => AppCard(child: _EventCounts(event: e)),
            if (e.replies.isEmpty)
              (_) => EmptyState(
                icon: Icons.forum_outlined,
                title: l.rsvpNoReplies,
                compact: true,
              )
            else
              (_) => AppGroup(
                indent: 62,
                children: [
                  for (final r in e.replies)
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 10,
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          InitialsAvatar(r.guardian, size: 34),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(r.guardian, style: t.bodyLarge),
                                if (r.children != null)
                                  Text(r.children!, style: t.bodySmall),
                                const SizedBox(height: 4),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 4,
                                  crossAxisAlignment: WrapCrossAlignment.center,
                                  children: [
                                    StatusPill(
                                      rsvpLabel(l, r.response),
                                      color: rsvpColor(r.response),
                                    ),
                                    if (r.attending != null &&
                                        r.response != 'not_going')
                                      Text(
                                        l.rsvpPeople(r.attending!),
                                        style: t.bodySmall,
                                      ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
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
