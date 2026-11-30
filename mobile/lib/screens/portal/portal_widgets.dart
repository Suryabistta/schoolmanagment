import '../sign_in_screen.dart';
import 'widget_feed.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import '../notifications_screen.dart';
import '../settings_screen.dart';
import '../school_pages_screen.dart';
import 'homework_submission_screens.dart' show homeworkSubmissionAction;

/// One tab of a role shell.
class PortalTab {
  const PortalTab({
    required this.label,
    required this.icon,
    required this.selectedIcon,
    required this.build,
    this.largeTitle = false,
    this.badge,
  });
  final String label;
  final IconData icon;
  final IconData selectedIcon;
  final Widget Function(BuildContext context, PortalData data) build;

  /// The tab draws its own large title (a [GreetingHeader] or [LargeTitle]) at the top of
  /// its list; the navigation bar then shows the compact title only once that scrolls away.
  final bool largeTitle;

  /// Count on the tab icon, from the portal data (e.g. unread messages).
  final int Function(PortalData data)? badge;
}

/// Shared frame for every role: an iOS-style navigation bar (bell, account avatar), one data
/// load for all tabs, and the floating glass tab bar when there is more than one tab.
class PortalShell extends StatefulWidget {
  const PortalShell({super.key, required this.tabs, this.studentId});
  final List<PortalTab> tabs;

  /// Guardian: which child to load (null = the first).
  final int? studentId;

  @override
  State<PortalShell> createState() => _PortalShellState();
}

class _PortalShellState extends State<PortalShell> {
  int _index = 0;

  /// The current tab's large title has scrolled under the navigation bar.
  bool _scrolled = false;

  /// Badge counts from the last load, for the tab bar (which sits outside the load view).
  PortalData? _data;

  bool _onScroll(ScrollNotification n) {
    if (n.depth != 0 || n.metrics.axis != Axis.vertical) return false;
    final scrolled = n.metrics.pixels > 40;
    if (scrolled != _scrolled) setState(() => _scrolled = scrolled);
    return false;
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final scheme = Theme.of(context).colorScheme;
    final tabs = widget.tabs;
    final index = _index.clamp(0, tabs.length - 1);
    final tab = tabs[index];
    final showTitle = !tab.largeTitle || _scrolled;
    final data = _data;
    return AppScaffold(
      title: AnimatedOpacity(
        opacity: showTitle ? 1 : 0,
        duration: const Duration(milliseconds: 160),
        child: Text(tab.label),
      ),
      actions: const [NotificationsButton(), _AccountAvatar()],
      appBarShape: _scrolled
          ? Border(bottom: BorderSide(color: scheme.outlineVariant, width: 0.6))
          : null,
      body: NotificationListener<ScrollNotification>(
        onNotification: _onScroll,
        child: LoadView<PortalData>(
          key: ValueKey('${app.account?.token.hashCode}|${widget.studentId}'),
          // A refused token (401) is handled by the client: only that account is signed out.
          load: () async {
            final r = await app.client!.portalOverview(
              student: widget.studentId,
            );
            // Parents: follow each child's absence alerts on this phone.
            if (r.data.staffPushTopic != null) {
              await app.setChildTopics([r.data.staffPushTopic!]);
            } else if (r.data.role == 'guardian' || r.data.role == 'student') {
              // The "Today" home-screen widget follows the child shown here.
              if (context.mounted) await updateFamilyWidget(context, r.data);
              await app.setChildTopics([
                if (r.data.guardianPushTopic != null) r.data.guardianPushTopic!,
                for (final c in r.data.children) ...[
                  if (c.pushTopic != null) c.pushTopic!,
                  if (c.sectionPushTopic != null) c.sectionPushTopic!,
                ],
              ]);
            }
            // The teacher's widget waits for the roll call when there is one (_AttendanceDue).
            if (r.data.role == 'teacher' &&
                !r.data.has('attendance') &&
                context.mounted) {
              await updateTeacherWidget(context, r.data);
            }
            if (mounted && !identical(_data, r.data)) {
              WidgetsBinding.instance.addPostFrameCallback((_) {
                if (mounted) setState(() => _data = r.data);
              });
            }
            return r;
          },
          builder: (context, data) => KeyedSubtree(
            key: ValueKey(index),
            child: tab.build(context, data),
          ),
        ),
      ),
      bottomNavigationBar: tabs.length < 2
          ? null
          : AppBottomNav(
              selectedIndex: index,
              onSelected: (i) => setState(() {
                _index = i;
                _scrolled = false;
              }),
              items: [
                for (final t in tabs)
                  AppNavItem(
                    icon: t.icon,
                    selectedIcon: t.selectedIcon,
                    label: t.label,
                    badge: data == null ? 0 : (t.badge?.call(data) ?? 0),
                  ),
              ],
            ),
    );
  }
}

