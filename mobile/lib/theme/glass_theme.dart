import 'dart:ui' show lerpDouble;

import 'package:flutter/material.dart';

/// Glassmorphism tokens: background gradient, frosted surface tint, border, blur.
///
/// Text sits on frosted surfaces over a deep gradient, so it is always light text on a dark
/// backdrop. Gradient stops are chosen so white text keeps WCAG AA contrast (>= 4.5:1) even
/// after the white surface tint is blended in.
///
/// [reduced] swaps blur for solid translucent surfaces: used on request (Settings) or when the
/// device asks for reduced motion/effects. Blur is also capped by convention: only the app bar,
/// the bottom navigation and at most one header card per screen blur; list cards never do.
@immutable
class GlassTheme extends ThemeExtension<GlassTheme> {
  const GlassTheme({
    required this.gradient,
    required this.tint,
    required this.border,
    required this.solid,
    this.blur = 20,
    this.radius = 20,
    this.reduced = false,
  });

  /// Deep Himalayan blue to Nepal crimson.
  static const lightGradient = [Color(0xFF1E40AF), Color(0xFF1E3A8A), Color(0xFF9F1239)];
  static const darkGradient = [Color(0xFF020617), Color(0xFF0F1E4A), Color(0xFF4C0519)];

  /// Warm gold accent (marigold) for icons, selection and focus; readable on the blue backdrop.
  static const accent = Color(0xFFFFC857);

  /// Nepal crimson for primary actions (white text contrast about 6:1).
  static const crimson = Color(0xFFB4123A);

  factory GlassTheme.forBrightness(Brightness b, {bool reduced = false, Color? brand}) {
    final dark = b == Brightness.dark;
    final stops = [...(dark ? darkGradient : lightGradient)];
    // A school colour may lead the gradient when it is dark enough to keep white text readable.
    if (!dark && brand != null && brand.computeLuminance() < 0.12) stops[0] = brand;
    return GlassTheme(
      gradient: stops,
      tint: Colors.white.withValues(alpha: dark ? 0.10 : 0.14),
      border: Colors.white.withValues(alpha: dark ? 0.18 : 0.26),
      solid: (dark ? const Color(0xFF0F172A) : const Color(0xFF1E3A8A)).withValues(alpha: 0.94),
      reduced: reduced,
    );
  }

  static GlassTheme of(BuildContext context) {
    final theme = Theme.of(context);
    return theme.extension<GlassTheme>() ?? GlassTheme.forBrightness(theme.brightness);
  }

  final List<Color> gradient;
  final Color tint;
  final Color border;

  /// Surface colour used instead of blur when [reduced].
  final Color solid;
  final double blur;
  final double radius;
  final bool reduced;

  Color get surface => reduced ? solid : tint;

  LinearGradient get backgroundGradient =>
      LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: gradient, stops: const [0, 0.55, 1]);

  @override
  GlassTheme copyWith({List<Color>? gradient, Color? tint, Color? border, Color? solid, double? blur, double? radius, bool? reduced}) =>
      GlassTheme(
        gradient: gradient ?? this.gradient,
        tint: tint ?? this.tint,
        border: border ?? this.border,
        solid: solid ?? this.solid,
        blur: blur ?? this.blur,
        radius: radius ?? this.radius,
        reduced: reduced ?? this.reduced,
      );

  @override
  GlassTheme lerp(GlassTheme? other, double t) {
    if (other == null) return this;
    return GlassTheme(
      gradient: [for (var i = 0; i < gradient.length; i++) Color.lerp(gradient[i], other.gradient[i], t)!],
      tint: Color.lerp(tint, other.tint, t)!,
      border: Color.lerp(border, other.border, t)!,
      solid: Color.lerp(solid, other.solid, t)!,
      blur: lerpDouble(blur, other.blur, t)!,
      radius: lerpDouble(radius, other.radius, t)!,
      reduced: t < 0.5 ? reduced : other.reduced,
    );
  }
}
