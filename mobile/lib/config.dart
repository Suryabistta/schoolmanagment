import 'package:flutter/foundation.dart' show kReleaseMode;

/// Compile-time configuration (pass with `--dart-define`).
class AppConfig {
  /// White-label build: the school's API base, e.g. `https://everest.edu.np/api/v1`.
  /// When set, the school picker is skipped and the school cannot be changed.
  static const schoolApiUrl = String.fromEnvironment('SCHOOL_API_URL');

  /// White-label build: the school's code in the platform directory (its subdomain, the
  /// `code` of `GET /schools`). Students sign in with an admission number, which is only
  /// unique within a school, so the app sends this code with their sign-in. Optional: when
  /// empty, the app looks its own school up in the directory.
  static const schoolCode = String.fromEnvironment('SCHOOL_CODE');

  /// Platform API on the console host: central sign-in and the school directory,
  /// e.g. `https://admin.example.com/api/v1`. The default reaches a local Laravel dev server
  /// (`php artisan serve`); release builds must pass `--dart-define=PLATFORM_API_URL=https://...`.
  static const platformApiUrl = String.fromEnvironment(
    'PLATFORM_API_URL',
    defaultValue: 'http://admin.localhost:8000/api/v1',
  );

  static bool get isWhiteLabel => schoolApiUrl.isNotEmpty;

  /// Release builds talk to servers only over HTTPS (tokens, children's records). Debug and
  /// profile builds may also use plain http for a local dev server. Tests flip it to check
  /// the release behaviour.
  static bool requireHttps = kReleaseMode;

  /// Whether the app may send requests to [url]: https always, http only in debug builds.
  static bool isAllowedUrl(String url) {
    final u = Uri.tryParse(url.trim());
    if (u == null || u.host.isEmpty) return false;
    return u.scheme == 'https' || (u.scheme == 'http' && !requireHttps);
  }

  /// The compile-time define that holds an address this build may not use (release with an
  /// http:// address), or null when the build is set up correctly.
  static String? insecureDefine({
    String platform = platformApiUrl,
    String school = schoolApiUrl,
  }) {
    if (!isAllowedUrl(platform)) return 'PLATFORM_API_URL';
    if (school.isNotEmpty && !isAllowedUrl(school)) return 'SCHOOL_API_URL';
    return null;
  }
}
