import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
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
