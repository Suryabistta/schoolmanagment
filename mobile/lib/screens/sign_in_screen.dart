import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../main.dart' show LanguageMenuButton;
import '../widgets/common.dart';
import '../widgets/ui.dart';

/// Central sign-in. Parents type their phone and app PIN, staff their email and password;
/// the server works out the school, so nobody has to pick one first.
class SignInScreen extends StatefulWidget {
  const SignInScreen({super.key, this.addAccount = false});

  /// Adds another login (e.g. a teacher's parent account) next to the saved ones.
  final bool addAccount;

  @override
  State<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends State<SignInScreen> {
  final _login = TextEditingController();
  final _secret = TextEditingController();
  bool _obscure = true;
  bool _sending = false;
  String? _error;
  String? _loginError, _secretError;

  /// Parents sign in with a phone number: show the number pad until letters or "@" appear.
  bool get _looksLikePhone => RegExp(r'^[0-9+\- ]*$').hasMatch(_login.text);

  @override
  void initState() {
    super.initState();
    _login.addListener(() {
      final phone = _looksLikePhone;
      if (phone != _wasPhone) setState(() => _wasPhone = phone);
    });
  }

  bool _wasPhone = true;

  /// Staff tapped "ABC" to type an email.
  bool _letters = false;

  bool get _phonePad => _wasPhone && !_letters;

  @override
  void dispose() {
    _login.dispose();
    _secret.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l = AppLocalizations.of(context);
    final login = _login.text.trim();
    final secret = _secret.text;
    setState(() {
      _loginError = login.isEmpty ? l.signInLoginRequired : null;
      _secretError = secret.isEmpty ? l.signInSecretRequired : null;
      _error = null;
    });
    if (_loginError != null || _secretError != null) return;

    setState(() => _sending = true);
    final app = context.read<AppState>();
    final nav = Navigator.of(context);
    try {
      if (widget.addAccount) {
        await app.addAccount(login, secret);
      } else {
        await app.signIn(login, secret);
      }
      // Opened from the public pages: the app root now shows the portal.
      if (nav.canPop()) nav.popUntil((r) => r.isFirst);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(
        () => _error = switch (e.status) {
          422 => l.signInFailed,
          429 =>
            e.retryAfter != null
                ? l.errorRateLimited(e.retryAfter!.inSeconds)
                : l.errorRateLimitedShort,
          _ => errorText(context, e),
        },
      );
    } catch (_) {
      if (mounted) setState(() => _error = l.errorGeneric);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final app = context.watch<AppState>();
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final pushed = Navigator.of(context).canPop();

    return Scaffold(
      appBar: AppBar(
        automaticallyImplyLeading: pushed,
        actions: [
          LanguageMenuButton(app: app),
          const SizedBox(width: 4),
        ],
      ),
      body: SafeArea(
        top: false,
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: AutofillGroup(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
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
                      widget.addAccount ? l.addAccountTitle : l.signInTitle,
                      style: t.headlineMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                        letterSpacing: -0.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      widget.addAccount
                          ? l.addAccountSubtitle
                          : l.signInSubtitle,
                      style: t.bodyLarge?.copyWith(
                        color: scheme.onSurfaceVariant,
                      ),
                    ),
                    const SizedBox(height: 28),
                    if (_error != null)
                      Container(
                        key: const Key('sign-in-error'),
                        margin: const EdgeInsets.only(bottom: 16),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: scheme.error.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              Icons.error_outline,
                              color: scheme.error,
                              size: 20,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                _error!,
                                style: TextStyle(color: scheme.error),
                              ),
                            ),
                          ],
                        ),
                      ),
                    TextField(
                      key: const Key('sign-in-login'),
                      controller: _login,
                      textInputAction: TextInputAction.next,
                      // Phone pad for parents; switches to the email keyboard via the "ABC" key or
                      // once a letter is typed (students' admission no., staff email).
                      keyboardType: _phonePad
                          ? TextInputType.phone
                          : TextInputType.emailAddress,
                      autocorrect: false,
                      autofillHints: const [
                        AutofillHints.telephoneNumber,
                        AutofillHints.email,
                        AutofillHints.username,
                      ],
                      decoration: InputDecoration(
                        labelText: l.signInLoginLabel,
                        hintText: l.signInLoginHint,
                        errorText: _loginError,
                        suffixIcon: TextButton(
                          key: const Key('sign-in-keyboard'),
                          onPressed: () => setState(() => _letters = !_letters),
                          child: Text(_phonePad ? 'ABC' : '123'),
                        ),
                        prefixIcon: const Icon(Icons.person_outline),
                      ),
                    ),
                    const SizedBox(height: 14),
                    TextField(
                      key: const Key('sign-in-secret'),
                      controller: _secret,
                      obscureText: _obscure,
                      keyboardType: _wasPhone && _login.text.isNotEmpty
                          ? TextInputType.number
                          : TextInputType.visiblePassword,
                      textInputAction: TextInputAction.done,
                      autofillHints: const [AutofillHints.password],
                      onSubmitted: (_) => _submit(),
                      decoration: InputDecoration(
                        labelText: l.signInSecretLabel,
                        errorText: _secretError,
                        prefixIcon: const Icon(Icons.lock_outline),
                        suffixIcon: IconButton(
                          tooltip: _obscure ? l.portalShowPin : l.portalHidePin,
                          icon: Icon(
                            _obscure
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                          ),
                          onPressed: () => setState(() => _obscure = !_obscure),
                        ),
                      ),
                    ),
                    const SizedBox(height: 20),
                    AppButton(
                      key: const Key('sign-in-submit'),
                      primary: true,
                      label: l.portalSignIn,
                      loading: _sending,
                      onPressed: _submit,
                    ),
                    const SizedBox(height: 16),
                    Text(
                      l.signInHelp,
                      textAlign: TextAlign.center,
                      style: t.bodySmall,
                    ),
                    if (!pushed) ...[
                      const SizedBox(height: 28),
                      Row(
                        children: [
                          const Expanded(child: Divider()),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            child: Text(l.or, style: t.bodySmall),
                          ),
                          const Expanded(child: Divider()),
                        ],
                      ),
                      const SizedBox(height: 20),
                      AppButton(
                        key: const Key('browse-as-guest'),
                        icon: Icons.public,
                        label: l.browseWithoutSignIn,
                        onPressed: app.browseWithoutSignIn,
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Shown when one sign-in matched accounts at several schools.
class ChooseAccountScreen extends StatelessWidget {
  const ChooseAccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      title: Text(l.chooseSchoolTitle),
      actions: [TextButton(onPressed: app.signOut, child: Text(l.signOut))],
      body: ListView(
        padding: listPadding(context),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 8),
            child: Text(
              l.chooseSchoolSubtitle,
              style: t.bodyMedium?.copyWith(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
              ),
            ),
          ),
          for (final a in app.accounts)
            _AccountTile(account: a, onTap: () => app.useAccount(a)),
        ],
      ),
    );
  }
}

class _AccountTile extends StatelessWidget {
  const _AccountTile({required this.account, required this.onTap});
  final PortalAccount account;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final role = switch (account.role) {
      'teacher' => l.roleTeacher,
      'admin' => l.roleAdmin,
      'student' => l.roleStudent,
      _ => l.roleGuardian,
    };
    return AppCard(
      padding: const EdgeInsets.symmetric(vertical: 4),
      onTap: onTap,
      child: ListTile(
        leading: const IconBadge(Icons.school_outlined),
        title: Text(account.schoolName),
        subtitle: Text('${account.name} · $role'),
        trailing: const Icon(Icons.chevron_right),
      ),
    );
  }
}
