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
| `PLATFORM_API_URL` | Platform API: central sign-in (`POST /auth/login`) and the school directory (`GET /schools`) | `http://admin.localhost:8000/api/v1` (local `php artisan serve`; debug only) |
| `SCHOOL_API_URL` | White-label build for one school; skips the picker and locks the school | empty |
| `SCHOOL_CODE` | White-label build: the school's directory `code` (its subdomain), sent with student sign-ins. Optional: when empty the app looks it up in the directory | empty |

```sh
# Shared app against production
flutter build appbundle --dart-define=PLATFORM_API_URL=https://admin.example.com/api/v1

# White-label app for one school
flutter build appbundle --dart-define=PLATFORM_API_URL=https://admin.example.com/api/v1 \
  --dart-define=SCHOOL_API_URL=https://everest.edu.np/api/v1 --dart-define=SCHOOL_CODE=everest
```

**HTTPS only in release builds.** A release build refuses plain `http://` everywhere: a typed school address,
a school `api_url` returned by the server (directory or sign-in), and the defines above. If `PLATFORM_API_URL`
or `SCHOOL_API_URL` is `http://` in a release build, the app opens on a "This app isn't set up correctly" screen
naming the define, instead of talking http. Android also blocks cleartext traffic in release
(`usesCleartextTraffic="false"`).

For local development (debug builds) http still works: run the backend with `php artisan serve --host=0.0.0.0`
from the repository root. The debug-only `android/app/src/debug/res/xml/network_security_config.xml` allows
cleartext to `localhost`, `*.localhost`, `127.0.0.1` and the emulator's host `10.0.2.2`; to test a physical
phone against your computer's LAN IP, add that IP there (Android cannot express IP ranges).

## Release signing (Android)
Release builds are signed with the upload key described by `android/key.properties`. That file and the keystore
are git-ignored and must never be committed. **Without `key.properties` a release build fails** with a message
pointing here.

1. Create the upload key once (keep it, and both passwords, in the team password manager; losing it means asking
   Google Play for an upload-key reset):
   ```sh
   keytool -genkeypair -v -keystore ~/keys/school-app-upload.jks -storetype JKS \
     -keyalg RSA -keysize 2048 -validity 10000 -alias upload
   ```
2. Copy `android/key.properties.example` to `android/key.properties` and fill in `storeFile` (absolute path, or
   relative to `android/`), `storePassword`, `keyAlias` (`upload`) and `keyPassword`.
3. Build: `flutter build appbundle --dart-define=PLATFORM_API_URL=https://...`. Enrol the app in Play App
   Signing; Google keeps the app signing key, you upload with this key.
4. CI: write `key.properties` and the `.jks` from secrets at build time; never store them in the repo.

Local test of a release build without the upload key (never publish it):
`ORG_GRADLE_PROJECT_allowDebugSigning=true flutter build apk` (or `-PallowDebugSigning=true` with Gradle).

## Privacy on the phone
- Saved pages for offline use are kept per account and deleted when that account signs out (all of them on a full
  sign-out); PDFs written for sharing are deleted after the share sheet takes them, and on sign-out.
- Android backup and device-to-device transfer are off (`allowBackup="false"`, `res/xml/backup_rules.xml`,
  `res/xml/data_extraction_rules.xml`): on a new phone people sign in again.
- With the app lock on, screenshots are blocked and the recent-apps preview is blank (`FLAG_SECURE`, set from
  `lib/services/screen_privacy.dart` through `MainActivity.kt`). The `school_updates` notification channel hides
  message text on a secure lock screen.
- A refused token (401) signs out only that account; the others stay.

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
