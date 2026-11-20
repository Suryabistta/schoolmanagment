import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:school_app/screens/portal_screen.dart';

import 'support/harness.dart';

void main() {
  testWidgets('PortalScreen presents dedicated login and role-specific bottom nav shell', (tester) async {
    final app = await schoolState(FakeApi());

    await tester.pumpWidget(
      ChangeNotifierProvider.value(
        value: app,
        child: const MaterialApp(
          home: PortalScreen(),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // Verify Dedicated Login Screen
    expect(find.text('School Portal'), findsOneWidget);
    expect(find.text('Parent & Student Portal Sign In'), findsOneWidget);
    expect(find.text('Phone or Student ID'), findsOneWidget);
    expect(find.text('4-Digit PIN'), findsOneWidget);
    expect(find.text('Remember me on this phone'), findsOneWidget);
    expect(find.text('Sign In to Portal'), findsOneWidget);

    // 1. Log in as Student / Parent
    await tester.enterText(find.byType(TextField).at(0), '9801234567');
    await tester.enterText(find.byType(TextField).at(1), '1234');
    await tester.tap(find.text('Sign In to Portal'));
    await tester.pumpAndSettle();

    // Verify Student Bottom Nav Destinations
    expect(find.text('Home'), findsWidgets);
    expect(find.text('Routine'), findsWidgets);
    expect(find.text('Homework'), findsWidgets);
    expect(find.text('Services'), findsWidgets);
    expect(find.text('Profile'), findsWidgets);

    // Verify Home Tab Content
    expect(find.text('Namaste, Aarav Sharma'), findsOneWidget);
    expect(find.text('Present Today'), findsOneWidget);
    expect(find.text('Mathematics'), findsOneWidget);
    expect(find.text('Optics numericals'), findsOneWidget);

    // Switch to Routine Tab
    await tester.tap(find.text('Routine').last);
    await tester.pumpAndSettle();
    expect(find.text('Sunday'), findsOneWidget);
    expect(find.text('Monday'), findsOneWidget);

    // Switch to Homework Tab
    await tester.tap(find.text('Homework').last);
    await tester.pumpAndSettle();
    expect(find.text('Daily Homework Diary'), findsOneWidget);

    // Switch to Services Tab
    await tester.tap(find.text('Services').last);
    await tester.pumpAndSettle();
    expect(find.text('Campus Services & Boarding'), findsOneWidget);
    expect(find.text('School Bus Transport'), findsOneWidget);
    expect(find.text('Library Circulation'), findsOneWidget);

    // Switch to Profile Tab
    await tester.tap(find.text('Profile').last);
    await tester.pumpAndSettle();
    expect(find.text('STUDENT IDENTITY CARD'), findsOneWidget);
    expect(find.text('Aarav Sharma'), findsWidgets);

    // 2. Sign Out
    await tester.tap(find.byIcon(Icons.logout_rounded));
    await tester.pumpAndSettle();

    // Back to Login Screen
    expect(find.text('Parent & Student Portal Sign In'), findsOneWidget);

    // 3. Log in as Teacher
    await tester.enterText(find.byType(TextField).at(0), 'teacher');
    await tester.enterText(find.byType(TextField).at(1), '1234');
    await tester.tap(find.text('Sign In to Portal'));
    await tester.pumpAndSettle();

    // Verify Teacher Destinations
    expect(find.text('Dashboard'), findsWidgets);
    expect(find.text('Roll Call'), findsWidgets);
    expect(find.text('Schedule'), findsWidgets);
    expect(find.text('Desk'), findsWidgets);

    // Switch to Roll Call Tab
    await tester.tap(find.text('Roll Call').last);
    await tester.pumpAndSettle();
    expect(find.text('Class: Grade 10 - Section A'), findsOneWidget);
    expect(find.text('Save Roll Call & Notify Absent Guardians'), findsOneWidget);

    // 4. Sign Out & Log in as Admin
    await tester.tap(find.byIcon(Icons.logout_rounded));
    await tester.pumpAndSettle();

    await tester.enterText(find.byType(TextField).at(0), 'admin');
    await tester.enterText(find.byType(TextField).at(1), '1234');
    await tester.tap(find.text('Sign In to Portal'));
    await tester.pumpAndSettle();

    // Verify Admin Radar
    expect(find.text('Radar'), findsWidgets);
    expect(find.text('Gate'), findsWidgets);
    expect(find.text('Campus'), findsWidgets);
    expect(find.text('Campus Health & Operational Radar'), findsOneWidget);
  });
}
