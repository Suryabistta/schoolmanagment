import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../api/models.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/common.dart';
import '../../widgets/ui.dart';
import 'feature_screens.dart' show portalLoad;

/// The student's digital ID card. The QR is drawn on the phone from a cached signed link,
/// so it still shows at the gate without internet.
class IdCardScreen extends StatelessWidget {
  const IdCardScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.idCardTitle),
      body: LoadView<StudentIdCard>(
        load: () => portalLoad(context, (c) => c.idCard(student: studentId)),
        builder: (context, card) => ListView(
          padding: listPadding(
            context,
            top: 12,
          ).add(const EdgeInsets.symmetric(horizontal: 20)),
          children: [
            Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 360),
                child: _Card(card),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Icon(
                  Icons.verified_user_outlined,
                  size: 18,
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l.idCardScan,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Card extends StatelessWidget {
  const _Card(this.c);
  final StudentIdCard c;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    final t = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final brand = scheme.primary;
    return Card(
      key: const Key('id-card'),
      clipBehavior: Clip.antiAlias,
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      color: Colors.white, // a card, not a themed surface: same in dark mode
      child: Column(
        children: [
          // Header band with the school name.
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 14),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [brand, Color.lerp(brand, Colors.black, 0.25)!],
              ),
            ),
            child: Column(
              children: [
                Text(
                  c.school ?? '',
                  textAlign: TextAlign.center,
                  style: t.titleMedium?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  l.idCardTitle.toUpperCase(),
                  style: t.labelSmall?.copyWith(
                    color: Colors.white70,
                    letterSpacing: 2,
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 8),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _Photo(c, brand: brand),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        c.name,
                        style: t.titleLarge?.copyWith(
                          color: Colors.black87,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      if (c.nameNp != null)
                        Text(
                          c.nameNp!,
                          style: t.bodyMedium?.copyWith(color: Colors.black87),
                        ),
                      const SizedBox(height: 6),
                      if (c.classLabel.isNotEmpty)
                        Text(
                          c.classLabel,
                          style: t.titleSmall?.copyWith(color: brand),
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 6),
            child: Wrap(
              spacing: 18,
              runSpacing: 8,
              children: [
                if (c.admissionNo != null)
                  _Field(l.idCardAdmissionNo, c.admissionNo!),
                if (c.rollNo != null) _Field(l.idCardRoll, '${c.rollNo}'),
                if (c.bloodGroup != null)
                  _Field(l.idCardBlood, c.bloodGroup!, color: Colors.red[700]),
                if (c.guardianPhone != null)
                  _Field(l.idCardEmergency, c.guardianPhone!),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (c.qrUrl.isNotEmpty)
            QrImageView(
              key: const Key('id-card-qr'),
              data: c.qrUrl,
              size: 176,
              padding: EdgeInsets.zero,
              backgroundColor: Colors.white,
              semanticsLabel: l.idCardScan,
              eyeStyle: const QrEyeStyle(
                eyeShape: QrEyeShape.square,
                color: Colors.black,
              ),
              dataModuleStyle: const QrDataModuleStyle(
                dataModuleShape: QrDataModuleShape.square,
                color: Colors.black,
              ),
            ),
          const SizedBox(height: 14),
          Container(
            width: double.infinity,
            color: brand.withValues(alpha: 0.08),
            padding: const EdgeInsets.symmetric(vertical: 10),
            child: Text(
              c.year == null ? '' : l.idCardValid(c.year!),
              textAlign: TextAlign.center,
              style: t.labelLarge?.copyWith(
                color: brand,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Photo extends StatelessWidget {
  const _Photo(this.c, {required this.brand});
  final StudentIdCard c;
  final Color brand;

  @override
  Widget build(BuildContext context) {
    final initial = Container(
      color: brand.withValues(alpha: 0.12),
      alignment: Alignment.center,
      child: Text(
        c.name.isEmpty ? '?' : c.name.characters.first,
        style: TextStyle(
          fontSize: 34,
          fontWeight: FontWeight.w800,
          color: brand,
        ),
      ),
    );
    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: SizedBox(
        width: 84,
        height: 104,
        child: c.photoUrl == null
            ? initial
            : Image.network(
                c.photoUrl!,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => initial,
              ),
      ),
    );
  }
}

class _Field extends StatelessWidget {
  const _Field(this.label, this.value, {this.color});
  final String label, value;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(label, style: t.labelSmall?.copyWith(color: Colors.black54)),
        Text(
          value,
          style: t.titleSmall?.copyWith(
            color: color ?? Colors.black87,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}
