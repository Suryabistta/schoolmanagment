import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';
import 'gallery_screens.dart';
import 'portal/engagement_screens.dart' show EventReplyPanel;

ApiClient _client(BuildContext context) => context.read<AppState>().client!;

void openNotice(BuildContext context, String slug) => Navigator.of(
  context,
).push(MaterialPageRoute(builder: (_) => NoticeDetailScreen(slug: slug)));
void openArticle(BuildContext context, String slug) => Navigator.of(
  context,
).push(MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: slug)));
void openEvent(BuildContext context, String slug) => Navigator.of(
  context,
).push(MaterialPageRoute(builder: (_) => EventDetailScreen(slug: slug)));
void openAlbum(BuildContext context, String slug) => Navigator.of(
  context,
).push(MaterialPageRoute(builder: (_) => AlbumScreen(slug: slug)));

List<Widget> _webAction(BuildContext context, String? url) => [
  if (url != null)
    IconButton(
      tooltip: AppLocalizations.of(context).openOnWebsite,
      icon: const Icon(Icons.open_in_browser),
      onPressed: () => openExternal(context, url),
    ),
];

class NoticeDetailScreen extends StatefulWidget {
  const NoticeDetailScreen({super.key, required this.slug});
  final String slug;

  @override
  State<NoticeDetailScreen> createState() => _NoticeDetailScreenState();
}

class _NoticeDetailScreenState extends State<NoticeDetailScreen> {
  String? _webUrl;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.notice),
      actions: _webAction(context, _webUrl),
      body: LoadView<Notice>(
        load: () async {
          final r = await _client(context).notice(widget.slug);
          if (mounted && _webUrl == null) {
            setState(() => _webUrl = r.data.webUrl);
          }
          return r;
        },
        builder: (context, n) => AppPage(
          children: [
            DetailHeader(
              title: n.title,
              subtitle: [
                app.date(n.publishedAt),
                if (n.expiresAt != null) l.validUntil(app.date(n.expiresAt)),
              ].join('\n'),
              chips: [
                if (n.isPinned) SmallChip(l.pinned, icon: Icons.push_pin),
                if (n.category != null) SmallChip(n.category!.name),
                if (n.isExpired)
                  SmallChip(
                    l.expired,
                    color: Theme.of(context).colorScheme.outline,
                  ),
              ],
            ),
            if (n.attachmentUrl != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: AppButton(
                  primary: true,
                  icon: Icons.picture_as_pdf,
                  label: l.openAttachment,
                  onPressed: () => openExternal(context, n.attachmentUrl),
                ),
              ),
            HtmlContent(n.contentHtml),
          ],
        ),
      ),
    );
  }
}

class NewsDetailScreen extends StatefulWidget {
  const NewsDetailScreen({super.key, required this.slug});
  final String slug;

  @override
  State<NewsDetailScreen> createState() => _NewsDetailScreenState();
}

class _NewsDetailScreenState extends State<NewsDetailScreen> {
  String? _webUrl;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return AppScaffold(
      title: Text(AppLocalizations.of(context).tabNews),
      actions: _webAction(context, _webUrl),
      body: LoadView<NewsArticle>(
        load: () async {
          final r = await _client(context).article(widget.slug);
          if (mounted && _webUrl == null) {
            setState(() => _webUrl = r.data.webUrl);
          }
          return r;
        },
        builder: (context, a) => AppPage(
          children: [
            if (a.imageUrl != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: AspectRatio(
                    aspectRatio: 16 / 9,
                    child: NetImage(a.imageUrl, cacheWidth: 900),
                  ),
                ),
              ),
            DetailHeader(
              title: a.title,
              subtitle: app.date(a.publishedAt),
              chips: [if (a.category != null) SmallChip(a.category!.name)],
            ),
            HtmlContent(a.contentHtml),
          ],
        ),
      ),
    );
  }
}

class EventDetailScreen extends StatefulWidget {
  const EventDetailScreen({super.key, required this.slug});
  final String slug;

  @override
  State<EventDetailScreen> createState() => _EventDetailScreenState();
}

class _EventDetailScreenState extends State<EventDetailScreen> {
  String? _webUrl;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.event),
      actions: _webAction(context, _webUrl),
      body: LoadView<SchoolEvent>(
        load: () async {
          final r = await _client(context).event(widget.slug);
          if (mounted && _webUrl == null) {
            setState(() => _webUrl = r.data.webUrl);
          }
          return r;
        },
        builder: (context, e) => AppPage(
          children: [
            if (e.imageUrl != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: AspectRatio(
                    aspectRatio: 16 / 9,
                    child: NetImage(e.imageUrl, cacheWidth: 900),
                  ),
                ),
              ),
            DetailHeader(
              title: e.title,
              chips: [
                if (e.isCancelled)
                  SmallChip(
                    l.cancelled,
                    color: Theme.of(context).colorScheme.error,
                  ),
              ],
            ),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.schedule),
              title: Text(app.date(e.startsAt)),
              subtitle: e.endsAt != null
                  ? Text(l.until(app.date(e.endsAt)))
                  : null,
            ),
            if (e.location != null)
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.place_outlined),
                title: Text(e.location!),
              ),
            // Signed-in parents: Going / Maybe / Not going (hidden when the school takes
            // no replies: EventReplyPanel).
            if (app.account?.role == 'guardian')
              EventReplyPanel(key: ValueKey(e.slug), slug: e.slug),
            const SizedBox(height: 8),
            HtmlContent(e.contentHtml),
            if (e.albums.isNotEmpty) ...[
              const SizedBox(height: 16),
              Text(l.photos, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              SizedBox(
                height: 180,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    for (final a in e.albums)
                      SizedBox(width: 180, child: AlbumCard(a)),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
