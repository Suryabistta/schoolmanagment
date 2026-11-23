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
