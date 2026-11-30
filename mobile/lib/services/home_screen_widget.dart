import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:home_widget/home_widget.dart';

/// The two home-screen widgets: a child's day (parents and students) and the school day
/// (teachers and admins). A teacher who is also a parent can keep both on the home screen.
enum HomeWidgetKind {
  family,
  staff;

  /// The Android provider that draws it (android/app/src/main/kotlin).
  String get androidProvider => switch (this) {
    family => 'np.edu.schoolapp.TodayWidgetProvider',
    staff => 'np.edu.schoolapp.StaffWidgetProvider',
  };

  /// The iOS WidgetKit kind (needs its extension added in Xcode).
  String get iOSKind => switch (this) {
    family => 'TodayWidget',
    staff => 'StaffWidget',
  };
}

/// Colour of a row's icon: the app's status colours (green, amber, red, blue), or grey for
/// plain facts. Never the school's colour, so meaning does not depend on the brand.
enum WidgetTone { good, warning, bad, info, neutral }

/// A row's icon (Android drawables `widget_ic_*`).
enum WidgetIcon {
  present,
  absent,
  late,
  leave,
  unmarked,
  dayOff,
  fees,
  exam,
  classes,
  registers,
  messages,
  inbox,
  collected,
}

/// One row as drawn: icon, colour, a small label (wide widget only) and the value, which
/// must make sense on its own in the compact widget ("Absent today", "Rs. 2,500 overdue").
class WidgetLine {
  const WidgetLine(this.icon, this.tone, this.label, this.value);
  final WidgetIcon icon;
  final WidgetTone tone;
  final String label, value;

  Map<String, Object> toJson() => {
    'icon': icon.name,
    'tone': tone.name,
    'label': label,
    'value': value,
  };

  @override
  String toString() => 'WidgetLine($icon, $tone, $label, $value)';
}

/// [line] is shown until [until] (minutes after midnight, phone clock).
class WidgetStep {
  const WidgetStep(this.until, this.line);
  final int until;
  final WidgetLine line;
}

/// A status row of a widget. The widget is drawn again without the app (the next class
/// starts, a new day begins), so a row can say what to show then.
class WidgetRow {
  const WidgetRow(
    this.line, {
    this.link,
    this.stale,
    this.steps = const [],
    this.done,
  });

  /// What it says now.
  final WidgetLine line;

  /// What a tap opens ([widgetLink]); null: just the app.
  final String? link;

  /// Shown from the next day on until the app refreshes it: today's attendance is not
  /// tomorrow's ("Open the app for today").
  final WidgetLine? stale;

  /// Through the day, the first step not passed yet, then [done] (the teacher's classes).
  final List<WidgetStep> steps;
  final WidgetLine? done;

  /// The line for [minutes] after midnight, on the day the row was made.
  WidgetLine at(int minutes) {
    if (steps.isEmpty) return line;
    for (final s in steps) {
      if (s.until > minutes) return s.line;
    }
    return done ?? line;
  }

  Map<String, Object> toJson() => {
    ...line.toJson(),
    'link': ?link,
    if (stale != null) 'stale': stale!.toJson(),
    if (steps.isNotEmpty)
      'steps': [
        for (final s in steps) {'until': s.until, ...s.line.toJson()},
      ],
    if (done != null) 'done': done!.toJson(),
  };
}

/// What one home-screen widget shows. Everything is already translated.
class TodayWidgetData {
  const TodayWidgetData({
    this.kind = HomeWidgetKind.family,
    required this.title,
    this.subtitle = '',
    this.initials = '',
    this.hiddenTitle = '',
    this.hiddenInitials = '',
    this.brand,
    this.day = '',
    this.updated = '',
    this.updatedShort = '',
    this.staleUpdated = '',
    this.staleShort = '',
    this.rows = const [],
  });

  final HomeWidgetKind kind;

  /// The header: the child ("Aarav Sharma", "Everest Academy"), or the school for staff.
  final String title, subtitle, initials;

