import '../../services/home_screen_widget.dart';
import '../sign_in_screen.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../api/models.dart';
import '../../api/api_client.dart';
import '../../app_state.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import '../notifications_screen.dart';
import '../shell_screen.dart';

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
    final isRoot = !Navigator.of(context).canPop();
    return AppScaffold(
      title: Text(tabs[index].label),
      actions: [
        const NotificationsButton(),
        // Landing portal: a way to the public school pages (notices, news, events).
        if (isRoot)
          IconButton(
            tooltip: AppLocalizations.of(context).schoolSite,
            icon: const Icon(Icons.public),
            onPressed: () => Navigator.of(
              context,
            ).push(MaterialPageRoute(builder: (_) => const ShellScreen())),
          ),
      ],
      body: LoadView<PortalData>(
        key: ValueKey('${app.account?.token.hashCode}|${widget.studentId}'),
        load: () async {
          try {
            final r = await app.client!.portalOverview(
              student: widget.studentId,
            );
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
          } on ApiException catch (e) {
            // Token expired or revoked by the school: back to sign-in.
            if (e.status == 401) await app.sessionExpired();
            rethrow;
          }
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
    final scheme = Theme.of(context).colorScheme;
    final t = Theme.of(context).textTheme;
    final date = [
      if (data.dayName.isNotEmpty) data.dayName,
      if (data.dateBs.isNotEmpty) l.dateBsSuffix(data.dateBs),
    ].join(' · ');
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 6),
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          color: scheme.primary,
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 24,
              backgroundColor: Colors.white,
              child: Text(
                user.name.isNotEmpty ? user.name[0].toUpperCase() : '?',
                style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: scheme.primary,
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l.greeting(user.name),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: t.titleLarge?.copyWith(
                      color: scheme.onPrimary,
                      fontSize: 19,
                    ),
                  ),
                  if (date.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      date,
                      style: t.bodyMedium?.copyWith(
                        color: scheme.onPrimary.withValues(alpha: 0.85),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            // Teacher + parent, or several schools: one tap to the other account.
            if (context.watch<AppState>().accounts.length > 1)
              IconButton(
                key: const Key('greeting-switch'),
                tooltip: l.accountsTitle,
                icon: Icon(Icons.swap_horiz, color: scheme.onPrimary),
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
                    maxLines: 1,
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
                  l.dueOn(h.dueOnBs),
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

/// Profile tab shared by all roles: identity, upcoming services, sign out.
class PortalProfileTab extends StatelessWidget {
  const PortalProfileTab({
    super.key,
    required this.user,
    required this.data,
    required this.roleLabel,
    required this.services,
  });
  final PortalAccount user;
  final PortalData data;
  final String roleLabel;

  /// Features not available yet, shown honestly as "Coming soon".
  final List<(IconData, String)> services;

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
              if (user.subtitle.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(
                  user.subtitle,
                  style: t.bodySmall,
                  textAlign: TextAlign.center,
                ),
              ],
              const SizedBox(height: 10),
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
              leading: const Icon(Icons.switch_account_outlined),
              title: Text(l.accountsTitle),
              subtitle: Text(l.accountsHint),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => showAccountSwitcher(context),
            ),
          ],
        ),
        if (services.isNotEmpty)
          AppGroup(
            title: l.servicesSection,
            children: [
              for (final (icon, label) in services)
                ListTile(
                  enabled: false,
                  leading: Icon(icon),
                  title: Text(label),
                  trailing: StatusPill(l.comingSoon, color: scheme.outline),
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

/// One shortcut on a portal home tab.
class QuickAction {
  const QuickAction(
    this.icon,
    this.label,
    this.screen, {
    this.color,
    this.badge = 0,
  });
  final IconData icon;
  final String label;
  final Widget Function() screen;
  final Color? color;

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
    Widget icon = IconBadge(a.icon, color: a.color, size: 36);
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
          return Wrap(
            spacing: 8,
            runSpacing: 8,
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
                            return Wrap(
                              spacing: 8,
                              runSpacing: 8,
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
                  [
                    a.schoolName,
                    if (a.subtitle.isNotEmpty) a.subtitle,
                  ].join(' · '),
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
