import 'dart:async';

import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../widgets/common.dart';

typedef DirectorySearch =
    Future<Loaded<List<DirectorySchool>>> Function(String query);
typedef SchoolSelected = void Function(String apiUrl, String? name);

/// First launch: find your school in the platform directory, or type its website address.
/// Also used at sign-in to pick the school of an admission number ([onPicked]).
class SchoolPickerScreen extends StatefulWidget {
  const SchoolPickerScreen({
    super.key,
    required this.search,
    this.onSelected,
    this.onPicked,
    this.title,
    this.subtitle,
    this.languageMenu,
    this.onBack,
  }) : assert(onSelected != null || onPicked != null);

  /// Shown as a back arrow (e.g. back to sign-in).
  final VoidCallback? onBack;

  final DirectorySearch search;

  /// Optional app bar action for switching the UI language before a school is chosen.
  final Widget? languageMenu;

  /// Browsing: the chosen school's API address (from the list or typed in).
  final SchoolSelected? onSelected;

  /// Sign-in: the directory entry itself (its `code` goes with the sign-in). Only listed
  /// schools can be picked, since a typed address has no code.
  final ValueChanged<DirectorySchool>? onPicked;

  /// Header text instead of the "Find a school" defaults.
  final String? title, subtitle;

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
    final url = await showDialog<String>(
      context: context,
      builder: (_) => const _AddressDialog(),
    );
    if (url != null) widget.onSelected?.call(url, null);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            // Welcome header
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 8, 8, 0),
              child: Row(
                children: [
                  if (widget.onBack != null)
                    IconButton(
                      tooltip: MaterialLocalizations.of(
                        context,
                      ).backButtonTooltip,
                      icon: const Icon(Icons.arrow_back),
                      onPressed: widget.onBack,
                    ),
                  const Spacer(),
                  if (widget.languageMenu != null) widget.languageMenu!,
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 8, 24, 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 56,
                    height: 56,
                    decoration: BoxDecoration(
                      color: scheme.primary,
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Icon(
                      Icons.school,
                      color: scheme.onPrimary,
                      size: 30,
                    ),
                  ),
                  const SizedBox(height: 20),
                  Text(
                    widget.title ?? l.browseSchoolTitle,
                    style: t.headlineMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    widget.subtitle ?? l.browseSchoolSubtitle,
                    style: t.bodyLarge?.copyWith(
                      color: scheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: TextField(
                key: const Key('school-search'),
                textInputAction: TextInputAction.search,
                decoration: InputDecoration(
                  hintText: l.searchSchoolName,
                  prefixIcon: const Icon(Icons.search),
                ),
                onChanged: (v) {
                  _debounce?.cancel();
                  _debounce = Timer(
                    const Duration(milliseconds: 400),
                    () => _search(v.trim()),
                  );
                },
                onSubmitted: (v) => _search(v.trim()),
              ),
            ),
            SizedBox(
              height: 3,
              child: _loading ? const LinearProgressIndicator() : null,
            ),
            Expanded(
              child: _error != null
                  ? ListView(
                      children: [
                        ErrorView(error: _error!, onRetry: () => _search('')),
                      ],
                    )
                  : _results.isEmpty && !_loading
                  ? ListView(
                      children: [
                        EmptyState(
                          icon: Icons.search_off,
                          title: l.noSchoolsFound,
                          compact: true,
                        ),
                      ],
                    )
                  : ListView.builder(
                      padding: const EdgeInsets.only(top: 4),
                      itemCount: _results.length,
                      itemBuilder: (_, i) {
                        final s = _results[i];
                        return AppCard(
                          key: Key('school-${s.code}'),
                          padding: const EdgeInsets.symmetric(vertical: 4),
                          onTap: () => widget.onPicked != null
                              ? widget.onPicked!(s)
                              : widget.onSelected!(s.apiUrl, s.name),
                          child: ListTile(
                            leading: const IconBadge(Icons.school_outlined),
                            trailing: const Icon(Icons.chevron_right),
                            title: Text(s.name),
                            subtitle: s.websiteUrl != null
                                ? Text(
                                    Uri.tryParse(s.websiteUrl!)?.host ??
                                        s.websiteUrl!,
                                  )
                                : null,
                          ),
                        );
                      },
                    ),
            ),
            if (widget.onSelected != null)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(l.schoolNotListed, style: t.bodySmall),
                    const SizedBox(height: 8),
                    AppButton(
                      icon: Icons.language,
                      label: l.enterWebsiteAddress,
                      onPressed: _enterAddress,
                    ),
                    // Local development shortcut; never shown in release builds.
                    if (kDebugMode)
                      TextButton.icon(
                        icon: const Icon(Icons.developer_mode, size: 18),
                        label: const Text('Dev: connect to localhost'),
                        onPressed: () => widget.onSelected!(
                          'http://localhost:8000/api/v1',
                          'Local dev school',
                        ),
                      ),
                  ],
                ),
              ),
          ],
        ),
      ),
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
    final l = AppLocalizations.of(context);
    final api = apiUrlFromAddress(_controller.text);
    if (api == null) {
      // Release builds refuse plain http:// (tokens and children's records travel here).
      setState(
        () => _error = isInsecureAddress(_controller.text)
            ? l.websiteAddressInsecure
            : l.websiteAddressInvalid,
      );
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
        decoration: InputDecoration(
          hintText: l.websiteAddressHint,
          errorText: _error,
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.cancel),
        ),
        FilledButton(onPressed: _submit, child: Text(l.continueLabel)),
      ],
    );
  }
}
