import 'package:flutter/foundation.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:school_app/services/device_profile.dart';
import 'package:school_app/services/error_reporting.dart';
import 'package:school_app/services/home_screen_widget.dart';
import 'package:school_app/services/network_status.dart';
import 'package:school_app/api/models.dart';
import 'package:school_app/app_state.dart';
import 'package:school_app/services/push_service.dart';
import 'package:school_app/services/response_cache.dart';
import 'package:school_app/services/settings_store.dart';
import 'package:shared_preferences/shared_preferences.dart';

class FakePush extends PushService {
  FakePush() {
    available = true;
  }
  final calls = <List<String>>[];

  @override
  Future<List<String>> sync({
    required List<String> current,
    required List<String> wanted,
  }) async {
    calls.add(wanted);
    return wanted;
  }
}

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('PrefsResponseCache keeps only the newest entries', () async {
    final prefs = await SharedPreferences.getInstance();
    final c = PrefsResponseCache(prefs, maxEntries: 2);
    await c.write('a', '1');
    await c.write('b', '2');
    await c.write('c', '3');
    expect(await c.read('a'), isNull);
    expect(await c.read('c'), '3');
    await c.clear();
    expect(await c.read('b'), isNull);
  });

  test(
    'phones with 3 GB of RAM or less, and Android Go phones, count as low-RAM',
    () {
      const gib = 1024 * 1024 * 1024;
      expect(
        isLowRamMemory(lowRamFlag: false, totalBytes: (2.8 * gib).round()),
        isTrue,
      );
      expect(
        isLowRamMemory(lowRamFlag: false, totalBytes: (3.6 * gib).round()),
        isFalse,
      );
      expect(isLowRamMemory(lowRamFlag: true, totalBytes: 8 * gib), isTrue);
      expect(isLowRamMemory(lowRamFlag: false, totalBytes: 0), isFalse);
    },
  );

  test('the hidden home-screen widget shows the school, never the child', () {
    const data = TodayWidgetData(
      title: 'Aarav Sharma · Everest Academy',
      hiddenTitle: 'Everest Academy',
      attendance: 'Aarav was marked absent today',
      fees: 'Fees overdue: Rs. 2,500.00',
    );
    final hidden = todayWidgetLines(data, hidden: true, prompt: 'Open the app');
    expect(hidden, {
      'title': 'Everest Academy',
      'line1': 'Open the app',
      'line2': '',
      'line3': '',
    });
    expect(
      todayWidgetLines(data, hidden: false, prompt: 'x')['title'],
      'Aarav Sharma · Everest Academy',
    );
    expect(
      todayWidgetLines(null, hidden: false, prompt: 'x').values.join(),
      '',
    );
  });

  test('uncaught errors are reported, and async ones do not crash the app', () {
    final framework = FlutterError.onError;
    final platform = PlatformDispatcher.instance.onError;
    addTearDown(() {
      FlutterError.onError = framework;
      PlatformDispatcher.instance.onError = platform;
    });
    final seen = <Object>[];
    installErrorHandlers(report: (e, _) => seen.add(e));

    final handled = PlatformDispatcher.instance.onError!(
      StateError('async'),
      StackTrace.current,
    );
    expect(handled, isTrue);
    expect(seen.single, isA<StateError>());
  });

  test(
    'the offline cache remembers when each page was saved, and forgets with it',
    () async {
      final prefs = await SharedPreferences.getInstance();
      final cache = PrefsResponseCache(prefs, maxEntries: 1);
      await cache.write('account:a /portal/overview', '{}');
      expect(await cache.savedAt('account:a /portal/overview'), isNotNull);
      await cache.write(
        'account:a /portal/fees',
        '{}',
      ); // pushes the first one out
      expect(await cache.savedAt('account:a /portal/overview'), isNull);
      await cache.clearPrefix('account:a ');
      expect(await cache.savedAt('account:a /portal/fees'), isNull);
    },
  );

  test('SettingsStore round-trips', () async {
    final s = SettingsStore(await SharedPreferences.getInstance());
    expect(s.dateMode, DateMode.school);
    await s.setDateMode(DateMode.bsNe);
    expect(s.dateMode, DateMode.bsNe);
    await s.saveSchool('https://a.np/api/v1', name: 'A');
    await s.setSubscribedTopics(['t']);
    await s.clearSchool();
    expect(s.apiUrl, isNull);
    expect(s.subscribedTopics, isEmpty);
  });

  test(
    'AppState loads a school, syncs push topics and respects opt-outs',
    () async {
      final prefs = await SharedPreferences.getInstance();
      final push = FakePush();
      final app = AppState(
        settings: SettingsStore(prefs),
        cache: MemoryResponseCache(),
        push: push,
        network: ManualNetworkStatus(),
        homeWidget: FakeHomeScreenWidget(),
        httpClient: MockClient(
          (r) async => http.Response(
            '{"data":{"name":"Everest","modules":["notices"],"push":{"topics":{"notices":"s-notices","announcements":"s-ann"}}}}',
            200,
          ),
        ),
      );
      await app.bootstrap();
      expect(app.ready, isTrue);
      expect(app.apiUrl, isNull);

      await app.selectSchool('https://e.np/api/v1', name: 'Everest');
      expect(app.school!.name, 'Everest');
      expect(push.calls.last, unorderedEquals(['s-notices', 's-ann']));

      await app.setChannel('notices', false);
      expect(push.calls.last, ['s-ann']);
      await app.setChannel('announcements', false);
      expect(app.channelEnabled('announcements'), isTrue);

      await app.switchSchool();
      expect(push.calls.last, isEmpty);
      expect(app.apiUrl, isNull);
      expect(SettingsStore(prefs).apiUrl, isNull);
    },
  );
}
