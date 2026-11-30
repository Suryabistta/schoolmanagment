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
  String get hwSubmitButton => 'बुझाउनुहोस्';

  @override
  String get hwSubmitViewButton => 'बुझाएको हेर्नुहोस्';

  @override
  String get hwSubmitHomework => 'गृहकार्य बुझाउनुहोस्';

  @override
  String get hwSubmitTitle => 'गृहकार्य बुझाउनुहोस्';

  @override
  String get hwSubmitStatusSubmitted => 'बुझाइयो';

  @override
  String get hwSubmitStatusSeen => 'हेरियो ✓';

  @override
  String get hwSubmitLate => 'ढिलो';

  @override
  String get hwSubmitAddPhoto => 'फोटो थप्नुहोस्';

  @override
  String hwSubmitPhotosHint(int max) {
    return 'हरेक पानाको स्पष्ट फोटो खिच्नुहोस्, बढीमा $max वटा।';
  }

  @override
  String hwSubmitPhotoNumber(int number) {
    return 'फोटो $number';
  }

  @override
  String get hwSubmitRemovePhoto => 'फोटो हटाउनुहोस्';

  @override
  String get hwSubmitNoteLabel => 'शिक्षकलाई टिप्पणी (ऐच्छिक)';

  @override
  String get hwSubmitSend => 'शिक्षकलाई पठाउनुहोस्';

  @override
  String get hwSubmitReplace => 'फेरि पठाउनुहोस्';

  @override
  String get hwSubmitReplaceHint => 'फेरि पठाउँदा माथिका फोटो हट्छन्।';

  @override
  String get hwSubmitSent => 'गृहकार्य शिक्षकलाई पठाइयो।';

  @override
  String get hwSubmitNeedPhoto => 'कम्तीमा एउटा फोटो थप्नुहोस्।';

  @override
  String hwSubmitSentBy(String when, String name) {
    return '$name ले $when मा पठाउनुभयो';
  }

  @override
  String get hwSubmitSeenTitle => 'शिक्षकले यो गृहकार्य हेर्नुभयो';

  @override
  String get hwSubmitSeenHint => 'अब यसलाई बदल्न मिल्दैन।';

  @override
  String get hwSubmitTeacherComment => 'शिक्षकको टिप्पणी';

  @override
  String get hwSubmitNote => 'टिप्पणी';

  @override
  String get hwSubmitSubmissions => 'बुझाएका गृहकार्य';

  @override
  String hwSubmitCounts(int submitted, int total) {
    return '$total मध्ये $submitted ले बुझाए';
  }

  @override
  String hwSubmitSeenCount(int count) {
    return '$count हेरियो';
  }

  @override
  String hwSubmitTabSubmitted(int count) {
    return 'बुझाएका ($count)';
  }

  @override
  String hwSubmitTabMissing(int count) {
    return 'बाँकी ($count)';
  }

  @override
  String get hwSubmitNoneYet => 'अहिलेसम्म कसैले बुझाएको छैन।';

  @override
  String get hwSubmitAllIn => 'सबैले बुझाइसके।';

  @override
  String get hwSubmitNew => 'नयाँ';

  @override
  String get hwSubmitMarkSeen => 'हेरेँ';

  @override
  String hwSubmitMarkSeenTitle(String name) {
    return '$name को गृहकार्य हेरेको भनी चिनो लगाउने?';
  }

  @override
  String get hwSubmitMarkSeenBody =>
      'परिवारले हेरिएको थाहा पाउँछ र अब बदल्न मिल्दैन।';

  @override
  String get hwSubmitCommentLabel => 'परिवारका लागि टिप्पणी (ऐच्छिक)';

  @override
  String get hwSubmitMarkedSeen => 'हेरेको चिनो लगाइयो।';

  @override
  String get checkInTitle => 'आजको हाजिरी';

  @override
  String get checkInButton => 'हाजिर गर्नुहोस्';

  @override
  String get checkInOutButton => 'चेक आउट गर्नुहोस्';

  @override
  String checkInNotYet(String time) {
    return 'अझै हाजिर गर्नुभएको छैन। $time सम्म समयमै।';
  }

  @override
  String checkInAt(String time) {
    return '$time मा हाजिर';
  }

  @override
  String checkInInOut(String checkIn, String checkOut) {
    return 'आएको $checkIn · गएको $checkOut';
  }

  @override
  String get checkInByOffice => 'कार्यालयले हाजिरी जनायो';

  @override
  String checkInOutDone(String time) {
    return '$time मा चेक आउट भयो।';
  }

  @override
  String get checkInOutConfirm => 'अहिले चेक आउट गर्ने?';

  @override
  String get checkInOutConfirmBody => 'दिनमा एक पटक मात्र चेक आउट गर्न मिल्छ।';

  @override
  String get checkInPrivacy =>
      'विद्यालयको घडी प्रयोग हुन्छ। तपाईंको स्थान रेकर्ड हुँदैन।';

  @override
  String get checkInStaffTitle => 'कर्मचारी हाजिरी';

  @override
  String get checkInStaffArrived => 'हाजिर';

  @override
  String get checkInStaffNotYet => 'आउन बाँकी';

  @override
  String get checkInStaffOnLeave => 'बिदामा';

  @override
  String checkInStaffOf(int count, int total) {
    return '$total मध्ये $count हाजिर';
  }

  @override
  String checkInStaffLateAfter(String time) {
    return '$time पछि ढिलो';
  }

  @override
  String get checkInStaffNone => 'सक्रिय कर्मचारी छैनन्।';

  @override
  String checkInStaffHoliday(String name) {
    return 'बिदा: $name';
  }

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
  String get noUpcomingEvents => 'कुनै आगामी कार्यक्रम छैन।';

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
  String get cancel => 'रद्द गर्नुहोस्';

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

  @override
  String get schoolSection => 'विद्यालय';

  @override
  String get portal => 'विद्यालय पोर्टल';

  @override
  String get portalTagline => 'दिनचर्या, गृहकार्य र तपाईंको खाता';

  @override
  String get portalShowPin => 'पिन देखाउनुहोस्';

  @override
  String get portalHidePin => 'पिन लुकाउनुहोस्';

  @override
  String get portalSignIn => 'साइन इन';

  @override
  String get tabToday => 'आज';

  @override
  String get tabRoutine => 'कक्षा तालिका';

  @override
  String get tabHomework => 'गृहकार्य';

  @override
  String get tabProfile => 'प्रोफाइल';

  @override
  String get tabAttendance => 'हाजिरी';

  @override
  String get tabOverview => 'सारांश';

  @override
  String greeting(String name) {
    return 'नमस्ते, $name';
  }

  @override
  String dateBsSuffix(String date) {
    return '$date वि.सं.';
  }

  @override
  String get todayRoutine => 'आजको दिनचर्या';

  @override
  String get teachingToday => 'आजका तपाईंका कक्षाहरू';

  @override
  String get noClassesToday => 'आज कुनै कक्षा छैन';

  @override
  String get saturdayHoliday => 'आज शनिबार। बिदाको रमाइलो गर्नुहोस्!';

  @override
  String get noHomework => 'गृहकार्य छैन';

  @override
  String dueOn(String date) {
    return 'बुझाउने: $date';
  }

  @override
  String roomNumber(String room) {
    return 'कोठा $room';
  }

  @override
  String get periodsToday => 'आजका घण्टी';

  @override
  String get homeworkSetToday => 'आज दिइएको गृहकार्य';

  @override
  String get academicYear => 'शैक्षिक वर्ष';

  @override
  String get roleTeacher => 'शिक्षक';

  @override
  String get roleAdmin => 'प्रशासक';

  @override
  String get signOut => 'साइन आउट';

  @override
  String get signOutQuestion => 'पोर्टलबाट साइन आउट गर्ने?';

  @override
  String get signOutBody => 'फेरि साइन इन गर्न पिन चाहिनेछ।';

  @override
  String get comingSoon => 'छिट्टै आउँदैछ';

  @override
  String get servicesSection => 'थप सुविधाहरू';

  @override
  String get statStudents => 'विद्यार्थी';

  @override
  String get statStaff => 'कर्मचारी';

  @override
  String get statClasses => 'कक्षा';

  @override
  String get statOutpasses => 'सक्रिय गेट पास';

  @override
  String get statBusRoutes => 'बस रुट';

  @override
  String get statHostelRooms => 'छात्रावास कोठा';

  @override
  String get campusSection => 'क्याम्पस';

  @override
  String get adminWebHint =>
      'रेकर्ड व्यवस्थापन गर्न वेब एडमिन प्यानल प्रयोग गर्नुहोस्।';

  @override
  String get or => 'वा';

  @override
  String get schoolSite => 'विद्यालयका समाचार र सूचना';

  @override
  String get schoolNotListed => 'विद्यालय सूचीमा छैन?';

  @override
  String get signInTitle => 'साइन इन गर्नुहोस्';

  @override
  String get signInLoginHint => 'जस्तै ९८०१२३४५६७';

  @override
  String get signInLoginRequired =>
      'फोन नम्बर, भर्ना नम्बर वा इमेल लेख्नुहोस्।';

  @override
  String get signInSecretRequired => 'आफ्नो पिन वा पासवर्ड लेख्नुहोस्।';

  @override
  String get signInFailed => 'विवरण मिलेन। जाँच गरेर फेरि प्रयास गर्नुहोस्।';

  @override
  String get signInHelp =>
      'पिन छैन? एप प्रयोग गर्न विद्यालय कार्यालयसँग माग्नुहोस्।';

  @override
  String get browseSchoolTitle => 'विद्यालय खोज्नुहोस्';

  @override
  String get browseSchoolSubtitle =>
      'साइन इन नगरी विद्यालयका सूचना, समाचार र कार्यक्रम हेर्नुहोस्।';

  @override
  String get chooseSchoolTitle => 'विद्यालय छान्नुहोस्';

  @override
  String get chooseSchoolSubtitle =>
      'तपाईंको विवरण एकभन्दा बढी विद्यालयसँग जोडिएको छ। कुन खोल्ने?';

  @override
  String get roleGuardian => 'अभिभावक';

  @override
  String get noChildrenTitle => 'अझै कुनै बच्चा जोडिएको छैन';

  @override
  String get noChildrenBody =>
      'आफ्ना बच्चाहरूलाई तपाईंको फोन नम्बरसँग जोड्न विद्यालय कार्यालयमा भन्नुहोस्।';

  @override
  String get attendanceTitle => 'हाजिरी';

  @override
  String get feesTitle => 'शुल्क';

  @override
  String get resultsTitle => 'नतिजा';

  @override
  String get calendarTitle => 'पात्रो';

  @override
  String get rollCallTitle => 'हाजिरी लिनुहोस्';

  @override
  String get statusPresent => 'उपस्थित';

  @override
  String get statusAbsent => 'अनुपस्थित';

  @override
  String get statusLate => 'ढिलो';

  @override
  String get statusLeave => 'बिदा';

  @override
  String get notMarked => 'हाजिरी लिइएको छैन';

  @override
  String get attendanceRate => 'यो महिनाको हाजिरी';

  @override
  String get attendanceNone => 'यो महिना अझै विद्यालय दिन छैन';

  @override
  String get previousMonth => 'अघिल्लो महिना';

  @override
  String get nextMonth => 'अर्को महिना';

  @override
  String get totalDue => 'जम्मा बाँकी';

  @override
  String get noDues => 'सबै शुल्क तिरिएको छ। धन्यवाद!';

  @override
  String get payOnline => 'अनलाइन तिर्नुहोस् (eSewa / Khalti)';

  @override
  String get payOnlineHint =>
      'विद्यालयको सुरक्षित भुक्तानी पृष्ठ ब्राउजरमा खुल्छ।';

  @override
  String get feesDue => 'बाँकी';

  @override
  String get includesLateFine => 'ढिला शुल्क समावेश';

  @override
  String get overdue => 'म्याद नाघेको';

  @override
  String get recentPayments => 'हालका भुक्तानी';

  @override
  String get awaitingApproval => 'स्वीकृति पर्खँदै';

  @override
  String get resultsNone => 'अझै नतिजा प्रकाशित भएको छैन';

  @override
  String get resultsNoneHint =>
      'विद्यालयले प्रकाशित गरेपछि नतिजा यहाँ देखिन्छ।';

  @override
  String get gpa => 'जीपीए';

  @override
  String get grade => 'ग्रेड';

  @override
  String rankN(int rank) {
    return 'स्थान $rank';
  }

  @override
  String get remark => 'कैफियत';

  @override
  String get calendarNone => 'यो महिना कुनै बिदा वा कार्यक्रम छैन';

  @override
  String get holidayLabel => 'बिदा';

  @override
  String get eventLabel => 'कार्यक्रम';

  @override
  String forClass(String name) {
    return '$name का लागि';
  }

  @override
  String get rollCallNone => 'तपाईंसँग हाजिरी लिने कुनै कक्षा छैन।';

  @override
  String get rollCallNoStudents => 'यो सेक्सनमा विद्यार्थी छैनन्।';

  @override
  String markedCount(int marked, int total) {
    return '$total मध्ये $marked को हाजिरी';
  }

  @override
  String get markAllPresent => 'सबै उपस्थित';

  @override
  String get saveAttendance => 'हाजिरी सुरक्षित गर्नुहोस्';

  @override
  String unmarkedLeft(int count) {
    return '$count जनाको हाजिरी बाँकी';
  }

  @override
  String get attendanceSaved => 'हाजिरी सुरक्षित भयो।';

  @override
  String attendanceSavedAlerted(int count) {
    return 'हाजिरी सुरक्षित भयो। $count अभिभावकलाई अनुपस्थितिको सूचना पठाइयो।';
  }

  @override
  String get attendanceLocked =>
      'यो दिन बन्द छ। परिवर्तन गर्न विद्यालय प्रशासकलाई भन्नुहोस्।';

  @override
  String holidayNoAttendance(String holiday) {
    return '$holiday: हाजिरी लिइँदैन।';
  }

  @override
  String get attendanceOffTitle => 'तपाईंको विद्यालयले हाजिरी प्रयोग गर्दैन';

  @override
  String get attendanceOffBody =>
      'यहाँ हाजिरी लिन मिल्नुपर्ने हो भने विद्यालय कार्यालयमा सोध्नुहोस्।';

  @override
  String get absenceAlerts => 'अनुपस्थिति सूचना';

  @override
  String get absenceAlertsHint => 'मेरो बच्चा अनुपस्थित हुँदा सूचना दिनुहोस्';

  @override
  String get notificationsTitle => 'सूचनाहरू';

  @override
  String get notificationsNone => 'अझै कुनै सूचना छैन';

  @override
  String get notificationsNoneHint => 'विद्यालयका सन्देश यहाँ देखिनेछन्।';

  @override
  String get openLink => 'लिङ्क खोल्नुहोस्';

  @override
  String get leaveTitle => 'बिदा';

  @override
  String get leaveRequests => 'बिदा अनुरोधहरू';

  @override
  String get myLeave => 'मेरो बिदा';

  @override
  String get leaveToReview => 'तपाईंको निर्णय पर्खँदै';

  @override
  String get leaveNone => 'अझै बिदा माग गरिएको छैन';

  @override
  String get requestLeave => 'बिदा माग्नुहोस्';

  @override
  String get leaveChooseDates => 'मिति छान्नुहोस्';

  @override
  String get leaveReason => 'कारण';

  @override
  String get sendRequest => 'अनुरोध पठाउनुहोस्';

  @override
  String get leaveFormIncomplete => 'मिति छान्नुहोस् र कारण लेख्नुहोस्।';

  @override
  String get leaveRequested => 'बिदा माग गरियो।';

  @override
  String get leaveApproved => 'बिदा स्वीकृत भयो।';

  @override
  String get leaveRejected => 'बिदा अस्वीकृत भयो।';

  @override
  String get leaveCancelled => 'अनुरोध रद्द गरियो।';

  @override
  String get approve => 'स्वीकृत';

  @override
  String get reject => 'अस्वीकृत';

  @override
  String get leaveStatusPending => 'विचाराधीन';

  @override
  String get leaveStatusApproved => 'स्वीकृत';

  @override
  String get leaveStatusRejected => 'अस्वीकृत';

  @override
  String get leaveStatusCancelled => 'रद्द';

  @override
  String daysCount(int count) {
    return '$count दिन';
  }

  @override
  String get transportTitle => 'बस';

  @override
  String get transportNone => 'बस तोकिएको छैन';

  @override
  String get transportNoneHint =>
      'बच्चाले विद्यालयको बस चढ्छ भने कार्यालयलाई रुटमा थप्न भन्नुहोस्।';

  @override
  String get busStop => 'स्टप';

  @override
  String get pickupTime => 'लिने समय';

  @override
  String get dropTime => 'छोड्ने समय';

  @override
  String get monthlyFare => 'मासिक भाडा';

  @override
  String get busNumber => 'बस नम्बर';

  @override
  String get contacts => 'सम्पर्क';

  @override
  String get driver => 'चालक';

  @override
  String get helper => 'सहचालक';

  @override
  String get libraryTitle => 'पुस्तकालय';

  @override
  String get borrowedBooks => 'अहिले लिएका किताब';

  @override
  String get noBorrowedBooks => 'कुनै किताब लिइएको छैन';

  @override
  String get returnedBooks => 'फिर्ता गरिएका';

  @override
  String returnedOn(String date) {
    return 'फिर्ता: $date';
  }

  @override
  String overdueDays(int count) {
    return '$count दिन ढिलो';
  }

  @override
  String fineAmount(String amount) {
    return 'जरिवाना $amount';
  }

  @override
  String get payslipsTitle => 'तलब विवरण';

  @override
  String get payslipsNone => 'अझै तलब विवरण छैन';

  @override
  String get staffNotLinked =>
      'तपाईंको खाता कर्मचारी विवरणसँग जोडिएको छैन। विद्यालय कार्यालयमा सोध्नुहोस्।';

  @override
  String get paid => 'भुक्तानी भयो';

  @override
  String get basicSalary => 'आधारभूत तलब';

  @override
  String get allowances => 'भत्ता';

  @override
  String get deductions => 'कट्टी';

  @override
  String get netPay => 'खुद तलब';

  @override
  String get paidOn => 'भुक्तानी मिति';

  @override
  String get downloadReceipt => 'रसिद डाउनलोड (PDF)';

  @override
  String get downloadReportCard => 'प्रगति पत्र डाउनलोड (PDF)';

  @override
  String get assignHomework => 'गृहकार्य दिनुहोस्';

  @override
  String get classSection => 'कक्षा र सेक्सन';

  @override
  String get homeworkTitle => 'शीर्षक';

  @override
  String get homeworkDetails => 'के गर्ने';

  @override
  String get homeworkFormIncomplete =>
      'कक्षा र विषय छान्नुहोस्, शीर्षक र विवरण भर्नुहोस्।';

  @override
  String get homeworkAssigned => 'गृहकार्य दिइयो।';

  @override
  String get roleStudent => 'विद्यार्थी';

  @override
  String get marksTitle => 'अंक';

  @override
  String get marksNoSubjects => 'तपाईंलाई अझै कुनै विषय तोकिएको छैन।';

  @override
  String get examTerm => 'परीक्षा';

  @override
  String get published => 'प्रकाशित';

  @override
  String get marksLocked => 'नतिजा प्रकाशित भएकाले अंक बन्द छन्।';

  @override
  String fullMarks(String theory, String practical) {
    return 'पूर्णाङ्क: सैद्धान्तिक $theory, प्रयोगात्मक $practical';
  }

  @override
  String get theory => 'सैद्धान्तिक';

  @override
  String get practical => 'प्रयोगात्मक';

  @override
  String get saveMarks => 'अंक सुरक्षित गर्नुहोस्';

  @override
  String marksSaved(int count) {
    return '$count विद्यार्थीको अंक सुरक्षित भयो।';
  }

  @override
  String get hostelTitle => 'छात्रावास';

  @override
  String get hostelNone => 'छात्रावासमा बस्दैन';

  @override
  String get hostelBuilding => 'छात्रावास';

  @override
  String get hostelRoom => 'कोठा';

  @override
  String get hostelBed => 'बेड';

  @override
  String get warden => 'वार्डेन';

  @override
  String get gatePassesTitle => 'गेट पास';

  @override
  String get gatePassesNone => 'अझै गेट पास छैन';

  @override
  String get leftAt => 'निस्केको';

  @override
  String get dueBack => 'फर्कनुपर्ने';

  @override
  String get cameBack => 'फर्केको';

  @override
  String get messagesTitle => 'सन्देश';

  @override
  String get messagesNone => 'अझै सन्देश छैन';

  @override
  String messageAbout(String name) {
    return '$name बारे सन्देश';
  }

  @override
  String get send => 'पठाउनुहोस्';

  @override
  String writeToTeacher(String teacher, String student) {
    return '$student बारे $teacher लाई लेख्नुहोस्';
  }

  @override
  String noClassTeacher(String student) {
    return '$student को कक्षाको शिक्षक अझै एपमा छैनन्।';
  }

  @override
  String aboutStudent(String name) {
    return '$name बारे';
  }

  @override
  String get writeMessage => 'सन्देश लेख्नुहोस्';

  @override
  String get readOnlyConversation =>
      'तपाईं यो कुराकानी पढ्न सक्नुहुन्छ, जवाफ दिन सक्नुहुन्न।';

  @override
  String get roleAccountant => 'लेखापाल';

  @override
  String get collectedToday => 'आज उठेको';

  @override
  String collectedMonth(String month) {
    return '$month मा उठेको';
  }

  @override
  String get outstandingDues => 'बाँकी शुल्क';

  @override
  String get duesByClass => 'कक्षाअनुसार बाँकी';

  @override
  String studentsCount(int count) {
    return '$count विद्यार्थी';
  }

  @override
  String get noPaymentsYet => 'अझै भुक्तानी छैन';

  @override
  String get newMessage => 'नयाँ सन्देश';

  @override
  String get chooseParent => 'अभिभावक छान्नुहोस्';

  @override
  String get searchStudentOrParent => 'विद्यार्थी वा अभिभावक खोज्नुहोस्';

  @override
  String get noParentsFound => 'कुनै अभिभावक भेटिएन';

  @override
  String messageToParent(String parent, String student) {
    return '$student बारे $parent लाई सन्देश';
  }

  @override
  String get errorSessionExpired =>
      'तपाईंको सत्र सकियो। कृपया फेरि साइन इन गर्नुहोस्।';

  @override
  String get errorForbidden =>
      'यसमा तपाईंको पहुँच छैन। हुनुपर्ने हो भने विद्यालय कार्यालयमा सोध्नुहोस्।';

  @override
  String get errorServer =>
      'विद्यालयको सर्भरमा समस्या आयो। केही मिनेटपछि फेरि प्रयास गर्नुहोस्।';

  @override
  String get conversationClosed =>
      'विद्यार्थी, अभिभावक वा शिक्षक परिवर्तन भएकाले यो कुराकानी बन्द छ। नयाँ सन्देश सुरु गर्नुहोस्।';

  @override
  String get marksFixErrors => 'रातोमा देखाइएका अंक सच्याउनुहोस्';

  @override
  String marksOutOfRange(String full) {
    return '० देखि $full सम्म लेख्नुहोस्';
  }

  @override
  String get discardChangesTitle => 'परिवर्तनहरू छाड्ने?';

  @override
  String get discardChangesBody => 'तपाईंले लेखेको कुरा सुरक्षित भएको छैन।';

  @override
  String get keepEditing => 'लेख्न जारी राख्नुहोस्';

  @override
  String get discard => 'छाड्नुहोस्';

  @override
  String get addPhoto => 'फोटो थप्नुहोस्';

  @override
  String get photoAttached => 'फोटो संलग्न';

  @override
  String get takePhoto => 'फोटो खिच्नुहोस्';

  @override
  String get chooseFromGallery => 'ग्यालरीबाट छान्नुहोस्';

  @override
  String quietHoursNote(String from, String to) {
    return '$from देखि $to सम्म शिक्षकलाई सूचना जाँदैन; बिहान उहाँले सन्देश देख्नुहुनेछ।';
  }

  @override
  String get classNoticeTitle => 'कक्षा सूचना';

  @override
  String get classNoticeIncomplete =>
      'कक्षा छान्नुहोस् र शीर्षक तथा सन्देश लेख्नुहोस्।';

  @override
  String get classNoticeSent => 'कक्षाका अभिभावकलाई सूचना पठाइयो।';

  @override
  String get classNoticeNoSections => 'तपाईंसँग पठाउने कक्षा छैन।';

  @override
  String classNoticeHelp(int remaining) {
    return 'कक्षाका सबै अभिभावकको फोनमा सूचना पठाउँछ। आज $remaining बाँकी।';
  }

  @override
  String get classNoticeSection => 'कक्षा';

  @override
  String get classNoticeTitleField => 'शीर्षक';

  @override
  String get classNoticeBody => 'सन्देश';

  @override
  String get homeworkScreenTitle => 'गृहकार्य';

  @override
  String get timetableScreenTitle => 'समय तालिका';

  @override
  String get noHomeworkHint => 'शिक्षकले दिएको नयाँ गृहकार्य यहाँ देखिन्छ।';

  @override
  String get noTimetable => 'समय तालिका छैन';

  @override
  String get noTimetableHint =>
      'विद्यालयले यो कक्षाको समय तालिका प्रकाशित गरेको छैन।';

  @override
  String get noClassesThisDay => 'यो दिन कक्षा छैन';

  @override
  String get dueToday => 'आज बुझाउनुपर्ने';

  @override
  String get dueTomorrow => 'भोलि बुझाउनुपर्ने';

  @override
  String get breakTime => 'विश्राम';

  @override
  String get assemblyTime => 'प्रार्थना सभा';

  @override
  String get nowLabel => 'अहिले';

  @override
  String periodNumber(int n) {
    return '$n घण्टी';
  }

  @override
  String get daySun => 'आइत';

  @override
  String get dayMon => 'सोम';

  @override
  String get dayTue => 'मङ्गल';

  @override
  String get dayWed => 'बुध';

  @override
  String get dayThu => 'बिही';

  @override
  String get dayFri => 'शुक्र';

  @override
  String get leaveWithdraw => 'फिर्ता लिनुहोस्';

  @override
  String get leaveWithdrawConfirm => 'यो बिदा अनुरोध फिर्ता लिने?';

  @override
  String leaveApproveConfirm(String name, int days) {
    return '$name को $days दिनको बिदा स्वीकृत गर्ने?';
  }

  @override
  String leaveRejectConfirm(String name, int days) {
    return '$name को $days दिनको बिदा अस्वीकार गर्ने?';
  }

  @override
  String get leaveNoteOptional => 'टिप्पणी (ऐच्छिक)';

  @override
  String classNoticeConfirm(String section) {
    return 'यो सूचना $section का सबै अभिभावकलाई पठाउने?';
  }

  @override
  String get openHomeworkFile => 'संलग्न फाइल खोल्नुहोस्';

  @override
  String get fullWeek => 'पूरा हप्ता';

  @override
  String get security => 'सुरक्षा';

  @override
  String get appLockTitle => 'औंठाछाप वा अनुहारले लक गर्नुहोस्';

  @override
  String get appLockHint =>
      'एप खोल्दा औंठाछाप, अनुहार वा फोनको PIN माग्छ। हालका एपहरूमा पनि स्क्रिन लुकाइन्छ।';

  @override
  String get appLockUnavailable =>
      'पहिले यो फोनमा औंठाछाप, अनुहार वा स्क्रिन लक सेट गर्नुहोस्।';

  @override
  String get lockAfter => 'फेरि लक हुने समय';

  @override
  String get lockImmediately => 'तुरुन्तै';

  @override
  String lockAfterMinutes(int n) {
    return '$n मिनेट';
  }

  @override
  String get unlock => 'खोल्नुहोस्';

  @override
  String get unlockReason => 'विद्यालय एप खोल्नुहोस्';

  @override
  String get appLockedHint =>
      'तपाईंको बच्चाको विवरण सुरक्षित राख्न लक गरिएको छ।';

  @override
  String get appLockOfferTitle => 'एप लक गर्ने?';

  @override
  String get appLockOfferBody =>
      'औंठाछाप, अनुहार वा फोनको PIN प्रयोग गर्नुहोस् ताकि अंक, शुल्क र सन्देश तपाईं मात्र हेर्न सक्नुहुन्छ।';

  @override
  String get appLockEnableReason =>
      'एप लक खोल्न आफू नै हो भनी पुष्टि गर्नुहोस्';

  @override
  String get notNow => 'अहिले होइन';

  @override
  String get turnOn => 'खोल्नुहोस्';

  @override
  String get confirmPaymentReason =>
      'शुल्क तिर्नुअघि आफू नै हो भनी पुष्टि गर्नुहोस्';

  @override
  String get openPdf => 'खोल्नुहोस्';

  @override
  String get sharePdf => 'सेयर गर्नुहोस्';

  @override
  String get sharePdfHint => 'WhatsApp, Viber, इमेल…';

  @override
  String get preparingPdf => 'PDF तयार हुँदैछ…';

  @override
  String get pdfShareFailed =>
      'PDF डाउनलोड हुन सकेन। इन्टरनेट जाँचेर फेरि प्रयास गर्नुहोस्।';

  @override
  String get downloadPayslip => 'तलब विवरण PDF';

  @override
  String get idCardTitle => 'परिचय पत्र';

  @override
  String get idCardScan =>
      'गेट वा पुस्तकालयमा देखाउनुहोस्। कोड स्क्यान गर्दा विद्यालयबाट विद्यार्थी पुष्टि हुन्छ।';

  @override
  String idCardValid(String year) {
    return '$year सम्म मान्य';
  }

  @override
  String get idCardAdmissionNo => 'भर्ना नं.';

  @override
  String get idCardRoll => 'रोल';

  @override
  String get idCardBlood => 'रक्त समूह';

  @override
  String get idCardEmergency => 'आपतकालीन';

  @override
  String get idCardNotEnrolled => 'परिचय पत्र छैन';

  @override
  String get idCardNotEnrolledHint =>
      'विद्यालयले यो विद्यार्थीलाई यस वर्ष भर्ना गरेको छैन।';

  @override
  String get examsTitle => 'परीक्षा';

  @override
  String get examRoutine => 'परीक्षा तालिका';

  @override
  String get noExams => 'परीक्षा तालिका छैन';

  @override
  String get noExamsHint =>
      'परीक्षाअघि विद्यालयले तालिका र प्रवेश पत्र यहाँ प्रकाशित गर्नेछ।';

  @override
  String get admitCard => 'प्रवेश पत्र';

  @override
  String get examFinished => 'सकियो';

  @override
  String get examToday => 'आज परीक्षा';

  @override
  String get examTomorrow => 'भोलि परीक्षा';

  @override
  String examInDays(int n) {
    return '$n दिन बाँकी';
  }

  @override
  String get nextExamLabel => 'अर्को परीक्षा';

  @override
  String get examCountdownToday => 'आज';

  @override
  String examCountdownDays(int n) {
    return 'दिन';
  }

  @override
  String get defaultersTitle => 'बक्यौता';

  @override
  String get collectionTitle => 'दैनिक संकलन';

  @override
  String get feeCollectTitle => 'शुल्क संकलन';

  @override
  String get feeCollectPickStudent => 'शुल्क तिर्ने विद्यार्थी छान्नुहोस्।';

  @override
  String get feeCollectDueToday => 'आज तिर्नुपर्ने';

  @override
  String feeCollectIncludesFine(String amount) {
    return '$amount ढिला शुल्क समावेश';
  }

  @override
  String get feeCollectNothingDueHint =>
      'अहिले लिएको रकम अर्को शुल्कका लागि अग्रिमको रूपमा राखिन्छ।';

  @override
  String get feeCollectPendingTitle => 'बुझाइसकिएको, स्वीकृति पर्खिँदै';

  @override
  String get feeCollectPendingHint => 'फेरि रकम लिनुअघि यी जाँच गर्नुहोस्।';

  @override
  String get feeCollectDuesTitle => 'बाँकी शुल्क';

  @override
  String get feeCollectLibraryFine => 'पुस्तकालय जरिवाना';

  @override
  String get feeCollectAmountTitle => 'बुझेको रकम';

  @override
  String get feeCollectAmountLabel => 'रकम (रु)';

  @override
  String feeCollectChipAll(String amount) {
    return 'सबै बाँकी · $amount';
  }

  @override
  String feeCollectChipOldest(String amount) {
    return 'सबैभन्दा पुरानो · $amount';
  }

  @override
  String get feeCollectAmountInvalid =>
      'रकम रुपैयाँमा लेख्नुहोस्, जस्तै 1500 वा 1500.50।';

  @override
  String feeCollectKeepAdvance(String amount) {
    return 'बढी $amount अग्रिमको रूपमा राख्नुहोस्';
  }

  @override
  String get feeCollectKeepAdvanceHint =>
      'यसले अर्को शुल्क तिर्छ। बाँकीभन्दा बढी लिन यो चाहिन्छ।';

  @override
  String feeCollectWaiveFine(String amount) {
    return 'ढिला शुल्क ($amount) मिनाहा गर्नुहोस्';
  }

  @override
  String get feeCollectMethodTitle => 'भुक्तानी माध्यम';

  @override
  String get feeCollectMethodCash => 'नगद';

  @override
  String get feeCollectMethodQr => 'QR';

  @override
  String get feeCollectMethodBank => 'बैंक';

  @override
  String get feeCollectMethodCheque => 'चेक';

  @override
  String get feeCollectReferenceBank => 'बैंक भौचर नम्बर';

  @override
  String get feeCollectReferenceCheque => 'चेक नम्बर';

  @override
  String get feeCollectReferenceQr => 'कारोबार नम्बर (ID)';

  @override
  String get feeCollectReferenceRequired =>
      'भौचर, चेक वा कारोबार नम्बर लेख्नुहोस्।';

  @override
  String get feeCollectNeedsApproval =>
      'विद्यालय प्रशासकले स्वीकृत गरेपछि मात्र यो गनिन्छ।';

  @override
  String get feeCollectCashHandedOver =>
      'आजको नगद बुझाइसकिएको छ। चेक वा बैंक भौचर लिनुहोस्, वा नगद राख्न विद्यालय प्रशासकलाई भन्नुहोस्।';

  @override
  String get feeCollectTendered => 'बुझेको नगद (ऐच्छिक)';

  @override
  String get feeCollectTenderedTooLittle => 'तिर्ने रकमभन्दा कम।';

  @override
  String get feeCollectChange => 'फिर्ता दिनुपर्ने';

  @override
  String feeCollectSubmit(String amount) {
    return '$amount बुझ्नुहोस्';
  }

  @override
  String get feeCollectSubmitPlain => 'बुझ्नुहोस्';

  @override
  String get feeCollectRetry => 'फेरि प्रयास गर्नुहोस्';

  @override
  String get feeCollectUnsure =>
      'विद्यालयसँग सम्पर्क हुन सकेन, त्यसैले यो सुरक्षित नभएको हुन सक्छ। फेरि प्रयास गर्नुहोस्: रकम कहिल्यै दुई पटक लिइँदैन।';

  @override
  String feeCollectConfirmTitle(String amount, String name) {
    return '$name बाट $amount बुझ्ने?';
  }

  @override
  String get feeCollectConfirmIdentity =>
      'यो भुक्तानी राख्न आफू नै हो भनी पुष्टि गर्नुहोस्';

  @override
  String feeCollectChangeLine(String amount) {
    return 'फिर्ता: $amount';
  }

  @override
  String get feeCollectSuccess => 'भुक्तानी बुझियो';

  @override
  String get feeCollectSuccessPending => 'सुरक्षित भयो, स्वीकृति पर्खिँदै';

  @override
  String feeCollectReceiptNo(String number) {
    return 'रसिद $number';
  }

  @override
  String get feeCollectAlreadySaved =>
      'यो भुक्तानी पहिले नै सुरक्षित भइसकेको थियो, त्यसैले फेरि लिइएन।';

  @override
  String feeCollectAdvanceKept(String amount) {
    return '$amount अग्रिमको रूपमा राखियो';
  }

  @override
  String feeCollectGiveChange(String amount) {
    return '$amount फिर्ता दिनुहोस्';
  }

  @override
  String get feeCollectShare => 'रसिद सेयर गर्नुहोस्';

  @override
  String get feeCollectReceiptTitle => 'शुल्क रसिद';

  @override
  String get feeCollectAnother => 'अर्को संकलन';

  @override
  String get feeCollectDone => 'सकियो';

  @override
  String overdueSince(int days) {
    return '$days दिन नाघेको';
  }

  @override
  String get callGuardian => 'फोन';

  @override
  String get smsGuardian => 'SMS';

  @override
  String feeReminderSms(String name, String amount, String school) {
    return 'नमस्ते, $name को $amount विद्यालय शुल्क बाँकी छ। कृपया विद्यालय कार्यालयमा वा अनलाइन तिर्नुहोस्। - $school';
  }

  @override
  String get noDefaulters => 'बक्यौता छैन';

  @override
  String get noDefaultersHint => 'सबैले तिर्नुपर्ने शुल्क तिरेका छन्।';

  @override
  String get searchStudent => 'विद्यार्थी खोज्नुहोस्';

  @override
  String receiptsCount(int n) {
    return '$n रसिद';
  }

  @override
  String get pendingApprovals => 'स्वीकृति बाँकी';

  @override
  String get paymentApproved => 'भुक्तानी स्वीकृत भयो।';

  @override
  String get paymentRejected => 'भुक्तानी अस्वीकार भयो।';

  @override
  String get confirmApprovePayment =>
      'यो भुक्तानी स्वीकृत गर्न आफू नै हो भनी पुष्टि गर्नुहोस्';

  @override
  String get noCollection => 'यो दिन कुनै संकलन भएन';

  @override
  String get previousDay => 'अघिल्लो दिन';

  @override
  String get nextDay => 'अर्को दिन';

  @override
  String get allClasses => 'सबै कक्षा';

  @override
  String get seeDefaulters => 'बक्यौता हेर्नुहोस्';

  @override
  String get myTimetable => 'मेरो समय तालिका';

  @override
  String get accountsTitle => 'खाताहरू';

  @override
  String get accountsHint => 'शिक्षक, अभिभावक र अन्य विद्यालयबीच फेर्नुहोस्';

  @override
  String get addAccountTitle => 'अर्को खाता थप्नुहोस्';

  @override
  String get addAccountSubtitle =>
      'आफ्नो अर्को लगइन (जस्तै अभिभावकको फोन नम्बर) बाट साइन इन गर्नुहोस्। हालको खाता खुलै रहन्छ।';

  @override
  String get addAccountHint => 'शिक्षक पनि र अभिभावक पनि? दुवै थप्नुहोस्।';

  @override
  String get removeAccount => 'यो खाताबाट साइन आउट';

  @override
  String removeAccountConfirm(String name, String role) {
    return '$name ($role) लाई यो फोनबाट साइन आउट गर्ने?';
  }

  @override
  String switchedTo(String name) {
    return '$name मा फेरियो';
  }

  @override
  String get slowConnection => 'इन्टरनेट ढिलो छ, प्रयास जारी छ…';

  @override
  String get noNetwork => 'इन्टरनेट छैन। यो फोनमा सुरक्षित जानकारी देखाउँदै।';

  @override
  String get backOnline => 'इन्टरनेट फेरि जोडियो';

  @override
  String get loading => 'लोड हुँदैछ…';

  @override
  String get attendanceTrend => 'पछिल्लो ६ महिना';

  @override
  String attendanceTrendSpoken(String list) {
    return 'महिनाअनुसार हाजिरी: $list';
  }

  @override
  String get feesPaidThisYear => 'यस वर्ष तिरेको';

  @override
  String feesPaidOf(String paid, String billed) {
    return '$billed मध्ये $paid';
  }

  @override
  String resultsBySubjectSpoken(String list) {
    return 'विषयअनुसार अंक: $list';
  }

  @override
  String get last14Days => 'पछिल्लो १४ दिन';

  @override
  String last14DaysSpoken(String list) {
    return 'दैनिक संकलन: $list';
  }

  @override
  String get swipeHint =>
      'स्वीकृत गर्न दायाँ, अस्वीकार गर्न बायाँ स्वाइप गर्नुहोस्।';

  @override
  String get gateTitle => 'गेट पास';

  @override
  String get gateHint =>
      'विद्यार्थी निस्कँदा दायाँ स्वाइप गर्नुहोस्, फर्किँदा फेरि।';

  @override
  String get gateLeft => 'निस्कियो';

  @override
  String get gateReturned => 'फर्कियो';

  @override
  String get gateMarkLeft => 'निस्कियो भनी जनाउनुहोस्';

  @override
  String get gateMarkReturned => 'फर्कियो भनी जनाउनुहोस्';

  @override
  String get gateOut => 'बाहिर';

  @override
  String get gateLeaving => 'आज निस्कने';

  @override
  String get gateOverdue => 'फर्कन ढिलो';

  @override
  String get gateNone => 'आज गेट पास छैन';

  @override
  String gateExpected(String time) {
    return '$time सम्म फर्कने';
  }

  @override
  String gateLeaves(String time) {
    return '$time मा निस्कने';
  }

  @override
  String gateMarkedLeft(String name) {
    return '$name निस्कियो भनी जनाइयो।';
  }

  @override
  String gateMarkedReturned(String name) {
    return '$name फर्कियो।';
  }

  @override
  String rejectPaymentConfirm(String amount, String name) {
    return '$name को $amount अस्वीकार गर्ने?';
  }

  @override
  String widgetPresent(String name) {
    return '$name आज विद्यालयमा छ';
  }

  @override
  String widgetAbsent(String name) {
    return '$name आज अनुपस्थित';
  }

  @override
  String widgetLate(String name) {
    return '$name आज ढिलो आयो';
  }

  @override
  String widgetLeave(String name) {
    return '$name आज बिदामा';
  }

  @override
  String get widgetNotMarked => 'हाजिरी अझै भएको छैन';

  @override
  String get widgetDayOff => 'आज विद्यालय बिदा';

  @override
  String get widgetNoFees => 'शुल्क बाँकी छैन';

  @override
  String widgetFeesDue(String amount) {
    return 'बाँकी शुल्क: $amount';
  }

  @override
  String widgetFeesOverdue(String amount) {
    return 'म्याद नाघेको शुल्क: $amount';
  }

  @override
  String widgetExamToday(String subject) {
    return 'आज $subject परीक्षा';
  }

  @override
  String widgetExamTomorrow(String subject) {
    return 'भोलि $subject परीक्षा';
  }

  @override
  String widgetExamIn(String subject, int n) {
    return '$n दिनमा $subject परीक्षा';
  }

  @override
  String get widgetLockedPrompt => 'आजको विवरण हेर्न एप खोल्नुहोस्';

  @override
  String get widgetAttendance => 'हाजिरी';

  @override
  String get widgetInSchool => 'आज विद्यालयमा';

  @override
  String get widgetAbsentToday => 'आज अनुपस्थित';

  @override
  String get widgetLateToday => 'आज ढिलो आयो';

  @override
  String get widgetOnLeave => 'आज बिदामा';

  @override
  String get widgetNotMarkedYet => 'हाजिरी भएको छैन';

  @override
  String get widgetOpenForToday => 'आजको लागि एप खोल्नुहोस्';

  @override
  String get widgetFees => 'शुल्क';

  @override
  String get widgetFeesPaid => 'सबै तिरिसकियो';

  @override
  String widgetFeesDueBy(String amount) {
    return '$amount बाँकी';
  }

  @override
  String widgetFeesOverdueBy(String amount) {
    return '$amount म्याद नाघेको';
  }

  @override
  String get widgetNextExam => 'अर्को परीक्षा';

  @override
  String widgetExamOn(String subject, String date) {
    return '$date मा $subject';
  }

  @override
  String widgetUpdated(String time) {
    return '$time मा अद्यावधिक';
  }

  @override
  String widgetUpdatedOn(String date) {
    return '$date मा अद्यावधिक';
  }

  @override
  String get widgetNextClass => 'अर्को कक्षा';

  @override
  String widgetClassNow(String time) {
    return 'अहिले · $time सम्म';
  }

  @override
  String widgetClassNowValue(String what) {
    return 'अहिले · $what';
  }

  @override
  String get widgetNoClasses => 'आज कुनै कक्षा छैन';

  @override
  String get widgetClassesDone => 'आजका कक्षा सकिए';

  @override
  String get widgetRegisters => 'कक्षाको हाजिरी';

  @override
  String widgetRegistersDue(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n कक्षाको हाजिरी बाँकी',
    );
    return '$_temp0';
  }

  @override
  String get widgetRegistersDone => 'हाजिरी सकियो';

  @override
  String widgetHoliday(String name) {
    return 'बिदा: $name';
  }

  @override
  String get widgetMessages => 'सन्देश';

  @override
  String widgetUnread(int n) {
    return '$n नपढिएका';
  }

  @override
  String get widgetNoUnread => 'नयाँ सन्देश छैन';

  @override
  String get widgetAttendanceToday => 'आजको हाजिरी';

  @override
  String widgetPresentPercent(String percent) {
    return '$percent% उपस्थित';
  }

  @override
  String get widgetNotTakenYet => 'अझै लिइएको छैन';

  @override
  String get widgetInbox => 'इनबक्स';

  @override
  String widgetWaiting(int n) {
    return '$n वटा बाँकी';
  }

  @override
  String get widgetNothingWaiting => 'केही बाँकी छैन';

  @override
  String get widgetCollectedToday => 'आज उठेको';

  @override
  String get errorInsecureAddress =>
      'यो विद्यालयको ठेगाना सुरक्षित छैन (https:// बाट सुरु हुनुपर्छ), त्यसैले एप यसमा जोडिँदैन।';

  @override
  String get websiteAddressInsecure =>
      'https:// बाट सुरु हुने विद्यालयको सुरक्षित ठेगाना लेख्नुहोस्';

  @override
  String get configInsecureTitle => 'यो एप ठीकसँग मिलाइएको छैन';

  @override
  String get configInsecureBody =>
      'यो एप असुरक्षित सर्भर ठेगाना प्रयोग गर्ने गरी बनाइएको छ, त्यसैले सुरक्षित रूपमा साइन इन गर्न सक्दैन। कृपया एपको पछिल्लो संस्करण इन्स्टल गर्नुहोस् वा आफ्नो विद्यालयलाई सम्पर्क गर्नुहोस्।';

  @override
  String configInsecureDetail(String name) {
    return 'विकासकर्ताका लागि: रिलिज बिल्डमा $name https:// बाट सुरु हुनुपर्छ।';
  }

  @override
  String sessionEndedAt(String school) {
    return '$school मा तपाईंको सत्र सकियो। कृपया फेरि साइन इन गर्नुहोस्।';
  }

  @override
  String get appLockDisableReason =>
      'एप लक बन्द गर्न आफू नै हो भनी पुष्टि गर्नुहोस्';

  @override
  String get signInSchoolLabel => 'विद्यालय';

  @override
  String get signInSchoolChoose => 'आफ्नो विद्यालय छान्नुहोस्';

  @override
  String get signInSchoolHint =>
      'भर्ना नम्बर हरेक विद्यालयले छुट्टाछुट्टै दिन्छ, त्यसैले तपाईंलाई भर्ना नम्बर दिने विद्यालय छान्नुहोस्।';

  @override
  String get signInSchoolRequired =>
      'भर्ना नम्बरबाट साइन इन गर्न आफ्नो विद्यालय छान्नुहोस्।';

  @override
  String get signInSchoolPickerTitle => 'कुन विद्यालय?';

  @override
  String get signInSchoolPickerSubtitle =>
      'तपाईंलाई भर्ना नम्बर दिने विद्यालय खोज्नुहोस्।';

  @override
  String get draftRestored =>
      'मस्यौदा फर्काइयो: पहिले लिएर सुरक्षित नगरिएको हाजिरी फेरि देखाइएको छ।';

  @override
  String get rollCallKeptOffline =>
      'इन्टरनेट नभएकाले हाजिरी अझै सुरक्षित भएको छैन। यो यही फोनमा राखिएको छ।';

  @override
  String get retry => 'फेरि प्रयास';

  @override
  String rollCallBackOnline(String section) {
    return 'इन्टरनेट फर्कियो। $section को हाजिरी अहिले सुरक्षित गर्ने?';
  }

  @override
  String get saveNow => 'अहिले सुरक्षित गर्नुहोस्';

  @override
  String get later => 'पछि';

  @override
  String approvePaymentConfirm(String amount, String name) {
    return '$name को $amount स्वीकृत गर्ने?';
  }

  @override
  String get paymentStudentLabel => 'विद्यार्थी';

  @override
  String get paymentAmountLabel => 'रकम';

  @override
  String get paymentMethodLabel => 'भुक्तानी माध्यम';

  @override
  String get paymentReferenceLabel => 'सन्दर्भ नम्बर';

  @override
  String get paymentReceiptLabel => 'रसिद नम्बर';

  @override
  String attendanceDueFor(String section) {
    return 'हाजिरी लिन बाँकी · $section';
  }

  @override
  String get passStatusDeparted => 'विद्यालय बाहिर';

  @override
  String get passStatusReturned => 'फर्किसकेको';

  @override
  String get passTypeDay => 'दिनको पास';

  @override
  String get passTypeHome => 'घर जाने पास';

  @override
  String get passTypeMedical => 'उपचार';

  @override
  String get passTypeEmergency => 'आपतकालीन';

  @override
  String get idCardTapQr => 'स्क्यान गर्न ठूलो देखाउन कोडमा थिच्नुहोस्।';

  @override
  String get reduceEffectsLowRam => 'यो फोन सहज चलोस् भनेर सुरुदेखि नै खुला छ।';

  @override
  String updatedAt(String time) {
    return '$time मा अद्यावधिक';
  }

  @override
  String get openLinkTitle => 'यो लिङ्क खोल्ने?';

  @override
  String get notificationsAskTitle => 'नोटिफिकेसन खोल्ने?';

  @override
  String get notificationsAskBody =>
      'अनुपस्थितिको जानकारी, शुल्कको सम्झना र विद्यालयका सूचना यही फोनमा पाउनुहोस्।';

  @override
  String get allow => 'अनुमति दिनुहोस्';

  @override
  String get notificationsOffTitle => 'यो एपका नोटिफिकेसन बन्द छन्';

  @override
  String get notificationsOffHint => 'अनुमति दिन थिच्नुहोस्।';

  @override
  String get notificationsBlocked =>
      'फोनको सेटिङमा गएर यो एपका नोटिफिकेसन खोल्नुहोस्।';

  @override
  String feesAdvanceHeld(String amount) {
    return 'अग्रिम जम्मा: $amount';
  }

  @override
  String get receiptTest => 'परीक्षण';

  @override
  String receiptExcess(String amount) {
    return 'बढी तिरेको $amount अग्रिममा राखियो';
  }

  @override
  String get methodCash => 'नगद';

  @override
  String get methodBank => 'बैंक जम्मा';

  @override
  String get methodCheque => 'चेक';

  @override
  String get methodQr => 'QR / वालेट';

  @override
  String get resultWithheld => 'नतिजा रोकिएको: ऐच्छिक विषय छनोट भइसकेको छैन';

  @override
  String resultMissingElectives(String groups) {
    return 'छनोट गर्न बाँकी: $groups';
  }

  @override
  String get searchNameOrAdmission => 'नाम वा भर्ना नम्बरले खोज्नुहोस्';

  @override
  String defaultersNoMatch(String query) {
    return '“$query” सँग मिल्ने विद्यार्थी छैन।';
  }

  @override
  String get undo => 'पूर्ववत् गर्नुहोस्';

  @override
  String galleryPhotoLabel(int n, int total) {
    return 'तस्बिर $n, जम्मा $total मध्ये';
  }

  @override
  String galleryVideoLabel(int n, int total) {
    return 'भिडियो $n, जम्मा $total मध्ये';
  }

  @override
  String get showMore => 'थप हेर्नुहोस्';

  @override
  String get showLess => 'कम देखाउनुहोस्';

  @override
  String get signInCodeLabel => 'अथेन्टिकेटर कोड';

  @override
  String get signInCodeHint => 'अथेन्टिकेटर एपको ६ अङ्कको कोड, वा रिकभरी कोड।';

  @override
  String get signInCodeRequired => 'अथेन्टिकेटर एपको ६ अङ्कको कोड लेख्नुहोस्।';

  @override
  String get openSchoolWebsite => 'विद्यालयको वेबसाइट खोल्नुहोस्';

  @override
  String get grossPay => 'कुल तलब';

  @override
  String get payslipSchoolSsf => 'विद्यालयको SSF योगदान';

  @override
  String get payslipTdsAdjusted =>
      'यो तलबपर्चीको आयकर (TDS) विद्यालयले तोकेको हो।';

  @override
  String get errorSchoolClosed =>
      'यो विद्यालयले एपमा आफ्नो खाता बन्द गरेको छ। आफ्ना रेकर्डका लागि विद्यालयमा सम्पर्क गर्नुहोस्।';

  @override
  String get removeThisAccount => 'यो खाता हटाउनुहोस्';

  @override
  String get signInAsStaff => 'कर्मचारी';

  @override
  String get signInShowPassword => 'पासवर्ड देखाउनुहोस्';

  @override
  String get signInHidePassword => 'पासवर्ड लुकाउनुहोस्';

  @override
  String get signInHelpLink => 'साइन इन गर्न मद्दत चाहियो?';

  @override
  String get signInHelpTitle => 'कसरी साइन इन गर्ने';

  @override
  String get signInHelpParent =>
      'विद्यालयलाई दिएको मोबाइल नम्बर र विद्यालयले पठाएको एप पिन।';

  @override
  String get signInHelpStudent =>
      'आफ्नो भर्ना नम्बर र विद्यालयले दिएको एप पिन।';

  @override
  String get signInHelpStaff => 'विद्यालयको इमेल (वा मोबाइल नम्बर) र पासवर्ड।';

  @override
  String get signInCallOffice => 'विद्यालय कार्यालयमा फोन गर्नुहोस्';

  @override
  String get signInLoginLabel => 'फोन, इमेल वा भर्ना नम्बर';

  @override
  String get signInSecretLabel => 'पिन वा पासवर्ड';

  @override
  String get signInLettersKeyboard => 'अक्षर टाइप गर्नुहोस् (इमेल)';

  @override
  String get signInNumbersKeyboard => 'अङ्क टाइप गर्नुहोस् (फोन)';

  @override
  String get themeLight => 'उज्यालो';

  @override
  String get themeDark => 'अँध्यारो';

  @override
  String get themeSystem => 'फोन जस्तै';

  @override
  String get tabHome => 'गृह';

  @override
  String get tabPeople => 'व्यक्तिहरू';

  @override
  String get tabInbox => 'इनबक्स';

  @override
  String get tabMenu => 'मेनु';

  @override
  String get adminAttendanceToday => 'आजको हाजिरी';

  @override
  String adminPresentOf(int present, int marked) {
    return '$marked मध्ये $present उपस्थित';
  }

  @override
  String adminSectionsMarked(int marked, int total) {
    return '$total मध्ये $marked कक्षाको हाजिरी भयो';
  }

  @override
  String get adminNotTakenYet => 'आज अझै हाजिरी लिइएको छैन';

  @override
  String get adminNeedsAttention => 'ध्यान दिनुपर्ने';

  @override
  String get adminAtAGlance => 'एक नजरमा';

  @override
  String get adminShortcuts => 'छिटो पहुँच';

  @override
  String adminReceipts(int count) {
    return '$count रसिद';
  }

  @override
  String adminMonthTotal(String amount, String month) {
    return '$month मा $amount';
  }

  @override
  String adminPastDue(String amount) {
    return '$amount म्याद नाघेको';
  }

  @override
  String adminCollectedShare(String percent) {
    return 'यस वर्षको शुल्कको $percent% उठ्यो';
  }

  @override
  String adminAdmitted(int count) {
    return 'यस वर्ष +$count भर्ना';
  }

  @override
  String adminGirlsBoys(int girls, int boys) {
    return '$girls छात्रा · $boys छात्र';
  }

  @override
  String adminChange(String change) {
    return 'अघिल्लो विद्यालय दिनभन्दा $change अंक';
  }

  @override
  String get adminAttendanceChart => 'पछिल्ला १४ विद्यालय दिनको हाजिरी';

  @override
  String get adminFeesChart => 'पछिल्ला ३० दिनको शुल्क संकलन';

  @override
  String adminChartSpoken(String title, String list) {
    return '$title: $list';
  }

  @override
  String adminAverage(String percent) {
    return 'औसत $percent%';
  }

  @override
  String get attnDeposits => 'स्वीकृत गर्नुपर्ने बैंक जम्मा';

  @override
  String get attnLeave => 'निर्णय गर्नुपर्ने बिदा अनुरोध';

  @override
  String get attnRegisters => 'आज हाजिरी नलिइएका कक्षा';

  @override
  String get attnMarks => 'अंक बाँकी रहेका परीक्षा';

  @override
  String get attnMessages => 'नपढिएका अभिभावक सन्देश';

  @override
  String get attnAdmissions => 'नयाँ भर्ना सोधपुछ';

  @override
  String get attnContact => 'नयाँ सम्पर्क सन्देश';

  @override
  String get inboxDecide => 'तपाईंको निर्णय चाहिने';

  @override
  String get inboxFollowUp => 'सम्पर्क गर्नुपर्ने';

  @override
  String get inboxEmptyTitle => 'सबै काम सकियो';

  @override
  String get inboxEmptyBody =>
      'तपाईंलाई चाहिने बिदा अनुरोध, बैंक जम्मा र सोधपुछ यहाँ देखिन्छन्।';

  @override
  String get searchStaff => 'नाम, पद वा फोनबाट खोज्नुहोस्';

  @override
  String get noStudentsFound => 'कुनै विद्यार्थी भेटिएन।';

  @override
  String get noStaffFound => 'कुनै कर्मचारी भेटिएन।';

  @override
  String get guardiansTitle => 'अभिभावक';

  @override
  String get attendanceThisYear => 'यस वर्षको हाजिरी';

  @override
  String schoolDaysCount(int count) {
    return '$count विद्यालय दिन';
  }

  @override
  String get detailsTitle => 'विवरण';

  @override
  String get dateOfBirth => 'जन्म मिति';

  @override
  String get bloodGroup => 'रक्त समूह';

  @override
  String get addressLabel => 'ठेगाना';

  @override
  String get admittedOn => 'भर्ना मिति';

  @override
  String get admissionNoLabel => 'भर्ना नं.';

  @override
  String get primaryContact => 'मुख्य';

  @override
  String get nothingOwed => 'केही बाँकी छैन';

  @override
  String invoicesCount(int count) {
    return '$count नतिरेको बिल';
  }

  @override
  String get menuDaily => 'दैनिक';

  @override
  String get menuAcademics => 'शैक्षिक';

  @override
  String get menuCommunication => 'सञ्चार';

  @override
  String get menuWebsite => 'वेबसाइट र म';

  @override
  String get schoolAttendanceTitle => 'विद्यालयको हाजिरी';

  @override
  String get feeSummaryTitle => 'शुल्क सारांश';

  @override
  String get postNoticeTitle => 'सूचना प्रकाशित गर्नुहोस्';

  @override
  String get admissionInquiriesTitle => 'भर्ना सोधपुछ';

  @override
  String get contactMessagesTitle => 'सम्पर्क सन्देश';

  @override
  String get adminSetupHint =>
      'कक्षा, शुल्क संरचना, परीक्षा र वेबसाइट मिलाउने काम वेब एडमिन प्यानलमै हुन्छ।';

  @override
  String get inquiryStatusNew => 'नयाँ';

  @override
  String get inquiryStatusContacted => 'सम्पर्क गरियो';

  @override
  String get inquiryStatusUnderReview => 'विचाराधीन';

  @override
  String get inquiryStatusClosed => 'बन्द';

  @override
  String get inquiryOpen => 'खुला';

  @override
  String get inquiryAll => 'सबै';

  @override
  String get inquiryNone => 'यहाँ कुनै सोधपुछ छैन।';

  @override
  String get inquiryNotes => 'कार्यालयका लागि टिप्पणी';

  @override
  String get inquirySaved => 'सुरक्षित गरियो।';

  @override
  String get inquiryStatus => 'अवस्था';

  @override
  String applyingFor(String grade) {
    return '$grade का लागि';
  }

  @override
  String get saveLabel => 'सुरक्षित गर्नुहोस्';

  @override
  String get noticeBodyField => 'विवरण';

  @override
  String get noticeAudience => 'कसका लागि?';

  @override
  String get noticeEveryone => 'सबैजना';

  @override
  String get noticeCategory => 'वर्ग';

  @override
  String get noticeNoCategory => 'वर्ग छैन';

  @override
  String get noticePin => 'माथि पिन गर्नुहोस्';

  @override
  String get noticeExpires => 'देखाउने अन्तिम मिति';

  @override
  String get noticeNoExpiry => 'अन्तिम मिति छैन';

  @override
  String get noticePublish => 'सूचना प्रकाशित गर्नुहोस्';

  @override
  String get noticePublished => 'सूचना प्रकाशित भयो।';

  @override
  String get noticeTitleRequired => 'शीर्षक लेख्नुहोस्।';

  @override
  String get noticeHelp =>
      'तपाईंले छानेका व्यक्तिहरूका लागि विद्यालयको वेबसाइट र एपमा देखिन्छ।';

  @override
  String get noticeConfirm => 'यो सूचना अहिले प्रकाशित गर्ने?';

  @override
  String get smsTitle => 'SMS पठाउनुहोस्';

  @override
  String get smsHistoryTitle => 'पठाइएका SMS';

  @override
  String get smsTo => 'कसलाई पठाउने';

  @override
  String get smsTargetAllGuardians => 'सबै अभिभावक';

  @override
  String get smsTargetClass => 'पूरै कक्षा';

  @override
  String get smsTargetSections => 'छानिएका सेक्सन';

  @override
  String get smsTargetStaff => 'सबै कर्मचारी';

  @override
  String smsNumbers(int count) {
    return '$count नम्बर';
  }

  @override
  String smsUpToNumbers(int count) {
    return 'बढीमा $count नम्बर';
  }

  @override
  String get smsClass => 'कक्षा';

  @override
  String get smsSections => 'सेक्सन';

  @override
  String get smsPickClass => 'कक्षा छान्नुहोस्।';

  @override
  String get smsPickSection => 'कम्तीमा एउटा सेक्सन छान्नुहोस्।';

  @override
  String get smsNoClasses => 'अझै कुनै कक्षा वा सेक्सन बनाइएको छैन।';

  @override
  String get smsMessage => 'सन्देश';

  @override
  String get smsMessageRequired => 'सन्देश लेख्नुहोस्।';

  @override
  String smsCounter(int chars, int max, int parts) {
    return '$chars/$max अक्षर · प्रत्येकलाई $parts SMS';
  }

  @override
  String get smsUnicodeHint =>
      'नेपाली अक्षर: एउटा SMS मा ७० अक्षर अट्छ, लामो सन्देशको प्रत्येक भागमा ६७।';

  @override
  String get smsGsmHint =>
      'अंग्रेजी अक्षर: एउटा SMS मा १६० अक्षर अट्छ, लामो सन्देशको प्रत्येक भागमा १५३।';

  @override
  String get smsPurpose => 'प्रयोजन';

  @override
  String get smsPurposeEmergency => 'आपतकालीन';

  @override
  String get smsPurposeAnnouncement => 'सूचना';

  @override
  String get smsPurposeFeeDue => 'शुल्क सम्झना';

  @override
  String get smsPurposeCustom => 'अन्य';

  @override
  String smsLeftToday(int left, int limit) {
    return 'आज $limit मध्ये $left SMS बाँकी';
  }

  @override
  String smsBalance(int credits) {
    return 'गेटवे ब्यालेन्स: $credits क्रेडिट';
  }

  @override
  String get smsNoGateway =>
      'SMS अझै मिलाइएको छैन। विद्यालयका एडमिनले वेबसाइटमा Sparrow वा Aakash SMS को विवरण थप्नुपर्छ।';

  @override
  String get smsTestMode => 'परीक्षण मोड: सन्देश रेकर्ड हुन्छ तर पठाइँदैन।';

  @override
  String get smsReview => 'प्राप्तकर्ता र खर्च हेर्नुहोस्';

  @override
  String smsConfirmTitle(int count) {
    return '$count नम्बरमा पठाउने?';
  }

  @override
  String smsConfirmBody(int parts, int credits) {
    return 'प्रत्येक नम्बरमा $parts SMS जान्छ। अनुमानित क्रेडिट: $credits।';
  }

  @override
  String smsRepeatsDropped(int count) {
    return 'दोहोरिएका $count नम्बरमा एउटै प्रति मात्र जान्छ।';
  }

  @override
  String smsInvalidSkipped(int count) {
    return '$count अमान्य नम्बर छोडिन्छ।';
  }

  @override
  String get smsOverLimit =>
      'यसका लागि आज बाँकी भन्दा धेरै SMS चाहिन्छ। सानो समूहलाई पठाउनुहोस् वा भोलि फेरि प्रयास गर्नुहोस्।';

  @override
  String get smsSendNow => 'अहिले पठाउनुहोस्';

  @override
  String smsQueued(int count, int credits) {
    return '$count SMS पठाउन लाइनमा राखियो ($credits क्रेडिट)। यी पृष्ठभूमिमा पठाइन्छन्।';
  }

  @override
  String get smsHistoryNone => 'अहिलेसम्म कुनै SMS पठाइएको छैन';

  @override
  String get smsHistoryNoneHint =>
      'तपाईंले पठाएका सन्देश कति गए भन्ने सहित यहाँ देखिन्छन्।';

  @override
  String smsSent(int count) {
    return 'पठाइयो $count';
  }

  @override
  String smsWaiting(int count) {
    return 'बाँकी $count';
  }

  @override
  String smsFailed(int count) {
    return 'असफल $count';
  }

  @override
  String smsCredits(int count) {
    return '$count क्रेडिट';
  }

  @override
  String smsBy(String name) {
    return '$name द्वारा';
  }

  @override
  String get smsRecipients => 'प्राप्तकर्ता';

  @override
  String get smsEstimatedCredits => 'अनुमानित क्रेडिट';

  @override
  String smsTooLong(int max) {
    return 'सन्देश $max अक्षरभित्र छोट्याउनुहोस्।';
  }

  @override
  String get editorRole => 'सामग्री सम्पादक';

  @override
  String get editorShortcuts => 'वेबसाइट र सूचना';

  @override
  String get slipHubTitle => 'फारम र भेटघाट';

  @override
  String get slipTitle => 'अनुमति पत्र';

  @override
  String get slipNone => 'अहिले कुनै अनुमति पत्र छैन।';

  @override
  String slipAnswerBy(String date) {
    return '$date सम्म जवाफ दिनुहोस्';
  }

  @override
  String slipClosedOn(String date) {
    return '$date मा बन्द भयो';
  }

  @override
  String get slipInfoOnly => 'जानकारीका लागि';

  @override
  String get slipAllowed => 'अनुमति दिइयो';

  @override
  String get slipDeclined => 'अस्वीकार गरियो';

  @override
  String get slipNotAnswered => 'जवाफ दिइएको छैन';

  @override
  String get slipAnswer => 'जवाफ दिनुहोस्';

  @override
  String get slipChange => 'परिवर्तन गर्नुहोस्';

  @override
  String slipFor(String name) {
    return '$name का लागि अनुमति';
  }

  @override
  String get slipAllow => 'अनुमति दिन्छु';

  @override
  String get slipDecline => 'अनुमति दिन्नँ';

  @override
  String get slipNote => 'विद्यालयका लागि टिप्पणी (ऐच्छिक)';

  @override
  String get slipSend => 'जवाफ पठाउनुहोस्';

  @override
  String get slipSent => 'जवाफ पठाइयो।';

  @override
  String get slipChooseAnswer => 'अनुमति दिने वा नदिने छान्नुहोस्।';

  @override
  String slipWaitingCount(int count) {
    return '$count जवाफ बाँकी';
  }

  @override
  String slipAnsweredBy(String name) {
    return '$name ले जवाफ दिनुभयो';
  }

  @override
  String get slipNew => 'नयाँ अनुमति पत्र';

  @override
  String get slipAdminNone => 'अहिलेसम्म कुनै अनुमति पत्र छैन।';

  @override
  String slipCounts(int allowed, int declined, int waiting) {
    return '$allowed अनुमति · $declined अस्वीकार · $waiting जवाफ बाँकी';
  }

  @override
  String get slipOpen => 'खुला';

  @override
  String get slipClosed => 'बन्द';

  @override
  String get slipTitleField => 'शीर्षक';

  @override
  String get slipDetailsField => 'विवरण (ऐच्छिक)';

  @override
  String get slipDueField => 'जवाफ दिने अन्तिम मिति';

  @override
  String get slipChooseDue => 'जवाफ दिने अन्तिम मिति छान्नुहोस्।';

  @override
  String get slipRequiresResponse => 'अभिभावकले जवाफ दिनैपर्छ';

  @override
  String get slipRequiresResponseHint => 'बन्द भए अभिभावकले पढ्ने मात्र हो।';

  @override
  String get slipNewHelp =>
      'अभिभावकले तपाईंले छानेको मितिसम्म एपबाट हरेक बच्चाका लागि अनुमति दिने वा नदिने जवाफ दिन्छन्।';

  @override
  String get slipPublish => 'अनुमति पत्र प्रकाशित गर्नुहोस्';

  @override
  String get slipPublishConfirm =>
      'यो अनुमति पत्र अहिले प्रकाशित गर्ने? अभिभावकलाई सूचना जान्छ।';

  @override
  String get slipPublished => 'अनुमति पत्र प्रकाशित भयो।';

  @override
  String get ptmTitle => 'अभिभावक–शिक्षक भेटघाट';

  @override
  String get ptmShort => 'भेटघाट';

  @override
  String get ptmNone => 'अहिले बुक गर्ने कुनै भेटघाट छैन।';

  @override
  String get ptmStaffNone =>
      'अहिलेसम्म कुनै भेटघाट छैन। आफ्नो कक्षाका लागि भेटघाटको दिन खोल्नुहोस्।';

  @override
  String ptmWhen(String date, String start, String end) {
    return '$date, $start–$end';
  }

  @override
  String ptmWithTeacher(String name) {
    return '$name सँग';
  }

  @override
  String ptmFreeSlots(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count समय खाली',
      zero: 'सबै समय बुक भइसके',
    );
    return '$_temp0';
  }

  @override
  String get ptmBook => 'समय बुक गर्नुहोस्';

  @override
  String ptmBookedAt(String time) {
    return '$time बुक भयो';
  }

  @override
  String get ptmCancelBooking => 'बुकिङ रद्द गर्नुहोस्';

  @override
  String get ptmCancelClosed => 'अब रद्द गर्न मिल्दैन';

  @override
  String ptmCancelConfirm(String name, String time) {
    return '$time मा $name को भेटघाट रद्द गर्ने?';
  }

  @override
  String get ptmCancelled => 'बुकिङ रद्द भयो।';

  @override
  String ptmChooseTime(String name) {
    return '$name का लागि समय छान्नुहोस्';
  }

  @override
  String get ptmTaken => 'बुक भइसकेको';

  @override
  String ptmBookTime(String time) {
    return '$time बुक गर्नुहोस्';
  }

  @override
  String ptmBooked(String time) {
    return '$time का लागि बुक भयो।';
  }

  @override
  String get ptmNoFreeTimes => 'खाली समय बाँकी छैन।';

  @override
  String ptmCancelHint(int hours) {
    return '$hours घण्टा अगाडिसम्म रद्द गर्न सकिन्छ।';
  }

  @override
  String ptmBookedCount(int booked, int total) {
    return '$total मध्ये $booked बुक भयो';
  }

  @override
  String get ptmOver => 'सकियो';

  @override
  String get ptmNew => 'नयाँ भेटघाट';

  @override
  String get ptmTitleField => 'शीर्षक (ऐच्छिक)';

  @override
  String get ptmTeacher => 'शिक्षक';

  @override
  String get ptmDate => 'मिति';

  @override
  String get ptmStart => 'सुरु';

  @override
  String get ptmEnd => 'अन्त्य';

  @override
  String get ptmSlotLength => 'हरेक परिवारका लागि समय';

  @override
  String ptmMinutes(int minutes) {
    return '$minutes मिनेट';
  }

  @override
  String get ptmLocation => 'स्थान (ऐच्छिक)';

  @override
  String get ptmSections => 'कक्षाहरू';

  @override
  String get ptmNewHelp =>
      'यी कक्षाका अभिभावकलाई सूचना जान्छ र उहाँहरूले एपबाट समय बुक गर्नुहुन्छ।';

  @override
  String get ptmChooseSections => 'कम्तीमा एउटा कक्षा छान्नुहोस्।';

  @override
  String get ptmChooseDate => 'मिति छान्नुहोस्।';

  @override
  String get ptmChooseTeacher => 'शिक्षक छान्नुहोस्।';

  @override
  String get ptmEndAfterStart => 'अन्त्य समय सुरु समयभन्दा पछि हुनुपर्छ।';

  @override
  String get ptmCreate => 'भेटघाट खोल्नुहोस्';

  @override
  String get ptmCreated => 'भेटघाट खोलियो। अभिभावकलाई जानकारी दिइयो।';

  @override
  String get ptmNoSections => 'तपाईंसँग भेटघाट खोल्ने कुनै कक्षा छैन।';

  @override
  String get ptmFree => 'खाली';

  @override
  String ptmParent(String name) {
    return 'अभिभावक: $name';
  }

  @override
  String get rsvpTitle => 'कार्यक्रमका जवाफ';

  @override
  String get rsvpUpcoming => 'आउँदा कार्यक्रम';

  @override
  String get rsvpGoing => 'आउँछौं';

  @override
  String get rsvpMaybe => 'सायद';

  @override
  String get rsvpNotGoing => 'आउँदैनौं';

  @override
  String rsvpPeople(int count) {
    return '$count जना';
  }

  @override
  String get rsvpHowMany => 'तपाईंहरू कति जना आउँदै हुनुहुन्छ?';

  @override
  String get rsvpSave => 'जवाफ सुरक्षित गर्नुहोस्';

  @override
  String get rsvpSaved => 'जवाफ सुरक्षित भयो।';

  @override
  String get rsvpYourReply => 'तपाईंको जवाफ';

  @override
  String get rsvpClosed => 'जवाफ दिने समय सकियो।';

  @override
  String rsvpPeopleComing(int count) {
    return '$count जना आउँदैछन्';
  }

  @override
  String get rsvpNoEvents => 'देखाउने कुनै कार्यक्रम छैन।';

  @override
  String get rsvpNoReplies => 'अहिलेसम्म कुनै जवाफ छैन।';

  @override
  String get rsvpReplyHint =>
      'तपाईंको परिवार आउँदैछ कि छैन, विद्यालयलाई जानकारी दिनुहोस्।';

  @override
  String get viewAll => 'सबै हेर्नुहोस्';

  @override
  String get periodNow => 'अहिले';

  @override
  String get periodNext => 'अर्को';

  @override
  String attendanceInMonth(String month) {
    return '$month को हाजिरी';
  }

  @override
  String rollNumber(int roll) {
    return 'रोल $roll';
  }
}
