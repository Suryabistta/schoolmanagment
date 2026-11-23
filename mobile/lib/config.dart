/// Compile-time configuration (pass with `--dart-define`).
class AppConfig {
  /// White-label build: the school's API base, e.g. `https://everest.edu.np/api/v1`.
  /// When set, the school picker is skipped and the school cannot be changed.
  static const schoolApiUrl = String.fromEnvironment('SCHOOL_API_URL');

  /// Platform API on the console host: central sign-in and the school directory,
  /// e.g. `https://admin.example.com/api/v1`. The default reaches a local Laravel dev server
  /// (`php artisan serve`); release builds must pass `--dart-define=PLATFORM_API_URL=...`.
  static const platformApiUrl = String.fromEnvironment(
    'PLATFORM_API_URL',
    defaultValue: 'http://admin.localhost:8000/api/v1',
  );

  static bool get isWhiteLabel => schoolApiUrl.isNotEmpty;
}