/// The signed-in person's initials in the navigation bar: opens the accounts sheet
/// (switch between a teacher and a parent login, several schools, add one).
class _AccountAvatar extends StatelessWidget {
  const _AccountAvatar();

  @override
  Widget build(BuildContext context) {
    final account = context.watch<AppState>().account;
    if (account == null) return const SizedBox.shrink();
    return IconButton(
      key: const Key('header-avatar'),
      tooltip: AppLocalizations.of(context).accountsTitle,
      onPressed: () => showAccountSwitcher(context),
      icon: InitialsAvatar(account.name, size: 32),
    );
  }
}

/// Standard scrolling body for a portal tab.
class PortalList extends StatelessWidget {
  const PortalList({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => ListView(
    physics: const AlwaysScrollableScrollPhysics(),
    padding: listPadding(context, top: 0),
    children: children,
  );
}

/// The home tab's large title: today's date, "Namaste, first name", and the school.
class GreetingHeader extends StatelessWidget {
  const GreetingHeader({super.key, required this.user, required this.data});
  final PortalAccount user;
  final PortalData data;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final date = [
      if (data.dayName.isNotEmpty) data.dayName,
      if (data.dateBs.isNotEmpty) bsText(context, data.dateBs),
    ].join(' · ');
    final app = context.watch<AppState>();
    final school = app.account?.schoolName ?? app.school?.name ?? '';
    final first = user.name.trim().split(RegExp(r'\s+')).first;
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (date.isNotEmpty)
            Text(
              date.toUpperCase(),
              style: t.labelMedium?.copyWith(
                color: brandVivid(context),
                fontWeight: FontWeight.w700,
                letterSpacing: 0.6,
              ),
            ),
          const SizedBox(height: 2),
          Semantics(
            header: true,
            child: Text(
              l.greeting(first.isEmpty ? user.name : first),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: t.headlineMedium,
            ),
          ),
          if (school.isNotEmpty)
            Text(
              school,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: t.bodyMedium?.copyWith(color: scheme.onSurfaceVariant),
            ),
        ],
      ),
    );
  }
}

/// A timetable period: number, subject, teacher/class, time.
class RoutineSlotCard extends StatelessWidget {
  const RoutineSlotCard(
    this.slot, {
    super.key,
    this.showClass = false,
    this.highlight,
  });
  final PortalRoutineSlot slot;

  /// Teachers see which class; students see which teacher.
  final bool showClass;

