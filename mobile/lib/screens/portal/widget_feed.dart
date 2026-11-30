import 'package:flutter/material.dart';
import 'package:nepali_utils/nepali_utils.dart';
import 'package:provider/provider.dart';

import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../services/deep_links.dart';
import '../../services/home_screen_widget.dart';
import '../../theme/app_theme.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/ui.dart';
import 'accounts_screens.dart' show CollectionScreen;
import 'admin_portal.dart' show AdminInboxScreen;
import 'admin_screens.dart' show SchoolAttendanceScreen;
import 'exams_screen.dart';
import 'feature_screens.dart' show RollCallSectionsView;
import 'homework_timetable_screens.dart' show TimetableScreen;
import 'more_screens.dart' show MessagesScreen;

/// What the home-screen widgets show, made from what the portal just loaded, in the app's
/// language. Under the app lock only the school shows (see [widgetPayload]).

/// The child's day for parents and students: attendance, fees and the next exam.
Future<void> updateFamilyWidget(
  BuildContext context,
  PortalData d, {
  DateTime? now,
}) async {
  final child = d.student;
  if (child == null) return;
  final app = context.read<AppState>();
  final l = AppLocalizations.of(context);
  String link(String target) =>
      widgetLink(HomeWidgetKind.family, target, student: child.id);
  WidgetLine attendance(WidgetIcon icon, WidgetTone tone, String value) =>
      WidgetLine(icon, tone, l.widgetAttendance, value);
  WidgetLine fees(WidgetTone tone, String value) =>
      WidgetLine(WidgetIcon.fees, tone, l.widgetFees, value);
  final exam = d.nextExam;
  final examDate = bsText(context, exam?.paper.dateBs, pattern: 'd MMMM');
  final rows = [
    if (d.has('attendance'))
      WidgetRow(
        switch (d.todayAttendance) {
          'present' => attendance(
            WidgetIcon.present,
            WidgetTone.good,
            l.widgetInSchool,
          ),
          'absent' => attendance(
            WidgetIcon.absent,
            WidgetTone.bad,
            l.widgetAbsentToday,
          ),
          'late' => attendance(
            WidgetIcon.late,
            WidgetTone.warning,
            l.widgetLateToday,
          ),
          'leave' => attendance(
            WidgetIcon.leave,
            WidgetTone.info,
            l.widgetOnLeave,
          ),
          _ =>
            d.isSaturday
                ? attendance(
                    WidgetIcon.dayOff,
                    WidgetTone.neutral,
                    l.widgetDayOff,
                  )
                : attendance(
                    WidgetIcon.unmarked,
                    WidgetTone.neutral,
                    l.widgetNotMarkedYet,
                  ),
        },
        link: link('attendance'),
        stale: attendance(
          WidgetIcon.unmarked,
          WidgetTone.neutral,
          l.widgetOpenForToday,
        ),
      ),
    if (d.has('fees'))
      WidgetRow(
        d.feesDue == null
            ? fees(WidgetTone.good, l.widgetFeesPaid)
            : (d.feesOverdue
                  ? fees(WidgetTone.bad, l.widgetFeesOverdueBy(d.feesDue!))
                  : fees(WidgetTone.warning, l.widgetFeesDueBy(d.feesDue!))),
        link: link('fees'),
      ),
    if (exam != null && d.has('exams'))
      WidgetRow(
        WidgetLine(
          WidgetIcon.exam,
          exam.daysLeft <= 1 ? WidgetTone.warning : WidgetTone.info,
          l.widgetNextExam,
          switch (exam.daysLeft) {
            0 => l.widgetExamToday(exam.paper.subject),
            1 => l.widgetExamTomorrow(exam.paper.subject),
            _ => l.widgetExamIn(exam.paper.subject, exam.daysLeft),
          },
        ),
        link: link('exams'),
        // A countdown is wrong the next day; the date is not.
        stale: examDate.isEmpty
            ? null
            : WidgetLine(
                WidgetIcon.exam,
                WidgetTone.info,
                l.widgetNextExam,
                l.widgetExamOn(exam.paper.subject, examDate),
              ),
      ),
  ];
  final school = app.school?.name ?? '';
  await app.updateTodayWidget(
    _frame(
      context,
      app,
      kind: HomeWidgetKind.family,
      title: child.name,
      subtitle: school,
      rows: rows,
      now: now,
    ),
    prompt: l.widgetLockedPrompt,
  );
}

