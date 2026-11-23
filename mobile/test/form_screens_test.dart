import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:school_app/screens/form_screens.dart';

import 'support/harness.dart';

Finder field(String label) => find.widgetWithText(TextFormField, label);

Future<void> send(WidgetTester tester, String label) async {
  await tester.ensureVisible(find.text(label));
  await tester.tap(find.text(label));
  await tester.pump();
  // Let the fake HTTP call complete outside fake time, then settle the UI.
  await tester.runAsync(
    () => Future<void>.delayed(const Duration(milliseconds: 20)),
  );
  await tester.pump();
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('contact form validates locally, posts and shows the reference', (
    tester,
  ) async {
    tallView(tester);
    final api = FakeApi();
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const ContactScreen(), app: app));
    await tester.pumpAndSettle();

    await send(tester, 'Send message');
    expect(find.text('Name is required.'), findsOneWidget);
    expect(find.text('Subject is required.'), findsOneWidget);
    expect(
      find.text('Give a phone number or an email address so we can reply.'),
      findsOneWidget,
    );
    expect(api.requests.where((r) => r.method == 'POST'), isEmpty);

    await tester.enterText(field('Your name *'), 'Sita Sharma');
    await tester.enterText(field('Phone'), '12345');
    await tester.enterText(field('Subject *'), 'Bus route');
    await tester.enterText(field('Message *'), 'Short');
    await send(tester, 'Send message');
    expect(find.textContaining('Enter a Nepali mobile'), findsOneWidget);
    expect(
      find.text('Message must be at least 10 characters.'),
      findsOneWidget,
    );

    await tester.enterText(field('Phone'), '+977 984-123-4567');
    await tester.enterText(field('Message *'), 'Does the bus go to Koteshwor?');
    await send(tester, 'Send message');

    final post = api.requests.singleWhere((r) => r.method == 'POST');
    expect(post.url.path, '/api/v1/contact');
    final body = jsonDecode(post.body) as Map<String, dynamic>;
    expect(body['name'], 'Sita Sharma');
    expect(body['phone'], '+977 984-123-4567');
    expect(body['email'], isNull);
    expect(find.text('Sent'), findsOneWidget);
    expect(find.textContaining('Reference: CNT-2083-0007'), findsOneWidget);
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    expect(
      find.text('Sita Sharma'),
      findsNothing,
      reason: 'form is cleared after sending',
    );
  });

  testWidgets('contact form shows server 422 errors under the field', (
    tester,
  ) async {
    tallView(tester);
    final api = FakeApi()
      ..posts['/contact'] = (_) => http.Response(
        jsonEncode({
          'message': 'The email is invalid.',
          'errors': {
            'email': ['The email domain does not exist.'],
          },
        }),
        422,
        headers: {'content-type': 'application/json'},
      );
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const ContactScreen(), app: app));
    await tester.pumpAndSettle();
    await tester.enterText(field('Your name *'), 'Ram');
    await tester.enterText(field('Email'), 'ram@nowhere.invalid');
    await tester.enterText(field('Subject *'), 'Hello');
    await tester.enterText(field('Message *'), 'Please call me back.');
    await send(tester, 'Send message');
    expect(find.text('The email domain does not exist.'), findsOneWidget);
    expect(find.text('Sent'), findsNothing);
  });

  testWidgets('admission form requires consent and sends consent: true', (
    tester,
  ) async {
    tallView(tester);
    final api = FakeApi();
    final app = await schoolState(api);
    await tester.pumpWidget(harness(const AdmissionScreen(), app: app));
    await tester.pumpAndSettle();
    expect(
      find.text(
        'Ask Everest Academy about admission. The office will contact you.',
      ),
      findsOneWidget,
    );

    await tester.enterText(field("Parent or guardian's name *"), 'Hari Thapa');
    await tester.enterText(field("Student's name *"), 'Maya Thapa');
    await tester.enterText(field('Phone *'), '9801234567');
    await tester.enterText(field('Applying for grade *'), 'Grade 5');
    await send(tester, 'Send inquiry');
    expect(
      find.text(
        'Please agree that the school may contact you about this inquiry.',
      ),
      findsOneWidget,
    );
    expect(api.requests.where((r) => r.method == 'POST'), isEmpty);

    await tester.ensureVisible(find.byType(CheckboxListTile));
    await tester.tap(find.byType(CheckboxListTile));
    await tester.pump();
    await send(tester, 'Send inquiry');
    final post = api.requests.singleWhere((r) => r.method == 'POST');
    expect(post.url.path, '/api/v1/admission-inquiries');
    final body = jsonDecode(post.body) as Map<String, dynamic>;
    expect(body, containsPair('consent', true));
    expect(body, containsPair('applying_grade', 'Grade 5'));
    expect(find.text('Sent'), findsOneWidget);
  });

  testWidgets('admission form is in Nepali when the locale is ne', (
    tester,
  ) async {
    tallView(tester);
    final app = await schoolState(FakeApi());
    await tester.pumpWidget(
      harness(const AdmissionScreen(), app: app, locale: const Locale('ne')),
    );
    await tester.pumpAndSettle();
    expect(find.text('भर्ना सोधपुछ'), findsOneWidget);
    expect(find.text('अभिभावकको नाम *'), findsOneWidget);
    await send(tester, 'सोधपुछ पठाउनुहोस्');
    expect(find.text('नाम आवश्यक छ।'), findsOneWidget);
    expect(find.text('फोन नम्बर आवश्यक छ।'), findsOneWidget);
  });
}
