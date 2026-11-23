import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/theme/app_theme.dart';
import 'package:school_app/widgets/ui.dart';

double _ratio(Color a, Color b) {
  final la = a.computeLuminance(), lb = b.computeLuminance();
  return ((la > lb ? la : lb) + 0.05) / ((la > lb ? lb : la) + 0.05);
}

void main() {
  for (final b in Brightness.values) {
    testWidgets('status pill text is readable (>= 4.5:1) in ${b.name} mode', (
      tester,
    ) async {
      late BuildContext ctx;
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.build(null, brightness: b),
          home: Builder(builder: (c) => (ctx = c, const SizedBox()).$2),
        ),
      );
      final surface = Theme.of(ctx).colorScheme.surface;
      for (final c in const [
        StatusColors.success,
        StatusColors.warning,
        StatusColors.info,
        StatusColors.danger,
      ]) {
        final pillBg = Color.alphaBlend(c.withValues(alpha: 0.12), surface);
        expect(
          _ratio(readableStatus(ctx, c, on: pillBg), pillBg),
          greaterThanOrEqualTo(4.5),
          reason: '$c on pill',
        );
        expect(
          _ratio(readableStatus(ctx, c), surface),
          greaterThanOrEqualTo(4.5),
          reason: '$c on card',
        );
      }
    });
  }
}