/// The teacher's day: the next class, the registers still to take ([registers] null: not
/// known, no row) and unread messages (when the school uses them). The next class moves on
/// by itself through the day.
Future<void> updateTeacherWidget(
  BuildContext context,
  PortalData d, {
  RollCallSections? registers,
  DateTime? now,
}) async {
  final app = context.read<AppState>();
  final l = AppLocalizations.of(context);
  final at = now ?? DateTime.now();
  final rows = [
    if (d.has('timetable')) _nextClass(l, d, at),
    if (registers != null) ?_registers(l, registers),
    if (d.has('chat')) _messages(l, d.unreadMessages),
  ];
  await _updateStaff(context, app, rows, now: at);
}

/// The admin's day: attendance so far, what waits in the inbox, and today's collection.
Future<void> updateAdminWidget(
  BuildContext context,
  AdminHome h, {
  DateTime? now,
}) async {
  final app = context.read<AppState>();
  final l = AppLocalizations.of(context);
  final att = h.attendance;
  final percent = att?.percent;
  WidgetLine attendance(WidgetIcon icon, WidgetTone tone, String value) =>
      WidgetLine(icon, tone, l.widgetAttendanceToday, value);
  final rows = [
    if (att != null)
      WidgetRow(
        att.holiday != null
            ? attendance(
                WidgetIcon.dayOff,
                WidgetTone.neutral,
                l.widgetHoliday(att.holiday!),
              )
            : (att.marked == 0 || percent == null
                  ? attendance(
                      WidgetIcon.registers,
                      WidgetTone.warning,
                      l.widgetNotTakenYet,
                    )
                  : attendance(
                      WidgetIcon.present,
                      percent >= 90
                          ? WidgetTone.good
                          : (percent >= 75
                                ? WidgetTone.warning
                                : WidgetTone.bad),
                      l.widgetPresentPercent(
                        percent.toStringAsFixed(percent >= 99.95 ? 0 : 1),
                      ),
                    )),
        link: widgetLink(HomeWidgetKind.staff, 'school-attendance'),
        stale: attendance(
          WidgetIcon.registers,
          WidgetTone.neutral,
          l.widgetOpenForToday,
        ),
      ),
    WidgetRow(
      h.waiting > 0
          ? WidgetLine(
              WidgetIcon.inbox,
              WidgetTone.warning,
              l.widgetInbox,
              l.widgetWaiting(h.waiting),
            )
          : WidgetLine(
              WidgetIcon.inbox,
              WidgetTone.good,
              l.widgetInbox,
              l.widgetNothingWaiting,
            ),
      link: widgetLink(HomeWidgetKind.staff, 'inbox'),
    ),
    if (h.feesToday != null)
      WidgetRow(
        WidgetLine(
          WidgetIcon.collected,
          h.feeReceipts > 0 ? WidgetTone.good : WidgetTone.neutral,
          l.widgetCollectedToday,
          h.feesToday!.isEmpty ? '–' : h.feesToday!,
        ),
        link: widgetLink(HomeWidgetKind.staff, 'collection'),
        stale: WidgetLine(
          WidgetIcon.collected,
          WidgetTone.neutral,
          l.widgetCollectedToday,
          l.widgetOpenForToday,
        ),
      ),
  ];
  await _updateStaff(context, app, rows, now: now);
}

