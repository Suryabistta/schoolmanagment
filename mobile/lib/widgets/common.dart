import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../services/link_safety.dart';
import 'skeleton.dart';
import 'ui.dart';

/// Opens a link outside the app (browser, PDF viewer, dialer, mail, maps, YouTube).
/// [inApp] opens an in-app browser tab (e.g. the school's eSewa/Khalti payment page) so the
/// parent comes straight back to the app afterwards.
Future<void> openExternal(
  BuildContext context,
  String? url, {
  bool inApp = false,
}) async {
  if (url == null || url.isEmpty) return;
  final uri = Uri.tryParse(url);
  final messenger = ScaffoldMessenger.of(context);
  final failed = AppLocalizations.of(context).couldNotOpenLink;
  var ok = false;
  if (uri != null) {
    try {
      ok = await launchUrl(
        uri,
        mode: inApp
            ? LaunchMode.inAppBrowserView
            : LaunchMode.externalApplication,
      );
    } catch (_) {
      ok = false;
    }
  }
  if (!ok) messenger.showSnackBar(SnackBar(content: Text(failed)));
}

/// Opens a link that came with a notification, if it is safe ([safeNotificationLink]):
/// https on a school saved on this phone, or tel: / mailto:. Asks first, naming where it
/// goes. Returns false when the link may not be opened (nothing is shown then).
Future<bool> openNotificationLink(BuildContext context, String? url) async {
  final app = context.read<AppState>();
  final uri = safeNotificationLink(url, app.schoolHosts);
  if (uri == null) return false;
  final l = AppLocalizations.of(context);
  final go = await showDialog<bool>(
    context: context,
    builder: (d) => AlertDialog(
      key: const Key('open-link-dialog'),
      icon: const Icon(Icons.open_in_new),
      title: Text(l.openLinkTitle),
      content: Text(
        linkDestination(uri),
        key: const Key('open-link-destination'),
        style: Theme.of(
          d,
        ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(d, false),
          child: Text(l.cancel),
        ),
        FilledButton(
          key: const Key('open-link-confirm'),
          onPressed: () => Navigator.pop(d, true),
          child: Text(l.open),
        ),
      ],
    ),
  );
  if (go == true && context.mounted) {
    await openExternal(context, uri.toString());
  }
  return true;
}

/// User-facing, localized text for any error.
String errorText(BuildContext context, Object e) {
  final l = AppLocalizations.of(context);
  if (e is! ApiException) return l.errorGeneric;
  if (e.isInsecure) return l.errorInsecureAddress;
  if (e.isOffline) return e.isFormSend ? l.errorFormOffline : l.errorOffline;
  return switch (e.status) {
    401 => l.errorSessionExpired,
    403 => l.errorForbidden,
    404 => l.errorNotFound,
    500 || 502 || 504 => l.errorServer,
    429 =>
      e.retryAfter != null
          ? l.errorRateLimited(e.retryAfter!.inSeconds)
          : l.errorRateLimitedShort,
    503 => e.schoolClosed ? l.errorSchoolClosed : l.errorSuspended,
    422 => e.serverMessage ?? l.errorGeneric,
    _ => l.errorGeneric,
  };
}

/// Text for a failed action: the server's own words only for form/validation problems (422,
/// already in the user's language), otherwise the app's translated message for that kind of error.
String apiErrorText(BuildContext context, ApiException e) {
  if (e.status == 422) {
    return e.errors.values.expand((v) => v).firstOrNull ??
        e.serverMessage ??
        errorText(context, e);
  }
  return errorText(context, e);
}

/// "Offline: showing saved content · Updated 14:05" over a page shown from the saved copy.
class OfflineBanner extends StatelessWidget {
  const OfflineBanner({super.key, this.savedAt});

  /// When the saved copy was fetched (null: unknown, the time is left out).
  final DateTime? savedAt;

