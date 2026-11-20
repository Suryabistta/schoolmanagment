import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/l10n/app_localizations.dart';
import 'package:school_app/services/validators.dart';

void main() {
  test('Nepali phone numbers', () {
    expect(NepalPhone.normalize('9841234567'), '9841234567');
    expect(NepalPhone.normalize('+977 984-123-4567'), '9841234567');
    expect(NepalPhone.normalize('00977 9712345678'), '9712345678');
    expect(NepalPhone.normalize('01-5550000'), '015550000');
    expect(NepalPhone.normalize('15550000'), '015550000');
    expect(NepalPhone.normalize('9512345678'), isNull);
    expect(NepalPhone.normalize('12345'), isNull);
    expect(NepalPhone.normalize('98412345'), isNull);
  });

  test('form validators (English)', () {
    final l = lookupAppLocalizations(const Locale('en'));
    final v = Validators(l);
    expect(v.required(' ', l.nameRequired), 'Name is required.');
    expect(v.required('Ram', l.nameRequired), isNull);
    expect(v.phone(''), l.phoneRequired);
    expect(v.phone('', required: false), isNull);
    expect(v.phone('9801234567'), isNull);
    expect(v.phone('5551234'), l.phoneInvalid);
    expect(v.email(''), isNull);
    expect(v.email('', required: true), l.emailRequired);
    expect(v.email('a@b.np'), isNull);
    expect(v.email('nope'), l.emailInvalid);
  });

  test('form validators speak Nepali', () {
    final v = Validators(lookupAppLocalizations(const Locale('ne')));
    expect(v.phone(''), 'फोन नम्बर आवश्यक छ।');
    expect(v.email('nope'), 'सही इमेल ठेगाना लेख्नुहोस्।');
  });
}
