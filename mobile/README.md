# School app (Flutter)

App for parents, students and school staff on the platform. It reads the school's **API v1**
(public pages and the signed-in portal, see `../docs/04-API.md`) and receives **FCM topic** push
notifications. Built for Nepal: dates come from the API already in AD and Bikram Sambat (English and
Nepali digits), money is shown as the school writes it (`रु 1,23,456.00`), phone numbers are validated as
Nepali numbers, and names show in English and Nepali.

Package `school_app`. Android application id and iOS bundle id: `np.edu.schoolapp`.

## Features
- **Central sign-in** (`POST {platform}/auth/login`): parents with phone + app PIN, staff with email +
  password (plus the authenticator code or a recovery code when two-factor sign-in is on), students with
  admission number + PIN after picking their school. One login can match several schools ("choose a
  school"), and several logins can be kept on one phone (account switcher on Profile).
- **Portal per role** (the role comes from the server with the token):
  - parents and students: Today (attendance and fees due, exam countdown, routine, homework), weekly
    routine, homework, attendance by BS month, fees with online payment (the school's eSewa / Khalti page),
    receipts and report cards as PDF, results, exam routine, ID card with QR, calendar, notices, messages
    with the class teacher, leave requests, transport, library, hostel, gate passes;
  - teachers and admins: roll call (kept on the phone when offline), marks entry, homework, class notices,
    messages with parents, leave approvals and gate passes (swipe or buttons), timetable, payslips;
  - accountants and admins: fees overview, the day's collection with deposits to approve, defaulters
    (server-side search by name or admission number, 50 at a time) with call / SMS to the guardian.
  Quick actions on the home tab are ordered per role, most used first; more than six go under "More".
- **Public school pages** for guests (school picker, then notices, news, events, gallery, admission and
  contact forms). Signed-in users reach them from Profile > School news & notices.
- **Offline**: the last good response of each screen is kept per account (see *Privacy on the phone*). The
  portal home stays available for 12 hours, so it isn't blank without internet. A saved copy shows a strip:
  "Offline: showing saved content · Updated 14:05".
- **Settings** (Profile > Settings, or More > Settings for guests): language (device / English / नेपाली),
  app lock (fingerprint, face or phone PIN, and how soon it locks again), notification channels and
  absence alerts, Appearance > Reduce visual effects, and date display (school default / AD / BS / नेपाली).
- **"Today" home-screen widget** (Android): the child's attendance, fees and next exam. With the app lock on
  it shows only the school and "open the app", never the child's name. The iOS widget needs a WidgetKit
  extension added in Xcode (not done yet).
- Only sections listed in `school.modules` (and the portal's `features`) are shown.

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
flutter build appbundle --obfuscate --split-debug-info=build/symbols \
  --dart-define=PLATFORM_API_URL=https://admin.example.com/api/v1

# White-label app for one school
flutter build appbundle --obfuscate --split-debug-info=build/symbols \
  --dart-define=PLATFORM_API_URL=https://admin.example.com/api/v1 \
  --dart-define=SCHOOL_API_URL=https://everest.edu.np/api/v1 --dart-define=SCHOOL_CODE=everest
```

Release builds are always made with `--obfuscate --split-debug-info=<dir>`: Dart class and method names are
scrambled in the app, and the symbols needed to read a stack trace go to `<dir>` instead. Keep that folder
for every version you publish (store it with the release, never in the app), and decode a trace with
`flutter symbolize -i <trace.txt> -d build/symbols/app.android-arm64.symbols`.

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
3. Build: `flutter build appbundle --obfuscate --split-debug-info=build/symbols
   --dart-define=PLATFORM_API_URL=https://...`. Enrol the app in Play App Signing; Google keeps the app
   signing key, you upload with this key.
4. CI: write `key.properties` and the `.jks` from secrets at build time; never store them in the repo.

Local test of a release build without the upload key (never publish it):
`ORG_GRADLE_PROJECT_allowDebugSigning=true flutter build apk --obfuscate --split-debug-info=build/symbols`
(or `-PallowDebugSigning=true` with Gradle).

## Privacy on the phone
- Saved pages for offline use are kept per account and deleted when that account signs out (all of them on a full
  sign-out); PDFs written for sharing are deleted after the share sheet takes them, and on sign-out.
- Android backup and device-to-device transfer are off (`allowBackup="false"`, `res/xml/backup_rules.xml`,
  `res/xml/data_extraction_rules.xml`): on a new phone people sign in again.
- With the app lock on, screenshots are blocked and the recent-apps preview is blank (`FLAG_SECURE`, set from
  `lib/services/screen_privacy.dart` through `MainActivity.kt`). The `school_updates` notification channel hides
  message text on a secure lock screen.
- A refused token (401) signs out only that account; the others stay.
- The "Today" home-screen widget hides the child's name and details while the app lock is on.
- Links that come with a notification (push `url`, the inbox's `link_url`) open only when they are https on
  a school saved on this phone, or `tel:` / `mailto:`; the app first asks, naming the site, number or address
  (`lib/services/link_safety.dart`). Other links are not shown; a tap on such a push opens the inbox.
- Gate passes: a swipe (or the button) waits 5 seconds with an Undo before it is sent.

## Errors
`lib/services/error_reporting.dart` installs `FlutterError.onError` and `PlatformDispatcher.onError` at
start-up: uncaught errors are logged (console / logcat) instead of lost, and errors from async code don't
crash the app. There is no crash-reporting SDK; if one is added later, plug it into `installErrorHandlers`.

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
- The app does not ask for notification permission at start-up. After a sign-in it says in one line what
  notifications bring and, if the user agrees, shows the system prompt (once; Settings > Notifications offers
  it again while notifications are off).
- `GET /school` returns `push.topics` (notices, news, events, announcements). The app subscribes to them,
  except channels the user turned off in Settings. `announcements` is always on. Signed-in parents also
  follow each child's private topic (absence alerts), staff their own topic (messages).
- Switching school unsubscribes from the previous school's topics.
- Android notifications use the channel `school_updates` (created in `MainActivity.kt`).
- A tap opens the right screen as the right saved account (`lib/services/deep_links.dart`): a notice, news
  or event by `slug` (only when its `api_url` belongs to a school on the phone), a conversation, a child's
  attendance or fees, or the inbox.

## Languages (gen-l10n)
UI strings live in `lib/l10n/app_en.arb` (template) and `lib/l10n/app_ne.arb`. `flutter pub get` (or any build)
regenerates `lib/l10n/app_localizations*.dart` from `l10n.yaml`. Add every new string to both ARB files.
Server content (titles, notices, `bs_ne` dates) is shown as the school wrote it.

## Look and performance
Theme and tokens are in `lib/theme/app_theme.dart`: neutral light and dark surfaces, one brand colour (the
school's own colour when white text stays readable on it, otherwise Nepal flag blue), fixed status colours
(green / amber / blue / red), and rhododendron crimson only for the platform's own mark. Shared building
blocks are in `lib/widgets/ui.dart` (`AppScaffold`, `AppCard`, `AppBottomNav`, `AppButton`, `AppGroup`,
`SectionHeader`, `StatusPill`, `StatTile` / `StatGrid`, `EmptyState`).

For low-end Android phones:
- Only the bottom navigation bar uses blur (`BackdropFilter`). **Reduce visual effects** (Settings >
  Appearance) makes it solid, stops the loading shimmer and swaps page transitions for a short fade. It starts on for
  phones with 3 GB of RAM or less and Android Go phones (`lib/services/device_profile.dart`, asked from
  `MainActivity.kt`) until the user chooses, and it is forced on while the phone asks for reduced motion.
- Images are decoded at the size they are shown (`NetImage(cacheWidth: …)`); the full-screen photo viewer
  decodes at most 2048 px on the long side.
- Long lists (inbox, messages, homework, leave, roll call, collection, defaulters) are built lazily
  (`ListView.builder`, or `LazyList` in `lib/widgets/common.dart` when they mix headers and rows).

## Project layout
```
lib/
  api/          ApiClient (HTTP, errors, offline cache) and models mirroring the API responses
  screens/      Sign-in, school picker, public pages (shell, lists, details, gallery, forms), settings
  screens/portal/  The signed-in portal: one shell per role, and the feature screens
  services/     Settings, sessions (secure storage), offline cache, push, deep links, link safety, app lock,
                screen privacy, home-screen widget, device profile, error handlers, drafts, validators
  theme/        Tokens and the Material theme
  widgets/      Shared widgets: ui.dart (cards, buttons, groups), loaders and paging (common.dart),
                skeletons, charts, BS dates, swipe rows, documents, app-lock gate, network strip
  l10n/         ARB files and generated localizations
test/           Widget and unit tests; test/support/harness.dart fakes the API (FakeApi) and the phone
                (push, fingerprint, network, widget, device memory)
```
Run `flutter analyze` and `flutter test` before every change; both must be clean.

## Notes
- `pubspec.yaml` overrides `html` to `0.15.6`: `flutter_html` 3.0.0 does not compile with `html` 0.15.7.
  Remove the override once `flutter_html` is updated.
