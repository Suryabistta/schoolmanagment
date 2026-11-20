// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'School';

  @override
  String get tabHome => 'Home';

  @override
  String get tabNotices => 'Notices';

  @override
  String get tabEvents => 'Events';

  @override
  String get tabNews => 'News';

  @override
  String get tabMore => 'More';

  @override
  String get gallery => 'Gallery';

  @override
  String get admissionInquiry => 'Admission inquiry';

  @override
  String get contactSchool => 'Contact the school';

  @override
  String get aboutContactDetails => 'About & contact details';

  @override
  String get settings => 'Settings';

  @override
  String get latestNotices => 'Latest notices';

  @override
  String get upcomingEvents => 'Upcoming events';

  @override
  String get seeAll => 'See all';

  @override
  String get noCurrentNotices => 'No current notices.';

  @override
  String get noUpcomingEvents => 'No upcoming events.';

  @override
  String get noNewsYet => 'No news yet.';

  @override
  String get aboutContact => 'About & contact';

  @override
  String established(String year) {
    return 'Established $year';
  }

  @override
  String get openInMaps => 'Open in maps';

  @override
  String get call => 'Call';

  @override
  String get admissions => 'Admissions';

  @override
  String get officeHours => 'Office hours';

  @override
  String get changeSchool => 'Change school';

  @override
  String get changeSchoolQuestion => 'Change school?';

  @override
  String get changeSchoolWarning =>
      'You will stop getting notifications from this school.';

  @override
  String get cancel => 'Cancel';

  @override
  String get change => 'Change';

  @override
  String get notifications => 'Notifications';

  @override
  String get pushNotSetUp => 'Notifications are not set up in this build.';

  @override
  String get pushNotSent => 'This school does not send notifications.';

  @override
  String get alwaysOn => 'Always on';

  @override
  String get channelAnnouncements => 'Announcements (closures, emergencies)';

  @override
  String get showDatesIn => 'Show dates in';

  @override
  String get dateSchool => 'School\'s default';

  @override
  String get dateAd => 'AD (English)';

  @override
  String get dateBs => 'BS (Bikram Sambat)';

  @override
  String get dateBsNe => 'BS in Nepali (वि.सं.)';

  @override
  String get language => 'Language';

  @override
  String get languageSystem => 'Device language';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageNepali => 'नेपाली';

  @override
  String get cancelled => 'Cancelled';

  @override
  String itemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count items',
      one: '1 item',
    );
    return '$_temp0';
  }

  @override
  String get searchNotices => 'Search notices';

  @override
  String get noNoticesFound => 'No notices found.';

  @override
  String get searchNews => 'Search news';

  @override
  String get noNewsFound => 'No news found.';

  @override
  String get upcoming => 'Upcoming';

  @override
  String get past => 'Past';

  @override
  String get noPastEvents => 'No past events.';

  @override
  String get openOnWebsite => 'Open on website';

  @override
  String get notice => 'Notice';

  @override
  String validUntil(String date) {
    return 'Valid until $date';
  }

  @override
  String get pinned => 'Pinned';

  @override
  String get expired => 'Expired';

  @override
  String get openAttachment => 'Open attachment (PDF)';

  @override
  String get event => 'Event';

  @override
  String until(String date) {
    return 'Until $date';
  }

  @override
  String get photos => 'Photos';

  @override
  String get noAlbumsYet => 'No albums yet.';

  @override
  String get album => 'Album';

  @override
  String get albumEmpty => 'This album is empty.';

  @override
  String get sent => 'Sent';

  @override
  String sentReference(String message, String reference) {
    return '$message\n\nReference: $reference';
  }

  @override
  String get ok => 'OK';

  @override
  String get consentRequired =>
      'Please agree that the school may contact you about this inquiry.';

  @override
  String admissionIntro(String school) {
    return 'Ask $school about admission. The office will contact you.';
  }

  @override
  String get theSchool => 'the school';

  @override
  String get guardianName => 'Parent or guardian\'s name *';

  @override
  String get studentName => 'Student\'s name *';

  @override
  String get phoneRequiredLabel => 'Phone *';

  @override
  String get phone => 'Phone';

  @override
  String get phoneHint => '98XXXXXXXX';

  @override
  String get email => 'Email';

  @override
  String get applyingGrade => 'Applying for grade *';

  @override
  String get applyingGradeHint => 'e.g. Grade 5, Class 11 Science';

  @override
  String get previousSchool => 'Previous school';

  @override
  String get message => 'Message';

  @override
  String get messageRequiredLabel => 'Message *';

  @override
  String get consentLabel =>
      'I agree that the school may contact me about this inquiry.';

  @override
  String get sendInquiry => 'Send inquiry';

  @override
  String get phoneOrEmailRequired =>
      'Give a phone number or an email address so we can reply.';

  @override
  String get yourName => 'Your name *';

  @override
  String get subject => 'Subject *';

  @override
  String get messageTooShort => 'Message must be at least 10 characters.';

  @override
  String get sendMessage => 'Send message';

  @override
  String get nameRequired => 'Name is required.';

  @override
  String get studentNameRequired => 'Student\'s name is required.';

  @override
  String get gradeRequired => 'Grade is required.';

  @override
  String get subjectRequired => 'Subject is required.';

  @override
  String get messageRequired => 'Message is required.';

  @override
  String get phoneRequired => 'Phone number is required.';

  @override
  String get phoneInvalid =>
      'Enter a Nepali mobile (e.g. 9841234567) or landline number (e.g. 01-5550000).';

  @override
  String get emailRequired => 'Email is required.';

  @override
  String get emailInvalid => 'Enter a valid email address.';

  @override
  String get couldNotOpenLink => 'Could not open this link.';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get errorOffline =>
      'No internet connection. Check your data or Wi-Fi and try again.';

  @override
  String get errorFormOffline =>
      'No internet connection. Your form was not sent; please try again.';

  @override
  String get errorNotFound => 'This section is not available for this school.';

  @override
  String errorRateLimited(int seconds) {
    return 'Too many requests. Please wait $seconds seconds and try again.';
  }

  @override
  String get errorRateLimitedShort =>
      'Too many requests. Please wait a moment and try again.';

  @override
  String get errorSuspended =>
      'This school\'s website is temporarily unavailable.';

  @override
  String get tryAgain => 'Try again';

  @override
  String get offlineBanner => 'Offline: showing saved content';

  @override
  String get loadMoreFailed => 'Could not load more. Tap to retry.';

  @override
  String get nothingHere => 'Nothing here yet.';

  @override
  String get all => 'All';

  @override
  String get findYourSchool => 'Find your school';

  @override
  String get searchSchoolName => 'Search by school name';

  @override
  String get noSchoolsFound =>
      'No schools found. Try another name, or enter the website address below.';

  @override
  String get enterWebsiteAddress => 'Enter school website address';

  @override
  String get websiteAddressTitle => 'School website address';

  @override
  String get websiteAddressHint => 'e.g. myschool.edu.np';

  @override
  String get websiteAddressInvalid =>
      'Enter a website address like myschool.edu.np';

  @override
  String get continueLabel => 'Continue';

  @override
  String get chooseDifferentSchool => 'Choose a different school';

  @override
  String get open => 'Open';

  @override
  String get appearance => 'Appearance';

  @override
  String get reduceEffects => 'Reduce visual effects';

  @override
  String get reduceEffectsHint =>
      'Turns off background blur. Faster on older phones.';

  @override
  String get reduceEffectsDevice =>
      'On because your device asks for reduced motion.';
}
