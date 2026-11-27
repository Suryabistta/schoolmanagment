import '../../services/home_screen_widget.dart';
import '../sign_in_screen.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/models.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../theme/app_theme.dart';
import '../../widgets/bs_date.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import '../notifications_screen.dart';
import '../settings_screen.dart';
import '../school_pages_screen.dart';

/// One tab of a role shell.
class PortalTab {
  const PortalTab({
    required this.label,
    required this.icon,
    required this.selectedIcon,
    required this.build,
  });
  final String label;
  final IconData icon;
  final IconData selectedIcon;
  final Widget Function(BuildContext context, PortalData data) build;
}

/// Shared frame for every role: app bar with the tab title, one data load for all tabs,
/// and a bottom bar when there is more than one tab.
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

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final tabs = widget.tabs;
    final index = _index.clamp(0, tabs.length - 1);
    // One tab bar for signed-in users: the school's public pages live on Profile.
    return AppScaffold(
      title: Text(tabs[index].label),
      actions: const [NotificationsButton()],
      body: LoadView<PortalData>(
        key: ValueKey('${app.account?.token.hashCode}|${widget.studentId}'),
        // A refused token (401) is handled by the client: only that account is signed out.
        load: () async {
          final r = await app.client!.portalOverview(student: widget.studentId);
          // Parents: follow each child's absence alerts on this phone.
          if (r.data.staffPushTopic != null) {
            await app.setChildTopics([r.data.staffPushTopic!]);
          } else if (r.data.role == 'guardian' || r.data.role == 'student') {
            if (context.mounted) await _updateWidget(context, app, r.data);
            await app.setChildTopics([
              if (r.data.guardianPushTopic != null) r.data.guardianPushTopic!,
              for (final c in r.data.children) ...[
                if (c.pushTopic != null) c.pushTopic!,
                if (c.sectionPushTopic != null) c.sectionPushTopic!,
              ],
            ]);
          }
          return r;
        },
        builder: (context, data) => KeyedSubtree(
          key: ValueKey(index),
          child: tabs[index].build(context, data),
        ),
      ),
      bottomNavigationBar: tabs.length < 2
          ? null
          : AppBottomNav(
              selectedIndex: index,
              onSelected: (i) => setState(() => _index = i),
              destinations: [
                for (final t in tabs)
                  NavigationDestination(
                    icon: Icon(t.icon),
                    selectedIcon: Icon(t.selectedIcon),
                    label: t.label,
                  ),
              ],
            ),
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
    padding: listPadding(context, top: 4),
    children: children,
  );
}

