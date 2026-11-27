import 'package:flutter/foundation.dart';

/// Where uncaught errors go: `(error, stack)`. There is no crash-reporting SDK; plug one in
/// here (after agreeing on it) instead of adding handlers elsewhere.
typedef ErrorSink = void Function(Object error, StackTrace? stack);

/// Catches errors nothing else handled, so they are logged instead of lost:
/// - framework errors (build, layout, paint, gestures) via [FlutterError.onError], still
///   shown as usual (red screen in debug, console and logcat);
/// - errors from async code and platform callbacks via [PlatformDispatcher.onError],
///   marked as handled so the app keeps running.
void installErrorHandlers({ErrorSink? report}) {
  final sink = report ?? logUncaughtError;
  FlutterError.onError = (details) {
    FlutterError.presentError(details);
    sink(details.exception, details.stack);
  };
  PlatformDispatcher.instance.onError = (error, stack) {
    sink(error, stack);
    return true;
  };
}

/// Default [ErrorSink]: one line plus the stack in the console / logcat.
void logUncaughtError(Object error, StackTrace? stack) {
  debugPrint('Uncaught error: $error');
  if (stack != null) debugPrint('$stack');
}
