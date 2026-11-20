import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/glass.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';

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
    return GlassScaffold(
      title: Text(l.settings),
      body: ListView(children: [
        _Heading(l.language),
        LanguageChoices(app: app),
        const Divider(),
        _Heading(l.appearance),
        Builder(builder: (context) {
          final forced = MediaQuery.maybeDisableAnimationsOf(context) ?? false;
          return SwitchListTile(
            key: const Key('reduce-effects'),
            title: Text(l.reduceEffects),
            subtitle: Text(forced ? l.reduceEffectsDevice : l.reduceEffectsHint),
            value: forced || app.reduceEffects,
            onChanged: forced ? null : app.setReduceEffects,
          );
        }),
        const Divider(),
        if (!app.isWhiteLabel)
          ListTile(
            leading: const Icon(Icons.swap_horiz),
            title: Text(l.changeSchool),
            subtitle: Text(app.school?.name ?? app.apiUrl ?? ''),
            onTap: () async {
              final ok = await showDialog<bool>(
                context: context,
                builder: (ctx) => AlertDialog(
                  title: Text(l.changeSchoolQuestion),
                  content: Text(l.changeSchoolWarning),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l.cancel)),
                    FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l.change)),
                  ],
                ),
              );
              if (ok == true && context.mounted) {
                Navigator.of(context).popUntil((r) => r.isFirst);
                await app.switchSchool();
              }
            },
          ),
        const Divider(),
        _Heading(l.notifications),
        if (!app.push.available)
          ListTile(leading: const Icon(Icons.notifications_off_outlined), title: Text(l.pushNotSetUp))
        else if (order.isEmpty)
          ListTile(leading: const Icon(Icons.notifications_off_outlined), title: Text(l.pushNotSent))
        else
          for (final c in order)
            SwitchListTile(
              title: Text(_channelLabel(l, c)),
              subtitle: c == AppState.alwaysOn ? Text(l.alwaysOn) : null,
              value: app.channelEnabled(c),
              onChanged: c == AppState.alwaysOn ? null : (v) => app.setChannel(c, v),
            ),
        const Divider(),
        _Heading(l.showDatesIn),
        for (final m in DateMode.values)
          ListTile(
            title: Text(_dateLabel(l, m)),
            trailing: app.dateMode == m ? Icon(Icons.check, color: Theme.of(context).colorScheme.primary) : null,
            onTap: () => app.setDateMode(m),
          ),
      ]),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text);
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
        child: Text(text, style: Theme.of(context).textTheme.titleSmall?.copyWith(color: Theme.of(context).colorScheme.primary)),
      );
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
          trailing: current == code ? Icon(Icons.check, color: Theme.of(context).colorScheme.primary) : null,
          onTap: () => app.setLanguage(code),
        );
    return Column(children: [
      tile(null, l.languageSystem),
      tile('en', l.languageEnglish),
      tile('ne', l.languageNepali),
    ]);
  }
}