  /// 'now' (going on) or 'next' (the next one today), shown as a tag.
  final String? highlight;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    final who = showClass
        ? [
            slot.className,
            slot.sectionName,
          ].where((s) => s.isNotEmpty).join(' – ')
        : slot.teacher;
    final details = [
      if (who.isNotEmpty) who,
      if (slot.roomNo != null) l.roomNumber(slot.roomNo!),
    ].join(' · ');
    final now = highlight == 'now';
    return AppCard(
      padding: const EdgeInsets.all(14),
      color: now
          ? Color.alphaBlend(
              scheme.primary.withValues(alpha: 0.07),
              scheme.surface,
            )
          : null,
      child: Row(
        children: [
          Container(
            width: 48,
            height: 48,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: now
                  ? scheme.primary
                  : scheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(
              '${slot.period}',
              style: t.titleLarge?.copyWith(
                color: now ? scheme.onPrimary : scheme.primary,
              ),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        slot.subject,
                        style: t.titleSmall,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (highlight != null) ...[
                      const SizedBox(width: 6),
                      StatusPill(
                        highlight == 'now' ? l.periodNow : l.periodNext,
                        color: highlight == 'now'
                            ? StatusColors.success
                            : StatusColors.info,
                      ),
                    ],
                  ],
                ),
                if (details.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    details,
                    style: t.bodySmall,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(slot.startsAt, style: t.labelLarge),
              Text(slot.endsAt, style: t.bodySmall),
            ],
          ),
        ],
      ),
    );
  }
}

/// A homework entry with subject, due date and description.
class HomeworkCard extends StatelessWidget {
  const HomeworkCard(
    this.homework, {
    super.key,
    this.expanded = false,
    this.footer,
  });
  final PortalHomework homework;
  final bool expanded;

  /// Under the card, e.g. "Submit homework" or a teacher's "Submissions".
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final h = homework;
    final meta = [
      h.teacher,
      [h.className, h.sectionName].where((s) => s.isNotEmpty).join(' – '),
    ].where((s) => s.isNotEmpty).join(' · ');
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 6,
            alignment: WrapAlignment.spaceBetween,
            children: [
              if (h.subject.isNotEmpty) StatusPill(h.subject),
              if (h.dueOnBs.isNotEmpty)
                StatusPill(
                  l.dueOn(bsText(context, h.dueOnBs)),
                  color: StatusColors.warning,
                  icon: Icons.schedule,
                ),
            ],
          ),
          const SizedBox(height: 10),
          Text(h.title, style: t.titleSmall),
          if (h.description != null && h.description!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              h.description!,
              maxLines: expanded ? 6 : 2,
              overflow: TextOverflow.ellipsis,
              style: t.bodyMedium?.copyWith(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
              ),
            ),
          ],
          if (meta.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(meta, style: t.bodySmall),
          ],
          if (footer != null) ...[const SizedBox(height: 4), footer!],
        ],
      ),
    );
  }
}

List<Widget> routineSection(
  BuildContext context,
  PortalData data, {
  bool showClass = false,
  int? limit,
}) {
  final l = AppLocalizations.of(context);
  if (data.isSaturday) {
    return [
      EmptyState(
        icon: Icons.wb_sunny_outlined,
        title: l.saturdayHoliday,
        compact: true,
      ),
    ];
  }
  if (data.todayRoutine.isEmpty) {
    return [
      EmptyState(
        icon: Icons.event_available_outlined,
        title: l.noClassesToday,
        compact: true,
      ),
    ];
  }
  // The period going on now (or the next one), when today is the date shown.
  int minutes(String hhmm) {
    final p = hhmm.split(':');
    return p.length < 2
        ? -1
        : (int.tryParse(p[0]) ?? 0) * 60 + (int.tryParse(p[1]) ?? 0);
  }

  final clock = DateTime.now();
  final today =
      data.dateAd.isEmpty ||
      data.dateAd == clock.toIso8601String().substring(0, 10);
  final nowMin = clock.hour * 60 + clock.minute;
  final all = data.todayRoutine;
  final current = today
      ? all.indexWhere(
          (s) => minutes(s.startsAt) <= nowMin && nowMin < minutes(s.endsAt),
        )
      : -1;
  final next = today && current < 0
      ? all.indexWhere((s) => minutes(s.startsAt) > nowMin)
      : -1;
  // Show from the current/next period on, so the day's remaining classes come first.
  final from = limit == null ? 0 : [current, next, 0].firstWhere((i) => i >= 0);
  final slots = all.skip(from).take(limit ?? all.length).toList();
  return [
    for (var i = 0; i < slots.length; i++)
      RoutineSlotCard(
        slots[i],
        showClass: showClass,
        highlight: from + i == current
            ? 'now'
            : (from + i == next ? 'next' : null),
      ),
  ];
}

