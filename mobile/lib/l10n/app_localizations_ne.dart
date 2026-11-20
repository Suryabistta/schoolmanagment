// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Nepali (`ne`).
class AppLocalizationsNe extends AppLocalizations {
  AppLocalizationsNe([String locale = 'ne']) : super(locale);

  @override
  String get appTitle => 'विद्यालय';

  @override
  String get tabHome => 'गृहपृष्ठ';

  @override
  String get tabNotices => 'सूचना';

  @override
  String get tabEvents => 'कार्यक्रम';

  @override
  String get tabNews => 'समाचार';

  @override
  String get tabMore => 'थप';

  @override
  String get gallery => 'ग्यालेरी';

  @override
  String get admissionInquiry => 'भर्ना सोधपुछ';

  @override
  String get contactSchool => 'विद्यालयलाई सम्पर्क गर्नुहोस्';

  @override
  String get aboutContactDetails => 'परिचय र सम्पर्क विवरण';

  @override
  String get settings => 'सेटिङ';

  @override
  String get latestNotices => 'ताजा सूचनाहरू';

  @override
  String get upcomingEvents => 'आगामी कार्यक्रमहरू';

  @override
  String get seeAll => 'सबै हेर्नुहोस्';

  @override
  String get noCurrentNotices => 'हाल कुनै सूचना छैन।';

  @override
  String get noUpcomingEvents => 'कुनै आगामी कार्यक्रम छैन।';

  @override
  String get noNewsYet => 'अहिलेसम्म कुनै समाचार छैन।';

  @override
  String get aboutContact => 'परिचय र सम्पर्क';

  @override
  String established(String year) {
    return 'स्थापना: $year';
  }

  @override
  String get openInMaps => 'नक्सामा खोल्नुहोस्';

  @override
  String get call => 'फोन गर्नुहोस्';

  @override
  String get admissions => 'भर्ना';

  @override
  String get officeHours => 'कार्यालय समय';

  @override
  String get changeSchool => 'विद्यालय परिवर्तन गर्नुहोस्';

  @override
  String get changeSchoolQuestion => 'विद्यालय परिवर्तन गर्ने?';

  @override
  String get changeSchoolWarning =>
      'तपाईंलाई यो विद्यालयका नोटिफिकेसनहरू आउन बन्द हुनेछ।';

  @override
  String get cancel => 'रद्द गर्नुहोस्';

  @override
  String get change => 'परिवर्तन गर्नुहोस्';

  @override
  String get notifications => 'नोटिफिकेसन';

  @override
  String get pushNotSetUp => 'यो संस्करणमा नोटिफिकेसन सेटअप गरिएको छैन।';

  @override
  String get pushNotSent => 'यो विद्यालयले नोटिफिकेसन पठाउँदैन।';

  @override
  String get alwaysOn => 'सधैँ खुला';

  @override
  String get channelAnnouncements => 'घोषणा (बिदा, आपतकालीन सूचना)';

  @override
  String get showDatesIn => 'मिति देखाउने तरिका';

  @override
  String get dateSchool => 'विद्यालयको पूर्वनिर्धारित';

  @override
  String get dateAd => 'ईस्वी संवत् (अङ्ग्रेजी)';

  @override
  String get dateBs => 'वि.सं. (विक्रम संवत्)';

  @override
  String get dateBsNe => 'वि.सं. नेपाली अङ्कमा';

  @override
  String get language => 'भाषा';

  @override
  String get languageSystem => 'उपकरणको भाषा';

  @override
  String get languageEnglish => 'English';

  @override
  String get languageNepali => 'नेपाली';

  @override
  String get cancelled => 'रद्द भयो';

