import '../l10n/app_localizations.dart';

/// Mirrors App\Rules\NepalPhone on the server.
/// Mobile: 96/97/98 + 8 digits. Landline: 0 + area code + number (9-10 digits).
/// Spaces, dashes, dots, brackets and a +977 / 00977 / 977 prefix are allowed.
class NepalPhone {
  static final _strip = RegExp(r'[\s\-().]');
  static final _country = RegExp(r'^(\+977|00977|977)(?=\d{8,10}$)');
  static final _mobile = RegExp(r'^9[678]\d{8}$');
  static final _landline = RegExp(r'^0\d{8,9}$');
  static final _landlineNoZero = RegExp(r'^[1-9]\d{7,8}$');

  /// Digits only without country code, or null if not a valid Nepali number.
  static String? normalize(String value) {
    var digits = value.trim().replaceAll(_strip, '');
    digits = digits.replaceFirst(_country, '');
    if (_mobile.hasMatch(digits)) return digits;
    if (_landline.hasMatch(digits)) return digits;
    if (_landlineNoZero.hasMatch(digits) && !digits.startsWith('9')) {
      return '0$digits';
    }
    return null;
  }

  static bool isValid(String value) => normalize(value) != null;
}

/// Form validators with messages in the current UI language.
class Validators {
  const Validators(this.l);

  final AppLocalizations l;

  static bool isBlank(String? v) => v == null || v.trim().isEmpty;

  /// [message] is shown when the value is empty, e.g. `l.nameRequired`.
  String? required(String? v, String message) => isBlank(v) ? message : null;

  String? phone(String? v, {bool required = true}) {
    if (isBlank(v)) return required ? l.phoneRequired : null;
    if (v!.length > 20) return l.phoneInvalid;
    return NepalPhone.isValid(v) ? null : l.phoneInvalid;
  }

  static final _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');

  String? email(String? v, {bool required = false}) {
    if (isBlank(v)) return required ? l.emailRequired : null;
    return _email.hasMatch(v!.trim()) ? null : l.emailInvalid;
  }
}