List<Widget> homeworkSection(
  BuildContext context,
  PortalData data, {
  int? limit,
  bool expanded = false,
}) {
  final l = AppLocalizations.of(context);
  if (data.recentHomework.isEmpty) {
    return [
      EmptyState(
        icon: Icons.menu_book_outlined,
        title: l.noHomework,
        compact: true,
      ),
    ];
  }
  final items = limit == null
      ? data.recentHomework
      : data.recentHomework.take(limit);
  return [
    for (final h in items)
      HomeworkCard(
        h,
        expanded: expanded,
        // Families send photos of the finished work; teachers see who has. With submissions
        // switched off, teachers can still check the photos already sent.
        footer:
            h.id > 0 && (data.has('homework_submissions') || h.submissions > 0)
            ? homeworkSubmissionAction(
                context,
                role: data.role,
                homeworkId: h.id,
                studentId: data.student?.id,
              )
            : null,
      ),
  ];
}

/// Profile tab shared by all roles: identity, accounts, the school's public pages,
/// settings, sign out.
class PortalProfileTab extends StatelessWidget {
  const PortalProfileTab({
    super.key,
    required this.user,
    required this.data,
    required this.roleLabel,
  });
  final PortalAccount user;
  final PortalData data;
  final String roleLabel;

  Future<void> _confirmSignOut(BuildContext context) async {
    final l = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l.signOutQuestion),
        content: Text(l.signOutBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l.signOut),
          ),
        ],
      ),
    );
    if (ok == true && context.mounted) await context.read<AppState>().signOut();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    return PortalList(
      children: [
        LargeTitle(l.tabProfile),
        AppCard(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              CircleAvatar(
                radius: 36,
                backgroundColor: scheme.primary.withValues(alpha: 0.1),
                child: Text(
                  user.name.isNotEmpty ? user.name[0].toUpperCase() : '?',
                  style: t.headlineSmall?.copyWith(color: scheme.primary),
                ),
              ),
              const SizedBox(height: 12),
              Text(user.name, style: t.titleLarge, textAlign: TextAlign.center),
              const SizedBox(height: 8),
              // The role once, translated (the server's subtitle is English-only).
              StatusPill(roleLabel),
              const SizedBox(height: 12),
              const Divider(),
              const SizedBox(height: 6),
              if (user.schoolName.isNotEmpty)
                InfoRow(l.schoolSection, user.schoolName),
              if (data.academicYear.isNotEmpty)
                InfoRow(l.academicYear, data.academicYear),
            ],
          ),
        ),
        AppGroup(
          children: [
            ListTile(
              key: const Key('open-accounts'),
              leading: const IconBadge(Icons.switch_account_outlined, size: 36),
              title: Text(l.accountsTitle),
              subtitle: Text(l.accountsHint),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => showAccountSwitcher(context),
            ),
            ListTile(
              key: const Key('open-school-pages'),
              leading: const IconBadge(Icons.public, size: 36),
              title: Text(l.schoolSite),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const SchoolPagesScreen(),
                ),
              ),
            ),
            ListTile(
              key: const Key('open-settings'),
              leading: const IconBadge(Icons.settings_outlined, size: 36),
              title: Text(l.settings),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => const SettingsScreen()),
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: OutlinedButton.icon(
            style: OutlinedButton.styleFrom(foregroundColor: scheme.error),
            icon: const Icon(Icons.logout),
            label: Text(l.signOut),
            onPressed: () => _confirmSignOut(context),
          ),
        ),
      ],
    );
  }
}

