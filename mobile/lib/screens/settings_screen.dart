import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../services/push_service.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  static const _channels = ['announcements', 'notices', 'news', 'events'];

  static String _channelLabel(AppLocalizations l, String c) => switch (c) {
    'announcements' => l.channelAnnouncements,
    'notices' => l.tabNotices,
    'news' => l.tabNews,
    _ => l.tabEvents,
  };

  static String _dateLabel(AppLocalizations l, DateMode m) => switch (m) {
    DateMode.school => l.dateSchool,
    DateMode.ad => l.dateAd,
    DateMode.bs => l.dateBs,
    DateMode.bsNe => l.dateBsNe,
  };

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final topics = app.school?.pushTopics ?? const {};
    final l = AppLocalizations.of(context);
    final order = _channels.where(topics.containsKey).toList();
    return AppScaffold(
      title: Text(l.settings),
      body: ListView(
        padding: listPadding(context),
        children: [
          AppGroup(
            title: l.language,
            children: [LanguageChoices(app: app)],
          ),
          // Signed-in users get their school from their account; changing it is a sign-out.
          if (!app.isWhiteLabel && !app.signedIn)
            AppGroup(
              title: l.schoolSection,
              children: [
                ListTile(
                  leading: const Icon(Icons.swap_horiz),
                  title: Text(l.changeSchool),
                  subtitle: Text(app.school?.name ?? app.apiUrl ?? ''),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () async {
                    final ok = await showDialog<bool>(
                      context: context,
                      builder: (ctx) => AlertDialog(
                        title: Text(l.changeSchoolQuestion),
                        content: Text(l.changeSchoolWarning),
                        actions: [
                          TextButton(
                            onPressed: () => Navigator.pop(ctx, false),
                            child: Text(l.cancel),
                          ),
                          FilledButton(
                            onPressed: () => Navigator.pop(ctx, true),
                            child: Text(l.change),
                          ),
                        ],
                      ),
                    );
                    if (ok == true && context.mounted) {
                      Navigator.of(context).popUntil((r) => r.isFirst);
                      await app.switchSchool();
                    }
                  },
                ),
              ],
            ),
          if (app.signedIn)
            AppGroup(
              title: l.security,
              children: [
                SwitchListTile(
                  key: const Key('app-lock'),
                  secondary: const Icon(Icons.fingerprint),
                  title: Text(l.appLockTitle),
                  subtitle: Text(l.appLockHint),
                  value: app.appLock,
                  onChanged: (v) async {
                    final messenger = ScaffoldMessenger.of(context);
                    // Off needs a fingerprint too, so nobody else can switch it off.
                    final ok = await app.setAppLock(
                      v,
                      reason: v
                          ? l.appLockEnableReason
                          : l.appLockDisableReason,
                    );
                    if (!ok && v) {
                      messenger.showSnackBar(
                        SnackBar(content: Text(l.appLockUnavailable)),
                      );
                    }
                  },
                ),
                if (app.appLock)
                  ListTile(
                    leading: const Icon(Icons.timer_outlined),
                    title: Text(l.lockAfter),
                    trailing: DropdownButton<int>(
                      key: const Key('lock-after'),
                      value: app.lockAfterSeconds,
                      underline: const SizedBox.shrink(),
                      items: [
                        for (final s in const [0, 60, 300])
                          DropdownMenuItem(
                            value: s,
                            child: Text(
                              s == 0
                                  ? l.lockImmediately
                                  : l.lockAfterMinutes(s ~/ 60),
                            ),
                          ),
                      ],
                      onChanged: (v) {
                        if (v != null) app.setLockAfterSeconds(v);
                      },
                    ),
                  ),
              ],
            ),
          AppGroup(
            title: l.notifications,
            children: [
              if (app.push.available) const _PushPermissionTile(),
              if (!app.push.available)
                ListTile(
                  leading: const Icon(Icons.notifications_off_outlined),
                  title: Text(l.pushNotSetUp),
                )
              else if (order.isEmpty)
                ListTile(
                  leading: const Icon(Icons.notifications_off_outlined),
                  title: Text(l.pushNotSent),
                )
              else
                for (final c in order)
                  SwitchListTile(
                    title: Text(_channelLabel(l, c)),
                    subtitle: c == AppState.alwaysOn ? Text(l.alwaysOn) : null,
                    value: app.channelEnabled(c),
                    onChanged: c == AppState.alwaysOn
                        ? null
                        : (v) => app.setChannel(c, v),
                  ),
              if (app.push.available && app.childTopics.isNotEmpty)
                SwitchListTile(
                  key: const Key('absence-alerts'),
                  title: Text(l.absenceAlerts),
                  subtitle: Text(l.absenceAlertsHint),
                  value: app.channelEnabled(AppState.attendanceChannel),
                  onChanged: (v) =>
                      app.setChannel(AppState.attendanceChannel, v),
                ),
            ],
          ),
          AppGroup(
            title: l.appearance,
            children: [_ReduceEffectsTile(app: app)],
          ),
          AppGroup(
            title: l.showDatesIn,
            children: [
              for (final m in DateMode.values)
                ListTile(
                  title: Text(_dateLabel(l, m)),
                  trailing: app.dateMode == m
                      ? Icon(
                          Icons.check_circle,
                          color: Theme.of(context).colorScheme.primary,
                        )
                      : null,
                  onTap: () => app.setDateMode(m),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Blur on or off. On by default on low-RAM phones; forced on (and fixed) while the phone
/// asks for reduced motion.
class _ReduceEffectsTile extends StatelessWidget {
  const _ReduceEffectsTile({required this.app});
  final AppState app;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final byDevice =
        (MediaQuery.maybeDisableAnimationsOf(context) ?? false) &&
        !app.reduceEffects;
    return SwitchListTile(
      key: const Key('reduce-effects'),
      secondary: const Icon(Icons.blur_off),
      title: Text(l.reduceEffects),
      subtitle: Text(
        byDevice
            ? l.reduceEffectsDevice
            : app.reduceEffectsByDefault
            ? '${l.reduceEffectsHint} ${l.reduceEffectsLowRam}'
            : l.reduceEffectsHint,
      ),
      value: byDevice || app.reduceEffects,
      onChanged: byDevice ? null : app.setReduceEffects,
    );
  }
}

/// Shown while the phone doesn't let the app notify: tap to ask again.
class _PushPermissionTile extends StatefulWidget {
  const _PushPermissionTile();

  @override
  State<_PushPermissionTile> createState() => _PushPermissionTileState();
}

class _PushPermissionTileState extends State<_PushPermissionTile> {
  @override
  void initState() {
    super.initState();
    context.read<AppState>().checkPushPermission();
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    if (app.pushPermission == PushPermission.allowed) {
      return const SizedBox.shrink();
    }
    final l = AppLocalizations.of(context);
    return ListTile(
      key: const Key('allow-notifications'),
      leading: Icon(
        Icons.notifications_off_outlined,
        color: Theme.of(context).colorScheme.error,
      ),
      title: Text(l.notificationsOffTitle),
      subtitle: Text(l.notificationsOffHint),
      trailing: const Icon(Icons.chevron_right),
      onTap: () async {
        final messenger = ScaffoldMessenger.of(context);
        if (!await app.requestPushPermission()) {
          messenger.showSnackBar(
            SnackBar(content: Text(l.notificationsBlocked)),
          );
        }
      },
    );
  }
}

/// Device / English / नेपाली choice, saved in settings. Also used on the school picker.
class LanguageChoices extends StatelessWidget {
  const LanguageChoices({super.key, required this.app});
  final AppState app;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final current = app.settings.languageCode;
    Widget tile(String? code, String label) => ListTile(
      key: Key('language-${code ?? 'system'}'),
      title: Text(label),
      trailing: current == code
          ? Icon(
              Icons.check_circle,
              color: Theme.of(context).colorScheme.primary,
            )
          : null,
      onTap: () => app.setLanguage(code),
    );
    return Column(
      children: [
        tile(null, l.languageSystem),
        tile('en', l.languageEnglish),
        tile('ne', l.languageNepali),
      ],
    );
  }
}
