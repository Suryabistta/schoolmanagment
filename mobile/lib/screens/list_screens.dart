import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../widgets/common.dart';
import '../widgets/tiles.dart';

/// Search field that reports after the user pauses typing (saves data on slow networks).
class SearchBox extends StatefulWidget {
  const SearchBox({super.key, required this.hint, required this.onChanged});
  final String hint;
  final ValueChanged<String> onChanged;

  @override
  State<SearchBox> createState() => _SearchBoxState();
}

class _SearchBoxState extends State<SearchBox> {
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
    child: TextField(
      textInputAction: TextInputAction.search,
      decoration: InputDecoration(
        hintText: widget.hint,
        prefixIcon: const Icon(Icons.search),
        isDense: true,
      ),
      onChanged: (v) {
        _debounce?.cancel();
        _debounce = Timer(
          const Duration(milliseconds: 500),
          () => widget.onChanged(v.trim()),
        );
      },
      onSubmitted: (v) {
        _debounce?.cancel();
        widget.onChanged(v.trim());
      },
    ),
  );
}

class NoticesScreen extends StatefulWidget {
  const NoticesScreen({super.key});

  @override
  State<NoticesScreen> createState() => _NoticesScreenState();
}

class _NoticesScreenState extends State<NoticesScreen> {
  String? _category;
  String _q = '';
  Map<String, String> _categories = {};

  @override
  Widget build(BuildContext context) {
    final client = context.read<AppState>().client!;
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.tabNotices),
      body: Column(
        children: [
          SearchBox(
            hint: l.searchNotices,
            onChanged: (q) => setState(() => _q = q),
          ),
          CategoryChips(
            names: _categories,
            selected: _category,
            onSelected: (c) => setState(() => _category = c),
          ),
          Expanded(
            child: PagedList<Notice>(
              key: ValueKey('$_category|$_q'),
              emptyText: l.noNoticesFound,
              load: (page) async {
                final r = await client.notices(
                  page: page,
                  category: _category,
                  q: _q,
                );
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
              itemBuilder: (context, n) => NoticeTile(n),
            ),
          ),
        ],
      ),
    );
  }
}

class NewsScreen extends StatefulWidget {
  const NewsScreen({super.key});

  @override
  State<NewsScreen> createState() => _NewsScreenState();
}

class _NewsScreenState extends State<NewsScreen> {
  String? _category;
  String _q = '';
  Map<String, String> _categories = {};

  @override
  Widget build(BuildContext context) {
    final client = context.read<AppState>().client!;
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.tabNews),
      body: Column(
        children: [
          SearchBox(
            hint: l.searchNews,
            onChanged: (q) => setState(() => _q = q),
          ),
          CategoryChips(
            names: _categories,
            selected: _category,
            onSelected: (c) => setState(() => _category = c),
          ),
          Expanded(
            child: PagedList<NewsArticle>(
              key: ValueKey('$_category|$_q'),
              emptyText: l.noNewsFound,
              load: (page) async {
                final r = await client.news(
                  page: page,
                  category: _category,
                  q: _q,
                );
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
              itemBuilder: (context, a) => NewsTile(a),
            ),
          ),
        ],
      ),
    );
  }
}

class EventsScreen extends StatelessWidget {
  const EventsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final client = context.read<AppState>().client!;
    final l = AppLocalizations.of(context);
    return DefaultTabController(
      length: 2,
      child: AppScaffold(
        title: Text(l.tabEvents),
        appBarBottom: TabBar(
          tabs: [
            Tab(text: l.upcoming),
            Tab(text: l.past),
          ],
        ),
        body: TabBarView(
          children: [
            PagedList<SchoolEvent>(
              emptyText: l.noUpcomingEvents,
              load: (p) => client.events(page: p),
              itemBuilder: (_, e) => EventTile(e),
            ),
            PagedList<SchoolEvent>(
              emptyText: l.noPastEvents,
              load: (p) => client.events(page: p, past: true),
              itemBuilder: (_, e) => EventTile(e),
            ),
          ],
        ),
      ),
    );
  }
}
