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
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  Icons.verified_user_outlined,
                  size: 18,
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    card.qrUrl.isEmpty
                        ? l.idCardScan
                        : '${l.idCardScan} ${l.idCardTapQr}',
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
          // Details on the left, a small QR bottom-right like a printed card.
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 6, 16, 14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Expanded(
                  child: Wrap(
                    spacing: 18,
                    runSpacing: 8,
                    children: [
                      if (c.admissionNo != null)
                        _Field(l.idCardAdmissionNo, c.admissionNo!),
                      if (c.rollNo != null) _Field(l.idCardRoll, '${c.rollNo}'),
                      if (c.bloodGroup != null)
                        _Field(
                          l.idCardBlood,
                          c.bloodGroup!,
                          color: Colors.red[700],
                        ),
                      if (c.guardianPhone != null)
                        _Field(l.idCardEmergency, c.guardianPhone!),
                    ],
                  ),
                ),
                if (c.qrUrl.isNotEmpty) ...[
                  const SizedBox(width: 12),
                  Tooltip(
                    message: l.idCardTapQr,
                    child: InkWell(
                      key: const Key('id-card-qr-open'),
                      borderRadius: BorderRadius.circular(8),
                      onTap: () => _showLargeQr(context, c),
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        decoration: BoxDecoration(
                          border: Border.all(color: Colors.black12),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: _qr(
                          c.qrUrl,
                          size: 92,
                          key: const Key('id-card-qr'),
                        ),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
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
                // The box's long side in pixels: a portrait photo still covers it.
                cacheWidth: (104 * MediaQuery.devicePixelRatioOf(context))
                    .round(),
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

/// Black-on-white QR (scanners need the contrast, so never themed).
QrImageView _qr(String data, {required double size, Key? key}) => QrImageView(
  key: key,
  data: data,
  size: size,
  padding: EdgeInsets.zero,
  backgroundColor: Colors.white,
  eyeStyle: const QrEyeStyle(eyeShape: QrEyeShape.square, color: Colors.black),
  dataModuleStyle: const QrDataModuleStyle(
    dataModuleShape: QrDataModuleShape.square,
    color: Colors.black,
  ),
);

/// The QR large on white for the guard's scanner; tap anywhere to close.
Future<void> _showLargeQr(BuildContext context, StudentIdCard c) {
  final l = AppLocalizations.of(context);
  // Screen width minus the dialog's 16px margins and 24px padding on each side, so the
  // square QR is never squeezed narrower than its height.
  final size = (MediaQuery.sizeOf(context).width - 80).clamp(200.0, 320.0);
  return showDialog<void>(
    context: context,
    builder: (ctx) => GestureDetector(
      onTap: () => Navigator.pop(ctx),
      child: Dialog(
        key: const Key('id-card-qr-large'),
        insetPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                c.name,
                textAlign: TextAlign.center,
                style: Theme.of(
                  ctx,
                ).textTheme.titleMedium?.copyWith(color: Colors.black87),
              ),
              if (c.classLabel.isNotEmpty)
                Text(
                  c.classLabel,
                  style: Theme.of(
                    ctx,
                  ).textTheme.bodySmall?.copyWith(color: Colors.black54),
                ),
              const SizedBox(height: 16),
              Semantics(
                label: l.idCardScan,
                child: _qr(c.qrUrl, size: size),
              ),
            ],
          ),
        ),
      ),
    ),
  );
}