  @override
  String itemsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count वटा',
    );
    return '$_temp0';
  }

  @override
  String get searchNotices => 'सूचना खोज्नुहोस्';

  @override
  String get noNoticesFound => 'कुनै सूचना भेटिएन।';

  @override
  String get searchNews => 'समाचार खोज्नुहोस्';

  @override
  String get noNewsFound => 'कुनै समाचार भेटिएन।';

  @override
  String get upcoming => 'आगामी';

  @override
  String get past => 'विगत';

  @override
  String get noPastEvents => 'विगतका कुनै कार्यक्रम छैनन्।';

  @override
  String get openOnWebsite => 'वेबसाइटमा खोल्नुहोस्';

  @override
  String get notice => 'सूचना';

  @override
  String validUntil(String date) {
    return '$date सम्म मान्य';
  }

  @override
  String get pinned => 'पिन गरिएको';

  @override
  String get expired => 'म्याद सकिएको';

  @override
  String get openAttachment => 'संलग्न फाइल खोल्नुहोस् (PDF)';

  @override
  String get event => 'कार्यक्रम';

  @override
  String until(String date) {
    return '$date सम्म';
  }

  @override
  String get photos => 'तस्बिरहरू';

  @override
  String get noAlbumsYet => 'अहिलेसम्म कुनै एल्बम छैन।';

  @override
  String get album => 'एल्बम';

  @override
  String get albumEmpty => 'यो एल्बम खाली छ।';

  @override
  String get sent => 'पठाइयो';

  @override
  String sentReference(String message, String reference) {
    return '$message\n\nसन्दर्भ नम्बर: $reference';
  }

  @override
  String get ok => 'ठीक छ';

  @override
  String get consentRequired =>
      'कृपया यो सोधपुछबारे विद्यालयले तपाईंलाई सम्पर्क गर्न सक्ने कुरामा सहमति जनाउनुहोस्।';

  @override
  String admissionIntro(String school) {
    return '$schoolमा भर्नाबारे सोध्नुहोस्। कार्यालयले तपाईंलाई सम्पर्क गर्नेछ।';
  }

  @override
  String get theSchool => 'विद्यालय';

  @override
  String get guardianName => 'अभिभावकको नाम *';

  @override
  String get studentName => 'विद्यार्थीको नाम *';

  @override
  String get phoneRequiredLabel => 'फोन नम्बर *';

  @override
  String get phone => 'फोन नम्बर';

  @override
  String get phoneHint => '98XXXXXXXX';

  @override
  String get email => 'इमेल';

  @override
  String get applyingGrade => 'भर्ना हुन चाहेको कक्षा *';

  @override
  String get applyingGradeHint => 'जस्तै: कक्षा ५, कक्षा ११ विज्ञान';

  @override
  String get previousSchool => 'अघिल्लो विद्यालय';

  @override
  String get message => 'सन्देश';

  @override
  String get messageRequiredLabel => 'सन्देश *';

  @override
  String get consentLabel =>
      'यो सोधपुछबारे विद्यालयले मलाई सम्पर्क गर्न सक्छ भन्नेमा म सहमत छु।';

  @override
  String get sendInquiry => 'सोधपुछ पठाउनुहोस्';

  @override
  String get phoneOrEmailRequired =>
      'जवाफ दिन सकियोस् भनेर फोन नम्बर वा इमेल दिनुहोस्।';

  @override
  String get yourName => 'तपाईंको नाम *';

  @override
  String get subject => 'विषय *';

  @override
  String get messageTooShort => 'सन्देश कम्तीमा १० अक्षरको हुनुपर्छ।';

  @override
  String get sendMessage => 'सन्देश पठाउनुहोस्';

  @override
  String get nameRequired => 'नाम आवश्यक छ।';

  @override
  String get studentNameRequired => 'विद्यार्थीको नाम आवश्यक छ।';

  @override
  String get gradeRequired => 'कक्षा आवश्यक छ।';

  @override
  String get subjectRequired => 'विषय आवश्यक छ।';

  @override
  String get messageRequired => 'सन्देश आवश्यक छ।';

  @override
  String get phoneRequired => 'फोन नम्बर आवश्यक छ।';

  @override
  String get phoneInvalid =>
      'नेपाली मोबाइल (जस्तै 9841234567) वा ल्यान्डलाइन नम्बर (जस्तै 01-5550000) लेख्नुहोस्।';

  @override
  String get emailRequired => 'इमेल आवश्यक छ।';

  @override
  String get emailInvalid => 'सही इमेल ठेगाना लेख्नुहोस्।';

  @override
  String get couldNotOpenLink => 'यो लिङ्क खोल्न सकिएन।';

  @override
  String get errorGeneric => 'केही गडबड भयो। कृपया फेरि प्रयास गर्नुहोस्।';

  @override
  String get errorOffline =>
      'इन्टरनेट जडान छैन। मोबाइल डाटा वा Wi-Fi जाँच गरेर फेरि प्रयास गर्नुहोस्।';

  @override
  String get errorFormOffline =>
      'इन्टरनेट जडान छैन। तपाईंको फारम पठाइएन; कृपया फेरि प्रयास गर्नुहोस्।';

  @override
  String get errorNotFound => 'यो खण्ड यस विद्यालयका लागि उपलब्ध छैन।';

  @override
  String errorRateLimited(int seconds) {
    return 'धेरै पटक अनुरोध भयो। कृपया $seconds सेकेन्ड पर्खेर फेरि प्रयास गर्नुहोस्।';
  }

  @override
  String get errorRateLimitedShort =>
      'धेरै पटक अनुरोध भयो। कृपया केही बेर पर्खेर फेरि प्रयास गर्नुहोस्।';

  @override
  String get errorSuspended =>
      'यो विद्यालयको वेबसाइट अस्थायी रूपमा उपलब्ध छैन।';

  @override
  String get tryAgain => 'फेरि प्रयास गर्नुहोस्';

  @override
  String get offlineBanner => 'अफलाइन: सुरक्षित गरिएको सामग्री देखाइँदै';

  @override
  String get loadMoreFailed =>
      'थप लोड गर्न सकिएन। फेरि प्रयास गर्न थिच्नुहोस्।';

  @override
  String get nothingHere => 'अहिलेसम्म केही छैन।';

  @override
  String get all => 'सबै';

  @override
  String get findYourSchool => 'आफ्नो विद्यालय खोज्नुहोस्';

  @override
  String get searchSchoolName => 'विद्यालयको नामबाट खोज्नुहोस्';

  @override
  String get noSchoolsFound =>
      'कुनै विद्यालय भेटिएन। अर्को नाम प्रयास गर्नुहोस् वा तल वेबसाइट ठेगाना लेख्नुहोस्।';

  @override
  String get enterWebsiteAddress => 'विद्यालयको वेबसाइट ठेगाना लेख्नुहोस्';

  @override
  String get websiteAddressTitle => 'विद्यालयको वेबसाइट ठेगाना';

  @override
  String get websiteAddressHint => 'जस्तै: myschool.edu.np';

  @override
  String get websiteAddressInvalid =>
      'myschool.edu.np जस्तो वेबसाइट ठेगाना लेख्नुहोस्';

  @override
  String get continueLabel => 'अगाडि बढ्नुहोस्';

  @override
  String get chooseDifferentSchool => 'अर्को विद्यालय छान्नुहोस्';

  @override
  String get open => 'खोल्नुहोस्';

  @override
  String get appearance => 'रूप';

  @override
  String get reduceEffects => 'दृश्य प्रभाव घटाउनुहोस्';

  @override
  String get reduceEffectsHint =>
      'पृष्ठभूमिको धमिलो प्रभाव बन्द गर्छ। पुराना फोनमा छिटो चल्छ।';

  @override
  String get reduceEffectsDevice =>
      'तपाईंको उपकरणले कम एनिमेसन मागेकाले यो खुला छ।';
}
