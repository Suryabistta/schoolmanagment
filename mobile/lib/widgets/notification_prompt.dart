import 'package:flutter/material.dart';

import '../app_state.dart';
import '../l10n/app_localizations.dart';

/// After a sign-in (not at start-up): one line on what notifications bring, then the
/// system prompt if the user agrees. Asked once; Settings > Notifications offers it again
/// while notifications are off.
Future<void> askForNotifications(BuildContext context, AppState app) async {
  if (!await app.shouldAskForNotifications() || !context.mounted) return;
  final l = AppLocalizations.of(context);
  final yes = await showDialog<bool>(
    context: context,
    builder: (d) => AlertDialog(
      key: const Key('notifications-ask'),
      icon: const Icon(Icons.notifications_active_outlined, size: 36),
      title: Text(l.notificationsAskTitle),
      content: Text(l.notificationsAskBody),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(d, false),
          child: Text(l.notNow),
        ),
        FilledButton(
          key: const Key('notifications-ask-yes'),
          onPressed: () => Navigator.pop(d, true),
          child: Text(l.allow),
        ),
      ],
    ),
  );
  if (yes == true) {
    await app.requestPushPermission();
  } else {
    await app.settings.setNotificationsAsked();
  }
}
