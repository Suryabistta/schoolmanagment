import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../app_state.dart';
import 'portal/accountant_portal.dart';
import 'portal/admin_portal.dart';
import 'portal/editor_portal.dart';
import 'portal/student_portal.dart';
import 'portal/teacher_portal.dart';
import 'sign_in_screen.dart';

/// The signed-in portal for the account's role, or sign-in when signed out.
/// The role comes from the server with the token; nothing on the phone can change it.
class PortalScreen extends StatelessWidget {
  const PortalScreen({super.key, this.isRoot = false});

  /// True when this is the app's landing page (not opened from the public pages).
  final bool isRoot;

  @override
  Widget build(BuildContext context) {
    final account = context.watch<AppState>().account;
    if (account == null) return const SignInScreen();
    return switch (account.role) {
      'teacher' => TeacherPortal(account: account),
      'admin' => AdminPortal(account: account),
      'accountant' => AccountantPortal(account: account),
      'editor' => EditorPortal(account: account),
      'student' => GuardianPortal(account: account, isStudent: true),
      _ => GuardianPortal(account: account),
    };
  }
}
