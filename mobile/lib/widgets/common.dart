import 'package:flutter/material.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n/app_localizations.dart';

/// Opens a link outside the app (browser, PDF viewer, dialer, mail, maps, YouTube).
Future<void> openExternal(BuildContext context, String? url) async {
  if (url == null || url.isEmpty) return;
  final uri = Uri.tryParse(url);
  final messenger = ScaffoldMessenger.of(context);
  final failed = AppLocalizations.of(context).couldNotOpenLink;
  var ok = false;
  if (uri != null) {
    try {
      ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      ok = false;
    }
  }
  if (!ok) messenger.showSnackBar(SnackBar(content: Text(failed)));
}

/// User-facing, localized text for any error.
String errorText(BuildContext context, Object e) {
  final l = AppLocalizations.of(context);
  if (e is! ApiException) return l.errorGeneric;
  if (e.isOffline) return e.isFormSend ? l.errorFormOffline : l.errorOffline;
  return switch (e.status) {
    404 => l.errorNotFound,
    429 => e.retryAfter != null ? l.errorRateLimited(e.retryAfter!.inSeconds) : l.errorRateLimitedShort,
    503 => l.errorSuspended,
    422 => e.serverMessage ?? l.errorGeneric,
    _ => l.errorGeneric,
  };
}

class OfflineBanner extends StatelessWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context) => Material(
        color: const Color(0xFFFFE08A),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          child: Row(children: [
            const Icon(Icons.cloud_off, size: 18, color: Color(0xFF1A1300)),
            const SizedBox(width: 8),
            Expanded(child: Text(AppLocalizations.of(context).offlineBanner, style: const TextStyle(fontSize: 13, color: Color(0xFF1A1300)))),
          ]),
        ),
      );
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final offline = error is ApiException && (error as ApiException).isOffline;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Icon(offline ? Icons.wifi_off : Icons.error_outline, size: 48, color: Theme.of(context).colorScheme.outline),
          const SizedBox(height: 12),
          Text(errorText(context, error), textAlign: TextAlign.center),
          if (onRetry != null) ...[
            const SizedBox(height: 12),
            FilledButton.tonal(onPressed: onRetry, child: Text(AppLocalizations.of(context).tryAgain)),
          ],
        ]),
      ),
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.all(32),
        child: Center(child: Text(text, style: TextStyle(color: Theme.of(context).colorScheme.outline))),
      );
}

/// Network image with a light placeholder; decoded at display size to save memory.
class NetImage extends StatelessWidget {
  const NetImage(this.url, {super.key, this.width, this.height, this.fit = BoxFit.cover, this.cacheWidth});

  final String? url;
  final double? width;
  final double? height;
  final BoxFit fit;
  final int? cacheWidth;

  @override
  Widget build(BuildContext context) {
    final placeholder = Container(
      width: width,
      height: height,
      color: Theme.of(context).colorScheme.surfaceContainerHighest,
      child: const Icon(Icons.image_outlined, color: Colors.white38),
    );
    if (url == null) return placeholder;
    return Image.network(
      url!,
      width: width,
      height: height,
      fit: fit,
      cacheWidth: cacheWidth,
      errorBuilder: (_, _, _) => placeholder,
      loadingBuilder: (_, child, progress) => progress == null ? child : placeholder,
    );
  }
}

/// Server-sanitised HTML; links open externally.
class HtmlContent extends StatelessWidget {
  const HtmlContent(this.html, {super.key});
  final String? html;

  @override
  Widget build(BuildContext context) {
    if (html == null || html!.trim().isEmpty) return const SizedBox.shrink();
    return Html(
      data: html,
      onLinkTap: (url, _, _) => openExternal(context, url),
      style: {
        'body': Style(margin: Margins.zero, fontSize: FontSize(16), lineHeight: const LineHeight(1.5), color: Theme.of(context).colorScheme.onSurface),
        'a': Style(color: Theme.of(context).colorScheme.primary),
      },
    );
  }
}

/// Loads one resource with loading / error / offline states and pull-to-refresh.
class LoadView<T> extends StatefulWidget {
  const LoadView({super.key, required this.load, required this.builder});

  final Future<Loaded<T>> Function() load;
  final Widget Function(BuildContext context, T data) builder;

  @override
  State<LoadView<T>> createState() => _LoadViewState<T>();
}

class _LoadViewState<T> extends State<LoadView<T>> {
  Loaded<T>? _result;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await widget.load();
      if (!mounted) return;
      setState(() => _result = r);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final r = _result;
    if (r == null) {
      if (_loading) return const Center(child: CircularProgressIndicator());
      return ErrorView(error: _error ?? 'error', onRetry: _fetch);
    }
    return Column(children: [
      if (r.fromCache) const OfflineBanner(),
      Expanded(
        child: RefreshIndicator(
          onRefresh: _fetch,
          child: widget.builder(context, r.data),
        ),
      ),
    ]);
  }
}

