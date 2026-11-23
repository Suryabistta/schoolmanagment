import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../app_state.dart';
import '../services/validators.dart';
import '../widgets/common.dart';

/// Shared bits: per-field server (422) errors and submit handling.
mixin _ServerForm<T extends StatefulWidget> on State<T> {
  final formKey = GlobalKey<FormState>();
  final fields = <String, TextEditingController>{};
  Map<String, String> serverErrors = {};
  bool sending = false;

  TextEditingController ctl(String name) =>
      fields.putIfAbsent(name, TextEditingController.new);

  @override
  void dispose() {
    for (final c in fields.values) {
      c.dispose();
    }
    super.dispose();
  }

  Widget field(
    String name,
    String label, {
    String? Function(String?)? validator,
    TextInputType? keyboard,
    int maxLines = 1,
    int? maxLength,
    String? hint,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      controller: ctl(name),
      decoration: InputDecoration(labelText: label, hintText: hint),
      keyboardType: keyboard,
      maxLines: maxLines,
      maxLength: maxLength,
      validator: validator,
      forceErrorText: serverErrors[name],
      onChanged: (_) {
        if (serverErrors.containsKey(name)) {
          setState(() => serverErrors = {...serverErrors}..remove(name));
        }
      },
    ),
  );

  String? text(String name) {
    final v = fields[name]?.text.trim();
    return (v == null || v.isEmpty) ? null : v;
  }

  Future<void> submit(
    Future<InquiryResult> Function(ApiClient client) send,
  ) async {
    setState(() => serverErrors = {});
    if (!formKey.currentState!.validate()) return;
    final client = context.read<AppState>().client!;
    setState(() => sending = true);
    try {
      final r = await send(client);
      if (!mounted) return;
      setState(() => sending = false);
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(AppLocalizations.of(ctx).sent),
          content: Text(
            AppLocalizations.of(ctx).sentReference(r.message, r.reference),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: Text(AppLocalizations.of(ctx).ok),
            ),
          ],
        ),
      );
      formKey.currentState?.reset();
      for (final c in fields.values) {
        c.clear();
      }
      onSent();
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.isValidation && e.errors.isNotEmpty) {
        setState(
          () => serverErrors = {
            for (final k in e.errors.keys) k: e.fieldError(k)!,
          },
        );
        final unknown = e.errors.keys.where(
          (k) => !fields.containsKey(k) && k != 'consent',
        );
        if (unknown.isNotEmpty) _snack(e.fieldError(unknown.first)!);
      } else {
        _snack(errorText(context, e));
      }
    } finally {
      if (mounted) setState(() => sending = false);
    }
  }

  void onSent() {}

  void _snack(String m) =>
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(m)));

  Widget submitButton(String label) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 8),
    child: AppButton(
      primary: true,
      label: label,
      loading: sending,
      onPressed: onSubmit,
    ),
  );

  void onSubmit();
}

class AdmissionScreen extends StatefulWidget {
  const AdmissionScreen({super.key});

  @override
  State<AdmissionScreen> createState() => _AdmissionScreenState();
}

class _AdmissionScreenState extends State<AdmissionScreen> with _ServerForm {
  bool _consent = false;

  @override
  void onSent() => setState(() => _consent = false);

  @override
  void onSubmit() {
    // Show field errors and the consent error together.
    formKey.currentState!.validate();
    if (!_consent) {
      setState(
        () => serverErrors = {
          ...serverErrors,
          'consent': AppLocalizations.of(context).consentRequired,
        },
      );
      return;
    }
    submit(
      (c) => c.submitAdmission({
        'guardian_name': text('guardian_name'),
        'student_name': text('student_name'),
        'phone': text('phone'),
        'applying_grade': text('applying_grade'),
        'email': text('email'),
        'previous_school': text('previous_school'),
        'message': text('message'),
        'consent': true,
      }),
    );
  }

  @override
  Widget build(BuildContext context) {
    final school = context.watch<AppState>().school;
    final l = AppLocalizations.of(context);
    final v = Validators(l);
    return AppScaffold(
      title: Text(l.admissionInquiry),
      body: Form(
        key: formKey,
        child: AppPage(
          children: [
            Text(l.admissionIntro(school?.name ?? l.theSchool)),
            const SizedBox(height: 16),
            field(
              'guardian_name',
              l.guardianName,
              maxLength: 100,
              validator: (s) => v.required(s, l.nameRequired),
            ),
            field(
              'student_name',
              l.studentName,
              maxLength: 100,
              validator: (s) => v.required(s, l.studentNameRequired),
            ),
            field(
              'phone',
              l.phoneRequiredLabel,
              hint: l.phoneHint,
              keyboard: TextInputType.phone,
              validator: v.phone,
            ),
            field(
              'email',
              l.email,
              keyboard: TextInputType.emailAddress,
              validator: v.email,
            ),
            field(
              'applying_grade',
              l.applyingGrade,
              hint: l.applyingGradeHint,
              maxLength: 50,
              validator: (s) => v.required(s, l.gradeRequired),
            ),
            field('previous_school', l.previousSchool, maxLength: 150),
            field('message', l.message, maxLines: 4, maxLength: 2000),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              controlAffinity: ListTileControlAffinity.leading,
              value: _consent,
              onChanged: (v) => setState(() {
                _consent = v ?? false;
                serverErrors = {...serverErrors}..remove('consent');
              }),
              title: Text(l.consentLabel),
              subtitle: serverErrors['consent'] != null
                  ? Text(
                      serverErrors['consent']!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    )
                  : null,
            ),
            submitButton(l.sendInquiry),
          ],
        ),
      ),
    );
  }
}

class ContactScreen extends StatefulWidget {
  const ContactScreen({super.key});

  @override
  State<ContactScreen> createState() => _ContactScreenState();
}

class _ContactScreenState extends State<ContactScreen> with _ServerForm {
  @override
  void onSubmit() => submit(
    (c) => c.submitContact({
      'name': text('name'),
      'phone': text('phone'),
      'email': text('email'),
      'subject': text('subject'),
      'message': text('message'),
    }),
  );

  String? _phoneOrEmail(AppLocalizations l) =>
      (text('phone') == null && text('email') == null)
      ? l.phoneOrEmailRequired
      : null;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final v = Validators(l);
    return AppScaffold(
      title: Text(l.contactSchool),
      body: Form(
        key: formKey,
        child: AppPage(
          children: [
            field(
              'name',
              l.yourName,
              maxLength: 100,
              validator: (s) => v.required(s, l.nameRequired),
            ),
            field(
              'phone',
              l.phone,
              hint: l.phoneHint,
              keyboard: TextInputType.phone,
              validator: (s) => _phoneOrEmail(l) ?? v.phone(s, required: false),
            ),
            field(
              'email',
              l.email,
              keyboard: TextInputType.emailAddress,
              validator: (s) => v.email(s),
            ),
            field(
              'subject',
              l.subject,
              maxLength: 150,
              validator: (s) => v.required(s, l.subjectRequired),
            ),
            field(
              'message',
              l.messageRequiredLabel,
              maxLines: 5,
              maxLength: 3000,
              validator: (s) =>
                  v.required(s, l.messageRequired) ??
                  ((s!.trim().length < 10) ? l.messageTooShort : null),
            ),
            submitButton(l.sendMessage),
          ],
        ),
      ),
    );
  }
}
