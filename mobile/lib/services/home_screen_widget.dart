import 'package:flutter/foundation.dart';
import 'package:home_widget/home_widget.dart';

/// What the "Today" home-screen widget shows. Lines are already translated.
class TodayWidgetData {
  const TodayWidgetData({
    required this.title,
    this.hiddenTitle = '',
    this.attendance,
    this.fees,
    this.exam,
  });

  /// Names the child ("Aarav Sharma · Everest Academy").
  final String title;

  /// Shown instead of [title] while details are hidden: the school only, no child.
  final String hiddenTitle;
  final String? attendance, fees, exam;
}

/// The widget's four text slots. While [hidden] (app lock on, or [data] null after a
/// sign-out) nothing about the child shows: only the school and [prompt].
Map<String, String> todayWidgetLines(
  TodayWidgetData? data, {
  required bool hidden,
  required String prompt,
}) {
  if (data == null || hidden) {
    return {
      'title': data?.hiddenTitle ?? '',
      'line1': data == null ? '' : prompt,
      'line2': '',
      'line3': '',
    };
  }
  return {
    'title': data.title,
    'line1': data.attendance ?? '',
    'line2': data.fees ?? '',
    'line3': data.exam ?? '',
  };
}

/// The home-screen widget (Android now; iOS needs its WidgetKit extension added in Xcode).
/// Behind an interface so tests can see what would be shown.
abstract class HomeScreenWidget {
  /// [data] null clears the widget (signed out). [hidden] shows only a prompt to open the
  /// app, because the home screen is visible without unlocking the phone.
  Future<void> show(
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
  });
}

class DeviceHomeScreenWidget implements HomeScreenWidget {
  static const androidProvider = 'np.edu.schoolapp.TodayWidgetProvider';
  static const iOSKind = 'TodayWidget';

  @override
  Future<void> show(
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
  }) async {
    try {
      final lines = todayWidgetLines(data, hidden: hidden, prompt: prompt);
      for (final e in lines.entries) {
        await HomeWidget.saveWidgetData<String>(e.key, e.value);
      }
      await HomeWidget.updateWidget(
        qualifiedAndroidName: androidProvider,
        iOSName: iOSKind,
      );
    } catch (e) {
      // No widget support on this platform (web, desktop, tests): nothing to update.
      debugPrint('Home widget not updated: $e');
    }
  }
}

/// Records what would be shown.
class FakeHomeScreenWidget implements HomeScreenWidget {
  TodayWidgetData? last;
  bool hidden = false;
  int updates = 0;

  /// The text slots as the real widget would show them.
  Map<String, String> lines = const {};

  @override
  Future<void> show(
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
  }) async {
    last = data;
    this.hidden = hidden;
    lines = todayWidgetLines(data, hidden: hidden, prompt: prompt);
    updates++;
  }
}
