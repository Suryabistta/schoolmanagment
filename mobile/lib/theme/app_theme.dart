import 'package:flutter/material.dart';

import '../api/models.dart';

/// Clean, light-first design system.
///
/// Neutral surfaces with one brand colour (the school's own colour when it is readable,
/// otherwise Nepal flag blue). Status colours are fixed so meaning never depends on the brand.
/// Rhododendron crimson marks the platform itself (sign-in logo, app icon), never a button
/// or a status: red already means absent / overdue / error here.
class AppTheme {
  static Color? parseHex(String? hex) {
    if (hex == null) return null;
    var h = hex.trim().replaceFirst('#', '');
    if (h.length == 3) h = h.split('').map((c) => '$c$c').join();
    if (h.length != 6) return null;
    final v = int.tryParse(h, radix: 16);
    return v == null ? null : Color(0xFF000000 | v);
  }

  /// Default brand: the blue of Nepal's flag. Calm, and never confused with a status.
  static const fallbackBrand = Color(0xFF003893);

  /// Nepal crimson (laliguras, the rhododendron): errors and destructive actions, and the
  /// platform's identity mark. Not a brand colour for controls.
  static const crimson = Color(0xFFC8102E);

  static const success = Color(0xFF15803D);
  static const warning = Color(0xFFB45309);
  static const info = Color(0xFF0369A1);

  static const radius = 18.0;

  /// The school colour is used as-is only when white text on it stays readable (dark enough).
  static Color brandFor(School? school) {
    final c = parseHex(school?.primaryColor);
    if (c == null || c.computeLuminance() > 0.35) return fallbackBrand;
    return c;
  }

  /// The brand for large coloured panels (the sign-in header) in light and dark mode:
  /// darkened until white body text on it passes 4.5:1.
  static Color deepBrandFor(School? school) {
    var hsl = HSLColor.fromColor(brandFor(school));
    while (hsl.toColor().computeLuminance() > 0.18 && hsl.lightness > 0.05) {
      hsl = hsl.withLightness(hsl.lightness - 0.04);
    }
    return hsl.toColor();
  }

  /// The school's accent colour (for small decorations only), or null.
  static Color? accentFor(School? school) => parseHex(school?.accentColor);

