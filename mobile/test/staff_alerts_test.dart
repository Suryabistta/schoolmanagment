import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/main.dart';
import 'package:school_app/screens/portal/accounts_screens.dart';
import 'package:school_app/screens/portal/admin_screens.dart';
import 'package:school_app/screens/portal/leave_screen.dart';
import 'package:school_app/services/deep_links.dart';

import 'support/harness.dart';

PortalAccount acct(String role, String api, {String school = 'Everest'}) =>
    PortalAccount(
      token: 't-$role-$api',
      role: role,
      name: 'Gita Karki',
      subtitle: '',
      schoolCode: school,
      schoolName: school,
      apiUrl: api,
    );

void main() {
  group('planning a staff alert', () {
    const everest = 'https://everest.test/api/v1';
    const himalaya = 'https://himalaya.test/api/v1';
    final admin = acct('admin', everest);
    final parent = acct('guardian', everest);
    final otherSchoolTeacher = acct('teacher', himalaya, school: 'Himalaya');
    final topics = {
      admin: ['school-1-user-7-aaa'],
      parent: ['school-1-guardian-3-bbb', 'school-1-student-41-ccc'],
      otherSchoolTeacher: ['school-2-user-9-ddd'],
    };
    DeepLinkPlan plan(Map<String, String> data, {PortalAccount? current}) =>
        planDeepLink(
          data,
          accounts: [admin, parent, otherSchoolTeacher],
          current: current,
          currentApiUrl: current?.apiUrl,
          topicsOf: (a) => topics[a] ?? const [],
        );

    test(
      'a new admission inquiry in the parent view switches to the admin and opens the inquiries',
      () {
        final p = plan({
          'type': 'inquiry',
          'inquiry_type': 'admission',
          'id': '12',
          'school': '1',
        }, current: parent);
        expect(p.target, DeepTarget.inquiries);
        expect(p.inquiryType, 'admission');
        expect(p.switchTo, same(admin));
        expect(p.id, 12);
      },
    );

    test('the school in the alert picks the staff account of that school', () {
      final p = plan({
        'type': 'leave',
        'id': '5',
        'school': '2',
      }, current: admin);
      expect(p.target, DeepTarget.leaveReview);
      expect(p.switchTo, same(otherSchoolTeacher));
    });

    test('a receipt to approve stays in the admin view already open', () {
      final p = plan({
        'type': 'deposit',
        'id': '9',
        'school': '1',
      }, current: admin);
      expect(p.target, DeepTarget.deposits);
      expect(p.switchTo, isNull);
    });

    test(
      'a family\'s leave decision, an unknown inquiry kind or no staff account opens nothing',
      () {
        expect(
          plan({
            'type': 'leave',
            'student': '41',
            'status': 'approved',
          }, current: parent).target,
          DeepTarget.none,
        );
        expect(
          plan({
            'type': 'inquiry',
            'inquiry_type': 'complaint',
            'school': '1',
          }, current: admin).target,
          DeepTarget.none,
        );
        expect(
          planDeepLink(
            {'type': 'deposit', 'id': '9', 'school': '1'},
            accounts: [parent],
            current: parent,
            currentApiUrl: everest,
            topicsOf: (a) => topics[a] ?? const [],
          ).target,
          DeepTarget.none,
        );
      },
    );

    test('the in-app banner offers to open staff alerts only', () {
      expect(isStaffAlert({'type': 'inquiry'}), isTrue);
      expect(isStaffAlert({'type': 'deposit'}), isTrue);
      expect(isStaffAlert({'type': 'leave', 'id': '3'}), isTrue);
      expect(isStaffAlert({'type': 'leave', 'student': '41'}), isFalse);
      expect(isStaffAlert({'type': 'attendance'}), isFalse);
    });
  });

  group('tapping a staff alert', () {
    Future<void> signIn(WidgetTester tester, String login) async {
      await tester.enterText(find.byKey(const Key('sign-in-login')), login);
      await tester.enterText(find.byKey(const Key('sign-in-secret')), 'secret');
      await tester.ensureVisible(find.byKey(const Key('sign-in-submit')));
      await tester.tap(find.byKey(const Key('sign-in-submit')));
      await tester.pumpAndSettle();
    }

    Future<void> openAs(
      WidgetTester tester,
      String login,
      Map<String, String> data,
    ) async {
      tester.view.physicalSize = const Size(1170, 2532);
      tester.view.devicePixelRatio = 3.0;
      addTearDown(tester.view.reset);
      final app = await schoolState(FakeApi());
      await tester.pumpWidget(
        ChangeNotifierProvider.value(value: app, child: const SchoolApp()),
      );
      await tester.pumpAndSettle();
      await signIn(tester, login);
      await openFromPush(app, data);
      await tester.pumpAndSettle();
    }

    testWidgets('a contact message opens the contact messages', (tester) async {
      await openAs(tester, 'editor@everest.np', {
        'type': 'inquiry',
        'inquiry_type': 'contact',
        'id': '7',
        'school': '1',
      });
      expect(find.byType(InquiriesScreen), findsOneWidget);
      expect(
        tester.widget<InquiriesScreen>(find.byType(InquiriesScreen)).type,
        'contact',
      );
    });

    testWidgets('a bank deposit opens the day\'s collection to approve it', (
      tester,
    ) async {
      await openAs(tester, 'admin@everest.np', {
        'type': 'deposit',
        'id': '9',
        'school': '1',
      });
      expect(find.byType(CollectionScreen), findsOneWidget);
    });

    testWidgets('a leave request opens the leave requests to decide', (
      tester,
    ) async {
      await openAs(tester, 'teacher@everest.np', {
        'type': 'leave',
        'id': '3',
        'school': '1',
      });
      expect(find.byType(LeaveScreen), findsOneWidget);
      expect(
        tester.widget<LeaveScreen>(find.byType(LeaveScreen)).isStaff,
        true,
      );
    });
  });
}
