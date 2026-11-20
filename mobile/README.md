# School app (Flutter)

Parent/student app for schools on the platform. It reads the school's **Public API v1**
(see `../docs/04-API.md`) and receives **FCM topic** push notifications. Built for Nepal:
dates come from the API already in AD and Bikram Sambat (English and Nepali digits), phone
numbers are validated as Nepali numbers, and names show in English and Nepali.

Package `school_app`. Android application id and iOS bundle id: `np.edu.schoolapp`.

## Features
- School picker (platform directory search, or type the school's website address)
- Home (latest notices, news, upcoming events), notices with categories/search/archive and PDF attachments,
  news, events (upcoming/past, linked albums), photo/video gallery
- Admission inquiry and contact forms (server-side 422 errors shown per field, 429 handled)
- Offline fallback: the last successful response for each screen is cached
- Settings: date display (school default / AD / BS / नेपाली), push channel opt-outs, switch school
- Only sections listed in `school.modules` are shown
- English / नेपाली interface (Settings > Language, or the translate button on the school picker); saved on the device
- Glassmorphism look with light and dark mode; Settings > Appearance > Reduce visual effects turns blur off

## Setup
```sh
flutter pub get
flutter analyze
flutter test
flutter run
```
Requires the Flutter SDK matching `environment.sdk` in `pubspec.yaml`.

## Configuring the API base URL
Configuration is compile-time via `--dart-define` (`lib/config.dart`):

| Define | Purpose | Default |
|---|---|---|
| `PLATFORM_API_URL` | Platform directory API used by the school picker (`GET /schools`) | `http://10.0.2.2:8000/api/v1` (Laravel dev server on the host, seen from the Android emulator) |
| `SCHOOL_API_URL` | White-label build for one school; skips the picker and locks the school | empty |

```sh
# Shared app against production
flutter build apk --dart-define=PLATFORM_API_URL=https://admin.example.com/api/v1

# White-label app for one school
flutter build apk --dart-define=SCHOOL_API_URL=https://everest.edu.np/api/v1
```
For local development run the backend with `php artisan serve --host=0.0.0.0` from the
repository root. On a physical device use your machine's LAN IP instead of `10.0.2.2`.
Release builds should use HTTPS; plain HTTP is only for local development.

## Push notifications (FCM)
Push is optional: without Firebase config files the app runs normally and push is silently disabled.

1. Create a Firebase project (or use the one whose service account is configured in the backend's push settings).
2. Add an Android app with the application id `np.edu.schoolapp`, download
   `google-services.json` and place it at `android/app/google-services.json`. The Google Services
   Gradle plugin is applied only when that file exists.
3. For iOS, register the bundle id `np.edu.schoolapp`, add `ios/Runner/GoogleService-Info.plist` in Xcode, enable the Push Notifications and
   Background Modes (remote notifications) capabilities, and upload an APNs key in Firebase.
4. Test it by sending a message from the Firebase console to the topic `school-<id>-announcements` (the topic names are listed in `GET /school`), or by publishing a notice in the school admin.
5. **Never commit these files.** They are listed in `.gitignore`. Supply them locally or inject them in CI from secrets.

How it works:
- `GET /school` returns `push.topics` (notices, news, events, announcements). The app subscribes to them,
  except channels the user turned off in Settings. `announcements` is always on.
- Switching school unsubscribes from the previous school's topics.
- Android notifications use the channel `school_updates` (created in `MainActivity.kt`).
- Tapping a notification with `type` = notice/news/event and a `slug` opens that screen, only if its
  `api_url` matches the selected school.

## Languages (gen-l10n)
UI strings live in `lib/l10n/app_en.arb` (template) and `lib/l10n/app_ne.arb`. `flutter pub get` (or any build)
regenerates `lib/l10n/app_localizations*.dart` from `l10n.yaml`. Add every new string to both ARB files.
Server content (titles, notices, `bs_ne` dates) is shown as the school wrote it.

## Look and performance
Theme tokens are in `lib/theme/glass_theme.dart` (deep blue to Nepal crimson gradient, marigold accent) and
`lib/theme/app_theme.dart`. Reusable widgets are in `lib/widgets/glass.dart` (`GlassScaffold`, `GlassAppBar`,
`GlassBottomNav`, `GlassCard`, `GlassButton`, `GlassPage`, `GlassList`). To keep low-end Android phones smooth, at most three
layers per screen use blur: the app bar, the bottom bar and one header card. List cards are translucent with no blur.
Blur is off when the user turns on "Reduce visual effects" or the device asks for reduced motion.

## Project layout
```
lib/
  api/          ApiClient (HTTP, errors, offline cache) and models mirroring app/Http/Resources/V1
  screens/      Picker, shell/home, lists, details, gallery, forms, about, settings
  l10n/         ARB files and generated localizations
  theme/        Glass theme tokens and Material theme
  services/     Settings store, response cache, push, Nepali phone validators
  widgets/      Glass widgets and shared widgets (loaders, paging, error/empty views, HTML content)
test/           Unit tests and widget tests for the picker, lists, details, forms and settings (test/support/harness.dart fakes the API)
```

## Notes
- `pubspec.yaml` overrides `html` to `0.15.6`: `flutter_html` 3.0.0 does not compile with `html` 0.15.7.
  Remove the override once `flutter_html` is updated.