  static ThemeData build(
    School? school, {
    Brightness brightness = Brightness.light,
    bool reduced = false,
  }) {
    final dark = brightness == Brightness.dark;
    final brand = brandFor(school);
    final base = ColorScheme.fromSeed(seedColor: brand, brightness: brightness);
    final scheme = base.copyWith(
      primary: dark ? base.primary : brand,
      onPrimary: dark ? base.onPrimary : Colors.white,
      error: dark ? const Color(0xFFFFB4AB) : crimson,
      surface: dark ? const Color(0xFF16181D) : Colors.white,
      onSurface: dark ? const Color(0xFFE8EAED) : const Color(0xFF111827),
      onSurfaceVariant: dark
          ? const Color(0xFFA6ADBB)
          : const Color(0xFF5B6472),
      outline: dark ? const Color(0xFF8B93A1) : const Color(0xFF6B7280),
      outlineVariant: dark ? const Color(0xFF2A2E36) : const Color(0xFFE5E7EB),
      // The page background: a cool, iOS-like grey so white cards lift off it.
      surfaceContainerLowest: dark
          ? const Color(0xFF0E0F12)
          : const Color(0xFFF2F4F7),
      surfaceContainerLow: dark
          ? const Color(0xFF1B1E24)
          : const Color(0xFFF9FAFB),
      surfaceContainer: dark
          ? const Color(0xFF1F2229)
          : const Color(0xFFF3F4F6),
      surfaceContainerHighest: dark
          ? const Color(0xFF2A2E36)
          : const Color(0xFFEEF0F3),
    );

    final typography = Typography.material2021();
    final text = (dark ? typography.white : typography.black).apply(
      bodyColor: scheme.onSurface,
      displayColor: scheme.onSurface,
    );
    final textTheme = text.copyWith(
      // Large titles (tab roots, greeting): heavy and tight, like iOS large titles.
      headlineMedium: text.headlineMedium?.copyWith(
        fontSize: 30,
        fontWeight: FontWeight.w800,
        letterSpacing: -0.8,
        height: 1.15,
      ),
      headlineSmall: text.headlineSmall?.copyWith(
        fontWeight: FontWeight.w700,
        letterSpacing: -0.3,
      ),
      titleLarge: text.titleLarge?.copyWith(
        fontWeight: FontWeight.w700,
        letterSpacing: -0.2,
      ),
      titleMedium: text.titleMedium?.copyWith(fontWeight: FontWeight.w600),
      titleSmall: text.titleSmall?.copyWith(fontWeight: FontWeight.w600),
      bodyLarge: text.bodyLarge?.copyWith(height: 1.45),
      bodyMedium: text.bodyMedium?.copyWith(height: 1.4),
      bodySmall: text.bodySmall?.copyWith(color: scheme.onSurfaceVariant),
      labelLarge: text.labelLarge?.copyWith(fontWeight: FontWeight.w600),
    );

    final border = BorderSide(color: scheme.outlineVariant);
    // Light mode: cards float on a soft shadow with a barely-there edge; dark mode keeps a
    // visible border (shadows don't show on dark backgrounds).
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(radius),
      side: dark ? border : const BorderSide(color: Color(0x0D0F172A)),
    );
    final input = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: border,
    );
    final buttonShape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(12),
    );
    const buttonSize = Size(48, 50);
    // Component text from the same type scale (and font) as everything else.
    final buttonText = textTheme.labelLarge?.copyWith(
      fontSize: 15,
      fontWeight: FontWeight.w600,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorScheme: scheme,
      textTheme: textTheme,
      scaffoldBackgroundColor: scheme.surfaceContainerLowest,
      canvasColor: scheme.surface,
      extensions: [
        AppEffects(reduced: reduced),
        AppBrand(deep: deepBrandFor(school), accent: accentFor(school)),
      ],
      pageTransitionsTheme: reduced
          ? const PageTransitionsTheme(
              builders: {
                TargetPlatform.android: FadeForwardsPageTransitionsBuilder(),
                TargetPlatform.iOS: FadeForwardsPageTransitionsBuilder(),
              },
            )
          : const PageTransitionsTheme(
              builders: {
                TargetPlatform.android: FadeForwardsPageTransitionsBuilder(),
                TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
              },
            ),
      // iOS-style navigation bar: same colour as the page, centred compact title.
      appBarTheme: AppBarTheme(
        backgroundColor: scheme.surfaceContainerLowest,
        foregroundColor: scheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        centerTitle: true,
        titleTextStyle: textTheme.titleLarge?.copyWith(
          fontSize: 17,
          letterSpacing: -0.2,
        ),
      ),
      cardTheme: CardThemeData(
        color: scheme.surface,
        elevation: dark ? 0 : 1,
        shadowColor: const Color(0x140F172A),
        shape: shape,
        margin: EdgeInsets.zero,
        clipBehavior: Clip.antiAlias,
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: scheme.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: scheme.surface,
        surfaceTintColor: Colors.transparent,
        showDragHandle: true,
      ),
      listTileTheme: ListTileThemeData(
        iconColor: scheme.onSurfaceVariant,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16),
      ),
      dividerTheme: DividerThemeData(
        color: scheme.outlineVariant,
        thickness: 1,
        space: 1,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: scheme.surface,
        border: input,
        enabledBorder: input,
        focusedBorder: input.copyWith(
          borderSide: BorderSide(color: scheme.primary, width: 2),
        ),
        errorBorder: input.copyWith(
          borderSide: BorderSide(color: scheme.error),
        ),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 14,
        ),
        hintStyle: TextStyle(color: scheme.outline),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          shape: buttonShape,
          minimumSize: buttonSize,
          textStyle: buttonText,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: scheme.onSurface,
          side: border,
          shape: buttonShape,
          minimumSize: buttonSize,
          textStyle: buttonText,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: scheme.primary,
          textStyle: textTheme.labelLarge?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      // Selected chips are a soft tint, not a solid block: filters and the child picker
      // sit under solid brand cards and must not compete with them.
      chipTheme: ChipThemeData(
        backgroundColor: scheme.surface,
        selectedColor: Color.alphaBlend(
          scheme.primary.withValues(alpha: dark ? 0.28 : 0.12),
          scheme.surface,
        ),
        labelStyle: textTheme.labelLarge?.copyWith(
          color: scheme.onSurface,
          fontWeight: FontWeight.w500,
        ),
        secondaryLabelStyle: textTheme.labelLarge?.copyWith(
          color: scheme.primary,
          fontWeight: FontWeight.w600,
        ),
        checkmarkColor: scheme.primary,
        side: border,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        showCheckmark: false,
      ),
      tabBarTheme: TabBarThemeData(
        labelColor: scheme.primary,
        unselectedLabelColor: scheme.onSurfaceVariant,
        indicatorColor: scheme.primary,
        dividerColor: scheme.outlineVariant,
        labelStyle: textTheme.titleSmall,
        unselectedLabelStyle: textTheme.titleSmall?.copyWith(
          fontWeight: FontWeight.w500,
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: scheme.surface,
        surfaceTintColor: Colors.transparent,
        indicatorColor: scheme.primary.withValues(alpha: dark ? 0.28 : 0.12),
        height: 68,
        iconTheme: WidgetStateProperty.resolveWith(
          (s) => IconThemeData(
            color: s.contains(WidgetState.selected)
                ? scheme.primary
                : scheme.onSurfaceVariant,
          ),
        ),
        labelTextStyle: WidgetStateProperty.resolveWith(
          (s) => textTheme.labelMedium?.copyWith(
            fontSize: 12,
            fontWeight: s.contains(WidgetState.selected)
                ? FontWeight.w700
                : FontWeight.w500,
            color: s.contains(WidgetState.selected)
                ? scheme.primary
                : scheme.onSurfaceVariant,
          ),
        ),
      ),
      snackBarTheme: const SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: scheme.primary),
    );
  }
}

