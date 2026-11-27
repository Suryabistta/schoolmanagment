import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../l10n/app_localizations.dart';
import '../main.dart' show LanguageMenuButton;
import '../theme/app_theme.dart';
import '../widgets/common.dart';
import '../widgets/ui.dart';
import 'school_logo.dart';
import 'school_picker_screen.dart';

/// Central sign-in. Parents type their phone and app PIN, staff their email and password;
/// the server works out the school, so nobody has to pick one first. Students sign in with
/// an admission number, which is only unique within a school: for those the screen asks
/// for the school (a white-label build sends its own school without asking).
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
  final _code = TextEditingController();
  final _loginFocus = FocusNode();
  final _secretFocus = FocusNode();
  final _codeFocus = FocusNode();
  bool _obscure = true;
  bool _sending = false;
  String? _error;
  String? _loginError, _secretError, _schoolError, _codeError;

  /// Staff with two-factor sign-in: the login the server asked a code for (null: no code
  /// asked). Changing the login hides the code field again.
  String? _codeFor;

  /// Typing a recovery code (letters) instead of the 6-digit code.
  bool _codeLetters = false;

  /// The school's page where a staff member on a temporary password sets a new one.
  String? _websiteUrl;

  /// The school picked for an admission number (shared app only).
  DirectorySchool? _school;

  /// Parents sign in with a phone number: the number pad until letters or "@" appear.
  bool get _looksLikePhone => RegExp(r'^[0-9+\- ]*$').hasMatch(_login.text);

  bool _wasPhone = true;
  bool _wasAdmission = false;

  /// Staff tapped "ABC" to type an email.
  bool _letters = false;

  bool get _phonePad => _wasPhone && !_letters;

  @override
  void initState() {
    super.initState();
    _login.addListener(() {
      if (_codeFor != null && _login.text.trim() != _codeFor) {
        setState(() {
          _codeFor = null;
          _codeError = null;
          _code.clear();
        });
      }
      final phone = _looksLikePhone;
      final admission = loginLooksLikeAdmissionNo(_login.text);
      if (phone != _wasPhone || admission != _wasAdmission) {
        setState(() {
          _wasPhone = phone;
          _wasAdmission = admission;
        });
      }
    });
  }

  /// The school picker shows for an admission number (not in white-label builds), and stays
  /// once sign-in asked for a school.
  bool _showSchool(AppState app) =>
      !app.isWhiteLabel &&
      (_wasAdmission ||
          (_schoolError != null && loginNeedsSchool(_login.text)));

  /// Android keyboards (Samsung's among them) keep their old layout when only a focused
  /// field's keyboard type changes. Closing the field and opening it again on the next
  /// frame makes the keyboard start over with the new one.
  void _reopenKeyboard(FocusNode node) {
    node.unfocus();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) node.requestFocus();
    });
  }

  /// "ABC" / "123" on the login field: staff type an email, parents a phone number.
  void _toggleLetters() {
    setState(() => _letters = !_letters);
    _reopenKeyboard(_loginFocus);
  }

  /// "ABC" / "123" on the code field: a recovery code has letters.
  void _toggleCodeLetters() {
    setState(() => _codeLetters = !_codeLetters);
    _reopenKeyboard(_codeFocus);
  }

  Future<void> _pickSchool() async {
    final app = context.read<AppState>();
    final l = AppLocalizations.of(context);
    final picked = await Navigator.of(context).push<DirectorySchool>(
      MaterialPageRoute(
        builder: (route) => SchoolPickerScreen(
          search: (q) => app.directory.schools(q),
          onPicked: (s) => Navigator.pop(route, s),
          onBack: () => Navigator.pop(route),
          title: l.signInSchoolPickerTitle,
          subtitle: l.signInSchoolPickerSubtitle,
        ),
      ),
    );
    if (picked != null && mounted) {
      setState(() {
        _school = picked;
        _schoolError = null;
      });
    }
  }

  @override
  void dispose() {
    _login.dispose();
    _secret.dispose();
    _code.dispose();
    _loginFocus.dispose();
    _secretFocus.dispose();
    _codeFocus.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l = AppLocalizations.of(context);
    final login = _login.text.trim();
    final secret = _secret.text;
    final app = context.read<AppState>();
    final needsSchool = !app.isWhiteLabel && loginNeedsSchool(login);
    final code = _codeFor == null ? null : _code.text.trim();
    setState(() {
      _loginError = login.isEmpty ? l.signInLoginRequired : null;
      _secretError = secret.isEmpty ? l.signInSecretRequired : null;
      _schoolError = needsSchool && _school == null
          ? l.signInSchoolRequired
          : null;
      _codeError = code != null && code.isEmpty ? l.signInCodeRequired : null;
      _error = null;
      _websiteUrl = null;
    });
    if (_loginError != null ||
        _secretError != null ||
        _schoolError != null ||
        _codeError != null) {
      return;
    }

    setState(() => _sending = true);
    final nav = Navigator.of(context);
    try {
      if (widget.addAccount) {
        await app.addAccount(login, secret, school: _school?.code, code: code);
      } else {
        await app.signIn(login, secret, school: _school?.code, code: code);
      }
      // Opened from the public pages: the app root now shows the portal.
      if (nav.canPop()) nav.popUntil((r) => r.isFirst);
    } on ApiException catch (e) {
      if (!mounted) return;
      // 422 on `code`: two-factor sign-in. The first time, ask for the code; after
      // that the code itself was wrong or already used.
      if (e.needsCode) {
        final first = _codeFor == null;
        setState(() {
          _codeFor = login;
          _codeError = first ? null : e.fieldError('code');
        });
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) _codeFocus.requestFocus();
        });
        return;
      }
      // 422 on `school`: missing or unknown school for an admission number.
      final schoolProblem = e.isValidation ? e.fieldError('school') : null;
      setState(() {
        if (schoolProblem != null && !app.isWhiteLabel) {
          _schoolError = schoolProblem;
          return;
        }
        // A temporary password: the server's own words, and the school's sign-in page
        // to set a new one. Wrong details stay one generic message.
        final explained = e.reason == 'password_change_required'
            ? e.fieldError('login')
            : null;
        _websiteUrl = explained == null ? null : e.websiteUrl;
        _error =
            schoolProblem ??
            explained ??
            switch (e.status) {
              422 => l.signInFailed,
              429 =>
                e.retryAfter != null
                    ? l.errorRateLimited(e.retryAfter!.inSeconds)
                    : l.errorRateLimitedShort,
              _ => errorText(context, e),
            };
      });
    } catch (_) {
      if (mounted) setState(() => _error = l.errorGeneric);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  void _showHelp() => showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _SignInHelp(school: context.read<AppState>().school),
  );

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final app = context.watch<AppState>();
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final reduced = AppEffects.reducedOf(context);
    // This screen's own route (not the school picker that may sit on top of it).
    final pushed = ModalRoute.of(context)?.canPop ?? false;
    // A white-label build shows its school; the shared app its own mark until the account
    // decides the school.
    final school = app.isWhiteLabel ? app.school : null;
    final email = _login.text.contains('@');

    final card = Container(
      padding: const EdgeInsets.fromLTRB(20, 24, 20, 12),
      decoration: BoxDecoration(
        color: scheme.surface,
        borderRadius: BorderRadius.circular(24),
        border: dark ? Border.all(color: scheme.outlineVariant) : null,
        boxShadow: dark || reduced
            ? null
            : const [
                BoxShadow(
                  color: Color(0x12000000),
                  blurRadius: 20,
                  offset: Offset(0, 6),
                ),
              ],
      ),
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Semantics(
              header: true,
              child: Text(
                widget.addAccount ? l.addAccountTitle : l.signInTitle,
                style: t.headlineSmall,
              ),
            ),
            if (widget.addAccount) ...[
              const SizedBox(height: 6),
              Text(
                l.addAccountSubtitle,
                style: t.bodyMedium?.copyWith(color: scheme.onSurfaceVariant),
              ),
            ],
            const SizedBox(height: 18),
            if (app.endedSessionSchool != null &&
                !widget.addAccount &&
                _error == null)
              _Notice(
                key: const Key('sign-in-session-ended'),
                icon: Icons.lock_clock_outlined,
                color: scheme.primary,
                text: l.sessionEndedAt(app.endedSessionSchool!),
              ),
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
                    Icon(Icons.error_outline, color: scheme.error, size: 20),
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
            if (_error != null && _websiteUrl != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: AppButton(
                  key: const Key('sign-in-open-website'),
                  icon: Icons.open_in_new,
                  label: l.openSchoolWebsite,
                  onPressed: () => openExternal(context, _websiteUrl),
                ),
              ),
            TextField(
              key: const Key('sign-in-login'),
              controller: _login,
              focusNode: _loginFocus,
              textInputAction: TextInputAction.next,
              // Phone pad for parents; "ABC" (or a letter already typed) gives the
              // email keyboard for staff and admission numbers.
              keyboardType: _phonePad
                  ? TextInputType.phone
                  : TextInputType.emailAddress,
              autocorrect: false,
              enableSuggestions: false,
              autofillHints: const [
                AutofillHints.telephoneNumber,
                AutofillHints.email,
                AutofillHints.username,
              ],
              decoration: InputDecoration(
                labelText: l.signInLoginLabel,
                hintText: l.signInLoginHint,
                errorText: _loginError,
                errorMaxLines: 3,
                prefixIcon: const Icon(Icons.person_outline),
                // A compact key, so the label fits: letters for staff, digits again for parents.
                suffixIcon: IconButton(
                  key: const Key('sign-in-keyboard'),
                  tooltip: _phonePad
                      ? l.signInLettersKeyboard
                      : l.signInNumbersKeyboard,
                  icon: Icon(_phonePad ? Icons.abc : Icons.dialpad),
                  color: scheme.primary,
                  onPressed: _toggleLetters,
                ),
              ),
            ),
            if (_showSchool(app)) ...[
              const SizedBox(height: 14),
              _SchoolField(
                school: _school,
                error: _schoolError,
                onTap: _sending ? null : _pickSchool,
              ),
            ],
            const SizedBox(height: 14),
            TextField(
              key: const Key('sign-in-secret'),
              controller: _secret,
              focusNode: _secretFocus,
              obscureText: _obscure,
              // A PIN after a phone or admission number; a password after an email.
              keyboardType: _wasPhone && _login.text.isNotEmpty
                  ? TextInputType.number
                  : TextInputType.visiblePassword,
              textInputAction: _codeFor == null
                  ? TextInputAction.done
                  : TextInputAction.next,
              autofillHints: const [AutofillHints.password],
              onSubmitted: (_) =>
                  _codeFor == null ? _submit() : _codeFocus.requestFocus(),
              decoration: InputDecoration(
                labelText: l.signInSecretLabel,
                errorText: _secretError,
                errorMaxLines: 3,
                prefixIcon: const Icon(Icons.lock_outline),
                suffixIcon: IconButton(
                  tooltip: switch ((email, _obscure)) {
                    (false, true) => l.portalShowPin,
                    (false, false) => l.portalHidePin,
                    (true, true) => l.signInShowPassword,
                    (true, false) => l.signInHidePassword,
                  },
                  icon: Icon(
                    _obscure
                        ? Icons.visibility_outlined
                        : Icons.visibility_off_outlined,
                  ),
                  onPressed: () => setState(() => _obscure = !_obscure),
                ),
              ),
            ),
            if (_codeFor != null) ...[
              const SizedBox(height: 14),
              TextField(
                key: const Key('sign-in-code'),
                controller: _code,
                focusNode: _codeFocus,
                autocorrect: false,
                // The 6-digit code on the number pad; "ABC" for a recovery code.
                keyboardType: _codeLetters
                    ? TextInputType.visiblePassword
                    : TextInputType.number,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.oneTimeCode],
                maxLength: 32,
                onSubmitted: (_) => _submit(),
                decoration: InputDecoration(
                  labelText: l.signInCodeLabel,
                  helperText: l.signInCodeHint,
                  helperMaxLines: 3,
                  errorText: _codeError,
                  errorMaxLines: 3,
                  counterText: '',
                  prefixIcon: const Icon(Icons.password),
                  suffixIcon: TextButton(
                    key: const Key('sign-in-code-keyboard'),
                    onPressed: _toggleCodeLetters,
                    child: Text(_codeLetters ? '123' : 'ABC'),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 20),
            AppButton(
              key: const Key('sign-in-submit'),
              primary: true,
              label: l.portalSignIn,
              loading: _sending,
              onPressed: _submit,
            ),
            const SizedBox(height: 4),
            Center(
              child: TextButton(
                key: const Key('sign-in-help'),
                onPressed: _showHelp,
                child: Text(l.signInHelpLink, textAlign: TextAlign.center),
              ),
            ),
          ],
        ),
      ),
    );

    return AnnotatedRegion<SystemUiOverlayStyle>(
      // Light status-bar icons over the coloured header.
      value: SystemUiOverlayStyle.light.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: scheme.surfaceContainerLowest,
        body: SingleChildScrollView(
          child: Column(
            children: [
              _SignInHeader(
                school: school,
                brand: AppTheme.deepBrandFor(app.school),
                back: pushed,
                languageMenu: LanguageMenuButton(app: app),
              ),
              // The card rises over the header's lower edge.
              Transform.translate(
                offset: const Offset(0, -_SignInHeader.overlap),
                child: Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 440),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          card,
                          SizedBox(
                            height: MediaQuery.paddingOf(context).bottom,
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The coloured top of the sign-in screen: the school's logo (or initials), name and
/// tagline in a white-label build, the platform's own mark in the shared app.
class _SignInHeader extends StatelessWidget {
  const _SignInHeader({
    required this.school,
    required this.brand,
    required this.back,
    required this.languageMenu,
  });

  /// How far the sign-in card rises over the header.
  static const overlap = 36.0;

  final School? school;
  final Color brand;
  final bool back;
  final Widget languageMenu;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final s = school;
    final accent = AppTheme.accentFor(s);
    final tagline = s?.tagline?.trim() ?? '';
    const onBrand = Colors.white;
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [brand, Color.lerp(brand, Colors.black, 0.3)!],
        ),
      ),
      child: Stack(
        children: [
          // Two faint rings: depth without a picture to load.
          const Positioned(right: -70, top: -50, child: BrandRing(size: 240)),
          const Positioned(left: -60, bottom: -90, child: BrandRing(size: 200)),
          Padding(
            padding: EdgeInsets.fromLTRB(
              4,
              MediaQuery.paddingOf(context).top,
              4,
              overlap + 28,
            ),
            child: Column(
              children: [
                IconButtonTheme(
                  data: IconButtonThemeData(
                    style: IconButton.styleFrom(foregroundColor: onBrand),
                  ),
                  child: IconTheme(
                    data: const IconThemeData(color: onBrand),
                    child: SizedBox(
                      height: 48,
                      child: Row(
                        children: [
                          if (back) const BackButton(color: onBrand),
                          const Spacer(),
                          languageMenu,
                          const SizedBox(width: 4),
                        ],
                      ),
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 24),
                  child: Column(
                    children: [
                      if (s != null)
                        SchoolLogo(school: s, size: 76, onBrand: true)
                      else
                        ExcludeSemantics(
                          child: Container(
                            width: 64,
                            height: 64,
                            decoration: BoxDecoration(
                              color: AppTheme.crimson,
                              borderRadius: BorderRadius.circular(18),
                              border: Border.all(
                                color: Colors.white.withValues(alpha: 0.9),
                                width: 2,
                              ),
                            ),
                            child: const Icon(
                              Icons.school,
                              color: onBrand,
                              size: 34,
                            ),
                          ),
                        ),
                      const SizedBox(height: 16),
                      Text(
                        s?.name ?? l.appTitle,
                        textAlign: TextAlign.center,
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: t.headlineSmall?.copyWith(
                          color: onBrand,
                          height: 1.2,
                        ),
                      ),
                      if (s != null) ...[
                        const SizedBox(height: 10),
                        ExcludeSemantics(
                          child: Container(
                            width: 36,
                            height: 3,
                            decoration: BoxDecoration(
                              color: accent ?? onBrand.withValues(alpha: 0.5),
                              borderRadius: BorderRadius.circular(2),
                            ),
                          ),
                        ),
                      ],
                      if (tagline.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Text(
                          tagline,
                          textAlign: TextAlign.center,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: t.bodyMedium?.copyWith(
                            color: onBrand.withValues(alpha: 0.85),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// "Need help signing in?": what each person signs in with, and who gives the PIN.
class _SignInHelp extends StatelessWidget {
  const _SignInHelp({required this.school});
  final School? school;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final phone = school?.contact.phone?.trim() ?? '';
    final hours = school?.contact.officeHours?.trim() ?? '';
    Widget row(IconData icon, String who, String how) => Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          IconBadge(icon, size: 40),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(who, style: t.titleSmall),
                const SizedBox(height: 2),
                Text(how, style: t.bodyMedium),
              ],
            ),
          ),
        ],
      ),
    );
    return SingleChildScrollView(
      key: const Key('sign-in-help-sheet'),
      padding: EdgeInsets.fromLTRB(
        20,
        0,
        20,
        20 + MediaQuery.paddingOf(context).bottom,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Semantics(
            header: true,
            child: Text(l.signInHelpTitle, style: t.titleLarge),
          ),
          const SizedBox(height: 16),
          row(Icons.phone_iphone_outlined, l.roleGuardian, l.signInHelpParent),
          row(Icons.badge_outlined, l.roleStudent, l.signInHelpStudent),
          row(Icons.alternate_email, l.signInAsStaff, l.signInHelpStaff),
          const Divider(height: 24),
          Text(l.signInHelp, style: t.bodyMedium),
          if (hours.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text('${l.officeHours}: $hours', style: t.bodySmall),
          ],
          if (phone.isNotEmpty) ...[
            const SizedBox(height: 16),
            AppButton(
              key: const Key('sign-in-call-office'),
              icon: Icons.call_outlined,
              label: l.signInCallOffice,
              onPressed: () => openExternal(context, 'tel:$phone'),
            ),
          ],
        ],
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
      'accountant' => l.roleAccountant,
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

/// "School: Everest Academy ▾" — opens the directory search for an admission number.
class _SchoolField extends StatelessWidget {
  const _SchoolField({required this.school, this.error, this.onTap});
  final DirectorySchool? school;
  final String? error;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    return Semantics(
      button: true,
      child: InkWell(
        key: const Key('sign-in-school'),
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: InputDecorator(
          decoration: InputDecoration(
            labelText: l.signInSchoolLabel,
            prefixIcon: const Icon(Icons.school_outlined),
            suffixIcon: const Icon(Icons.arrow_drop_down),
            helperText: school == null && error == null
                ? l.signInSchoolHint
                : null,
            helperMaxLines: 3,
            errorText: error,
            errorMaxLines: 3,
          ),
          child: Text(
            school?.name ?? l.signInSchoolChoose,
            style: school == null
                ? TextStyle(color: scheme.onSurfaceVariant)
                : null,
          ),
        ),
      ),
    );
  }
}

/// A calm (not red) message box above the form.
class _Notice extends StatelessWidget {
  const _Notice({
    super.key,
    required this.icon,
    required this.color,
    required this.text,
  });
  final IconData icon;
  final Color color;
  final String text;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 16),
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(
      color: color.withValues(alpha: 0.08),
      borderRadius: BorderRadius.circular(12),
    ),
    child: Row(
      children: [
        Icon(icon, color: color, size: 20),
        const SizedBox(width: 10),
        Expanded(child: Text(text)),
      ],
    ),
  );
}