  /// Shown instead of the header while details are hidden: the school only, no child.
  final String hiddenTitle, hiddenInitials;

  /// The school's colour behind the initials (ARGB, dark enough for white text).
  final int? brand;

  /// The phone's date when this was made (yyyy-MM-dd): on a later day the widget shows
  /// [staleUpdated] and each row's [WidgetRow.stale].
  final String day;

  /// "Updated 7:45 AM" (wide) and "7:45 AM" (compact); on a later day "Updated 5 Mangsir".
  final String updated, updatedShort, staleUpdated, staleShort;
  final List<WidgetRow> rows;

  /// The row whose tap opens [target] ('attendance', 'fees', 'registers', …).
  WidgetRow? rowFor(String target) => rows
      .where(
        (r) => r.link != null && Uri.parse(r.link!).pathSegments.last == target,
      )
      .firstOrNull;
}

/// `schoolapp://widget/<kind>/<target>?student=<id>`: what a widget row opens, as the account
/// the widget shows (see planWidgetLink in deep_links.dart). Carries no names or tokens.
String widgetLink(HomeWidgetKind kind, String target, {int? student}) => Uri(
  scheme: 'schoolapp',
  host: 'widget',
  pathSegments: [kind.name, target],
  queryParameters: student == null ? null : {'student': '$student'},
).toString();

/// Which widget [link] came from (null: not a widget row link).
HomeWidgetKind? widgetLinkKind(Uri link) {
  if (link.scheme != 'schoolapp' || link.host != 'widget') return null;
  if (link.pathSegments.length < 2) return null;
  return HomeWidgetKind.values
      .where((k) => k.name == link.pathSegments.first)
      .firstOrNull;
}

/// What the Android widget reads: [shown] while the app lock is off, [hidden] while it is on
/// (the home screen is visible without unlocking the phone): only the school and [prompt],
/// nothing about a child, a class or the school's figures. Null: signed out.
({Map<String, Object?> shown, Map<String, Object?> hidden})? widgetPayload(
  TodayWidgetData? data, {
  required String prompt,
}) {
  if (data == null) return null;
  return (
    shown: {
      'title': data.title,
      'subtitle': data.subtitle,
      'initials': data.initials,
      'brand': ?data.brand,
      'day': data.day,
      'updated': data.updated,
      'updatedShort': data.updatedShort,
      'staleUpdated': data.staleUpdated,
      'staleShort': data.staleShort,
      'rows': [for (final r in data.rows) r.toJson()],
    },
    hidden: {
      'title': data.hiddenTitle,
      'initials': data.hiddenInitials,
      'brand': ?data.brand,
      'prompt': prompt,
    },
  );
}

/// The home-screen widgets (Android now; iOS needs its WidgetKit extension added in Xcode).
/// Behind an interface so tests can see what would be shown.
abstract class HomeScreenWidget {
  /// Updates the [kind] widget; [data] null clears it (signed out). [hidden]: the app lock
  /// is on, so only a prompt to open the app shows. [owner] is the account the data is for,
  /// kept so a tap opens that account's screens (also after the app restarts).
  Future<void> show(
    HomeWidgetKind kind,
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
    String? owner,
  });

  /// The app lock was turned on or off: every widget hides or shows its details.
  Future<void> setHidden(bool hidden);

  /// The account the [kind] widget shows (null: none, or cleared).
  Future<String?> ownerOf(HomeWidgetKind kind);

  /// The row link whose tap started the app (null: started some other way).
  Future<Uri?> launchedFrom();

  /// Row taps while the app runs.
  Stream<Uri> get taps;
}

class DeviceHomeScreenWidget implements HomeScreenWidget {
  /// The app lock flag both widgets read.
  static const _locked = 'locked';

  /// The first widget's three plain lines, removed once the new data is written.
  static const _legacy = ['title', 'line1', 'line2', 'line3'];