/// Guardian with several children: chips to pick whose day to show.
class ChildSwitcher extends StatelessWidget {
  const ChildSwitcher({
    super.key,
    required this.data,
    required this.onSelected,
  });
  final PortalData data;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    final current = data.student;
    if (data.children.length < 2) {
      if (current == null || current.classLabel.isEmpty) {
        return const SizedBox.shrink();
      }
      return Padding(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 0),
        child: Align(
          alignment: Alignment.centerLeft,
          child: StatusPill(
            '${current.name} · ${current.classLabel}',
            icon: Icons.child_care,
          ),
        ),
      );
    }
    // Wraps onto more lines instead of clipping, so large system fonts still fit.
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 6, 16, 6),
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (final c in data.children)
            ChoiceChip(
              key: Key('child-${c.id}'),
              avatar: InitialsAvatar(c.name, size: 24),
              label: Text(
                c.classLabel.isEmpty ? c.name : '${c.name} · ${c.classLabel}',
              ),
              selected: c.id == current?.id,
              onSelected: (_) => onSelected(c.id),
            ),
        ],
      ),
    );
  }
}

/// One shortcut on a portal home tab. All shortcuts share the brand colour:
/// colour in this app means a status (paid, absent, overdue), never decoration.
class QuickAction {
  const QuickAction(this.icon, this.label, this.screen, {this.badge = 0});
  final IconData icon;
  final String label;
  final Widget Function() screen;

  /// Count shown on the tile (e.g. unread messages); 0 hides it.
  final int badge;
}

/// Grid of shortcuts (Attendance, Fees, Results, Calendar …) on one card, four to a row
/// (six on wide screens), like an iOS home-screen folder.
class QuickActions extends StatelessWidget {
  const QuickActions({super.key, required this.actions, this.title});
  final List<QuickAction> actions;

  /// Optional header above the card.
  final String? title;

  /// More than this and the rest go behind a "More" tile, so the home screen stays calm.
  static const maxVisible = 8;

