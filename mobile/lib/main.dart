import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app_state.dart';
import 'l10n/app_localizations.dart';
import 'screens/detail_screens.dart';
import 'screens/notifications_screen.dart';
import 'screens/portal/more_screens.dart' show ChatScreen;
import 'screens/portal_screen.dart';
import 'screens/sign_in_screen.dart';
import 'screens/school_picker_screen.dart';
import 'screens/shell_screen.dart';
import 'services/push_service.dart';
import 'services/response_cache.dart';
import 'services/session_store.dart';
import 'services/settings_store.dart';
import 'theme/app_theme.dart';
import 'widgets/app_lock_gate.dart';
import 'widgets/network_gate.dart';
import 'widgets/common.dart';
import 'widgets/ui.dart';

final navigatorKey = GlobalKey<NavigatorState>();
final messengerKey = GlobalKey<ScaffoldMessengerState>();

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await SharedPreferences.getInstance();
  final push = PushService();
  final app = AppState(
    settings: SettingsStore(prefs),
    cache: PrefsResponseCache(prefs),
    push: push,
    sessions: SecureSessionStore(),
  );
  runApp(ChangeNotifierProvider.value(value: app, child: const SchoolApp()));
  await app.bootstrap();
  await push.init(
    onOpen: (data) => _openFromPush(app, data),
    onForeground: (data) {
      final title = data['_title'];
      if (title == null) return;
      final ctx = navigatorKey.currentContext;
      final open = ctx != null ? AppLocalizations.of(ctx).open : 'Open';
      messengerKey.currentState?.showSnackBar(
        SnackBar(
          content: Text(title),
          action:
              (data['slug'] ?? data['url']) != null ||
                  data['type'] == 'announcement' ||
                  data['type'] == 'message'
              ? SnackBarAction(
                  label: open,
                  onPressed: () => _openFromPush(app, data),
                )
              : null,
        ),
      );
    },
  );
  if (push.available) await app.syncPush();
}

String _trim(String s) => s.replaceAll(RegExp(r'/+$'), '');

/// Notification tap: `data.type` + `data.slug` pick the screen (only for the current school).
void _openFromPush(AppState app, Map<String, String> data) {
  final nav = navigatorKey.currentState;
  if (nav == null || app.school == null) return;
  // A link set by the school (form, page, video) opens directly.
  final url = data['url'];
  if (url != null && url.isNotEmpty) {
    openExternal(nav.context, url);
    return;
  }
  // A parent/teacher message: open that conversation (only once signed in).
  if (data['type'] == 'message' && app.signedIn) {
    final id = int.tryParse(data['conversation'] ?? '');
    if (id != null) {
      nav.push(
        MaterialPageRoute(builder: (_) => ChatScreen(conversationId: id)),
      );
    }
    return;
  }
  final slug = data['slug'];
  if (slug == null || slug.isEmpty) {
    // Announcements and absence alerts: show the inbox / the child's attendance via the inbox.
    if (data['type'] == 'announcement') {
      nav.push(MaterialPageRoute(builder: (_) => const NotificationsScreen()));
    }
    return;
  }
  final api = data['api_url'];
  if (api != null && app.apiUrl != null && _trim(api) != _trim(app.apiUrl!)) {
    return;
  }
  final ctx = nav.context;
  switch (data['type']) {
    case 'notice':
      openNotice(ctx, slug);
    case 'news':
      openArticle(ctx, slug);
    case 'event':
      openEvent(ctx, slug);
  }
}

class SchoolApp extends StatelessWidget {
  const SchoolApp({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    return MaterialApp(
      onGenerateTitle: (ctx) =>
          app.school?.name ?? AppLocalizations.of(ctx).appTitle,
      debugShowCheckedModeBanner: false,
      navigatorKey: navigatorKey,
      scaffoldMessengerKey: messengerKey,
      locale: app.locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: AppTheme.build(
        app.school,
        brightness: Brightness.light,
        reduced: app.reduceEffects,
      ),
      darkTheme: AppTheme.build(
        app.school,
        brightness: Brightness.dark,
        reduced: app.reduceEffects,
      ),
      // Reduced effects also when the device asks for less motion.
      builder: (ctx, child) {
        final locked = AppLockGate(
          navigatorKey: navigatorKey,
          child: NetworkGate(child: child!),
        );
        final deviceReduced = MediaQuery.maybeDisableAnimationsOf(ctx) ?? false;
        if (!deviceReduced || app.reduceEffects) return locked;
        return Theme(
          data: AppTheme.build(
            app.school,
            brightness: Theme.of(ctx).brightness,
            reduced: true,
          ),
          child: locked,
        );
      },
      home: _home(app),
    );
  }

  /// Who sees what:
  /// - signed in → their role's portal (public pages one tap away)
  /// - several schools matched → pick one
  /// - browsing as guest → school picker (if needed), then the public school pages
  /// - otherwise → central sign-in (no school needed: the account decides it)
  Widget _home(AppState app) {
    if (!app.ready || (app.school == null && app.loading)) {
      return const AppScaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }
    if (app.choosingAccount) return const ChooseAccountScreen();
    if (app.signedIn) {
      return app.school == null
          ? _schoolError(app)
          : const PortalScreen(isRoot: true);
    }
    if (!app.browseAsGuest) return const SignInScreen();
    if (app.apiUrl == null) {
      return SchoolPickerScreen(
        search: (q) => app.directory.schools(q),
        onSelected: (url, name) => app.selectSchool(url, name: name),
        languageMenu: LanguageMenuButton(app: app),
        onBack: () => app.setBrowseAsGuest(false),
      );
    }
    if (app.school == null) return _schoolError(app);
    return const ShellScreen();
  }

  Widget _schoolError(AppState app) => Builder(
    builder: (context) {
      final l = AppLocalizations.of(context);
      return AppScaffold(
        title: Text(l.appTitle),
        body: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            ErrorView(
              error: app.schoolError ?? 'error',
              onRetry: app.loadSchool,
            ),
            if (app.signedIn)
              TextButton(onPressed: app.signOut, child: Text(l.signOut))
            else if (!app.isWhiteLabel)
              TextButton(
                onPressed: app.switchSchool,
                child: Text(l.chooseDifferentSchool),
              ),
          ],
        ),
      );
    },
  );
}

/// App bar menu to pick the UI language (used before a school is chosen).
class LanguageMenuButton extends StatelessWidget {
  const LanguageMenuButton({super.key, required this.app});
  final AppState app;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return PopupMenuButton<String>(
      key: const Key('language-menu'),
      icon: const Icon(Icons.translate),
      tooltip: l.language,
      onSelected: (v) => app.setLanguage(v == 'system' ? null : v),
      itemBuilder: (_) => [
        PopupMenuItem(value: 'system', child: Text(l.languageSystem)),
        PopupMenuItem(value: 'en', child: Text(l.languageEnglish)),
        PopupMenuItem(value: 'ne', child: Text(l.languageNepali)),
      ],
    );
  }
}
