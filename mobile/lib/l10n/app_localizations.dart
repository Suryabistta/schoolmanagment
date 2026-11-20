import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_en.dart';
import 'app_localizations_ne.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('en'),
    Locale('ne'),
  ];

  /// No description provided for @appTitle.
  ///
  /// In en, this message translates to:
  /// **'School'**
  String get appTitle;

  /// No description provided for @tabHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get tabHome;

  /// No description provided for @tabNotices.
  ///
  /// In en, this message translates to:
  /// **'Notices'**
  String get tabNotices;

  /// No description provided for @tabEvents.
  ///
  /// In en, this message translates to:
  /// **'Events'**
  String get tabEvents;

  /// No description provided for @tabNews.
  ///
  /// In en, this message translates to:
  /// **'News'**
  String get tabNews;

  /// No description provided for @tabMore.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get tabMore;

  /// No description provided for @gallery.
  ///
  /// In en, this message translates to:
  /// **'Gallery'**
  String get gallery;

  /// No description provided for @admissionInquiry.
  ///
  /// In en, this message translates to:
  /// **'Admission inquiry'**
  String get admissionInquiry;

  /// No description provided for @contactSchool.
  ///
  /// In en, this message translates to:
  /// **'Contact the school'**
  String get contactSchool;

  /// No description provided for @aboutContactDetails.
  ///
  /// In en, this message translates to:
  /// **'About & contact details'**
  String get aboutContactDetails;

  /// No description provided for @settings.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get settings;

  /// No description provided for @latestNotices.
  ///
  /// In en, this message translates to:
  /// **'Latest notices'**
  String get latestNotices;

  /// No description provided for @upcomingEvents.
  ///
  /// In en, this message translates to:
  /// **'Upcoming events'**
  String get upcomingEvents;

  /// No description provided for @seeAll.
  ///
  /// In en, this message translates to:
  /// **'See all'**
  String get seeAll;

  /// No description provided for @noCurrentNotices.
  ///
  /// In en, this message translates to:
  /// **'No current notices.'**
  String get noCurrentNotices;

  /// No description provided for @noUpcomingEvents.
  ///
  /// In en, this message translates to:
  /// **'No upcoming events.'**
  String get noUpcomingEvents;

  /// No description provided for @noNewsYet.
  ///
  /// In en, this message translates to:
  /// **'No news yet.'**
  String get noNewsYet;

  /// No description provided for @aboutContact.
  ///
  /// In en, this message translates to:
  /// **'About & contact'**
  String get aboutContact;

  /// No description provided for @established.
  ///
  /// In en, this message translates to:
  /// **'Established {year}'**
  String established(String year);

  /// No description provided for @openInMaps.
  ///
  /// In en, this message translates to:
  /// **'Open in maps'**
  String get openInMaps;

  /// No description provided for @call.
  ///
  /// In en, this message translates to:
  /// **'Call'**
  String get call;

  /// No description provided for @admissions.
  ///
  /// In en, this message translates to:
  /// **'Admissions'**
  String get admissions;

  /// No description provided for @officeHours.
  ///
  /// In en, this message translates to:
  /// **'Office hours'**
  String get officeHours;

  /// No description provided for @changeSchool.
  ///
  /// In en, this message translates to:
  /// **'Change school'**
  String get changeSchool;

  /// No description provided for @changeSchoolQuestion.
  ///
  /// In en, this message translates to:
  /// **'Change school?'**
  String get changeSchoolQuestion;

  /// No description provided for @changeSchoolWarning.
  ///
  /// In en, this message translates to:
  /// **'You will stop getting notifications from this school.'**
  String get changeSchoolWarning;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @change.
  ///
  /// In en, this message translates to:
  /// **'Change'**
  String get change;

  /// No description provided for @notifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notifications;

  /// No description provided for @pushNotSetUp.
  ///
  /// In en, this message translates to:
  /// **'Notifications are not set up in this build.'**
  String get pushNotSetUp;

  /// No description provided for @pushNotSent.
  ///
  /// In en, this message translates to:
  /// **'This school does not send notifications.'**
  String get pushNotSent;

  /// No description provided for @alwaysOn.
  ///
  /// In en, this message translates to:
  /// **'Always on'**
  String get alwaysOn;

  /// No description provided for @channelAnnouncements.
  ///
  /// In en, this message translates to:
  /// **'Announcements (closures, emergencies)'**
  String get channelAnnouncements;

  /// No description provided for @showDatesIn.
  ///
  /// In en, this message translates to:
  /// **'Show dates in'**
  String get showDatesIn;

  /// No description provided for @dateSchool.
  ///
  /// In en, this message translates to:
  /// **'School\'s default'**
  String get dateSchool;

  /// No description provided for @dateAd.
  ///
  /// In en, this message translates to:
  /// **'AD (English)'**
  String get dateAd;

  /// No description provided for @dateBs.
  ///
  /// In en, this message translates to:
  /// **'BS (Bikram Sambat)'**
  String get dateBs;

  /// No description provided for @dateBsNe.
  ///
  /// In en, this message translates to:
  /// **'BS in Nepali (वि.सं.)'**
  String get dateBsNe;

  /// No description provided for @language.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get language;

  /// No description provided for @languageSystem.
  ///
  /// In en, this message translates to:
  /// **'Device language'**
  String get languageSystem;

  /// No description provided for @languageEnglish.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get languageEnglish;

  /// No description provided for @languageNepali.
  ///
  /// In en, this message translates to:
  /// **'नेपाली'**
  String get languageNepali;

  /// No description provided for @cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get cancelled;

  /// No description provided for @itemsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 item} other{{count} items}}'**
  String itemsCount(int count);

  /// No description provided for @searchNotices.
  ///
  /// In en, this message translates to:
  /// **'Search notices'**
  String get searchNotices;

  /// No description provided for @noNoticesFound.
  ///
  /// In en, this message translates to:
  /// **'No notices found.'**
  String get noNoticesFound;

  /// No description provided for @searchNews.
  ///
  /// In en, this message translates to:
  /// **'Search news'**
  String get searchNews;

  /// No description provided for @noNewsFound.
  ///
  /// In en, this message translates to:
  /// **'No news found.'**
  String get noNewsFound;

  /// No description provided for @upcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming'**
  String get upcoming;

  /// No description provided for @past.
  ///
  /// In en, this message translates to:
  /// **'Past'**
  String get past;

  /// No description provided for @noPastEvents.
  ///
  /// In en, this message translates to:
  /// **'No past events.'**
  String get noPastEvents;

  /// No description provided for @openOnWebsite.
  ///
  /// In en, this message translates to:
  /// **'Open on website'**
  String get openOnWebsite;

  /// No description provided for @notice.
  ///
  /// In en, this message translates to:
  /// **'Notice'**
  String get notice;

  /// No description provided for @validUntil.
  ///
  /// In en, this message translates to:
  /// **'Valid until {date}'**
  String validUntil(String date);

  /// No description provided for @pinned.
  ///
  /// In en, this message translates to:
  /// **'Pinned'**
  String get pinned;

  /// No description provided for @expired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get expired;

  /// No description provided for @openAttachment.
  ///
  /// In en, this message translates to:
  /// **'Open attachment (PDF)'**
  String get openAttachment;

  /// No description provided for @event.
  ///
  /// In en, this message translates to:
  /// **'Event'**
  String get event;

  /// No description provided for @until.
  ///
  /// In en, this message translates to:
  /// **'Until {date}'**
  String until(String date);

  /// No description provided for @photos.
  ///
  /// In en, this message translates to:
  /// **'Photos'**
  String get photos;

  /// No description provided for @noAlbumsYet.
  ///
  /// In en, this message translates to:
  /// **'No albums yet.'**
  String get noAlbumsYet;

  /// No description provided for @album.
  ///
  /// In en, this message translates to:
  /// **'Album'**
  String get album;

  /// No description provided for @albumEmpty.
  ///
  /// In en, this message translates to:
  /// **'This album is empty.'**
  String get albumEmpty;

  /// No description provided for @sent.
  ///
  /// In en, this message translates to:
  /// **'Sent'**
  String get sent;

  /// No description provided for @sentReference.
  ///
  /// In en, this message translates to:
  /// **'{message}\n\nReference: {reference}'**
  String sentReference(String message, String reference);

  /// No description provided for @ok.
  ///
  /// In en, this message translates to:
  /// **'OK'**
  String get ok;

  /// No description provided for @consentRequired.
  ///
  /// In en, this message translates to:
  /// **'Please agree that the school may contact you about this inquiry.'**
  String get consentRequired;

  /// No description provided for @admissionIntro.
  ///
  /// In en, this message translates to:
  /// **'Ask {school} about admission. The office will contact you.'**
  String admissionIntro(String school);

  /// No description provided for @theSchool.
  ///
  /// In en, this message translates to:
  /// **'the school'**
  String get theSchool;

  /// No description provided for @guardianName.
  ///
  /// In en, this message translates to:
  /// **'Parent or guardian\'s name *'**
  String get guardianName;

  /// No description provided for @studentName.
  ///
  /// In en, this message translates to:
  /// **'Student\'s name *'**
  String get studentName;

  /// No description provided for @phoneRequiredLabel.
  ///
  /// In en, this message translates to:
  /// **'Phone *'**
  String get phoneRequiredLabel;

  /// No description provided for @phone.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get phone;

  /// No description provided for @phoneHint.
  ///
  /// In en, this message translates to:
  /// **'98XXXXXXXX'**
  String get phoneHint;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @applyingGrade.
  ///
  /// In en, this message translates to:
  /// **'Applying for grade *'**
  String get applyingGrade;

  /// No description provided for @applyingGradeHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. Grade 5, Class 11 Science'**
  String get applyingGradeHint;

  /// No description provided for @previousSchool.
  ///
  /// In en, this message translates to:
  /// **'Previous school'**
  String get previousSchool;

  /// No description provided for @message.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get message;

  /// No description provided for @messageRequiredLabel.
  ///
  /// In en, this message translates to:
  /// **'Message *'**
  String get messageRequiredLabel;

  /// No description provided for @consentLabel.
  ///
  /// In en, this message translates to:
  /// **'I agree that the school may contact me about this inquiry.'**
  String get consentLabel;

  /// No description provided for @sendInquiry.
  ///
  /// In en, this message translates to:
  /// **'Send inquiry'**
  String get sendInquiry;

  /// No description provided for @phoneOrEmailRequired.
  ///
  /// In en, this message translates to:
  /// **'Give a phone number or an email address so we can reply.'**
  String get phoneOrEmailRequired;

  /// No description provided for @yourName.
  ///
  /// In en, this message translates to:
  /// **'Your name *'**
  String get yourName;

  /// No description provided for @subject.
  ///
  /// In en, this message translates to:
  /// **'Subject *'**
  String get subject;

  /// No description provided for @messageTooShort.
  ///
  /// In en, this message translates to:
  /// **'Message must be at least 10 characters.'**
  String get messageTooShort;

  /// No description provided for @sendMessage.
  ///
  /// In en, this message translates to:
  /// **'Send message'**
  String get sendMessage;

  /// No description provided for @nameRequired.
  ///
  /// In en, this message translates to:
  /// **'Name is required.'**
  String get nameRequired;

  /// No description provided for @studentNameRequired.
  ///
  /// In en, this message translates to:
  /// **'Student\'s name is required.'**
  String get studentNameRequired;

  /// No description provided for @gradeRequired.
  ///
  /// In en, this message translates to:
  /// **'Grade is required.'**
  String get gradeRequired;

  /// No description provided for @subjectRequired.
  ///
  /// In en, this message translates to:
  /// **'Subject is required.'**
  String get subjectRequired;

  /// No description provided for @messageRequired.
  ///
  /// In en, this message translates to:
  /// **'Message is required.'**
  String get messageRequired;

  /// No description provided for @phoneRequired.
  ///
  /// In en, this message translates to:
  /// **'Phone number is required.'**
  String get phoneRequired;

  /// No description provided for @phoneInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a Nepali mobile (e.g. 9841234567) or landline number (e.g. 01-5550000).'**
  String get phoneInvalid;

  /// No description provided for @emailRequired.
  ///
  /// In en, this message translates to:
  /// **'Email is required.'**
  String get emailRequired;

  /// No description provided for @emailInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid email address.'**
  String get emailInvalid;

  /// No description provided for @couldNotOpenLink.
  ///
  /// In en, this message translates to:
  /// **'Could not open this link.'**
  String get couldNotOpenLink;

  /// No description provided for @errorGeneric.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong. Please try again.'**
  String get errorGeneric;

  /// No description provided for @errorOffline.
  ///
  /// In en, this message translates to:
  /// **'No internet connection. Check your data or Wi-Fi and try again.'**
  String get errorOffline;

  /// No description provided for @errorFormOffline.
  ///
  /// In en, this message translates to:
  /// **'No internet connection. Your form was not sent; please try again.'**
  String get errorFormOffline;

  /// No description provided for @errorNotFound.
  ///
  /// In en, this message translates to:
  /// **'This section is not available for this school.'**
  String get errorNotFound;

  /// No description provided for @errorRateLimited.
  ///
  /// In en, this message translates to:
  /// **'Too many requests. Please wait {seconds} seconds and try again.'**
  String errorRateLimited(int seconds);

  /// No description provided for @errorRateLimitedShort.
  ///
  /// In en, this message translates to:
  /// **'Too many requests. Please wait a moment and try again.'**
  String get errorRateLimitedShort;

  /// No description provided for @errorSuspended.
  ///
  /// In en, this message translates to:
  /// **'This school\'s website is temporarily unavailable.'**
  String get errorSuspended;

  /// No description provided for @tryAgain.
  ///
  /// In en, this message translates to:
  /// **'Try again'**
  String get tryAgain;

  /// No description provided for @offlineBanner.
  ///
  /// In en, this message translates to:
  /// **'Offline: showing saved content'**
  String get offlineBanner;

  /// No description provided for @loadMoreFailed.
  ///
  /// In en, this message translates to:
  /// **'Could not load more. Tap to retry.'**
  String get loadMoreFailed;

  /// No description provided for @nothingHere.
  ///
  /// In en, this message translates to:
  /// **'Nothing here yet.'**
  String get nothingHere;

  /// No description provided for @all.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get all;

  /// No description provided for @findYourSchool.
  ///
  /// In en, this message translates to:
  /// **'Find your school'**
  String get findYourSchool;

  /// No description provided for @searchSchoolName.
  ///
  /// In en, this message translates to:
  /// **'Search by school name'**
  String get searchSchoolName;

  /// No description provided for @noSchoolsFound.
  ///
  /// In en, this message translates to:
  /// **'No schools found. Try another name, or enter the website address below.'**
  String get noSchoolsFound;

  /// No description provided for @enterWebsiteAddress.
  ///
  /// In en, this message translates to:
  /// **'Enter school website address'**
  String get enterWebsiteAddress;

  /// No description provided for @websiteAddressTitle.
  ///
  /// In en, this message translates to:
  /// **'School website address'**
  String get websiteAddressTitle;

  /// No description provided for @websiteAddressHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. myschool.edu.np'**
  String get websiteAddressHint;

  /// No description provided for @websiteAddressInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a website address like myschool.edu.np'**
  String get websiteAddressInvalid;

  /// No description provided for @continueLabel.
  ///
  /// In en, this message translates to:
  /// **'Continue'**
  String get continueLabel;

  /// No description provided for @chooseDifferentSchool.
  ///
  /// In en, this message translates to:
  /// **'Choose a different school'**
  String get chooseDifferentSchool;

  /// No description provided for @open.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get open;

  /// No description provided for @appearance.
  ///
  /// In en, this message translates to:
  /// **'Appearance'**
  String get appearance;

  /// No description provided for @reduceEffects.
  ///
  /// In en, this message translates to:
  /// **'Reduce visual effects'**
  String get reduceEffects;

  /// No description provided for @reduceEffectsHint.
  ///
  /// In en, this message translates to:
  /// **'Turns off background blur. Faster on older phones.'**
  String get reduceEffectsHint;

  /// No description provided for @reduceEffectsDevice.
  ///
  /// In en, this message translates to:
  /// **'On because your device asks for reduced motion.'**
  String get reduceEffectsDevice;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['en', 'ne'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'en':
      return AppLocalizationsEn();
    case 'ne':
      return AppLocalizationsNe();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