  void _open(BuildContext context, QuickAction a) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => a.screen()));

  static Widget tile(
    BuildContext context,
    QuickAction a,
    double width, {
    required VoidCallback onTap,
  }) {
    final t = Theme.of(context).textTheme;
    final accent = brandVivid(context);
    Widget icon = Container(
      width: 50,
      height: 50,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(15),
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            accent.withValues(alpha: 0.18),
            accent.withValues(alpha: 0.08),
          ],
        ),
      ),
      child: Icon(a.icon, color: accent, size: 25),
    );
    if (a.badge > 0) {
      icon = Badge(label: Text('${a.badge}'), child: icon);
    }
    return SizedBox(
      width: width,
      child: Semantics(
        button: true,
        label: a.badge > 0 ? '${a.label}, ${a.badge}' : a.label,
        excludeSemantics: true,
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 2),
            child: Column(
              children: [
                icon,
                const SizedBox(height: 7),
                Text(
                  a.label,
                  maxLines: 2,
                  textAlign: TextAlign.center,
                  overflow: TextOverflow.ellipsis,
                  style: t.labelMedium?.copyWith(
                    fontWeight: FontWeight.w600,
                    height: 1.2,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (actions.isEmpty) return const SizedBox.shrink();
    final l = AppLocalizations.of(context);
    return LayoutBuilder(
      builder: (context, box) {
        final perRow = box.maxWidth >= 560 ? 6 : 4;
        final limit = perRow * 2;
        final overflow = actions.length > limit;
        final shown = overflow ? actions.take(limit - 1).toList() : actions;
        final rest = overflow
            ? actions.skip(limit - 1).toList()
            : const <QuickAction>[];
        // Card inset 16 each side, 6 inside.
        final width = (box.maxWidth - 32 - 12) / perRow;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (title != null) SectionHeader(title!),
            AppCard(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              child: _EqualRows(
                perRow: perRow,
                children: [
                  for (final a in shown)
                    tile(context, a, width, onTap: () => _open(context, a)),
                  if (overflow)
                    tile(
                      context,
                      QuickAction(
                        Icons.apps_rounded,
                        l.tabMore,
                        () => const SizedBox.shrink(),
                        badge: rest.fold(0, (n, a) => n + a.badge),
                      ),
                      width,
                      onTap: () => showModalBottomSheet<void>(
                        context: context,
                        builder: (ctx) => SafeArea(
                          child: Padding(
                            padding: const EdgeInsets.fromLTRB(12, 0, 12, 16),
                            child: LayoutBuilder(
                              builder: (ctx, b) {
                                final w = b.maxWidth / 4;
                                return _EqualRows(
                                  perRow: 4,
                                  children: [
                                    for (final a in rest)
                                      tile(
                                        ctx,
                                        a,
                                        w,
                                        onTap: () {
                                          Navigator.pop(ctx);
                                          _open(context, a);
                                        },
                                      ),
                                  ],
                                );
                              },
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        );
      },
    );
  }
}

/// Tiles [perRow] to a row, each row as tall as its tallest tile (a two-line label
/// no longer leaves its neighbours short).
class _EqualRows extends StatelessWidget {
  const _EqualRows({required this.perRow, required this.children});
  final int perRow;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      for (var i = 0; i < children.length; i += perRow)
        Padding(
          padding: EdgeInsets.only(top: i == 0 ? 0 : 4),
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (var j = i; j < i + perRow && j < children.length; j++)
                  children[j],
              ],
            ),
          ),
        ),
    ],
  );
}

/// Every account saved on this phone (teacher + parent, several schools): tap to switch,
/// add another login, or sign one out.
Future<void> showAccountSwitcher(BuildContext context) {
  return showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    isScrollControlled: true,
    builder: (sheet) => const _AccountSwitcher(),
  );
}

class _AccountSwitcher extends StatelessWidget {
  const _AccountSwitcher();

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final current = app.account == null
        ? null
        : AppState.accountKey(app.account!);
    String role(PortalAccount a) => switch (a.role) {
      'teacher' => l.roleTeacher,
      'admin' => l.roleAdmin,
      'accountant' => l.roleAccountant,
      'editor' => l.editorRole,
      'student' => l.roleStudent,
      _ => l.roleGuardian,
    };
    return SafeArea(
      child: ConstrainedBox(
        constraints: BoxConstraints(
          maxHeight: MediaQuery.sizeOf(context).height * 0.8,
        ),
        child: ListView(
          shrinkWrap: true,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 0, 24, 8),
              child: Text(l.accountsTitle, style: t.titleMedium),
            ),
            for (final a in app.accounts)
              ListTile(
                key: Key('account-${app.accounts.indexOf(a)}'),
                leading: CircleAvatar(
                  backgroundColor: scheme.primary.withValues(alpha: 0.12),
                  child: Text(
                    a.name.isEmpty ? '?' : a.name.characters.first,
                    style: TextStyle(
                      color: scheme.primary,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                title: Text('${a.name} · ${role(a)}'),
                subtitle: Text(
                  a.schoolName,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                selected: AppState.accountKey(a) == current,
                trailing: AppState.accountKey(a) == current
                    ? Icon(Icons.check_circle, color: scheme.primary)
                    : PopupMenuButton<String>(
                        key: Key('account-menu-${app.accounts.indexOf(a)}'),
                        tooltip: l.tabMore,
                        onSelected: (_) async {
                          final ok = await confirmAction(
                            context,
                            title: l.removeAccountConfirm(a.name, role(a)),
                            confirmLabel: l.removeAccount,
                            destructive: true,
                          );
                          if (ok != null) await app.removeAccount(a);
                        },
                        itemBuilder: (_) => [
                          PopupMenuItem(
                            value: 'remove',
                            child: Text(l.removeAccount),
                          ),
                        ],
                      ),
                onTap: () async {
                  Navigator.pop(context);
                  if (AppState.accountKey(a) != current) {
                    await app.useAccount(a);
                  }
                },
              ),
            const Divider(),
            ListTile(
              key: const Key('add-account'),
              leading: const Icon(Icons.person_add_alt_1_outlined),
              title: Text(l.addAccountTitle),
              subtitle: Text(l.addAccountHint),
              onTap: () {
                final nav = Navigator.of(context);
                nav.pop();
                nav.push(
                  MaterialPageRoute<void>(
                    builder: (_) => const SignInScreen(addAccount: true),
                  ),
                );
              },
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }
}