typedef PageLoader<T> = Future<Loaded<Paginated<T>>> Function(int page);

/// Infinite list: loads the next page when the user nears the end.
class PagedList<T> extends StatefulWidget {
  const PagedList({super.key, required this.load, required this.itemBuilder, this.header, this.emptyText, this.padding});

  final PageLoader<T> load;
  final Widget Function(BuildContext context, T item) itemBuilder;
  final Widget? header;
  final String? emptyText;
  final EdgeInsets? padding;

  @override
  State<PagedList<T>> createState() => _PagedListState<T>();
}

class _PagedListState<T> extends State<PagedList<T>> {
  final _items = <T>[];
  int _page = 0;
  bool _hasMore = true;
  bool _loading = false;
  bool _fromCache = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _next();
  }

  Future<void> _refresh() async {
    _items.clear();
    _page = 0;
    _hasMore = true;
    await _next();
  }

  Future<void> _next() async {
    if (_loading || !_hasMore) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await widget.load(_page + 1);
      if (!mounted) return;
      setState(() {
        _page++;
        _items.addAll(r.data.items);
        _hasMore = r.data.hasMore;
        if (_page == 1) _fromCache = r.fromCache;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final header = widget.header;
    final count = _items.length + (header != null ? 1 : 0) + 1;
    return Column(children: [
      if (_fromCache) const OfflineBanner(),
      Expanded(
        child: RefreshIndicator(
          onRefresh: _refresh,
          child: ListView.builder(
            padding: widget.padding,
            physics: const AlwaysScrollableScrollPhysics(),
            itemCount: count,
            itemBuilder: (context, i) {
              if (header != null) {
                if (i == 0) return header;
                i--;
              }
              if (i < _items.length) {
                if (i >= _items.length - 3) WidgetsBinding.instance.addPostFrameCallback((_) => _next());
                return widget.itemBuilder(context, _items[i]);
              }
              if (_error != null) {
                return _items.isEmpty
                    ? ErrorView(error: _error!, onRetry: _next)
                    : TextButton(onPressed: _next, child: Text(AppLocalizations.of(context).loadMoreFailed));
              }
              if (_loading || _hasMore) {
                return const Padding(padding: EdgeInsets.all(24), child: Center(child: CircularProgressIndicator()));
              }
              return _items.isEmpty ? EmptyView(widget.emptyText ?? AppLocalizations.of(context).nothingHere) : const SizedBox(height: 24);
            },
          ),
        ),
      ),
    ]);
  }
}

/// Category filter chips ("All" + categories).
class CategoryChips extends StatelessWidget {
  const CategoryChips({super.key, required this.names, required this.selected, required this.onSelected});

  /// slug => name
  final Map<String, String> names;
  final String? selected;
  final ValueChanged<String?> onSelected;

  @override
  Widget build(BuildContext context) {
    if (names.isEmpty) return const SizedBox.shrink();
    return SizedBox(
      height: 48,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        children: [
          Padding(
            padding: const EdgeInsets.only(right: 6),
            child: ChoiceChip(label: Text(AppLocalizations.of(context).all), selected: selected == null, onSelected: (_) => onSelected(null)),
          ),
          for (final e in names.entries)
            Padding(
              padding: const EdgeInsets.only(right: 6),
              child: ChoiceChip(label: Text(e.value), selected: selected == e.key, onSelected: (_) => onSelected(e.key)),
            ),
        ],
      ),
    );
  }
}

/// Header block for detail screens.
class DetailHeader extends StatelessWidget {
  const DetailHeader({super.key, required this.title, this.subtitle, this.chips = const []});

  final String title;
  final String? subtitle;
  final List<Widget> chips;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      if (chips.isNotEmpty) Wrap(spacing: 6, runSpacing: 6, children: chips),
      if (chips.isNotEmpty) const SizedBox(height: 8),
      Text(title, style: t.headlineSmall),
      if (subtitle != null && subtitle!.isNotEmpty) ...[
        const SizedBox(height: 6),
        Text(subtitle!, style: t.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.outline)),
      ],
      const SizedBox(height: 16),
    ]);
  }
}

class SmallChip extends StatelessWidget {
  const SmallChip(this.label, {super.key, this.icon, this.color});
  final String label;
  final IconData? icon;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final c = color ?? Theme.of(context).colorScheme.primary;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: c.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(12)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (icon != null) ...[Icon(icon, size: 14, color: c), const SizedBox(width: 4)],
        Text(label, style: TextStyle(fontSize: 12, color: c, fontWeight: FontWeight.w600)),
      ]),
    );
  }
}
