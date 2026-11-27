import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/services/link_safety.dart';

void main() {
  const schools = {'everest.edu.np', 'hvs.edu.np'};

  test('a saved school\'s https pages open (www. or not)', () {
    expect(
      safeNotificationLink('https://everest.edu.np/forms/fair', schools),
      Uri.parse('https://everest.edu.np/forms/fair'),
    );
    expect(
      safeNotificationLink('https://www.everest.edu.np/x', schools),
      isNotNull,
    );
    expect(safeNotificationLink(' https://HVS.edu.np/ ', schools), isNotNull);
  });

  test('other sites, plain http and odd schemes do not open', () {
    for (final url in [
      'https://forms.example/fair',
      'https://everest.edu.np.evil.example/x',
      'https://everest.edu.np@evil.example/x',
      'http://everest.edu.np/x',
      'intent://scan/#Intent;scheme=zxing;end',
      'javascript:alert(1)',
      'file:///sdcard/a.pdf',
      'tel:',
      'not a link',
      null,
    ]) {
      expect(safeNotificationLink(url, schools), isNull, reason: '$url');
    }
  });

  test('phone and mail links open, and the question names where they go', () {
    final tel = safeNotificationLink('tel:+977-1-4412345', schools)!;
    final mail = safeNotificationLink('mailto:office@everest.edu.np', schools)!;
    expect(linkDestination(tel), '+977-1-4412345');
    expect(linkDestination(mail), 'office@everest.edu.np');
    expect(
      linkDestination(
        safeNotificationLink('https://WWW.Everest.edu.np/x?y=1', schools)!,
      ),
      'www.everest.edu.np',
    );
  });
}
