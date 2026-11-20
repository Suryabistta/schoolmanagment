import 'dart:async';

import 'package:flutter/material.dart';

import '../widgets/glass.dart';
import '../l10n/app_localizations.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../widgets/common.dart';

typedef DirectorySearch = Future<Loaded<List<DirectorySchool>>> Function(String query);
typedef SchoolSelected = void Function(String apiUrl, String? name);

/// First launch: find your school in the platform directory, or type its website address.
class SchoolPickerScreen extends StatefulWidget {
  const SchoolPickerScreen({super.key, required this.search, required this.onSelected, this.languageMenu});

  final DirectorySearch search;

  /// Optional app bar action for switching the UI language before a school is chosen.
  final Widget? languageMenu;
  final SchoolSelected onSelected;

  @override
  State<SchoolPickerScreen> createState() => _SchoolPickerScreenState();
}

class _SchoolPickerScreenState extends State<SchoolPickerScreen> {
  Timer? _debounce;
  List<DirectorySchool> _results = const [];
  Object? _error;
  bool _loading = false;
  int _seq = 0;

  @override
  void initState() {
    super.initState();
    _search('');
  }

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  Future<void> _search(String q) async {
    final seq = ++_seq;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await widget.search(q);
      if (!mounted || seq != _seq) return;
      setState(() => _results = r.data);
    } catch (e) {
      if (!mounted || seq != _seq) return;
      setState(() => _error = e);
    } finally {
      if (mounted && seq == _seq) setState(() => _loading = false);
    }
  }

  Future<void> _enterAddress() async {
    final url = await showDialog<String>(context: context, builder: (_) => const _AddressDialog());
    if (url != null) widget.onSelected(url, null);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return GlassScaffold(
      title: Text(l.findYourSchool), actions: [if (widget.languageMenu != null) widget.languageMenu!],
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.all(12),
          child: TextField(
            key: const Key('school-search'),
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(hintText: l.searchSchoolName, prefixIcon: const Icon(Icons.search), border: const OutlineInputBorder()),
            onChanged: (v) {
              _debounce?.cancel();
              _debounce = Timer(const Duration(milliseconds: 400), () => _search(v.trim()));
            },
            onSubmitted: (v) => _search(v.trim()),
          ),
        ),
        if (_loading) const LinearProgressIndicator(),
        Expanded(
          child: _error != null
              ? ErrorView(error: _error!, onRetry: () => _search(''))
              : _results.isEmpty && !_loading
                  ? EmptyView(l.noSchoolsFound)
                  : ListView.builder(
                      itemCount: _results.length,
                      itemBuilder: (_, i) {
                        final s = _results[i];
                        return GlassCard(
                          padding: EdgeInsets.zero,
                          onTap: () => widget.onSelected(s.apiUrl, s.name),
                          child: ListTile(
                            leading: const Icon(Icons.school_outlined),
                            title: Text(s.name),
                            subtitle: s.websiteUrl != null ? Text(Uri.tryParse(s.websiteUrl!)?.host ?? s.websiteUrl!) : null,
                          ),
                        );
                      },
                    ),
        ),
        SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                GlassButton(
                  icon: Icons.school_outlined,
                  label: 'Connect to Himalayan Valley Secondary',
                  onPressed: () => widget.onSelected('http://localhost:8000/api/v1', 'Himalayan Valley Secondary School'),
                ),
                const SizedBox(height: 8),
                GlassButton(icon: Icons.language, label: l.enterWebsiteAddress, onPressed: _enterAddress),
              ],
            ),
          ),
        ),
      ]),
    );
  }
}

/// Owns its controller so it is disposed only after the dialog's closing animation.
class _AddressDialog extends StatefulWidget {
  const _AddressDialog();

  @override
  State<_AddressDialog> createState() => _AddressDialogState();
}

class _AddressDialogState extends State<_AddressDialog> {
  final _controller = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _submit() {
    final api = apiUrlFromAddress(_controller.text);
    if (api == null) {
      setState(() => _error = AppLocalizations.of(context).websiteAddressInvalid);
    } else {
      Navigator.pop(context, api);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(l.websiteAddressTitle),
      content: TextField(
        key: const Key('address-field'),
        controller: _controller,
        autofocus: true,
        keyboardType: TextInputType.url,
        onSubmitted: (_) => _submit(),
        decoration: InputDecoration(hintText: l.websiteAddressHint, errorText: _error),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(l.cancel)),
        FilledButton(onPressed: _submit, child: Text(l.continueLabel)),
      ],
    );
  }
}