/// The school's colour for brand panels (sign-in header, greeting, home hero): [deep] is
/// dark enough for white text in light and dark mode; [accent] is for small touches only.
class AppBrand extends ThemeExtension<AppBrand> {
  const AppBrand({required this.deep, this.accent});

  final Color deep;
  final Color? accent;

  static AppBrand of(BuildContext context) =>
      Theme.of(context).extension<AppBrand>() ??
      const AppBrand(deep: AppTheme.fallbackBrand);

  @override
  AppBrand copyWith({Color? deep, Color? accent}) =>
      AppBrand(deep: deep ?? this.deep, accent: accent ?? this.accent);

  @override
  AppBrand lerp(AppBrand? other, double t) => other == null
      ? this
      : AppBrand(
          deep: Color.lerp(deep, other.deep, t)!,
          accent: Color.lerp(accent, other.accent, t),
        );
}

/// Visual-effects level, so widgets can drop blur on low-end phones.
class AppEffects extends ThemeExtension<AppEffects> {
  const AppEffects({required this.reduced});

  final bool reduced;

  static bool reducedOf(BuildContext context) =>
      Theme.of(context).extension<AppEffects>()?.reduced ?? false;

  @override
  AppEffects copyWith({bool? reduced}) =>
      AppEffects(reduced: reduced ?? this.reduced);

  @override
  AppEffects lerp(AppEffects? other, double t) =>
      t < 0.5 ? this : (other ?? this);
}