  /// "14:05" today, else "Nov 26, 18:40" (in the UI language and clock style).
  static String savedTime(BuildContext context, DateTime at) {
    final m = MaterialLocalizations.of(context);
    final time = m.formatTimeOfDay(
      TimeOfDay.fromDateTime(at),
      alwaysUse24HourFormat: MediaQuery.alwaysUse24HourFormatOf(context),
    );
    return DateUtils.isSameDay(at, DateTime.now())
        ? time
        : '${m.formatShortMonthDay(at)}, $time';
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final at = savedAt;
    final text = at == null
        ? l.offlineBanner
        : '${l.offlineBanner} · ${l.updatedAt(savedTime(context, at))}';
    return Material(
      key: const Key('offline-banner'),
      color: const Color(0xFFFFE08A),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        child: Row(
          children: [
            const Icon(Icons.cloud_off, size: 18, color: Color(0xFF1A1300)),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                text,
                style: const TextStyle(fontSize: 13, color: Color(0xFF1A1300)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final offline = error is ApiException && (error as ApiException).isOffline;
    // A closed school won't come back: no "Try again", but the account can go.
    final closed =
        error is ApiException && (error as ApiException).schoolClosed;
    final app = closed ? context.read<AppState>() : null;
    final account = app?.account;
    final onRetry = closed ? null : this.onRetry;
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    // Scrolls rather than overflows in a short space at a large font size.
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ExcludeSemantics(
              child: StateArt(
                offline ? Icons.wifi_off_rounded : Icons.cloud_off_rounded,
                color: scheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 18),
            Text(
              errorText(context, error),
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              FilledButton.tonalIcon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh),
                label: Text(l.tryAgain),
              ),
            ],
            if (app != null && account != null) ...[
              const SizedBox(height: 12),
              FilledButton.tonal(
                key: const Key('remove-closed-school'),
                onPressed: () {
                  Navigator.of(context).popUntil((r) => r.isFirst);
                  app.removeAccount(account);
                },
                child: Text(l.removeThisAccount),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) =>
      EmptyState(icon: Icons.inbox_outlined, title: text, compact: true);
}

/// Network image with a light placeholder; decoded at display size to save memory.
/// [cacheWidth] / [cacheHeight] are the most pixels to decode (a smaller image is never
/// scaled up).
class NetImage extends StatelessWidget {
  const NetImage(
    this.url, {
    super.key,
    this.width,
    this.height,
    this.fit = BoxFit.cover,
    this.cacheWidth,
    this.cacheHeight,
  });

  final String? url;
  final double? width;
  final double? height;
  final BoxFit fit;
  final int? cacheWidth;
  final int? cacheHeight;

  @override
  Widget build(BuildContext context) {
    final placeholder = Container(
      width: width,
      height: height,
      color: Theme.of(context).colorScheme.surfaceContainerHighest,
      child: Icon(
        Icons.image_outlined,
        color: Theme.of(context).colorScheme.outline,
      ),
    );
    if (url == null) return placeholder;
    ImageProvider provider = NetworkImage(url!);
    if (cacheWidth != null || cacheHeight != null) {
      provider = ResizeImage(
        provider,
        width: cacheWidth,
        height: cacheHeight,
        policy: ResizeImagePolicy.fit,
      );
    }
    return Image(
      image: provider,
      width: width,
      height: height,
      fit: fit,
      errorBuilder: (_, _, _) => placeholder,
      loadingBuilder: (_, child, progress) =>
          progress == null ? child : placeholder,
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
        'body': Style(
          margin: Margins.zero,
          fontSize: FontSize(16),
          lineHeight: const LineHeight(1.5),
          color: Theme.of(context).colorScheme.onSurface,
        ),
        'a': Style(color: Theme.of(context).colorScheme.primary),
      },
    );
  }
}

/// Loads one resource with loading / error / offline states and pull-to-refresh.
class LoadView<T> extends StatefulWidget {
  const LoadView({
    super.key,
    required this.load,
    required this.builder,
    this.skeletonCards = 5,
    this.reload,
  });

  final Future<Loaded<T>> Function() load;
  final Widget Function(BuildContext context, T data) builder;

  /// Each notification reloads in place: what is shown stays until the new data arrives
  /// (e.g. fees after the payment page, or when the app comes back to the front).
  final Listenable? reload;

  /// Placeholder cards shown while loading.
  final int skeletonCards;

  @override
  State<LoadView<T>> createState() => _LoadViewState<T>();
}

class _LoadViewState<T> extends State<LoadView<T>> {
  Loaded<T>? _result;
  Object? _error;
  bool _loading = true;
  bool _slow = false;
  Timer? _slowTimer;
  int _seenReconnects = 0;

  @override
  void initState() {
    super.initState();
    _seenReconnects = context.read<AppState>().reconnects;
    widget.reload?.addListener(_reloadNow);
    _fetch();
  }

  @override
  void didUpdateWidget(LoadView<T> old) {
    super.didUpdateWidget(old);
    if (old.reload != widget.reload) {
      old.reload?.removeListener(_reloadNow);
      widget.reload?.addListener(_reloadNow);
    }
  }

  void _reloadNow() {
    if (mounted && !_loading) _fetch();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Network came back: reload what was shown from the saved copy or failed.
    final n = context.watch<AppState>().reconnects;
    if (n != _seenReconnects) {
      _seenReconnects = n;
      if (!_loading && (_error != null || (_result?.fromCache ?? false))) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) _fetch();
        });
      }
    }
  }

