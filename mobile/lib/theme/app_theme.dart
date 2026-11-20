import 'package:flutter/material.dart';

import '../api/models.dart';
import 'glass_theme.dart';

class AppTheme {
  static Color? parseHex(String? hex) {
    if (hex == null) return null;
    var h = hex.trim().replaceFirst('#', '');
    if (h.length == 3) h = h.split('').map((c) => '$c$c').join();
    if (h.length != 6) return null;
    final v = int.tryParse(h, radix: 16);
    return v == null ? null : Color(0xFF000000 | v);
  }

  /// Glass theme for [brightness]. Content is always light-on-dark glass, so the Material
  /// colour scheme is dark in both modes; light mode differs by a brighter, more vivid gradient.
  static ThemeData build(School? school, {Brightness brightness = Brightness.light, bool reduced = false}) {
    final glass = GlassTheme.forBrightness(brightness, reduced: reduced, brand: parseHex(school?.primaryColor));
    const onGlass = Colors.white;
    final scheme = ColorScheme.fromSeed(seedColor: const Color(0xFF1E3A8A), brightness: Brightness.dark).copyWith(
      primary: GlassTheme.accent,
      onPrimary: const Color(0xFF1A1300),
      secondary: GlassTheme.crimson,
      onSecondary: Colors.white,
      surface: glass.solid.withValues(alpha: 1),
      onSurface: onGlass,
      onSurfaceVariant: Colors.white.withValues(alpha: 0.82),
      outline: Colors.white.withValues(alpha: 0.72),
      outlineVariant: glass.border,
      error: const Color(0xFFFFB4AB),
      primaryContainer: Colors.white.withValues(alpha: 0.18),
      onPrimaryContainer: onGlass,
      surfaceContainerHighest: Colors.white.withValues(alpha: 0.12),
    );
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(glass.radius), side: BorderSide(color: glass.border));
    final input = OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: glass.border));
    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      extensions: [glass],
      scaffoldBackgroundColor: Colors.transparent,
      canvasColor: Colors.transparent,
      appBarTheme: const AppBarTheme(backgroundColor: Colors.transparent, foregroundColor: onGlass, elevation: 0, scrolledUnderElevation: 0, surfaceTintColor: Colors.transparent),
      cardTheme: CardThemeData(color: glass.surface, elevation: 0, shape: shape, margin: const EdgeInsets.all(4)),
      dialogTheme: DialogThemeData(backgroundColor: glass.solid.withValues(alpha: 1), shape: shape),
      listTileTheme: const ListTileThemeData(textColor: onGlass, iconColor: onGlass),
      dividerTheme: DividerThemeData(color: glass.border),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white.withValues(alpha: 0.10),
        border: input,
        enabledBorder: input,
        focusedBorder: input.copyWith(borderSide: const BorderSide(color: GlassTheme.accent, width: 2)),
        labelStyle: TextStyle(color: Colors.white.withValues(alpha: 0.85)),
        hintStyle: TextStyle(color: Colors.white.withValues(alpha: 0.65)),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: GlassTheme.crimson,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          minimumSize: const Size(48, 48),
        ),
      ),
      textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(foregroundColor: GlassTheme.accent)),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: onGlass,
          side: BorderSide(color: glass.border),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          minimumSize: const Size(48, 48),
        ),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: Colors.white.withValues(alpha: 0.10),
        selectedColor: GlassTheme.accent,
        labelStyle: const TextStyle(color: onGlass),
        secondaryLabelStyle: const TextStyle(color: Color(0xFF1A1300)),
        side: BorderSide(color: glass.border),
        checkmarkColor: const Color(0xFF1A1300),
      ),
      tabBarTheme: TabBarThemeData(
        labelColor: onGlass,
        unselectedLabelColor: Colors.white.withValues(alpha: 0.75),
        indicatorColor: GlassTheme.accent,
        dividerColor: Colors.transparent,
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Colors.transparent,
        surfaceTintColor: Colors.transparent,
        indicatorColor: Colors.white.withValues(alpha: 0.22),
        iconTheme: WidgetStateProperty.all(const IconThemeData(color: onGlass)),
        labelTextStyle: WidgetStateProperty.all(const TextStyle(color: onGlass, fontSize: 12, fontWeight: FontWeight.w600)),
      ),
      snackBarTheme: SnackBarThemeData(behavior: SnackBarBehavior.floating, backgroundColor: glass.solid.withValues(alpha: 1), contentTextStyle: const TextStyle(color: onGlass)),
      progressIndicatorTheme: const ProgressIndicatorThemeData(color: GlassTheme.accent),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? const Color(0xFF1A1300) : Colors.white),
        trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? GlassTheme.accent : Colors.white.withValues(alpha: 0.25)),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? GlassTheme.accent : Colors.transparent),
        checkColor: WidgetStateProperty.all(const Color(0xFF1A1300)),
        side: const BorderSide(color: onGlass, width: 1.5),
      ),
    );
  }
}