/// The screen a widget row opens (see planWidgetLink), or null for a target opened
/// elsewhere (a child's attendance and fees, like their alerts).
Widget? widgetTargetScreen(
  BuildContext context,
  DeepLinkPlan plan,
  PortalAccount? account,
) => switch (plan.target) {
  DeepTarget.exams => ExamsScreen(studentId: plan.id),
  DeepTarget.timetable => const TimetableScreen(mine: true),
  DeepTarget.registers => AppScaffold(
    title: Text(AppLocalizations.of(context).rollCallTitle),
    body: const RollCallSectionsView(),
  ),
  DeepTarget.messages => MessagesScreen(isTeacher: account?.role == 'teacher'),
  DeepTarget.schoolAttendance => const SchoolAttendanceScreen(),
  DeepTarget.adminInbox => const AdminInboxScreen(),
  DeepTarget.collection => const CollectionScreen(),
  _ => null,
};

/// Staff header: the school and today's date.
Future<void> _updateStaff(
  BuildContext context,
  AppState app,
  List<WidgetRow> rows, {
  DateTime? now,
}) async {
  final l = AppLocalizations.of(context);
  final at = now ?? DateTime.now();
  final school = app.account?.schoolName ?? app.school?.name ?? '';
  await app.updateTodayWidget(
    _frame(
      context,
      app,
      kind: HomeWidgetKind.staff,
      title: school,
      subtitle: _bsDate(context, at, 'EEE, d MMMM'),
      rows: rows,
      now: at,
    ),
    prompt: l.widgetLockedPrompt,
  );
}

TodayWidgetData _frame(
  BuildContext context,
  AppState app, {
  required HomeWidgetKind kind,
  required String title,
  required String subtitle,
  required List<WidgetRow> rows,
  DateTime? now,
}) {
  final l = AppLocalizations.of(context);
  final at = now ?? DateTime.now();
  final time = MaterialLocalizations.of(context).formatTimeOfDay(
    TimeOfDay.fromDateTime(at),
    alwaysUse24HourFormat: MediaQuery.alwaysUse24HourFormatOf(context),
  );
  final date = _bsDate(context, at, 'd MMMM');
  final school = app.account?.schoolName ?? app.school?.name ?? '';
  final minutes = at.hour * 60 + at.minute;
  return TodayWidgetData(
    kind: kind,
    title: title,
    subtitle: subtitle,
    initials: _initials(title),
    hiddenTitle: school,
    hiddenInitials: _initials(school),
    brand: AppTheme.deepBrandFor(app.school).toARGB32(),
    day: _isoDay(at),
    updated: l.widgetUpdated(time),
    updatedShort: time,
    staleUpdated: l.widgetUpdatedOn(date),
    staleShort: date,
    // What a row says now, as the widget will pick it.
    rows: [
      for (final r in rows)
        WidgetRow(
          r.at(minutes),
          link: r.link,
          stale: r.stale,
          steps: r.steps,
          done: r.done,
        ),
    ],
  );
}

/// The next class, then "now" while it goes on, through the day's timetable.
WidgetRow _nextClass(AppLocalizations l, PortalData d, DateTime at) {
  final link = widgetLink(HomeWidgetKind.staff, 'timetable');
  WidgetLine line(WidgetTone tone, String label, String value) =>
      WidgetLine(WidgetIcon.classes, tone, label, value);
  final stale = line(
    WidgetTone.neutral,
    l.widgetNextClass,
    l.widgetOpenForToday,
  );
  if (d.isSaturday) {
    return WidgetRow(
      WidgetLine(
        WidgetIcon.dayOff,
        WidgetTone.neutral,
        l.widgetNextClass,
        l.widgetDayOff,
      ),
      link: link,
      stale: stale,
    );
  }
  final slots = [
    for (final s in d.todayRoutine)
      if (_minutes(s.startsAt) >= 0 && _minutes(s.endsAt) >= 0) s,
  ]..sort((a, b) => _minutes(a.startsAt).compareTo(_minutes(b.startsAt)));
  final none = line(WidgetTone.neutral, l.widgetNextClass, l.widgetNoClasses);
  if (slots.isEmpty) return WidgetRow(none, link: link, stale: stale);
  String what(PortalRoutineSlot s) => [
    [s.className, s.sectionName].where((p) => p.isNotEmpty).join(' – '),
    s.subject,
  ].where((p) => p.isNotEmpty).join(' · ');
  final done = line(WidgetTone.neutral, l.widgetNextClass, l.widgetClassesDone);
  final row = WidgetRow(
    done,
    link: link,
    stale: stale,
    steps: [
      for (final s in slots) ...[
        WidgetStep(
          _minutes(s.startsAt),
          line(
            WidgetTone.info,
            l.widgetNextClass,
            '${s.startsAt} · ${what(s)}',
          ),
        ),
        WidgetStep(
          _minutes(s.endsAt),
          line(
            WidgetTone.info,
            l.widgetClassNow(s.endsAt),
            l.widgetClassNowValue(what(s)),
          ),
        ),
      ],
    ],
    done: done,
  );
  return row;
}

