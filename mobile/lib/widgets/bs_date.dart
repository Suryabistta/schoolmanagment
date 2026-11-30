import 'package:flutter/material.dart';
import 'package:nepali_date_picker/nepali_date_picker.dart' as np;
import 'package:nepali_utils/nepali_utils.dart';

/// Bikram Sambat date helpers for forms: pick in a BS calendar, keep sending AD dates to the API.

bool _nepali(BuildContext context) =>
    Localizations.localeOf(context).languageCode == 'ne';

/// "7 Mangsir 2083" / "७ मंसिर २०८३".
String bsDateLabel(BuildContext context, DateTime date) {
  final lang = _nepali(context) ? Language.nepali : Language.english;
  return NepaliDateFormat('d MMMM yyyy', lang).format(date.toNepaliDateTime());
}

final _bsPattern = RegExp(
  r'^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T](\d{1,2}:\d{2}))?$',
);

/// A BS date as the portal API sends it ("2083-08-05", or "2083-08-05 10:00") in words:
/// "5 Mangsir 2083" / "५ मंसिर २०८३", with the time after a comma. [pattern] picks parts,
/// e.g. 'd' or 'MMMM' for a calendar chip. Anything else (empty, already words) comes back
/// unchanged, so it is safe on any date field.
String bsText(
  BuildContext context,
  String? value, {
  String pattern = 'd MMMM yyyy',
}) {
  if (value == null) return '';
  final m = _bsPattern.firstMatch(value.trim());
  if (m == null) return value;
  final lang = _nepali(context) ? Language.nepali : Language.english;
  final date = NepaliDateTime(
    int.parse(m[1]!),
    int.parse(m[2]!),
    int.parse(m[3]!),
  );
  final text = NepaliDateFormat(pattern, lang).format(date);
  return m[4] == null ? text : '$text, ${m[4]}';
}

/// "7 Mangsir 2083 (23 Nov 2026)" — BS first, AD for reference.
String bsWithAd(BuildContext context, DateTime date) =>
    '${bsDateLabel(context, date)} (${MaterialLocalizations.of(context).formatMediumDate(date)})';

Future<DateTime?> pickBsDate(
  BuildContext context, {
  required DateTime first,
  required DateTime last,
  DateTime? initial,
}) async {
  NepaliUtils(_nepali(context) ? Language.nepali : Language.english);
  final picked = await np.showNepaliDatePicker(
    context: context,
    firstDate: first.toNepaliDateTime(),
    lastDate: last.toNepaliDateTime(),
    initialDate: (initial ?? DateTime.now()).toNepaliDateTime(),
  );
  return picked?.toDateTime();
}

Future<DateTimeRange?> pickBsRange(
  BuildContext context, {
  required DateTime first,
  required DateTime last,
  DateTimeRange? initial,
}) async {
  NepaliUtils(_nepali(context) ? Language.nepali : Language.english);
  final picked = await np.showNepaliDateRangePicker(
    context: context,
    firstDate: first.toNepaliDateTime(),
    lastDate: last.toNepaliDateTime(),
    initialDateRange: initial == null
        ? null
        : DateTimeRange(
            start: initial.start.toNepaliDateTime(),
            end: initial.end.toNepaliDateTime(),
          ),
  );
  return picked == null
      ? null
      : DateTimeRange(
          start: picked.start.toDateTime(),
          end: picked.end.toDateTime(),
        );
}
