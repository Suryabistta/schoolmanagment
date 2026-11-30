import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// What the app needs to know about the phone itself: whether it is a low-RAM phone,
/// where "Reduce visual effects" starts on (blur is costly there).
abstract class DeviceProfile {
  Future<bool> isLowRam();
}

/// Phones with 3 GB of RAM or less. Android reports a little under the advertised size
/// (a "4 GB" phone says about 3.6 GiB, a "3 GB" one about 2.8 GiB), hence 3.5 GiB.
const lowRamBytes = 3584 * 1024 * 1024;

/// Android Go phones ([lowRamFlag]) and phones under [lowRamBytes]. An unknown size (0)
/// is not low.
bool isLowRamMemory({required bool lowRamFlag, required int totalBytes}) =>
    lowRamFlag || (totalBytes > 0 && totalBytes < lowRamBytes);

/// Asks `MainActivity.kt` over a method channel. Other platforms: never low.
class PlatformDeviceProfile implements DeviceProfile {
  static const channel = MethodChannel('np.edu.schoolapp/device');

  @override
  Future<bool> isLowRam() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return false;
    try {
      final m = await channel.invokeMapMethod<String, Object?>('memory');
      return isLowRamMemory(
        lowRamFlag: m?['lowRam'] == true,
        totalBytes: (m?['totalBytes'] as num?)?.toInt() ?? 0,
      );
    } catch (e) {
      // Tests and builds without the native side: keep the full look.
      debugPrint('Device memory unknown: $e');
      return false;
    }
  }
}

/// A phone with a fixed amount of memory (tests).
class FakeDeviceProfile implements DeviceProfile {
  FakeDeviceProfile({this.lowRam = false});
  bool lowRam;

  @override
  Future<bool> isLowRam() async => lowRam;
}
