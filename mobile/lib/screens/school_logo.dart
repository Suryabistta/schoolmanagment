import 'package:flutter/material.dart';

import '../api/models.dart';
import '../theme/app_theme.dart';
import '../widgets/common.dart';

/// "Kanchanjunga English Secondary School" → "KESS": up to four initials, for a school
/// without a logo.
String schoolInitials(String name) {
  const skip = {'of', 'the', 'and', '&', '-'};
  final letters = name
      .split(RegExp(r'\s+'))
      .where((w) => w.isNotEmpty && !skip.contains(w.toLowerCase()))
      .map((w) => w.characters.first.toUpperCase())
      .take(4)
      .join();
  return letters.isEmpty ? '?' : letters;
}

/// School logo (or its initials) at a fixed size. Decorative: the school's name is always
/// written next to it.
class SchoolLogo extends StatelessWidget {
  const SchoolLogo({
    super.key,
    required this.school,
    this.size = 52,
    this.onBrand = false,
  });
  final School school;
  final double size;

  /// True when drawn on a brand-coloured surface.
  final bool onBrand;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final logo = school.logoUrl ?? school.iconUrl;
    // On the white tile the deep brand reads in light and dark mode alike.
    final ink = onBrand ? AppTheme.deepBrandFor(school) : scheme.primary;
    return ExcludeSemantics(
      child: Container(
        width: size,
        height: size,
        padding: EdgeInsets.all(size * 0.1),
        decoration: BoxDecoration(
          color: onBrand ? Colors.white : scheme.primary.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(size * 0.28),
        ),
        child: logo != null
            ? NetImage(
                logo,
                fit: BoxFit.contain,
                cacheWidth: (size * 3).round(),
              )
            : Center(
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Text(
                    schoolInitials(school.name),
                    textScaler: TextScaler.noScaling,
                    style: TextStyle(
                      color: ink,
                      fontSize: size * 0.34,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.5,
                      height: 1,
                    ),
                  ),
                ),
              ),
      ),
    );
  }
}

/// Logo, name and tagline. Used on About.
class SchoolHeader extends StatelessWidget {
  const SchoolHeader({super.key, required this.school});
  final School school;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          SchoolLogo(school: school),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  school.name,
                  style: t.titleMedium,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if (school.tagline != null && school.tagline!.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    school.tagline!,
                    style: t.bodySmall,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}
