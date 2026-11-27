import 'package:flutter_test/flutter_test.dart';
import 'package:school_app/api/models.dart';

const date = {
  'iso': '2026-11-17',
  'ad': '17 Nov 2026',
  'bs': '1 Mangsir 2083',
  'bs_ne': '०१ मंसिर २०८३',
  'display': '17 Nov 2026 (1 Mangsir 2083 BS)',
};

void main() {
  test('ApiDate formats every mode without converting', () {
    final d = ApiDate.fromJson(date)!;
    expect(d.format(DateMode.school), date['display']);
    expect(d.format(DateMode.ad), '17 Nov 2026');
    expect(d.format(DateMode.bs), '1 Mangsir 2083 BS');
    expect(d.format(DateMode.bsNe), '०१ मंसिर २०८३');
    expect(d.dateTime, DateTime(2026, 11, 17));
    expect(ApiDate.fromJson(null), isNull);
  });

  test('a BS date carries the era in the UI language', () {
    final d = ApiDate.fromJson(date)!;
    expect(
      d.format(DateMode.bs, bsLabel: (v) => '$v वि.सं.'),
      '1 Mangsir 2083 वि.सं.',
    );
    expect(d.format(DateMode.ad, bsLabel: (v) => '$v वि.सं.'), '17 Nov 2026');
  });

  test(
    'defaulters: a paging server sends page and last page; an older one does not',
    () {
      final paged = DefaultersList.fromJson({
        'total': 'रु 8,000.00',
        'count': 120,
        'students': [
          {'student_id': 1, 'name': 'Aarav Sharma', 'class': 'Grade 10 – A'},
        ],
        'page': 1,
        'last_page': 3,
      });
      expect(paged.paged, isTrue);
      expect(paged.hasMore, isTrue);
      expect(paged.count, 120);

      final old = DefaultersList.fromJson({
        'total': 'रु 8,000.00',
        'count': 2,
        'students': [
          {'student_id': 1, 'name': 'Aarav Sharma', 'class': 'Grade 10 – A'},
          {'student_id': 2, 'name': 'Sita Sharma', 'class': 'Grade 6 – B'},
        ],
      });
      expect(old.paged, isFalse);
      expect(old.hasMore, isFalse);
      expect(old.matching('sita').map((d) => d.name), ['Sita Sharma']);
      expect(old.matching('grade 10').map((d) => d.name), ['Aarav Sharma']);
    },
  );

  test('fees: advance, test receipts and extra paid; all optional', () {
    final f = ChildFees.fromJson({
      'total_due': 0,
      'advance': 150000,
      'payments': [
        {
          'receipt_no': 'RC-1',
          'amount_formatted': 'रु 3,000.00',
          'method': 'qr',
          'is_test': true,
          'excess': 50000,
        },
        {'receipt_no': 'RC-2', 'amount_formatted': 'रु 500.00'},
      ],
    });
    // No advance_formatted: written like the server writes money.
    expect(f.advanceText, 'रु 1,500.00');
    expect(f.payments[0].isTest, isTrue);
    expect(f.payments[0].excess, 50000);
    expect(f.payments[0].method, 'qr');
    expect(f.payments[1].isTest, isFalse);
    expect(f.payments[1].excess, 0);

    final older = ChildFees.fromJson({'total_due': 0});
    expect(older.advance, 0);
  });

  test('formatPaisa groups like the school (lakh) and keeps paisa', () {
    expect(formatPaisa(0), 'रु 0.00');
    expect(formatPaisa(50005), 'रु 500.05');
    expect(formatPaisa(12345600), 'रु 1,23,456.00');
    expect(formatPaisa(1234567800), 'रु 1,23,45,678.00');
    expect(formatPaisa(-150000), 'रु -1,500.00');
  });

  test('a withheld result names the elective groups still to choose', () {
    final r = TermResult.fromJson({
      'term': 'First Terminal',
      'grade': '–',
      'gpa': null,
      'withheld': true,
      'missing_electives': ['Optional I', ''],
    });
    expect(r.withheld, isTrue);
    expect(r.missingElectives, ['Optional I']);
    expect(TermResult.fromJson({'term': 'x'}).withheld, isFalse);
  });

  test('Paginated parses meta and categories', () {
    final p = Paginated.fromJson({
      'data': [
        {
          'slug': 'exam',
          'title': 'Exam routine',
          'is_pinned': true,
          'published_at': date,
          'expires_at': null,
          'category': {'slug': 'exams', 'name': 'Exams'},
        },
      ],
      'meta': {'current_page': 1, 'last_page': 3, 'total': 31},
      'categories': [
        {'slug': 'exams', 'name': 'Exams'},
        {'name': 'no slug'},
      ],
    }, Notice.fromJson);
    expect(p.items.single.title, 'Exam routine');
    expect(p.items.single.isPinned, isTrue);
    expect(p.items.single.expiresAt, isNull);
    expect(p.items.single.category!.name, 'Exams');
    expect(p.hasMore, isTrue);
    expect(p.total, 31);
    expect(p.categories.map((c) => c.slug), ['exams']);
  });

  test('School parses colours, modules and push topics', () {
    final s = School.fromJson({
      'name': 'Everest Academy',
      'name_ne': 'एभरेस्ट एकेडेमी',
      'established_year': 2050,
      'colors': {'primary': '#1d4ed8', 'secondary': null, 'accent': null},
      'contact': {'phone': '01-5550000', 'email': ''},
      'social': [
        {'platform': 'facebook', 'url': 'https://facebook.com/x'},
        {'platform': 'x', 'url': null},
      ],
      'modules': ['notices', 'news'],
      'push': {
        'topics': {
          'notices': 'school-12-notices',
          'announcements': 'school-12-announcements',
        },
      },
    });
    expect(s.nameNe, 'एभरेस्ट एकेडेमी');
    expect(s.primaryColor, '#1d4ed8');
    expect(s.contact.phone, '01-5550000');
    expect(s.contact.email, isNull);
    expect(s.social, hasLength(1));
    expect(s.has('news'), isTrue);
    expect(s.has('gallery'), isFalse);
    expect(s.pushTopics['announcements'], 'school-12-announcements');
    expect(School.fromJson({'push': null}).pushTopics, isEmpty);
  });

  test('Event with albums, album items and home data', () {
    final e = SchoolEvent.fromJson({
      'slug': 'sports',
      'title': 'Sports day',
      'is_cancelled': false,
      'starts_at': {...date, 'iso': '2026-12-01T10:00:00+05:45'},
      'albums': [
        {'slug': 'a', 'title': 'Photos', 'items_count': 4},
      ],
    });
    expect(e.albums.single.itemsCount, 4);
    expect(e.startsAt!.dateTime, isNotNull);

    final a = Album.fromJson({
      'slug': 'a',
      'title': 'A',
      'items': [
        {
          'type': 'video',
          'url': 'https://youtu.be/x',
          'embed_url': 'https://www.youtube.com/embed/x',
        },
        {
          'type': 'image',
          'url': 'https://s/1.jpg',
          'thumb_url': 'https://s/1t.jpg',
        },
      ],
    });
    expect(a.items.first.isVideo, isTrue);
    expect(a.items.last.thumbUrl, 'https://s/1t.jpg');

    final h = HomeData.fromJson({
      'notices': [],
      'news': [
        {'slug': 'n', 'title': 'N', 'is_featured': 1},
      ],
      'events': [],
    });
    expect(h.news.single.isFeatured, isTrue);
  });

  test('InquiryResult and DirectorySchool', () {
    final r = InquiryResult.fromJson({
      'data': {'reference': 'ADM-2083-0001', 'message': 'Thanks'},
    });
    expect(r.reference, 'ADM-2083-0001');
    final d = DirectorySchool.fromJson({
      'code': 'everest',
      'name': 'Everest',
      'api_url': 'https://everest.edu.np/api/v1',
    });
    expect(d.apiUrl, endsWith('/api/v1'));
  });
}
