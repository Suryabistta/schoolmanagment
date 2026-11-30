import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app_state.dart';
import 'l10n/app_localizations.dart';
import 'screens/detail_screens.dart';
import 'screens/notifications_screen.dart';
import 'screens/portal/accounts_screens.dart' show CollectionScreen;
import 'screens/portal/admin_screens.dart' show InquiriesScreen;
import 'screens/portal/feature_screens.dart' show AttendanceScreen, FeesScreen;
import 'screens/portal/leave_screen.dart' show LeaveScreen;
import 'screens/portal/more_screens.dart' show ChatScreen;
import 'screens/portal/widget_feed.dart' show widgetTargetScreen;
import 'screens/portal_screen.dart';
import 'screens/sign_in_screen.dart';
import 'services/deep_links.dart';
import 'services/error_reporting.dart';
import 'services/home_screen_widget.dart' show widgetLinkKind;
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
  installErrorHandlers();
  final prefs = await SharedPreferences.getInstance();
  final push = PushService();
  final app = AppState(
    settings: SettingsStore(prefs),
    // Drops pages saved by older versions (keyed by URL only, shared between accounts).
    cache: await PrefsResponseCache.open(prefs),
    push: push,
    sessions: SecureSessionStore(),
  );
  runApp(ChangeNotifierProvider.value(value: app, child: const SchoolApp()));
  await app.bootstrap();
  // Home-screen widget rows: the tap that started the app, then any while it runs.
  app.homeWidget.taps.listen((link) => openFromWidget(app, link));
  final widgetTap = await app.homeWidget.launchedFrom();
  if (widgetTap != null) unawaited(openFromWidget(app, widgetTap));
  await push.init(
    onOpen: (data) => openFromPush(app, data),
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
                  data['type'] == 'message' ||
                  isStaffAlert(data)
              ? SnackBarAction(
                  label: open,
                  onPressed: () => openFromPush(app, data),
                )
              : null,
        ),
      );
    },
  );
  if (push.available) await app.syncPush();
}

/// Notification tap: picks the screen (and the saved account it belongs to) and opens it.
/// Waits for the app to finish starting when the tap launched it.
Future<void> openFromPush(AppState app, Map<String, String> data) async {
  await _started(app);
  await openPlan(
    app,
    planDeepLink(
      data,
      accounts: app.accounts,
      current: app.account,
      currentApiUrl: app.apiUrl,
      topicsOf: app.topicsOf,
    ),
  );
}

/// Home-screen widget row tap: opens that screen as the account the widget shows.
Future<void> openFromWidget(AppState app, Uri link) async {
  final kind = widgetLinkKind(link);
  if (kind == null) return;
  await _started(app);
  await openPlan(
    app,
    planWidgetLink(
      link,
      accounts: app.accounts,
      current: app.account,
      owner: await app.widgetOwner(kind),
      keyOf: AppState.accountKey,
    ),
  );
}

/// When a tap launched the app, waits (up to 5 s) for it to finish starting.
Future<void> _started(AppState app) async {
  for (
    var i = 0;
    i < 50 && (!app.ready || navigatorKey.currentState == null);
    i++
  ) {
    await Future<void>.delayed(const Duration(milliseconds: 100));
  }
}

