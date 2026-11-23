import 'package:flutter/foundation.dart';
import 'package:home_widget/home_widget.dart';

/// What the "Today" home-screen widget shows. Lines are already translated.
class TodayWidgetData {
  const TodayWidgetData({
    required this.title,
    this.attendance,
    this.fees,
    this.exam,
  });
  final String title;
  final String? attendance, fees, exam;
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
      final private = data == null || hidden;
      await HomeWidget.saveWidgetData<String>('title', data?.title ?? '');
      await HomeWidget.saveWidgetData<String>(
        'line1',
        private ? prompt : (data.attendance ?? ''),
      );
      await HomeWidget.saveWidgetData<String>(
        'line2',
        private ? '' : (data.fees ?? ''),
      );
      await HomeWidget.saveWidgetData<String>(
        'line3',
        private ? '' : (data.exam ?? ''),
      );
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

  @override
  Future<void> show(
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
  }) async {
    last = data;
    this.hidden = hidden;
    updates++;
  }
}
