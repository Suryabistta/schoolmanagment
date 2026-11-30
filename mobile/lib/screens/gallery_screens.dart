import 'dart:math' show min;

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';

class GalleryScreen extends StatefulWidget {
  const GalleryScreen({super.key});

  @override
  State<GalleryScreen> createState() => _GalleryScreenState();
}

class _GalleryScreenState extends State<GalleryScreen> {
  String? _category;
  Map<String, String> _categories = {};

  @override
  Widget build(BuildContext context) {
    final client = context.read<AppState>().client!;
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.gallery),
      body: Column(
        children: [
          CategoryChips(
            names: _categories,
            selected: _category,
            onSelected: (c) => setState(() => _category = c),
          ),
          Expanded(
            child: PagedList<Album>(
              key: ValueKey(_category),
              padding: const EdgeInsets.symmetric(horizontal: 12),
              emptyText: l.noAlbumsYet,
              load: (page) async {
                final r = await client.albums(page: page, category: _category);
                if (page == 1 &&
                    mounted &&
                    _categories.isEmpty &&
                    r.data.categories.isNotEmpty) {
                  setState(
                    () => _categories = {
                      for (final c in r.data.categories) c.slug: c.name,
                    },
                  );
                }
                return r;
              },
              itemBuilder: (context, a) =>
                  SizedBox(height: 230, child: AlbumCard(a)),
            ),
          ),
        ],
      ),
    );
  }
}

class AlbumScreen extends StatelessWidget {
  const AlbumScreen({super.key, required this.slug});
  final String slug;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.album),
      body: LoadView<Album>(
        load: () => app.client!.album(slug),
        builder: (context, album) => CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverPadding(
              padding: const EdgeInsets.all(16),
              sliver: SliverToBoxAdapter(
                child: DetailHeader(
                  title: album.title,
                  subtitle: [
                    app.date(album.albumDate),
                    if (album.description != null) album.description!,
                  ].where((s) => s.isNotEmpty).join('\n'),
                ),
              ),
            ),
            if (album.items.isEmpty)
              SliverToBoxAdapter(child: EmptyView(l.albumEmpty)),
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 8),
              sliver: SliverGrid.builder(
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 3,
                  mainAxisSpacing: 4,
                  crossAxisSpacing: 4,
                ),
                itemCount: album.items.length,
                itemBuilder: (context, i) {
                  final item = album.items[i];
                  void open() => item.isVideo
                      ? openExternal(context, item.url ?? item.embedUrl)
                      : Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) =>
                                PhotoViewer(items: album.items, initial: i),
                          ),
                        );
                  final n = i + 1, total = album.items.length;
                  final kind = item.isVideo
                      ? l.galleryVideoLabel(n, total)
                      : l.galleryPhotoLabel(n, total);
                  final caption = item.caption?.trim() ?? '';
                  // One button per tile for screen readers: "Photo 3 of 12, Sports day".
                  return Semantics(
                    button: true,
                    label: caption.isEmpty ? kind : '$kind, $caption',
                    excludeSemantics: true,
                    onTap: open,
                    child: GestureDetector(
                      onTap: open,
                      child: Stack(
                        fit: StackFit.expand,
                        children: [
                          NetImage(item.thumbUrl ?? item.url, cacheWidth: 300),
                          if (item.isVideo)
                            const Center(
                              child: Icon(
                                Icons.play_circle_fill,
                                color: Colors.white,
                                size: 40,
                              ),
                            ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: 24)),
          ],
        ),
      ),
    );
  }
}

/// Full-screen swipeable, pinch-zoomable images (videos are skipped; they open externally).
class PhotoViewer extends StatefulWidget {
  const PhotoViewer({super.key, required this.items, required this.initial});
  final List<AlbumItem> items;
  final int initial;

  @override
  State<PhotoViewer> createState() => _PhotoViewerState();
}

class _PhotoViewerState extends State<PhotoViewer> {
  late final List<AlbumItem> _images = widget.items
      .where((i) => !i.isVideo)
      .toList();
  late final PageController _controller = PageController(
    initialPage: _images
        .indexOf(widget.items[widget.initial])
        .clamp(0, _images.length - 1),
  );
  late int _index = _controller.initialPage;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final caption = _images.isEmpty ? null : _images[_index].caption;
    // Decoded no larger than the screen's long side in pixels (at most 2048): a 12 MP
    // photo would otherwise take ~48 MB of memory per page.
    final media = MediaQuery.of(context);
    final decode = min(
      2048,
      (media.size.longestSide * media.devicePixelRatio).round(),
    );
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        title: Text('${_index + 1} / ${_images.length}'),
      ),
      body: Stack(
        children: [
          PageView.builder(
            controller: _controller,
            itemCount: _images.length,
            onPageChanged: (i) => setState(() => _index = i),
            itemBuilder: (_, i) => InteractiveViewer(
              maxScale: 5,
              child: Center(
                child: NetImage(
                  _images[i].url,
                  fit: BoxFit.contain,
                  cacheWidth: decode,
                  cacheHeight: decode,
                ),
              ),
            ),
          ),
          if (caption != null)
            Positioned(
              left: 0,
              right: 0,
              bottom: 0,
              child: Container(
                color: Colors.black54,
                padding: const EdgeInsets.all(12),
                child: Text(
                  caption,
                  style: const TextStyle(color: Colors.white),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