/// "Namaste, name" with today's date.
class GreetingCard extends StatelessWidget {
  const GreetingCard({super.key, required this.user, required this.data});
  final PortalAccount user;
  final PortalData data;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final date = [
      if (data.dayName.isNotEmpty) data.dayName,
      if (data.dateBs.isNotEmpty) bsText(context, data.dateBs),
    ].join(' · ');
    final app = context.watch<AppState>();
    final school = app.account?.schoolName ?? app.school?.name ?? '';
    const onBrand = Colors.white;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 6),
      child: BrandPanel(
        child: Row(
          children: [
            ExcludeSemantics(
              child: CircleAvatar(
                radius: 24,
                backgroundColor: onBrand,
                child: Text(
                  user.name.isNotEmpty ? user.name[0].toUpperCase() : '?',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w700,
                    color: AppBrand.of(context).deep,
                  ),
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (school.isNotEmpty)
                    Text(
                      school,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: t.labelMedium?.copyWith(
                        color: onBrand.withValues(alpha: 0.75),
                      ),
                    ),
                  Text(
                    l.greeting(user.name),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: t.titleLarge?.copyWith(color: onBrand, fontSize: 19),
                  ),
                  if (date.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      date,
                      style: t.bodyMedium?.copyWith(
                        color: onBrand.withValues(alpha: 0.85),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            // Teacher + parent, or several schools: one tap to the other account.
            if (app.accounts.length > 1)
              IconButton(
                key: const Key('greeting-switch'),
                tooltip: l.accountsTitle,
                icon: const Icon(Icons.swap_horiz, color: onBrand),
                onPressed: () => showAccountSwitcher(context),
              ),
          ],
        ),
      ),
    );
  }
}

/// A timetable period: number, subject, teacher/class, time.
class RoutineSlotCard extends StatelessWidget {
  const RoutineSlotCard(this.slot, {super.key, this.showClass = false});
  final PortalRoutineSlot slot;

  /// Teachers see which class; students see which teacher.
  final bool showClass;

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
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Container(
            width: 48,
            height: 48,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: scheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(
              '${slot.period}',
              style: t.titleLarge?.copyWith(color: scheme.primary),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  slot.subject,
                  style: t.titleSmall,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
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
  const HomeworkCard(this.homework, {super.key, this.expanded = false});
  final PortalHomework homework;
  final bool expanded;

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
  final slots = limit == null
      ? data.todayRoutine
      : data.todayRoutine.take(limit);
  return [for (final s in slots) RoutineSlotCard(s, showClass: showClass)];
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
  return [for (final h in items) HomeworkCard(h, expanded: expanded)];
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

/// Row of shortcuts (Attendance, Fees, Results, Calendar …), wrapping on narrow phones.
class QuickActions extends StatelessWidget {
  const QuickActions({super.key, required this.actions});
  final List<QuickAction> actions;

  /// More than this and the rest go behind a "More" tile, so the home screen stays calm.
  static const maxVisible = 6;

  void _open(BuildContext context, QuickAction a) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => a.screen()));

  Widget _tile(
    BuildContext context,
    QuickAction a,
    double width, {
    VoidCallback? onTap,
  }) {
    final t = Theme.of(context).textTheme;
    Widget icon = IconBadge(a.icon, size: 36);
    if (a.badge > 0) icon = Badge(label: Text('${a.badge}'), child: icon);
    return SizedBox(
      width: width,
      child: Card(
        child: InkWell(
          onTap: onTap ?? () => _open(context, a),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
            child: Column(
              children: [
                icon,
                const SizedBox(height: 6),
                Text(
                  a.label,
                  maxLines: 2,
                  textAlign: TextAlign.center,
                  overflow: TextOverflow.ellipsis,
                  style: t.labelMedium,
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
    final overflow = actions.length > maxVisible;
    final shown = overflow ? actions.take(maxVisible - 1).toList() : actions;
    final rest = overflow
        ? actions.skip(maxVisible - 1).toList()
        : const <QuickAction>[];
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      child: LayoutBuilder(
        builder: (context, box) {
          final perRow = box.maxWidth >= 520 ? 6 : 3;
          final width = (box.maxWidth - (perRow - 1) * 8) / perRow;
          return _EqualRows(
            perRow: perRow,
            children: [
              for (final a in shown) _tile(context, a, width),
              if (overflow)
                _tile(
                  context,
                  QuickAction(
                    Icons.apps,
                    l.tabMore,
                    () => const SizedBox.shrink(),
                    badge: rest.fold(0, (n, a) => n + a.badge),
                  ),
                  width,
                  onTap: () => showModalBottomSheet<void>(
                    context: context,
                    builder: (ctx) => SafeArea(
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                        child: LayoutBuilder(
                          builder: (ctx, b) {
                            final w = (b.maxWidth - 2 * 8) / 3;
                            return _EqualRows(
                              perRow: 3,
                              children: [
                                for (final a in rest)
                                  _tile(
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
          );
        },
      ),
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
          padding: EdgeInsets.only(top: i == 0 ? 0 : 8),
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (var j = i; j < i + perRow && j < children.length; j++) ...[
                  if (j > i) const SizedBox(width: 8),
                  children[j],
                ],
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

/// Keeps the "Today" home-screen widget in step with the child shown in the portal.
Future<void> _updateWidget(
  BuildContext context,
  AppState app,
  PortalData d,
) async {
  final child = d.student;
  if (child == null) return;
  final l = AppLocalizations.of(context);
  final first = child.name.split(' ').first;
  final exam = d.nextExam;
  await app.updateTodayWidget(
    TodayWidgetData(
      title: '${child.name} · ${app.school?.name ?? ''}',
      hiddenTitle: app.school?.name ?? '',
      attendance: switch (d.todayAttendance) {
        'present' => l.widgetPresent(first),
        'absent' => l.widgetAbsent(first),
        'late' => l.widgetLate(first),
        'leave' => l.widgetLeave(first),
        _ => d.isSaturday ? l.widgetDayOff : l.widgetNotMarked,
      },
      fees: d.feesDue == null
          ? l.widgetNoFees
          : (d.feesOverdue
                ? l.widgetFeesOverdue(d.feesDue!)
                : l.widgetFeesDue(d.feesDue!)),
      exam: exam == null
          ? null
          : switch (exam.daysLeft) {
              0 => l.widgetExamToday(exam.paper.subject),
              1 => l.widgetExamTomorrow(exam.paper.subject),
              _ => l.widgetExamIn(exam.paper.subject, exam.daysLeft),
            },
    ),
    prompt: l.widgetLockedPrompt,
  );
}