  @override
  Future<void> show(
    HomeWidgetKind kind,
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
    String? owner,
  }) async {
    try {
      final p = widgetPayload(data, prompt: prompt);
      await HomeWidget.saveWidgetData<String>(
        kind.name,
        p == null ? null : jsonEncode({'shown': p.shown, 'hidden': p.hidden}),
      );
      await HomeWidget.saveWidgetData<String>(
        '${kind.name}_owner',
        p == null ? null : owner,
      );
      await HomeWidget.saveWidgetData<bool>(_locked, hidden);
      for (final key in _legacy) {
        await HomeWidget.saveWidgetData<String>(key, null);
      }
      await _redraw(kind);
    } catch (e) {
      // No widget support on this platform (web, desktop, tests): nothing to update.
      debugPrint('Home widget not updated: $e');
    }
  }

  @override
  Future<void> setHidden(bool hidden) async {
    try {
      await HomeWidget.saveWidgetData<bool>(_locked, hidden);
      for (final kind in HomeWidgetKind.values) {
        await _redraw(kind);
      }
    } catch (e) {
      debugPrint('Home widget not updated: $e');
    }
  }

  Future<void> _redraw(HomeWidgetKind kind) => HomeWidget.updateWidget(
    qualifiedAndroidName: kind.androidProvider,
    iOSName: kind.iOSKind,
  );

  @override
  Future<String?> ownerOf(HomeWidgetKind kind) async {
    try {
      return await HomeWidget.getWidgetData<String>('${kind.name}_owner');
    } catch (_) {
      return null;
    }
  }

  @override
  Future<Uri?> launchedFrom() async {
    try {
      final link = await HomeWidget.initiallyLaunchedFromHomeWidget();
      return link == null || widgetLinkKind(link) == null ? null : link;
    } catch (_) {
      return null;
    }
  }

  @override
  Stream<Uri> get taps => HomeWidget.widgetClicked
      .handleError((Object _) {})
      .where((link) => link != null && widgetLinkKind(link) != null)
      .cast<Uri>();
}

/// Records what would be shown.
class FakeHomeScreenWidget implements HomeScreenWidget {
  final shown = <HomeWidgetKind, TodayWidgetData>{};
  final owners = <HomeWidgetKind, String>{};
  final _payloads =
      <
        HomeWidgetKind,
        ({Map<String, Object?> shown, Map<String, Object?> hidden})
      >{};
  bool hidden = false;
  int updates = 0;

  /// The family widget's data (null: cleared).
  TodayWidgetData? get last => shown[HomeWidgetKind.family];

  /// The staff widget's data (null: cleared).
  TodayWidgetData? get staff => shown[HomeWidgetKind.staff];

  /// What the [kind] widget draws right now, as the real one would read it.
  Map<String, Object?>? drawn([HomeWidgetKind kind = HomeWidgetKind.family]) {
    final p = _payloads[kind];
    return p == null ? null : (hidden ? p.hidden : p.shown);
  }

  Uri? launched;
  final _taps = StreamController<Uri>.broadcast();

  void tap(Uri link) => _taps.add(link);

  @override
  Future<void> show(
    HomeWidgetKind kind,
    TodayWidgetData? data, {
    required bool hidden,
    required String prompt,
    String? owner,
  }) async {
    this.hidden = hidden;
    final p = widgetPayload(data, prompt: prompt);
    if (data == null || p == null) {
      shown.remove(kind);
      _payloads.remove(kind);
      owners.remove(kind);
    } else {
      shown[kind] = data;
      _payloads[kind] = p;
      if (owner == null) {
        owners.remove(kind);
      } else {
        owners[kind] = owner;
      }
    }
    updates++;
  }

  @override
  Future<void> setHidden(bool hidden) async => this.hidden = hidden;

  @override
  Future<String?> ownerOf(HomeWidgetKind kind) async => owners[kind];

  @override
  Future<Uri?> launchedFrom() async => launched;

  @override
  Stream<Uri> get taps => _taps.stream;
}
