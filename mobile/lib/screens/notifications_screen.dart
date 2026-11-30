import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../services/link_safety.dart';
import '../widgets/bs_date.dart';
import '../widgets/common.dart';
import '../widgets/ui.dart';
import 'detail_screens.dart';

/// Notification inbox: what the school sent, with images and links, after it left the phone's tray.
class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({super.key});

  /// The notification's link, when the app may open it (see [safeNotificationLink]).
  static Uri? safeLink(BuildContext context, AppNotification n) =>
      safeNotificationLink(n.linkUrl, context.read<AppState>().schoolHosts);

  /// Opens what a notification points to: its (safe) link, after naming where it goes, or
  /// the notice/news/event it announced.
  static void open(BuildContext context, AppNotification n) {
    if (safeLink(context, n) != null) {
      openNotificationLink(context, n.linkUrl);
    } else if (n.slug != null) {
      switch (n.type) {
        case 'notices':
          openNotice(context, n.slug!);
        case 'news':
          openArticle(context, n.slug!);
        case 'events':
          openEvent(context, n.slug!);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final app = context.watch<AppState>();
    return AppScaffold(
      title: Text(l.notificationsTitle),
      body: LoadView<List<AppNotification>>(
        // A refused token (401) is handled by the client: that account is signed out.
        load: () => app.client!.notifications(signedIn: app.signedIn),
        builder: (context, items) => items.isEmpty
            ? ListView(
                children: [
                  EmptyState(
                    icon: Icons.notifications_none,
                    title: l.notificationsNone,
                    message: l.notificationsNoneHint,
                  ),
                ],
              )
            : ListView.builder(
                padding: listPadding(context, top: 4),
                itemCount: items.length,
                itemBuilder: (context, i) => _NotificationCard(items[i]),
              ),
      ),
    );
  }
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard(this.n);
  final AppNotification n;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final link = NotificationsScreen.safeLink(context, n);
    final opensSomething = link != null || n.slug != null;
    return AppCard(
      padding: EdgeInsets.zero,
      onTap: opensSomething ? () => NotificationsScreen.open(context, n) : null,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (n.imageUrl != null)
            AspectRatio(
              aspectRatio: 2,
              child: NetImage(n.imageUrl, cacheWidth: 900),
            ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    if (n.audience != null) ...[
                      StatusPill(
                        l.forClass(n.audience!),
                        color: StatusColors.info,
                      ),
                      const SizedBox(width: 8),
                    ],
                    const Spacer(),
                    if (n.sentBs != null)
                      Text(bsText(context, n.sentBs), style: t.bodySmall),
                  ],
                ),
                if (n.audience != null || n.sentBs != null)
                  const SizedBox(height: 8),
                Text(n.title, style: t.titleSmall),
                const SizedBox(height: 4),
                Text(
                  n.body,
                  style: t.bodyMedium?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
                ),
                if (link != null) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Icon(
                        Icons.open_in_new,
                        size: 16,
                        color: Theme.of(context).colorScheme.primary,
                      ),
                      const SizedBox(width: 6),
                      Flexible(
                        child: Text(
                          '${l.openLink} · ${linkDestination(link)}',
                          style: t.labelLarge?.copyWith(
                            color: Theme.of(context).colorScheme.primary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// App bar bell that opens the inbox (only when the school uses push).
class NotificationsButton extends StatelessWidget {
  const NotificationsButton({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    // The server sends `push` (with its topics) when the school uses notifications; push is
    // never part of `modules`, which lists only website sections.
    if (app.school?.pushTopics.isNotEmpty != true) {
      return const SizedBox.shrink();
    }
    return IconButton(
      key: const Key('notifications-button'),
      tooltip: AppLocalizations.of(context).notificationsTitle,
      icon: const Icon(Icons.notifications_none_rounded, size: 26),
      onPressed: () => Navigator.of(
        context,
      ).push(MaterialPageRoute(builder: (_) => const NotificationsScreen())),
    );
  }
}