/// Switches to the plan's account when needed and opens its screen.
Future<void> openPlan(AppState app, DeepLinkPlan plan) async {
  if (plan.target == DeepTarget.none) return;
  if (plan.switchTo != null) {
    await app.useAccount(plan.switchTo!);
    navigatorKey.currentState?.popUntil((r) => r.isFirst);
  }
  final nav = navigatorKey.currentState;
  if (nav == null) return;
  final ctx = nav.context;
  if (!ctx.mounted) return;
  void push(Widget w) => nav.push(MaterialPageRoute<void>(builder: (_) => w));
  switch (plan.target) {
    // Only a safe link (a saved school's https site, tel:, mailto:) opens, after naming
    // where it goes; anything else shows the inbox, where the message can be read.
    case DeepTarget.url:
      if (!await openNotificationLink(ctx, plan.url) && ctx.mounted) {
        push(const NotificationsScreen());
      }
    case DeepTarget.notice:
      openNotice(ctx, plan.slug!);
    case DeepTarget.news:
      openArticle(ctx, plan.slug!);
    case DeepTarget.event:
      openEvent(ctx, plan.slug!);
    case DeepTarget.inbox:
      push(const NotificationsScreen());
    case DeepTarget.conversation:
      if (app.signedIn) push(ChatScreen(conversationId: plan.id!));
    case DeepTarget.attendance:
      if (app.signedIn) push(AttendanceScreen(studentId: plan.id));
    case DeepTarget.fees:
      if (app.signedIn) push(FeesScreen(studentId: plan.id));
    case DeepTarget.inquiries:
      if (app.signedIn) {
        push(InquiriesScreen(type: plan.inquiryType ?? 'admission'));
      }
    case DeepTarget.deposits:
      if (app.signedIn) push(const CollectionScreen());
    case DeepTarget.leaveReview:
      if (app.signedIn) push(const LeaveScreen(isStaff: true));
    case DeepTarget.exams:
    case DeepTarget.timetable:
    case DeepTarget.registers:
    case DeepTarget.messages:
    case DeepTarget.schoolAttendance:
    case DeepTarget.adminInbox:
    case DeepTarget.collection:
      final screen = widgetTargetScreen(ctx, plan, app.account);
      if (app.signedIn && screen != null) push(screen);
    case DeepTarget.none:
      break;
  }
}

class SchoolApp extends StatefulWidget {
  const SchoolApp({super.key});

  @override
  State<SchoolApp> createState() => _SchoolAppState();
}

class _SchoolAppState extends State<SchoolApp> {
  StreamSubscription<SessionEnded>? _ended;

  @override
  void initState() {
    super.initState();
    _ended = context.read<AppState>().sessionEnded.listen(_sessionEnded);
  }

  @override
  void dispose() {
    _ended?.cancel();
    super.dispose();
  }

  /// One account's token was refused: close its screens and say which school it was.
  /// With no account left the sign-in screen says it instead.
  void _sessionEnded(SessionEnded e) {
    if (e.wasActive) navigatorKey.currentState?.popUntil((r) => r.isFirst);
    final ctx = navigatorKey.currentContext;
    if (ctx == null || context.read<AppState>().accounts.isEmpty) return;
    messengerKey.currentState?.showSnackBar(
      SnackBar(
        key: const Key('session-ended'),
        duration: const Duration(seconds: 8),
        content: Text(AppLocalizations.of(ctx).sessionEndedAt(e.schoolName)),
      ),
    );
  }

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
      themeMode: app.themeMode,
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
  /// - signed in → their role's portal (the school's public pages from Profile)
  /// - several schools matched → pick one
  /// - otherwise → central sign-in (no school needed: the account decides it)
  Widget _home(AppState app) {
    // Release build with an http:// server address: say so instead of talking plain http.
    final insecure = app.insecureConfig;
    if (insecure != null) return ConfigErrorScreen(define: insecure);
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
    return const SignInScreen();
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
              TextButton(onPressed: app.signOut, child: Text(l.signOut)),
          ],
        ),
      );
    },
  );
}

/// Shown instead of the app when this build was made with a plain http:// server address
/// for a release (see `AppConfig.insecureDefine`): nothing is sent over http.
class ConfigErrorScreen extends StatelessWidget {
  const ConfigErrorScreen({super.key, required this.define});

  /// The `--dart-define` that needs an https:// address.
  final String define;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    return AppScaffold(
      key: const Key('config-error'),
      title: Text(l.appTitle),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.gpp_bad_outlined,
                size: 56,
                color: Theme.of(context).colorScheme.error,
              ),
              const SizedBox(height: 16),
              Text(
                l.configInsecureTitle,
                style: t.titleLarge,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 8),
              Text(l.configInsecureBody, textAlign: TextAlign.center),
              const SizedBox(height: 16),
              Text(
                l.configInsecureDetail(define),
                style: t.bodySmall,
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    );
  }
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