  @override
  void dispose() {
    widget.reload?.removeListener(_reloadNow);
    _slowTimer?.cancel();
    super.dispose();
  }

  Future<void> _fetch() async {
    _slowTimer?.cancel();
    _slowTimer = Timer(const Duration(seconds: 8), () {
      if (mounted && _loading) setState(() => _slow = true);
    });
    setState(() {
      _loading = true;
      _slow = false;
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
      _slowTimer?.cancel();
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final r = _result;
    if (r == null) {
      if (_loading) {
        return SkeletonList(cards: widget.skeletonCards, slow: _slow);
      }
      return ErrorView(error: _error ?? 'error', onRetry: _fetch);
    }
    return Column(
      children: [
        if (r.fromCache) OfflineBanner(savedAt: r.savedAt),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _fetch,
            child: widget.builder(context, r.data),
          ),
        ),
      ],
    );
  }
}

/// A scrolling list whose rows are built only as they scroll into view, for long lists
/// that mix headers and items (a year of homework, a register, a day's receipts). Write
/// it like a `ListView`'s children, each row as a builder: `(_) => SectionHeader(…)`.
class LazyList extends StatelessWidget {
  const LazyList({
    super.key,
    required this.rows,
    this.padding,
    this.physics,
    this.reverse = false,
  });

  final List<WidgetBuilder> rows;
  final EdgeInsetsGeometry? padding;
  final ScrollPhysics? physics;
  final bool reverse;

  @override
  Widget build(BuildContext context) => ListView.builder(
    padding: padding,
    physics: physics,
    reverse: reverse,
    itemCount: rows.length,
    itemBuilder: (context, i) => rows[i](context),
  );
}

typedef PageLoader<T> = Future<Loaded<Paginated<T>>> Function(int page);

/// Infinite list: loads the next page when the user nears the end.
class PagedList<T> extends StatefulWidget {
  const PagedList({
    super.key,
    required this.load,
    required this.itemBuilder,
    this.header,
    this.emptyText,
    this.padding,
  });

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
  DateTime? _savedAt;
  Object? _error;
  int _seenReconnects = 0;

  @override
  void initState() {
    super.initState();
    _seenReconnects = context.read<AppState>().reconnects;
    _next();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final n = context.watch<AppState>().reconnects;
    if (n != _seenReconnects) {
      _seenReconnects = n;
      if (!_loading && (_error != null || _fromCache)) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) _refresh();
        });
      }
    }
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
        if (_page == 1) {
          _fromCache = r.fromCache;
          _savedAt = r.savedAt;
        }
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
    return Column(
      children: [
        if (_fromCache) OfflineBanner(savedAt: _savedAt),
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
                  if (i >= _items.length - 3) {
                    WidgetsBinding.instance.addPostFrameCallback(
                      (_) => _next(),
                    );
                  }
                  return widget.itemBuilder(context, _items[i]);
                }
                if (_error != null) {
                  return _items.isEmpty
                      ? ErrorView(error: _error!, onRetry: _next)
                      : TextButton(
                          onPressed: _next,
                          child: Text(
                            AppLocalizations.of(context).loadMoreFailed,
                          ),
                        );
                }
                if (_loading || _hasMore) {
                  if (_items.isEmpty) {
                    return const SizedBox(
                      height: 420,
                      child: SkeletonList(cards: 4),
                    );
                  }
                  return const Padding(
                    padding: EdgeInsets.all(24),
                    child: Center(child: CircularProgressIndicator()),
                  );
                }
                return _items.isEmpty
                    ? EmptyView(
                        widget.emptyText ??
                            AppLocalizations.of(context).nothingHere,
                      )
                    : const SizedBox(height: 24);
              },
            ),
          ),
        ),
      ],
    );
  }
}

