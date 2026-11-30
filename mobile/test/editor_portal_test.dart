import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/admin_screens.dart';
import 'package:school_app/screens/portal/editor_portal.dart';
import 'package:school_app/screens/portal/portal_widgets.dart';
import 'package:school_app/widgets/ui.dart';

import 'support/harness.dart';

/// Signs the content editor in (editor@everest.np) on a phone-sized screen.
Future<(AppState, FakeApi)> _editor(
  WidgetTester tester, {
  String lang = 'en',
}) async {
  tester.view.physicalSize = const Size(1170, 2532);
  tester.view.devicePixelRatio = 3.0;
  addTearDown(tester.view.reset);
  final api = FakeApi();
  final app = await schoolState(api, prefs: {'language': lang});
  await tester.pumpWidget(
    ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
  );
  await tester.pumpAndSettle();
  await tester.enterText(
    find.byKey(const Key('sign-in-login')),
    'editor@everest.np',
  );
  await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
  await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
  await tester.tap(find.byKey(const Key('sign-in-submit')));
  await tester.pumpAndSettle();
  return (app, api);
}

void main() {
  testWidgets(
    'a content editor gets Home and Profile with the website shortcuts',
    (tester) async {
      final (app, _) = await _editor(tester);
      expect(app.account?.role, 'editor');
      expect(find.byType(EditorPortal), findsOneWidget);
      expect(find.byType(AppTabButton), findsNWidgets(2));

      await scrollToShortcuts(tester);
      final labels = tester
          .widget<QuickActions>(find.byType(QuickActions))
          .actions
          .map((a) => a.label);
      expect(labels, [
        'Post a notice',
        'Notices',
        'Admission inquiries',
        'Contact messages',
        'Calendar',
        'School news & notices',
      ]);
      // The editor's phone follows their own alerts (new inquiries).
      expect(app.childTopics, contains('school-1-user-5-abc'));

      await tester.tap(find.widgetWithText(AppTabButton, 'Profile'));
      await tester.pumpAndSettle();
      expect(find.text('Content editor'), findsOneWidget);
      await tester.tap(find.byKey(const Key('open-accounts')));
      await tester.pumpAndSettle();
      expect(find.text('Head Teacher · Content editor'), findsOneWidget);
    },
  );

  testWidgets('a content editor posts a notice and follows up an inquiry', (
    tester,
  ) async {
    final (_, api) = await _editor(tester);
    await scrollToShortcuts(tester);
    await tester.tap(find.text('Post a notice'));
    await tester.pumpAndSettle();
    expect(find.byType(PostNoticeScreen), findsOneWidget);
    await tester.enterText(
      find.byKey(const Key('notice-title')),
      'Sports week',
    );
    await tester.ensureVisible(find.byKey(const Key('notice-publish')));
    await tester.tap(find.byKey(const Key('notice-publish')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Publish notice').last);
    await tester.pumpAndSettle();
    expect(api.postedNotices.single['title'], 'Sports week');

    await tester.tap(find.text('Admission inquiries'));
    await tester.pumpAndSettle();
    expect(find.byType(InquiriesScreen), findsOneWidget);
    expect(api.requests.last.url.path, endsWith('/portal/admin/inquiries'));
  });

  testWidgets('the editor portal speaks Nepali', (tester) async {
    await _editor(tester, lang: 'ne');
    await tester.tap(find.widgetWithText(AppTabButton, 'प्रोफाइल'));
    await tester.pumpAndSettle();
    expect(find.text('सामग्री सम्पादक'), findsOneWidget);
  });
}
