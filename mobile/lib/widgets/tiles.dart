import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'glass.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../screens/detail_screens.dart';
import 'common.dart';

class NoticeTile extends StatelessWidget {
  const NoticeTile(this.notice, {super.key});
  final Notice notice;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final n = notice;
    return GlassCard(
      padding: EdgeInsets.zero,
      onTap: () => openNotice(context, n.slug),
      child: ListTile(
      leading: Icon(n.isPinned ? Icons.push_pin : Icons.campaign_outlined, color: Theme.of(context).colorScheme.primary),
      title: Text(n.title, maxLines: 2, overflow: TextOverflow.ellipsis),
      subtitle: Text([app.date(n.publishedAt), if (n.category != null) n.category!.name].where((s) => s.isNotEmpty).join(' · ')),
      trailing: n.attachmentUrl != null ? const Icon(Icons.picture_as_pdf_outlined, size: 20) : null,
      ),
    );
  }
}

class NewsTile extends StatelessWidget {
  const NewsTile(this.article, {super.key});
  final NewsArticle article;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final a = article;
    return GlassCard(
      onTap: () => openArticle(context, a.slug),
      padding: const EdgeInsets.all(10),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          ClipRRect(borderRadius: BorderRadius.circular(8), child: NetImage(a.imageUrl, width: 96, height: 72, cacheWidth: 240)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(a.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleSmall),
              const SizedBox(height: 4),
              Text(app.date(a.publishedAt), style: Theme.of(context).textTheme.bodySmall),
              if (a.excerpt != null) Text(a.excerpt!, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
            ]),
          ),
        ]),
    );
  }
}

class EventTile extends StatelessWidget {
  const EventTile(this.event, {super.key});
  final SchoolEvent event;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final e = event;
    return GlassCard(
      padding: EdgeInsets.zero,
      onTap: () => openEvent(context, e.slug),
      child: ListTile(
      leading: CircleAvatar(
        backgroundColor: Theme.of(context).colorScheme.primaryContainer,
        child: Icon(Icons.event, color: Theme.of(context).colorScheme.primary),
      ),
      title: Text(e.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: e.isCancelled ? const TextStyle(decoration: TextDecoration.lineThrough) : null),
      subtitle: Text([
        app.date(e.startsAt),
        if (e.location != null) e.location!,
        if (e.isCancelled) AppLocalizations.of(context).cancelled,
      ].where((s) => s.isNotEmpty).join(' · ')),
      ),
    );
  }
}

class AlbumCard extends StatelessWidget {
  const AlbumCard(this.album, {super.key});
  final Album album;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => openAlbum(context, album.slug),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Expanded(child: NetImage(album.coverUrl, cacheWidth: 400)),
          Padding(
            padding: const EdgeInsets.all(8),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(album.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleSmall),
              Text(
                [app.date(album.albumDate), if (album.itemsCount != null) AppLocalizations.of(context).itemsCount(album.itemsCount!)].where((s) => s.isNotEmpty).join(' · '),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ]),
          ),
        ]),
      ),
    );
  }
}