WidgetRow? _registers(AppLocalizations l, RollCallSections r) {
  final link = widgetLink(HomeWidgetKind.staff, 'registers');
  WidgetLine line(WidgetIcon icon, WidgetTone tone, String value) =>
      WidgetLine(icon, tone, l.widgetRegisters, value);
  final stale = line(
    WidgetIcon.registers,
    WidgetTone.neutral,
    l.widgetOpenForToday,
  );
  if (r.holiday != null) {
    return WidgetRow(
      line(
        WidgetIcon.dayOff,
        WidgetTone.neutral,
        r.holiday!.isEmpty ? l.widgetDayOff : l.widgetHoliday(r.holiday!),
      ),
      link: link,
      stale: stale,
    );
  }
  final classes = r.sections.where((s) => s.students > 0).toList();
  if (classes.isEmpty) return null;
  final due = classes.where((s) => s.marked < s.students).length;
  return WidgetRow(
    due == 0
        ? line(WidgetIcon.registers, WidgetTone.good, l.widgetRegistersDone)
        : line(
            WidgetIcon.registers,
            WidgetTone.warning,
            l.widgetRegistersDue(due),
          ),
    link: link,
    stale: stale,
  );
}

WidgetRow _messages(AppLocalizations l, int unread) => WidgetRow(
  unread > 0
      ? WidgetLine(
          WidgetIcon.messages,
          WidgetTone.info,
          l.widgetMessages,
          l.widgetUnread(unread),
        )
      : WidgetLine(
          WidgetIcon.messages,
          WidgetTone.neutral,
          l.widgetMessages,
          l.widgetNoUnread,
        ),
  link: widgetLink(HomeWidgetKind.staff, 'messages'),
);

/// "10:00" or "1:30 PM" as minutes after midnight; -1 when it is not a time.
int _minutes(String time) {
  final m = RegExp(
    r'^(\d{1,2}):(\d{2})\s*([AaPp][Mm])?',
  ).firstMatch(time.trim());
  if (m == null) return -1;
  var h = int.parse(m[1]!) % 24;
  final pm = m[3]?.toLowerCase();
  if (pm != null) h = h % 12 + (pm == 'pm' ? 12 : 0);
  return h * 60 + int.parse(m[2]!);
}

/// Same initials as the app's avatars: first and last name, or the one word.
String _initials(String name) {
  final parts = name
      .trim()
      .split(RegExp(r'\s+'))
      .where((p) => p.isNotEmpty)
      .toList();
  if (parts.isEmpty) return '';
  final first = parts.first.characters.first;
  return (parts.length == 1 ? first : first + parts.last.characters.first)
      .toUpperCase();
}

String _isoDay(DateTime at) =>
    '${at.year.toString().padLeft(4, '0')}-${at.month.toString().padLeft(2, '0')}-${at.day.toString().padLeft(2, '0')}';

/// The phone's date in Bikram Sambat words ("5 Mangsir" / "५ मंसिर").
String _bsDate(BuildContext context, DateTime at, String pattern) {
  final lang = Localizations.localeOf(context).languageCode == 'ne'
      ? Language.nepali
      : Language.english;
  return NepaliDateFormat(pattern, lang).format(at.toNepaliDateTime());
}