/// Category filter chips ("All" + categories).
class CategoryChips extends StatelessWidget {
  const CategoryChips({
    super.key,
    required this.names,
    required this.selected,
    required this.onSelected,
  });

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
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        children: [
          Padding(
            padding: const EdgeInsets.only(right: 6),
            child: ChoiceChip(
              label: Text(AppLocalizations.of(context).all),
              selected: selected == null,
              onSelected: (_) => onSelected(null),
            ),
          ),
          for (final e in names.entries)
            Padding(
              padding: const EdgeInsets.only(right: 6),
              child: ChoiceChip(
                label: Text(e.value),
                selected: selected == e.key,
                onSelected: (_) => onSelected(e.key),
              ),
            ),
        ],
      ),
    );
  }
}

/// Header block for detail screens.
class DetailHeader extends StatelessWidget {
  const DetailHeader({
    super.key,
    required this.title,
    this.subtitle,
    this.chips = const [],
  });

  final String title;
  final String? subtitle;
  final List<Widget> chips;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (chips.isNotEmpty) Wrap(spacing: 6, runSpacing: 6, children: chips),
        if (chips.isNotEmpty) const SizedBox(height: 8),
        Text(title, style: t.headlineSmall),
        if (subtitle != null && subtitle!.isNotEmpty) ...[
          const SizedBox(height: 6),
          Text(
            subtitle!,
            style: t.bodyMedium?.copyWith(
              color: Theme.of(context).colorScheme.outline,
            ),
          ),
        ],
        const SizedBox(height: 16),
      ],
    );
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
      decoration: BoxDecoration(
        color: c.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 14, color: c),
            const SizedBox(width: 4),
          ],
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: c,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

/// "Discard your changes?" — used when leaving a form with unsaved edits.
Future<bool> confirmDiscard(BuildContext context) async {
  final l = AppLocalizations.of(context);
  return await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(l.discardChangesTitle),
          content: Text(l.discardChangesBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: Text(l.keepEditing),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: Text(l.discard),
            ),
          ],
        ),
      ) ??
      false;
}

/// Asks before an action that can't be undone. Returns null when cancelled, otherwise the
/// (optional) note the user typed — '' when there is no note field or it was left empty.
Future<String?> confirmAction(
  BuildContext context, {
  required String title,
  String? message,
  required String confirmLabel,
  String? noteLabel,
  bool destructive = false,
}) {
  return showDialog<String>(
    context: context,
    builder: (_) => _ConfirmDialog(
      title: title,
      message: message,
      confirmLabel: confirmLabel,
      noteLabel: noteLabel,
      destructive: destructive,
    ),
  );
}

class _ConfirmDialog extends StatefulWidget {
  const _ConfirmDialog({
    required this.title,
    this.message,
    required this.confirmLabel,
    this.noteLabel,
    required this.destructive,
  });
  final String title, confirmLabel;
  final String? message, noteLabel;
  final bool destructive;

  @override
  State<_ConfirmDialog> createState() => _ConfirmDialogState();
}

class _ConfirmDialogState extends State<_ConfirmDialog> {
  final _note = TextEditingController();

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return AlertDialog(
      title: Text(widget.title),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (widget.message != null) Text(widget.message!),
          if (widget.noteLabel != null) ...[
            const SizedBox(height: 12),
            TextField(
              key: const Key('confirm-note'),
              controller: _note,
              maxLines: 2,
              maxLength: 500,
              decoration: InputDecoration(labelText: widget.noteLabel),
            ),
          ],
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.cancel),
        ),
        FilledButton(
          key: const Key('confirm-action'),
          style: widget.destructive
              ? FilledButton.styleFrom(
                  backgroundColor: scheme.error,
                  foregroundColor: scheme.onError,
                )
              : null,
          onPressed: () => Navigator.pop(context, _note.text.trim()),
          child: Text(widget.confirmLabel),
        ),
      ],
    );
  }
}
