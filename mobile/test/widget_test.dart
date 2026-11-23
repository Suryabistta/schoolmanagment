import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/api/api_client.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/screens/school_picker_screen.dart';
import 'package:school_app/widgets/common.dart';

import 'support/harness.dart';

void main() {
  testWidgets('school picker lists results and selects one', (tester) async {
    String? picked;
    await tester.pumpWidget(
      harness(
        SchoolPickerScreen(
          search: (q) async => const Loaded([
            DirectorySchool(
              code: 'everest',
              name: 'Everest Academy',
              apiUrl: 'https://everest.edu.np/api/v1',
              websiteUrl: 'https://everest.edu.np/',
            ),
          ]),
          onSelected: (url, name) => picked = url,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Everest Academy'), findsOneWidget);
    expect(find.text('everest.edu.np'), findsOneWidget);
    await tester.tap(find.text('Everest Academy'));
    expect(picked, 'https://everest.edu.np/api/v1');
  });

  testWidgets('school picker accepts a typed website address', (tester) async {
    String? picked;
    await tester.pumpWidget(
      harness(
        SchoolPickerScreen(
          search: (q) async => const Loaded(<DirectorySchool>[]),
          onSelected: (url, _) => picked = url,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('No schools found'), findsOneWidget);
    await tester.tap(find.text('Enter school website address'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('address-field')), 'bad');
    await tester.tap(find.text('Continue'));
    await tester.pump();
    expect(find.textContaining('Enter a website address'), findsOneWidget);
    await tester.enterText(
      find.byKey(const Key('address-field')),
      'myschool.edu.np',
    );
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();
    expect(picked, 'https://myschool.edu.np/api/v1');
  });

  testWidgets('school picker shows errors with retry', (tester) async {
    await tester.pumpWidget(
      harness(
        SchoolPickerScreen(
          search: (q) async => throw ApiException('offline'),
          onSelected: (_, _) {},
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('No internet connection'), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
  });

  testWidgets('ErrorView calls retry', (tester) async {
    var retried = 0;
    await tester.pumpWidget(
      harness(
        Scaffold(
          body: ErrorView(
            error: ApiException('x', status: 404),
            onRetry: () => retried++,
          ),
        ),
      ),
    );
    expect(
      find.text('This section is not available for this school.'),
      findsOneWidget,
    );
    await tester.tap(find.text('Try again'));
    expect(retried, 1);
  });
}
