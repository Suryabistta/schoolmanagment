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

  /// No description provided for @hwSubmitButton.
  ///
  /// In en, this message translates to:
  /// **'Submit'**
  String get hwSubmitButton;

  /// No description provided for @hwSubmitViewButton.
  ///
  /// In en, this message translates to:
  /// **'View submission'**
  String get hwSubmitViewButton;

  /// No description provided for @hwSubmitHomework.
  ///
  /// In en, this message translates to:
  /// **'Submit homework'**
  String get hwSubmitHomework;

  /// No description provided for @hwSubmitTitle.
  ///
  /// In en, this message translates to:
  /// **'Submit homework'**
  String get hwSubmitTitle;

  /// No description provided for @hwSubmitStatusSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted'**
  String get hwSubmitStatusSubmitted;

  /// No description provided for @hwSubmitStatusSeen.
  ///
  /// In en, this message translates to:
  /// **'Seen ✓'**
  String get hwSubmitStatusSeen;

  /// No description provided for @hwSubmitLate.
  ///
  /// In en, this message translates to:
  /// **'Late'**
  String get hwSubmitLate;

  /// No description provided for @hwSubmitAddPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get hwSubmitAddPhoto;

  /// No description provided for @hwSubmitPhotosHint.
  ///
  /// In en, this message translates to:
  /// **'Take a clear photo of each page, up to {max}.'**
  String hwSubmitPhotosHint(int max);

  /// No description provided for @hwSubmitPhotoNumber.
  ///
  /// In en, this message translates to:
  /// **'Photo {number}'**
  String hwSubmitPhotoNumber(int number);

  /// No description provided for @hwSubmitRemovePhoto.
  ///
  /// In en, this message translates to:
  /// **'Remove photo'**
  String get hwSubmitRemovePhoto;

  /// No description provided for @hwSubmitNoteLabel.
  ///
  /// In en, this message translates to:
  /// **'Note for the teacher (optional)'**
  String get hwSubmitNoteLabel;

  /// No description provided for @hwSubmitSend.
  ///
  /// In en, this message translates to:
  /// **'Send to teacher'**
  String get hwSubmitSend;

  /// No description provided for @hwSubmitReplace.
  ///
  /// In en, this message translates to:
  /// **'Send again'**
  String get hwSubmitReplace;

  /// No description provided for @hwSubmitReplaceHint.
  ///
  /// In en, this message translates to:
  /// **'Sending again replaces the photos above.'**
  String get hwSubmitReplaceHint;

  /// No description provided for @hwSubmitSent.
  ///
  /// In en, this message translates to:
  /// **'Homework sent to the teacher.'**
  String get hwSubmitSent;

  /// No description provided for @hwSubmitNeedPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add at least one photo.'**
  String get hwSubmitNeedPhoto;

  /// No description provided for @hwSubmitSentBy.
  ///
  /// In en, this message translates to:
  /// **'Sent {when} by {name}'**
  String hwSubmitSentBy(String when, String name);

  /// No description provided for @hwSubmitSeenTitle.
  ///
  /// In en, this message translates to:
  /// **'The teacher has seen this homework'**
  String get hwSubmitSeenTitle;

  /// No description provided for @hwSubmitSeenHint.
  ///
  /// In en, this message translates to:
  /// **'It can no longer be changed.'**
  String get hwSubmitSeenHint;

  /// No description provided for @hwSubmitTeacherComment.
  ///
  /// In en, this message translates to:
  /// **'Teacher\'s comment'**
  String get hwSubmitTeacherComment;

  /// No description provided for @hwSubmitNote.
  ///
  /// In en, this message translates to:
  /// **'Note'**
  String get hwSubmitNote;

  /// No description provided for @hwSubmitSubmissions.
  ///
  /// In en, this message translates to:
  /// **'Submissions'**
  String get hwSubmitSubmissions;

  /// No description provided for @hwSubmitCounts.
  ///
  /// In en, this message translates to:
  /// **'{submitted} of {total} submitted'**
  String hwSubmitCounts(int submitted, int total);

  /// No description provided for @hwSubmitSeenCount.
  ///
  /// In en, this message translates to:
  /// **'{count} seen'**
  String hwSubmitSeenCount(int count);

  /// No description provided for @hwSubmitTabSubmitted.
  ///
  /// In en, this message translates to:
  /// **'Submitted ({count})'**
  String hwSubmitTabSubmitted(int count);

  /// No description provided for @hwSubmitTabMissing.
  ///
  /// In en, this message translates to:
  /// **'Not yet ({count})'**
  String hwSubmitTabMissing(int count);

  /// No description provided for @hwSubmitNoneYet.
  ///
  /// In en, this message translates to:
  /// **'No one has submitted yet.'**
  String get hwSubmitNoneYet;

  /// No description provided for @hwSubmitAllIn.
  ///
  /// In en, this message translates to:
  /// **'Everyone has submitted.'**
  String get hwSubmitAllIn;

  /// No description provided for @hwSubmitNew.
  ///
  /// In en, this message translates to:
  /// **'New'**
  String get hwSubmitNew;

  /// No description provided for @hwSubmitMarkSeen.
  ///
  /// In en, this message translates to:
  /// **'Mark seen'**
  String get hwSubmitMarkSeen;

  /// No description provided for @hwSubmitMarkSeenTitle.
  ///
  /// In en, this message translates to:
  /// **'Mark {name}\'s homework as seen?'**
  String hwSubmitMarkSeenTitle(String name);

  /// No description provided for @hwSubmitMarkSeenBody.
  ///
  /// In en, this message translates to:
  /// **'The family is told it was seen and can no longer change it.'**
  String get hwSubmitMarkSeenBody;

  /// No description provided for @hwSubmitCommentLabel.
  ///
  /// In en, this message translates to:
  /// **'Comment for the family (optional)'**
  String get hwSubmitCommentLabel;

  /// No description provided for @hwSubmitMarkedSeen.
  ///
  /// In en, this message translates to:
  /// **'Marked as seen.'**
  String get hwSubmitMarkedSeen;

  /// No description provided for @checkInTitle.
  ///
  /// In en, this message translates to:
  /// **'Today\'s attendance'**
  String get checkInTitle;

  /// No description provided for @checkInButton.
  ///
  /// In en, this message translates to:
  /// **'Check in'**
  String get checkInButton;

  /// No description provided for @checkInOutButton.
  ///
  /// In en, this message translates to:
  /// **'Check out'**
  String get checkInOutButton;

  /// No description provided for @checkInNotYet.
  ///
  /// In en, this message translates to:
  /// **'Not checked in yet. On time until {time}.'**
  String checkInNotYet(String time);

  /// No description provided for @checkInAt.
  ///
  /// In en, this message translates to:
  /// **'Checked in at {time}'**
  String checkInAt(String time);

  /// No description provided for @checkInInOut.
  ///
  /// In en, this message translates to:
  /// **'In {checkIn} · out {checkOut}'**
  String checkInInOut(String checkIn, String checkOut);

  /// No description provided for @checkInByOffice.
  ///
  /// In en, this message translates to:
  /// **'Marked by the office'**
  String get checkInByOffice;

  /// No description provided for @checkInOutDone.
  ///
  /// In en, this message translates to:
  /// **'Checked out at {time}.'**
  String checkInOutDone(String time);

  /// No description provided for @checkInOutConfirm.
  ///
  /// In en, this message translates to:
  /// **'Check out now?'**
  String get checkInOutConfirm;

  /// No description provided for @checkInOutConfirmBody.
  ///
  /// In en, this message translates to:
  /// **'You can check out once a day.'**
  String get checkInOutConfirmBody;

  /// No description provided for @checkInPrivacy.
  ///
  /// In en, this message translates to:
  /// **'Uses the school\'s clock. Your location is not recorded.'**
  String get checkInPrivacy;

  /// No description provided for @checkInStaffTitle.
  ///
  /// In en, this message translates to:
  /// **'Staff attendance'**
  String get checkInStaffTitle;

  /// No description provided for @checkInStaffArrived.
  ///
  /// In en, this message translates to:
  /// **'Checked in'**
  String get checkInStaffArrived;

  /// No description provided for @checkInStaffNotYet.
  ///
  /// In en, this message translates to:
  /// **'Not yet'**
  String get checkInStaffNotYet;

  /// No description provided for @checkInStaffOnLeave.
  ///
  /// In en, this message translates to:
  /// **'On leave'**
  String get checkInStaffOnLeave;

  /// No description provided for @checkInStaffOf.
  ///
  /// In en, this message translates to:
  /// **'{count} of {total} checked in'**
  String checkInStaffOf(int count, int total);

  /// No description provided for @checkInStaffLateAfter.
  ///
  /// In en, this message translates to:
  /// **'Late after {time}'**
  String checkInStaffLateAfter(String time);

  /// No description provided for @checkInStaffNone.
  ///
  /// In en, this message translates to:
  /// **'No active staff.'**
  String get checkInStaffNone;

  /// No description provided for @checkInStaffHoliday.
  ///
  /// In en, this message translates to:
  /// **'Holiday: {name}'**
  String checkInStaffHoliday(String name);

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

  /// No description provided for @noUpcomingEvents.
  ///
  /// In en, this message translates to:
  /// **'No upcoming events.'**
  String get noUpcomingEvents;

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

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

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

  /// No description provided for @schoolSection.
  ///
  /// In en, this message translates to:
  /// **'School'**
  String get schoolSection;

  /// No description provided for @portal.
  ///
  /// In en, this message translates to:
  /// **'School portal'**
  String get portal;

  /// No description provided for @portalTagline.
  ///
  /// In en, this message translates to:
  /// **'Routine, homework and your account'**
  String get portalTagline;

  /// No description provided for @portalShowPin.
  ///
  /// In en, this message translates to:
  /// **'Show PIN'**
  String get portalShowPin;

  /// No description provided for @portalHidePin.
  ///
  /// In en, this message translates to:
  /// **'Hide PIN'**
  String get portalHidePin;

  /// No description provided for @portalSignIn.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get portalSignIn;

  /// No description provided for @tabToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get tabToday;

  /// No description provided for @tabRoutine.
  ///
  /// In en, this message translates to:
  /// **'Routine'**
  String get tabRoutine;

  /// No description provided for @tabHomework.
  ///
  /// In en, this message translates to:
  /// **'Homework'**
  String get tabHomework;

  /// No description provided for @tabProfile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get tabProfile;

  /// No description provided for @tabAttendance.
  ///
  /// In en, this message translates to:
  /// **'Attendance'**
  String get tabAttendance;

  /// No description provided for @tabOverview.
  ///
  /// In en, this message translates to:
  /// **'Overview'**
  String get tabOverview;

  /// No description provided for @greeting.
  ///
  /// In en, this message translates to:
  /// **'Namaste, {name}'**
  String greeting(String name);

  /// No description provided for @dateBsSuffix.
  ///
  /// In en, this message translates to:
  /// **'{date} BS'**
  String dateBsSuffix(String date);

  /// No description provided for @todayRoutine.
  ///
  /// In en, this message translates to:
  /// **'Today\'s routine'**
  String get todayRoutine;

  /// No description provided for @teachingToday.
  ///
  /// In en, this message translates to:
  /// **'Your classes today'**
  String get teachingToday;

  /// No description provided for @noClassesToday.
  ///
  /// In en, this message translates to:
  /// **'No classes today'**
  String get noClassesToday;

  /// No description provided for @saturdayHoliday.
  ///
  /// In en, this message translates to:
  /// **'It\'s Saturday. Enjoy the holiday!'**
  String get saturdayHoliday;

  /// No description provided for @noHomework.
  ///
  /// In en, this message translates to:
  /// **'No homework'**
  String get noHomework;

  /// No description provided for @dueOn.
  ///
  /// In en, this message translates to:
  /// **'Due {date}'**
  String dueOn(String date);

  /// No description provided for @roomNumber.
  ///
  /// In en, this message translates to:
  /// **'Room {room}'**
  String roomNumber(String room);

  /// No description provided for @periodsToday.
  ///
  /// In en, this message translates to:
  /// **'Periods today'**
  String get periodsToday;

  /// No description provided for @homeworkSetToday.
  ///
  /// In en, this message translates to:
  /// **'Homework set today'**
  String get homeworkSetToday;

  /// No description provided for @academicYear.
  ///
  /// In en, this message translates to:
  /// **'Academic year'**
  String get academicYear;

  /// No description provided for @roleTeacher.
  ///
  /// In en, this message translates to:
  /// **'Teacher'**
  String get roleTeacher;

  /// No description provided for @roleAdmin.
  ///
  /// In en, this message translates to:
  /// **'Administrator'**
  String get roleAdmin;

  /// No description provided for @signOut.
  ///
  /// In en, this message translates to:
  /// **'Sign out'**
  String get signOut;

  /// No description provided for @signOutQuestion.
  ///
  /// In en, this message translates to:
  /// **'Sign out of the portal?'**
  String get signOutQuestion;

  /// No description provided for @signOutBody.
  ///
  /// In en, this message translates to:
  /// **'You will need your PIN to sign in again.'**
  String get signOutBody;

  /// No description provided for @comingSoon.
  ///
  /// In en, this message translates to:
  /// **'Coming soon'**
  String get comingSoon;

  /// No description provided for @servicesSection.
  ///
  /// In en, this message translates to:
  /// **'More features'**
  String get servicesSection;

  /// No description provided for @statStudents.
  ///
  /// In en, this message translates to:
  /// **'Students'**
  String get statStudents;

  /// No description provided for @statStaff.
  ///
  /// In en, this message translates to:
  /// **'Staff'**
  String get statStaff;

  /// No description provided for @statClasses.
  ///
  /// In en, this message translates to:
  /// **'Classes'**
  String get statClasses;

  /// No description provided for @statOutpasses.
  ///
  /// In en, this message translates to:
  /// **'Active gate passes'**
  String get statOutpasses;

  /// No description provided for @statBusRoutes.
  ///
  /// In en, this message translates to:
  /// **'Bus routes'**
  String get statBusRoutes;

  /// No description provided for @statHostelRooms.
  ///
  /// In en, this message translates to:
  /// **'Hostel rooms'**
  String get statHostelRooms;

  /// No description provided for @campusSection.
  ///
  /// In en, this message translates to:
  /// **'Campus'**
  String get campusSection;

  /// No description provided for @adminWebHint.
  ///
  /// In en, this message translates to:
  /// **'To manage records, use the web admin panel.'**
  String get adminWebHint;

  /// No description provided for @or.
  ///
  /// In en, this message translates to:
  /// **'or'**
  String get or;

  /// No description provided for @schoolSite.
  ///
  /// In en, this message translates to:
  /// **'School news & notices'**
  String get schoolSite;

  /// No description provided for @schoolNotListed.
  ///
  /// In en, this message translates to:
  /// **'School not listed?'**
  String get schoolNotListed;

  /// No description provided for @signInTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get signInTitle;

  /// No description provided for @signInLoginHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. 9801234567'**
  String get signInLoginHint;

  /// No description provided for @signInLoginRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter your phone number, admission number or email.'**
  String get signInLoginRequired;

  /// No description provided for @signInSecretRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter your PIN or password.'**
  String get signInSecretRequired;

  /// No description provided for @signInFailed.
  ///
  /// In en, this message translates to:
  /// **'Those details did not match. Check them and try again.'**
  String get signInFailed;

  /// No description provided for @signInHelp.
  ///
  /// In en, this message translates to:
  /// **'No PIN yet? Ask your school office to give you app access.'**
  String get signInHelp;

  /// No description provided for @browseSchoolTitle.
  ///
  /// In en, this message translates to:
  /// **'Find a school'**
  String get browseSchoolTitle;

  /// No description provided for @browseSchoolSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Read a school\'s notices, news and events without signing in.'**
  String get browseSchoolSubtitle;

  /// No description provided for @chooseSchoolTitle.
  ///
  /// In en, this message translates to:
  /// **'Choose a school'**
  String get chooseSchoolTitle;

  /// No description provided for @chooseSchoolSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Your details are linked to more than one school. Which one do you want to open?'**
  String get chooseSchoolSubtitle;

  /// No description provided for @roleGuardian.
  ///
  /// In en, this message translates to:
  /// **'Parent'**
  String get roleGuardian;

  /// No description provided for @noChildrenTitle.
  ///
  /// In en, this message translates to:
  /// **'No children linked yet'**
  String get noChildrenTitle;

  /// No description provided for @noChildrenBody.
  ///
  /// In en, this message translates to:
  /// **'Ask the school office to link your children to your phone number.'**
  String get noChildrenBody;

  /// No description provided for @attendanceTitle.
  ///
  /// In en, this message translates to:
  /// **'Attendance'**
  String get attendanceTitle;

  /// No description provided for @feesTitle.
  ///
  /// In en, this message translates to:
  /// **'Fees'**
  String get feesTitle;

  /// No description provided for @resultsTitle.
  ///
  /// In en, this message translates to:
  /// **'Results'**
  String get resultsTitle;

  /// No description provided for @calendarTitle.
  ///
  /// In en, this message translates to:
  /// **'Calendar'**
  String get calendarTitle;

  /// No description provided for @rollCallTitle.
  ///
  /// In en, this message translates to:
  /// **'Roll call'**
  String get rollCallTitle;

  /// No description provided for @statusPresent.
  ///
  /// In en, this message translates to:
  /// **'Present'**
  String get statusPresent;

  /// No description provided for @statusAbsent.
  ///
  /// In en, this message translates to:
  /// **'Absent'**
  String get statusAbsent;

  /// No description provided for @statusLate.
  ///
  /// In en, this message translates to:
  /// **'Late'**
  String get statusLate;

  /// No description provided for @statusLeave.
  ///
  /// In en, this message translates to:
  /// **'Leave'**
  String get statusLeave;

  /// No description provided for @notMarked.
  ///
  /// In en, this message translates to:
  /// **'Not marked'**
  String get notMarked;

  /// No description provided for @attendanceRate.
  ///
  /// In en, this message translates to:
  /// **'Attendance this month'**
  String get attendanceRate;

  /// No description provided for @attendanceNone.
  ///
  /// In en, this message translates to:
  /// **'No school days yet this month'**
  String get attendanceNone;

  /// No description provided for @previousMonth.
  ///
  /// In en, this message translates to:
  /// **'Previous month'**
  String get previousMonth;

  /// No description provided for @nextMonth.
  ///
  /// In en, this message translates to:
  /// **'Next month'**
  String get nextMonth;

  /// No description provided for @totalDue.
  ///
  /// In en, this message translates to:
  /// **'Total due'**
  String get totalDue;

  /// No description provided for @noDues.
  ///
  /// In en, this message translates to:
  /// **'All fees are paid. Thank you!'**
  String get noDues;

  /// No description provided for @payOnline.
  ///
  /// In en, this message translates to:
  /// **'Pay online (eSewa / Khalti)'**
  String get payOnline;

  /// No description provided for @payOnlineHint.
  ///
  /// In en, this message translates to:
  /// **'Opens the school\'s secure payment page in your browser.'**
  String get payOnlineHint;

  /// No description provided for @feesDue.
  ///
  /// In en, this message translates to:
  /// **'Due'**
  String get feesDue;

  /// No description provided for @includesLateFine.
  ///
  /// In en, this message translates to:
  /// **'Includes late fine'**
  String get includesLateFine;

  /// No description provided for @overdue.
  ///
  /// In en, this message translates to:
  /// **'Overdue'**
  String get overdue;

  /// No description provided for @recentPayments.
  ///
  /// In en, this message translates to:
  /// **'Recent payments'**
  String get recentPayments;

  /// No description provided for @awaitingApproval.
  ///
  /// In en, this message translates to:
  /// **'Awaiting approval'**
  String get awaitingApproval;

  /// No description provided for @resultsNone.
  ///
  /// In en, this message translates to:
  /// **'No results published yet'**
  String get resultsNone;

  /// No description provided for @resultsNoneHint.
  ///
  /// In en, this message translates to:
  /// **'Results appear here when the school publishes them.'**
  String get resultsNoneHint;

  /// No description provided for @gpa.
  ///
  /// In en, this message translates to:
  /// **'GPA'**
  String get gpa;

  /// No description provided for @grade.
  ///
  /// In en, this message translates to:
  /// **'Grade'**
  String get grade;

  /// No description provided for @rankN.
  ///
  /// In en, this message translates to:
  /// **'Rank {rank}'**
  String rankN(int rank);

  /// No description provided for @remark.
  ///
  /// In en, this message translates to:
  /// **'Remark'**
  String get remark;

  /// No description provided for @calendarNone.
  ///
  /// In en, this message translates to:
  /// **'No holidays or events this month'**
  String get calendarNone;

  /// No description provided for @holidayLabel.
  ///
  /// In en, this message translates to:
  /// **'Holiday'**
  String get holidayLabel;

  /// No description provided for @eventLabel.
  ///
  /// In en, this message translates to:
  /// **'Event'**
  String get eventLabel;

  /// No description provided for @forClass.
  ///
  /// In en, this message translates to:
  /// **'For {name}'**
  String forClass(String name);

  /// No description provided for @rollCallNone.
  ///
  /// In en, this message translates to:
  /// **'You have no classes to take attendance for.'**
  String get rollCallNone;

  /// No description provided for @rollCallNoStudents.
  ///
  /// In en, this message translates to:
  /// **'No students in this section.'**
  String get rollCallNoStudents;

  /// No description provided for @markedCount.
  ///
  /// In en, this message translates to:
  /// **'{marked} of {total} marked'**
  String markedCount(int marked, int total);

  /// No description provided for @markAllPresent.
  ///
  /// In en, this message translates to:
  /// **'All present'**
  String get markAllPresent;

  /// No description provided for @saveAttendance.
  ///
  /// In en, this message translates to:
  /// **'Save attendance'**
  String get saveAttendance;

  /// No description provided for @unmarkedLeft.
  ///
  /// In en, this message translates to:
  /// **'{count} not marked yet'**
  String unmarkedLeft(int count);

  /// No description provided for @attendanceSaved.
  ///
  /// In en, this message translates to:
  /// **'Attendance saved.'**
  String get attendanceSaved;

  /// No description provided for @attendanceSavedAlerted.
  ///
  /// In en, this message translates to:
  /// **'Attendance saved. {count} parents were alerted about absences.'**
  String attendanceSavedAlerted(int count);

  /// No description provided for @attendanceLocked.
  ///
  /// In en, this message translates to:
  /// **'This day is locked. Ask a school admin to change it.'**
  String get attendanceLocked;

  /// No description provided for @holidayNoAttendance.
  ///
  /// In en, this message translates to:
  /// **'{holiday}: no attendance is taken.'**
  String holidayNoAttendance(String holiday);

  /// No description provided for @attendanceOffTitle.
  ///
  /// In en, this message translates to:
  /// **'Attendance is not used by your school'**
  String get attendanceOffTitle;

  /// No description provided for @attendanceOffBody.
  ///
  /// In en, this message translates to:
  /// **'Ask the school office if you expected to take roll call here.'**
  String get attendanceOffBody;

  /// No description provided for @absenceAlerts.
  ///
  /// In en, this message translates to:
  /// **'Absence alerts'**
  String get absenceAlerts;

  /// No description provided for @absenceAlertsHint.
  ///
  /// In en, this message translates to:
  /// **'Tell me when my child is marked absent'**
  String get absenceAlertsHint;

  /// No description provided for @notificationsTitle.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notificationsTitle;

  /// No description provided for @notificationsNone.
  ///
  /// In en, this message translates to:
  /// **'No notifications yet'**
  String get notificationsNone;

  /// No description provided for @notificationsNoneHint.
  ///
  /// In en, this message translates to:
  /// **'Messages from the school will appear here.'**
  String get notificationsNoneHint;

  /// No description provided for @openLink.
  ///
  /// In en, this message translates to:
  /// **'Open link'**
  String get openLink;

  /// No description provided for @leaveTitle.
  ///
  /// In en, this message translates to:
  /// **'Leave'**
  String get leaveTitle;

  /// No description provided for @leaveRequests.
  ///
  /// In en, this message translates to:
  /// **'Leave requests'**
  String get leaveRequests;

  /// No description provided for @myLeave.
  ///
  /// In en, this message translates to:
  /// **'My leave'**
  String get myLeave;

  /// No description provided for @leaveToReview.
  ///
  /// In en, this message translates to:
  /// **'Waiting for your decision'**
  String get leaveToReview;

  /// No description provided for @leaveNone.
  ///
  /// In en, this message translates to:
  /// **'No leave requested yet'**
  String get leaveNone;

  /// No description provided for @requestLeave.
  ///
  /// In en, this message translates to:
  /// **'Request leave'**
  String get requestLeave;

  /// No description provided for @leaveChooseDates.
  ///
  /// In en, this message translates to:
  /// **'Choose dates'**
  String get leaveChooseDates;

  /// No description provided for @leaveReason.
  ///
  /// In en, this message translates to:
  /// **'Reason'**
  String get leaveReason;

  /// No description provided for @sendRequest.
  ///
  /// In en, this message translates to:
  /// **'Send request'**
  String get sendRequest;

  /// No description provided for @leaveFormIncomplete.
  ///
  /// In en, this message translates to:
  /// **'Choose the dates and write a reason.'**
  String get leaveFormIncomplete;

  /// No description provided for @leaveRequested.
  ///
  /// In en, this message translates to:
  /// **'Leave requested.'**
  String get leaveRequested;

  /// No description provided for @leaveApproved.
  ///
  /// In en, this message translates to:
  /// **'Leave approved.'**
  String get leaveApproved;

  /// No description provided for @leaveRejected.
  ///
  /// In en, this message translates to:
  /// **'Leave rejected.'**
  String get leaveRejected;

  /// No description provided for @leaveCancelled.
  ///
  /// In en, this message translates to:
  /// **'Request cancelled.'**
  String get leaveCancelled;

  /// No description provided for @approve.
  ///
  /// In en, this message translates to:
  /// **'Approve'**
  String get approve;

  /// No description provided for @reject.
  ///
  /// In en, this message translates to:
  /// **'Reject'**
  String get reject;

  /// No description provided for @leaveStatusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get leaveStatusPending;

  /// No description provided for @leaveStatusApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get leaveStatusApproved;

  /// No description provided for @leaveStatusRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get leaveStatusRejected;

  /// No description provided for @leaveStatusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get leaveStatusCancelled;

  /// No description provided for @daysCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 day} other{{count} days}}'**
  String daysCount(int count);

  /// No description provided for @transportTitle.
  ///
  /// In en, this message translates to:
  /// **'Bus'**
  String get transportTitle;

  /// No description provided for @transportNone.
  ///
  /// In en, this message translates to:
  /// **'No bus assigned'**
  String get transportNone;

  /// No description provided for @transportNoneHint.
  ///
  /// In en, this message translates to:
  /// **'If your child uses the school bus, ask the office to add them to a route.'**
  String get transportNoneHint;

  /// No description provided for @busStop.
  ///
  /// In en, this message translates to:
  /// **'Stop'**
  String get busStop;

  /// No description provided for @pickupTime.
  ///
  /// In en, this message translates to:
  /// **'Pickup'**
  String get pickupTime;

  /// No description provided for @dropTime.
  ///
  /// In en, this message translates to:
  /// **'Drop'**
  String get dropTime;

  /// No description provided for @monthlyFare.
  ///
  /// In en, this message translates to:
  /// **'Monthly fare'**
  String get monthlyFare;

  /// No description provided for @busNumber.
  ///
  /// In en, this message translates to:
  /// **'Bus number'**
  String get busNumber;

  /// No description provided for @contacts.
  ///
  /// In en, this message translates to:
  /// **'Contacts'**
  String get contacts;

  /// No description provided for @driver.
  ///
  /// In en, this message translates to:
  /// **'Driver'**
  String get driver;

  /// No description provided for @helper.
  ///
  /// In en, this message translates to:
  /// **'Helper'**
  String get helper;

  /// No description provided for @libraryTitle.
  ///
  /// In en, this message translates to:
  /// **'Library'**
  String get libraryTitle;

  /// No description provided for @borrowedBooks.
  ///
  /// In en, this message translates to:
  /// **'Borrowed now'**
  String get borrowedBooks;

  /// No description provided for @noBorrowedBooks.
  ///
  /// In en, this message translates to:
  /// **'No books borrowed'**
  String get noBorrowedBooks;

  /// No description provided for @returnedBooks.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get returnedBooks;

  /// No description provided for @returnedOn.
  ///
  /// In en, this message translates to:
  /// **'Returned {date}'**
  String returnedOn(String date);

  /// No description provided for @overdueDays.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 day late} other{{count} days late}}'**
  String overdueDays(int count);

  /// No description provided for @fineAmount.
  ///
  /// In en, this message translates to:
  /// **'Fine {amount}'**
  String fineAmount(String amount);

  /// No description provided for @payslipsTitle.
  ///
  /// In en, this message translates to:
  /// **'Payslips'**
  String get payslipsTitle;

  /// No description provided for @payslipsNone.
  ///
  /// In en, this message translates to:
  /// **'No payslips yet'**
  String get payslipsNone;

  /// No description provided for @staffNotLinked.
  ///
  /// In en, this message translates to:
  /// **'Your account is not linked to a staff record. Ask the school office.'**
  String get staffNotLinked;

  /// No description provided for @paid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get paid;

  /// No description provided for @basicSalary.
  ///
  /// In en, this message translates to:
  /// **'Basic salary'**
  String get basicSalary;

  /// No description provided for @allowances.
  ///
  /// In en, this message translates to:
  /// **'Allowances'**
  String get allowances;

  /// No description provided for @deductions.
  ///
  /// In en, this message translates to:
  /// **'Deductions'**
  String get deductions;

  /// No description provided for @netPay.
  ///
  /// In en, this message translates to:
  /// **'Net pay'**
  String get netPay;

  /// No description provided for @paidOn.
  ///
  /// In en, this message translates to:
  /// **'Paid on'**
  String get paidOn;

  /// No description provided for @downloadReceipt.
  ///
  /// In en, this message translates to:
  /// **'Download receipt (PDF)'**
  String get downloadReceipt;

  /// No description provided for @downloadReportCard.
  ///
  /// In en, this message translates to:
  /// **'Download report card (PDF)'**
  String get downloadReportCard;

  /// No description provided for @assignHomework.
  ///
  /// In en, this message translates to:
  /// **'Assign homework'**
  String get assignHomework;

  /// No description provided for @classSection.
  ///
  /// In en, this message translates to:
  /// **'Class & section'**
  String get classSection;

  /// No description provided for @homeworkTitle.
  ///
  /// In en, this message translates to:
  /// **'Title'**
  String get homeworkTitle;

  /// No description provided for @homeworkDetails.
  ///
  /// In en, this message translates to:
  /// **'What to do'**
  String get homeworkDetails;

  /// No description provided for @homeworkFormIncomplete.
  ///
  /// In en, this message translates to:
  /// **'Choose the class and subject, and fill in the title and details.'**
  String get homeworkFormIncomplete;

  /// No description provided for @homeworkAssigned.
  ///
  /// In en, this message translates to:
  /// **'Homework assigned.'**
  String get homeworkAssigned;

  /// No description provided for @roleStudent.
  ///
  /// In en, this message translates to:
  /// **'Student'**
  String get roleStudent;

  /// No description provided for @marksTitle.
  ///
  /// In en, this message translates to:
  /// **'Marks'**
  String get marksTitle;

  /// No description provided for @marksNoSubjects.
  ///
  /// In en, this message translates to:
  /// **'You are not assigned to any subject yet.'**
  String get marksNoSubjects;

  /// No description provided for @examTerm.
  ///
  /// In en, this message translates to:
  /// **'Exam'**
  String get examTerm;

  /// No description provided for @published.
  ///
  /// In en, this message translates to:
  /// **'published'**
  String get published;

  /// No description provided for @marksLocked.
  ///
  /// In en, this message translates to:
  /// **'These results are published, so marks are locked.'**
  String get marksLocked;

  /// No description provided for @fullMarks.
  ///
  /// In en, this message translates to:
  /// **'Full marks: theory {theory}, practical {practical}'**
  String fullMarks(String theory, String practical);

  /// No description provided for @theory.
  ///
  /// In en, this message translates to:
  /// **'Theory'**
  String get theory;

  /// No description provided for @practical.
  ///
  /// In en, this message translates to:
  /// **'Practical'**
  String get practical;

  /// No description provided for @saveMarks.
  ///
  /// In en, this message translates to:
  /// **'Save marks'**
  String get saveMarks;

  /// No description provided for @marksSaved.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{Marks saved for 1 student.} other{Marks saved for {count} students.}}'**
  String marksSaved(int count);

  /// No description provided for @hostelTitle.
  ///
  /// In en, this message translates to:
  /// **'Hostel'**
  String get hostelTitle;

  /// No description provided for @hostelNone.
  ///
  /// In en, this message translates to:
  /// **'Not staying in the hostel'**
  String get hostelNone;

  /// No description provided for @hostelBuilding.
  ///
  /// In en, this message translates to:
  /// **'Hostel'**
  String get hostelBuilding;

  /// No description provided for @hostelRoom.
  ///
  /// In en, this message translates to:
  /// **'Room'**
  String get hostelRoom;

  /// No description provided for @hostelBed.
  ///
  /// In en, this message translates to:
  /// **'Bed'**
  String get hostelBed;

  /// No description provided for @warden.
  ///
  /// In en, this message translates to:
  /// **'Warden'**
  String get warden;

  /// No description provided for @gatePassesTitle.
  ///
  /// In en, this message translates to:
  /// **'Gate passes'**
  String get gatePassesTitle;

  /// No description provided for @gatePassesNone.
  ///
  /// In en, this message translates to:
  /// **'No gate passes yet'**
  String get gatePassesNone;

  /// No description provided for @leftAt.
  ///
  /// In en, this message translates to:
  /// **'Left'**
  String get leftAt;

  /// No description provided for @dueBack.
  ///
  /// In en, this message translates to:
  /// **'Due back'**
  String get dueBack;

  /// No description provided for @cameBack.
  ///
  /// In en, this message translates to:
  /// **'Came back'**
  String get cameBack;

  /// No description provided for @messagesTitle.
  ///
  /// In en, this message translates to:
  /// **'Messages'**
  String get messagesTitle;

  /// No description provided for @messagesNone.
  ///
  /// In en, this message translates to:
  /// **'No messages yet'**
  String get messagesNone;

  /// No description provided for @messageAbout.
  ///
  /// In en, this message translates to:
  /// **'Message about {name}'**
  String messageAbout(String name);

  /// No description provided for @send.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get send;

  /// No description provided for @writeToTeacher.
  ///
  /// In en, this message translates to:
  /// **'Write to {teacher} about {student}'**
  String writeToTeacher(String teacher, String student);

  /// No description provided for @noClassTeacher.
  ///
  /// In en, this message translates to:
  /// **'{student}\'s class has no class teacher on the app yet.'**
  String noClassTeacher(String student);

  /// No description provided for @aboutStudent.
  ///
  /// In en, this message translates to:
  /// **'About {name}'**
  String aboutStudent(String name);

  /// No description provided for @writeMessage.
  ///
  /// In en, this message translates to:
  /// **'Write a message'**
  String get writeMessage;

  /// No description provided for @readOnlyConversation.
  ///
  /// In en, this message translates to:
  /// **'You can read this conversation but not reply.'**
  String get readOnlyConversation;

  /// No description provided for @roleAccountant.
  ///
  /// In en, this message translates to:
  /// **'Accountant'**
  String get roleAccountant;

  /// No description provided for @collectedToday.
  ///
  /// In en, this message translates to:
  /// **'Collected today'**
  String get collectedToday;

  /// No description provided for @collectedMonth.
  ///
  /// In en, this message translates to:
  /// **'Collected in {month}'**
  String collectedMonth(String month);

  /// No description provided for @outstandingDues.
  ///
  /// In en, this message translates to:
  /// **'Outstanding dues'**
  String get outstandingDues;

  /// No description provided for @duesByClass.
  ///
  /// In en, this message translates to:
  /// **'Dues by class'**
  String get duesByClass;

  /// No description provided for @studentsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 student} other{{count} students}}'**
  String studentsCount(int count);

  /// No description provided for @noPaymentsYet.
  ///
  /// In en, this message translates to:
  /// **'No payments yet'**
  String get noPaymentsYet;

  /// No description provided for @newMessage.
  ///
  /// In en, this message translates to:
  /// **'New message'**
  String get newMessage;

  /// No description provided for @chooseParent.
  ///
  /// In en, this message translates to:
  /// **'Choose a parent'**
  String get chooseParent;

  /// No description provided for @searchStudentOrParent.
  ///
  /// In en, this message translates to:
  /// **'Search student or parent'**
  String get searchStudentOrParent;

  /// No description provided for @noParentsFound.
  ///
  /// In en, this message translates to:
  /// **'No parents found'**
  String get noParentsFound;

  /// No description provided for @messageToParent.
  ///
  /// In en, this message translates to:
  /// **'Message {parent} about {student}'**
  String messageToParent(String parent, String student);

  /// No description provided for @errorSessionExpired.
  ///
  /// In en, this message translates to:
  /// **'Your session has ended. Please sign in again.'**
  String get errorSessionExpired;

  /// No description provided for @errorForbidden.
  ///
  /// In en, this message translates to:
  /// **'You don\'t have access to this. Ask the school office if you think you should.'**
  String get errorForbidden;

  /// No description provided for @errorServer.
  ///
  /// In en, this message translates to:
  /// **'The school\'s server had a problem. Please try again in a few minutes.'**
  String get errorServer;

  /// No description provided for @conversationClosed.
  ///
  /// In en, this message translates to:
  /// **'This conversation is closed because the student, parent or teacher changed. Start a new message instead.'**
  String get conversationClosed;

  /// No description provided for @marksFixErrors.
  ///
  /// In en, this message translates to:
  /// **'Fix the marks shown in red'**
  String get marksFixErrors;

  /// No description provided for @marksOutOfRange.
  ///
  /// In en, this message translates to:
  /// **'Enter 0 to {full}'**
  String marksOutOfRange(String full);

  /// No description provided for @discardChangesTitle.
  ///
  /// In en, this message translates to:
  /// **'Discard your changes?'**
  String get discardChangesTitle;

  /// No description provided for @discardChangesBody.
  ///
  /// In en, this message translates to:
  /// **'What you entered has not been saved.'**
  String get discardChangesBody;

  /// No description provided for @keepEditing.
  ///
  /// In en, this message translates to:
  /// **'Keep editing'**
  String get keepEditing;

  /// No description provided for @discard.
  ///
  /// In en, this message translates to:
  /// **'Discard'**
  String get discard;

  /// No description provided for @addPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get addPhoto;

  /// No description provided for @photoAttached.
  ///
  /// In en, this message translates to:
  /// **'Photo attached'**
  String get photoAttached;

  /// No description provided for @takePhoto.
  ///
  /// In en, this message translates to:
  /// **'Take photo'**
  String get takePhoto;

  /// No description provided for @chooseFromGallery.
  ///
  /// In en, this message translates to:
  /// **'Choose from gallery'**
  String get chooseFromGallery;

  /// No description provided for @quietHoursNote.
  ///
  /// In en, this message translates to:
  /// **'Teachers get no alerts between {from} and {to}; they\'ll see your message in the morning.'**
  String quietHoursNote(String from, String to);

  /// No description provided for @classNoticeTitle.
  ///
  /// In en, this message translates to:
  /// **'Class notice'**
  String get classNoticeTitle;

  /// No description provided for @classNoticeIncomplete.
  ///
  /// In en, this message translates to:
  /// **'Choose a class and write a title and message.'**
  String get classNoticeIncomplete;

  /// No description provided for @classNoticeSent.
  ///
  /// In en, this message translates to:
  /// **'Notice sent to the class\'s parents.'**
  String get classNoticeSent;

  /// No description provided for @classNoticeNoSections.
  ///
  /// In en, this message translates to:
  /// **'You have no classes to send to.'**
  String get classNoticeNoSections;

  /// No description provided for @classNoticeHelp.
  ///
  /// In en, this message translates to:
  /// **'Sends a phone notification to every parent in the class. {remaining} left today.'**
  String classNoticeHelp(int remaining);

  /// No description provided for @classNoticeSection.
  ///
  /// In en, this message translates to:
  /// **'Class'**
  String get classNoticeSection;

  /// No description provided for @classNoticeTitleField.
  ///
  /// In en, this message translates to:
  /// **'Title'**
  String get classNoticeTitleField;

  /// No description provided for @classNoticeBody.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get classNoticeBody;

  /// No description provided for @homeworkScreenTitle.
  ///
  /// In en, this message translates to:
  /// **'Homework'**
  String get homeworkScreenTitle;

  /// No description provided for @timetableScreenTitle.
  ///
  /// In en, this message translates to:
  /// **'Timetable'**
  String get timetableScreenTitle;

  /// No description provided for @noHomeworkHint.
  ///
  /// In en, this message translates to:
  /// **'New homework from teachers will show up here.'**
  String get noHomeworkHint;

  /// No description provided for @noTimetable.
  ///
  /// In en, this message translates to:
  /// **'No timetable yet'**
  String get noTimetable;

  /// No description provided for @noTimetableHint.
  ///
  /// In en, this message translates to:
  /// **'The school hasn\'t published this class\'s timetable.'**
  String get noTimetableHint;

  /// No description provided for @noClassesThisDay.
  ///
  /// In en, this message translates to:
  /// **'No classes on this day'**
  String get noClassesThisDay;

  /// No description provided for @dueToday.
  ///
  /// In en, this message translates to:
  /// **'Due today'**
  String get dueToday;

  /// No description provided for @dueTomorrow.
  ///
  /// In en, this message translates to:
  /// **'Due tomorrow'**
  String get dueTomorrow;

  /// No description provided for @breakTime.
  ///
  /// In en, this message translates to:
  /// **'Break'**
  String get breakTime;

  /// No description provided for @assemblyTime.
  ///
  /// In en, this message translates to:
  /// **'Assembly'**
  String get assemblyTime;

  /// No description provided for @nowLabel.
  ///
  /// In en, this message translates to:
  /// **'Now'**
  String get nowLabel;

  /// No description provided for @periodNumber.
  ///
  /// In en, this message translates to:
  /// **'Period {n}'**
  String periodNumber(int n);

  /// No description provided for @daySun.
  ///
  /// In en, this message translates to:
  /// **'Sun'**
  String get daySun;

  /// No description provided for @dayMon.
  ///
  /// In en, this message translates to:
  /// **'Mon'**
  String get dayMon;

  /// No description provided for @dayTue.
  ///
  /// In en, this message translates to:
  /// **'Tue'**
  String get dayTue;

  /// No description provided for @dayWed.
  ///
  /// In en, this message translates to:
  /// **'Wed'**
  String get dayWed;

  /// No description provided for @dayThu.
  ///
  /// In en, this message translates to:
  /// **'Thu'**
  String get dayThu;

  /// No description provided for @dayFri.
  ///
  /// In en, this message translates to:
  /// **'Fri'**
  String get dayFri;

  /// No description provided for @leaveWithdraw.
  ///
  /// In en, this message translates to:
  /// **'Withdraw'**
  String get leaveWithdraw;

  /// No description provided for @leaveWithdrawConfirm.
  ///
  /// In en, this message translates to:
  /// **'Withdraw this leave request?'**
  String get leaveWithdrawConfirm;

  /// No description provided for @leaveApproveConfirm.
  ///
  /// In en, this message translates to:
  /// **'Approve {name}\'s leave for {days, plural, =1{1 day} other{{days} days}}?'**
  String leaveApproveConfirm(String name, int days);

  /// No description provided for @leaveRejectConfirm.
  ///
  /// In en, this message translates to:
  /// **'Reject {name}\'s leave for {days, plural, =1{1 day} other{{days} days}}?'**
  String leaveRejectConfirm(String name, int days);

  /// No description provided for @leaveNoteOptional.
  ///
  /// In en, this message translates to:
  /// **'Note (optional)'**
  String get leaveNoteOptional;

  /// No description provided for @classNoticeConfirm.
  ///
  /// In en, this message translates to:
  /// **'Send this notice to all parents of {section}?'**
  String classNoticeConfirm(String section);

  /// No description provided for @openHomeworkFile.
  ///
  /// In en, this message translates to:
  /// **'Open attachment'**
  String get openHomeworkFile;

  /// No description provided for @fullWeek.
  ///
  /// In en, this message translates to:
  /// **'Full week'**
  String get fullWeek;

  /// No description provided for @security.
  ///
  /// In en, this message translates to:
  /// **'Security'**
  String get security;

  /// No description provided for @appLockTitle.
  ///
  /// In en, this message translates to:
  /// **'Lock with fingerprint or face'**
  String get appLockTitle;

  /// No description provided for @appLockHint.
  ///
  /// In en, this message translates to:
  /// **'Ask for your fingerprint, face or phone PIN when opening the app. The screen is also hidden in recent apps.'**
  String get appLockHint;

  /// No description provided for @appLockUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Set up a fingerprint, face or screen lock on this phone first.'**
  String get appLockUnavailable;

  /// No description provided for @lockAfter.
  ///
  /// In en, this message translates to:
  /// **'Lock again after'**
  String get lockAfter;

  /// No description provided for @lockImmediately.
  ///
  /// In en, this message translates to:
  /// **'Immediately'**
  String get lockImmediately;

  /// No description provided for @lockAfterMinutes.
  ///
  /// In en, this message translates to:
  /// **'{n, plural, =1{1 minute} other{{n} minutes}}'**
  String lockAfterMinutes(int n);

  /// No description provided for @unlock.
  ///
  /// In en, this message translates to:
  /// **'Unlock'**
  String get unlock;

  /// No description provided for @unlockReason.
  ///
  /// In en, this message translates to:
  /// **'Unlock the school app'**
  String get unlockReason;

  /// No description provided for @appLockedHint.
  ///
  /// In en, this message translates to:
  /// **'Locked to keep your child\'s details private.'**
  String get appLockedHint;

  /// No description provided for @appLockOfferTitle.
  ///
  /// In en, this message translates to:
  /// **'Lock the app?'**
  String get appLockOfferTitle;

  /// No description provided for @appLockOfferBody.
  ///
  /// In en, this message translates to:
  /// **'Use your fingerprint, face or phone PIN so only you can see marks, fees and messages.'**
  String get appLockOfferBody;

  /// No description provided for @appLockEnableReason.
  ///
  /// In en, this message translates to:
  /// **'Confirm it\'s you to turn on the app lock'**
  String get appLockEnableReason;

  /// No description provided for @notNow.
  ///
  /// In en, this message translates to:
  /// **'Not now'**
  String get notNow;

  /// No description provided for @turnOn.
  ///
  /// In en, this message translates to:
  /// **'Turn on'**
  String get turnOn;

  /// No description provided for @confirmPaymentReason.
  ///
  /// In en, this message translates to:
  /// **'Confirm it\'s you before paying fees'**
  String get confirmPaymentReason;

  /// No description provided for @openPdf.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get openPdf;

  /// No description provided for @sharePdf.
  ///
  /// In en, this message translates to:
  /// **'Share'**
  String get sharePdf;

  /// No description provided for @sharePdfHint.
  ///
  /// In en, this message translates to:
  /// **'WhatsApp, Viber, email…'**
  String get sharePdfHint;

  /// No description provided for @preparingPdf.
  ///
  /// In en, this message translates to:
  /// **'Preparing PDF…'**
  String get preparingPdf;

  /// No description provided for @pdfShareFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t download the PDF. Check your internet and try again.'**
  String get pdfShareFailed;

  /// No description provided for @downloadPayslip.
  ///
  /// In en, this message translates to:
  /// **'Payslip PDF'**
  String get downloadPayslip;

  /// No description provided for @idCardTitle.
  ///
  /// In en, this message translates to:
  /// **'ID card'**
  String get idCardTitle;

  /// No description provided for @idCardScan.
  ///
  /// In en, this message translates to:
  /// **'Show this at the gate or library. Scanning the code confirms the student with the school.'**
  String get idCardScan;

  /// No description provided for @idCardValid.
  ///
  /// In en, this message translates to:
  /// **'Valid {year}'**
  String idCardValid(String year);

  /// No description provided for @idCardAdmissionNo.
  ///
  /// In en, this message translates to:
  /// **'Adm. no.'**
  String get idCardAdmissionNo;

  /// No description provided for @idCardRoll.
  ///
  /// In en, this message translates to:
  /// **'Roll'**
  String get idCardRoll;

  /// No description provided for @idCardBlood.
  ///
  /// In en, this message translates to:
  /// **'Blood'**
  String get idCardBlood;

  /// No description provided for @idCardEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get idCardEmergency;

  /// No description provided for @idCardNotEnrolled.
  ///
  /// In en, this message translates to:
  /// **'No ID card yet'**
  String get idCardNotEnrolled;

  /// No description provided for @idCardNotEnrolledHint.
  ///
  /// In en, this message translates to:
  /// **'The school hasn\'t enrolled this student for the current year.'**
  String get idCardNotEnrolledHint;

  /// No description provided for @examsTitle.
  ///
  /// In en, this message translates to:
  /// **'Exams'**
  String get examsTitle;

  /// No description provided for @examRoutine.
  ///
  /// In en, this message translates to:
  /// **'Exam routine'**
  String get examRoutine;

  /// No description provided for @noExams.
  ///
  /// In en, this message translates to:
  /// **'No exam routine yet'**
  String get noExams;

  /// No description provided for @noExamsHint.
  ///
  /// In en, this message translates to:
  /// **'The school will publish the routine and admit cards here before exams.'**
  String get noExamsHint;

  /// No description provided for @admitCard.
  ///
  /// In en, this message translates to:
  /// **'Admit card'**
  String get admitCard;

  /// No description provided for @examFinished.
  ///
  /// In en, this message translates to:
  /// **'Finished'**
  String get examFinished;

  /// No description provided for @examToday.
  ///
  /// In en, this message translates to:
  /// **'Exam today'**
  String get examToday;

  /// No description provided for @examTomorrow.
  ///
  /// In en, this message translates to:
  /// **'Exam tomorrow'**
  String get examTomorrow;

  /// No description provided for @examInDays.
  ///
  /// In en, this message translates to:
  /// **'{n} days to go'**
  String examInDays(int n);

  /// No description provided for @nextExamLabel.
  ///
  /// In en, this message translates to:
  /// **'Next exam'**
  String get nextExamLabel;

  /// No description provided for @examCountdownToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get examCountdownToday;

  /// No description provided for @examCountdownDays.
  ///
  /// In en, this message translates to:
  /// **'{n, plural, =1{day} other{days}}'**
  String examCountdownDays(int n);

  /// No description provided for @defaultersTitle.
  ///
  /// In en, this message translates to:
  /// **'Defaulters'**
  String get defaultersTitle;

  /// No description provided for @collectionTitle.
  ///
  /// In en, this message translates to:
  /// **'Day\'s collection'**
  String get collectionTitle;

  /// No description provided for @feeCollectTitle.
  ///
  /// In en, this message translates to:
  /// **'Collect fee'**
  String get feeCollectTitle;

  /// No description provided for @feeCollectPickStudent.
  ///
  /// In en, this message translates to:
  /// **'Pick the student who is paying.'**
  String get feeCollectPickStudent;

  /// No description provided for @feeCollectDueToday.
  ///
  /// In en, this message translates to:
  /// **'Due today'**
  String get feeCollectDueToday;

  /// No description provided for @feeCollectIncludesFine.
  ///
  /// In en, this message translates to:
  /// **'Includes {amount} late fine'**
  String feeCollectIncludesFine(String amount);

  /// No description provided for @feeCollectNothingDueHint.
  ///
  /// In en, this message translates to:
  /// **'Money taken now is kept as advance for the next fees.'**
  String get feeCollectNothingDueHint;

  /// No description provided for @feeCollectPendingTitle.
  ///
  /// In en, this message translates to:
  /// **'Already handed in, waiting for approval'**
  String get feeCollectPendingTitle;

  /// No description provided for @feeCollectPendingHint.
  ///
  /// In en, this message translates to:
  /// **'Check these before taking the money again.'**
  String get feeCollectPendingHint;

  /// No description provided for @feeCollectDuesTitle.
  ///
  /// In en, this message translates to:
  /// **'What\'s owed'**
  String get feeCollectDuesTitle;

  /// No description provided for @feeCollectLibraryFine.
  ///
  /// In en, this message translates to:
  /// **'Library fine'**
  String get feeCollectLibraryFine;

  /// No description provided for @feeCollectAmountTitle.
  ///
  /// In en, this message translates to:
  /// **'Amount received'**
  String get feeCollectAmountTitle;

  /// No description provided for @feeCollectAmountLabel.
  ///
  /// In en, this message translates to:
  /// **'Amount (Rs)'**
  String get feeCollectAmountLabel;

  /// No description provided for @feeCollectChipAll.
  ///
  /// In en, this message translates to:
  /// **'All due · {amount}'**
  String feeCollectChipAll(String amount);

  /// No description provided for @feeCollectChipOldest.
  ///
  /// In en, this message translates to:
  /// **'Oldest · {amount}'**
  String feeCollectChipOldest(String amount);

  /// No description provided for @feeCollectAmountInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter the amount in rupees, e.g. 1500 or 1500.50.'**
  String get feeCollectAmountInvalid;

  /// No description provided for @feeCollectKeepAdvance.
  ///
  /// In en, this message translates to:
  /// **'Keep the extra {amount} as advance'**
  String feeCollectKeepAdvance(String amount);

  /// No description provided for @feeCollectKeepAdvanceHint.
  ///
  /// In en, this message translates to:
  /// **'It pays the next fees. Needed to take more than is due.'**
  String get feeCollectKeepAdvanceHint;

  /// No description provided for @feeCollectWaiveFine.
  ///
  /// In en, this message translates to:
  /// **'Waive the late fine ({amount})'**
  String feeCollectWaiveFine(String amount);

  /// No description provided for @feeCollectMethodTitle.
  ///
  /// In en, this message translates to:
  /// **'Paid by'**
  String get feeCollectMethodTitle;

  /// No description provided for @feeCollectMethodCash.
  ///
  /// In en, this message translates to:
  /// **'Cash'**
  String get feeCollectMethodCash;

  /// No description provided for @feeCollectMethodQr.
  ///
  /// In en, this message translates to:
  /// **'QR'**
  String get feeCollectMethodQr;

  /// No description provided for @feeCollectMethodBank.
  ///
  /// In en, this message translates to:
  /// **'Bank'**
  String get feeCollectMethodBank;

  /// No description provided for @feeCollectMethodCheque.
  ///
  /// In en, this message translates to:
  /// **'Cheque'**
  String get feeCollectMethodCheque;

  /// No description provided for @feeCollectReferenceBank.
  ///
  /// In en, this message translates to:
  /// **'Deposit voucher number'**
  String get feeCollectReferenceBank;

  /// No description provided for @feeCollectReferenceCheque.
  ///
  /// In en, this message translates to:
  /// **'Cheque number'**
  String get feeCollectReferenceCheque;

  /// No description provided for @feeCollectReferenceQr.
  ///
  /// In en, this message translates to:
  /// **'Transaction ID'**
  String get feeCollectReferenceQr;

  /// No description provided for @feeCollectReferenceRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the voucher, cheque or transaction number.'**
  String get feeCollectReferenceRequired;

  /// No description provided for @feeCollectNeedsApproval.
  ///
  /// In en, this message translates to:
  /// **'A school admin approves this before it counts.'**
  String get feeCollectNeedsApproval;

  /// No description provided for @feeCollectCashHandedOver.
  ///
  /// In en, this message translates to:
  /// **'Today\'s cash is already handed over. Take a cheque or bank deposit, or ask a school admin to record cash.'**
  String get feeCollectCashHandedOver;

  /// No description provided for @feeCollectTendered.
  ///
  /// In en, this message translates to:
  /// **'Cash received (optional)'**
  String get feeCollectTendered;

  /// No description provided for @feeCollectTenderedTooLittle.
  ///
  /// In en, this message translates to:
  /// **'Less than the amount being paid.'**
  String get feeCollectTenderedTooLittle;

  /// No description provided for @feeCollectChange.
  ///
  /// In en, this message translates to:
  /// **'Change to give back'**
  String get feeCollectChange;

  /// No description provided for @feeCollectSubmit.
  ///
  /// In en, this message translates to:
  /// **'Collect {amount}'**
  String feeCollectSubmit(String amount);

  /// No description provided for @feeCollectSubmitPlain.
  ///
  /// In en, this message translates to:
  /// **'Collect'**
  String get feeCollectSubmitPlain;

  /// No description provided for @feeCollectRetry.
  ///
  /// In en, this message translates to:
  /// **'Try again'**
  String get feeCollectRetry;

  /// No description provided for @feeCollectUnsure.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t reach the school, so this may not be saved. Try again: it is never taken twice.'**
  String get feeCollectUnsure;

  /// No description provided for @feeCollectConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'Collect {amount} from {name}?'**
  String feeCollectConfirmTitle(String amount, String name);

  /// No description provided for @feeCollectConfirmIdentity.
  ///
  /// In en, this message translates to:
  /// **'Confirm it\'s you to record this payment'**
  String get feeCollectConfirmIdentity;

  /// No description provided for @feeCollectChangeLine.
  ///
  /// In en, this message translates to:
  /// **'Change: {amount}'**
  String feeCollectChangeLine(String amount);

  /// No description provided for @feeCollectSuccess.
  ///
  /// In en, this message translates to:
  /// **'Payment received'**
  String get feeCollectSuccess;

  /// No description provided for @feeCollectSuccessPending.
  ///
  /// In en, this message translates to:
  /// **'Saved, waiting for approval'**
  String get feeCollectSuccessPending;

  /// No description provided for @feeCollectReceiptNo.
  ///
  /// In en, this message translates to:
  /// **'Receipt {number}'**
  String feeCollectReceiptNo(String number);

  /// No description provided for @feeCollectAlreadySaved.
  ///
  /// In en, this message translates to:
  /// **'This payment was already saved, so it was not taken again.'**
  String get feeCollectAlreadySaved;

  /// No description provided for @feeCollectAdvanceKept.
  ///
  /// In en, this message translates to:
  /// **'{amount} kept as advance'**
  String feeCollectAdvanceKept(String amount);

  /// No description provided for @feeCollectGiveChange.
  ///
  /// In en, this message translates to:
  /// **'Give back {amount} change'**
  String feeCollectGiveChange(String amount);

  /// No description provided for @feeCollectShare.
  ///
  /// In en, this message translates to:
  /// **'Share receipt'**
  String get feeCollectShare;

  /// No description provided for @feeCollectReceiptTitle.
  ///
  /// In en, this message translates to:
  /// **'Fee receipt'**
  String get feeCollectReceiptTitle;

  /// No description provided for @feeCollectAnother.
  ///
  /// In en, this message translates to:
  /// **'Collect another'**
  String get feeCollectAnother;

  /// No description provided for @feeCollectDone.
  ///
  /// In en, this message translates to:
  /// **'Done'**
  String get feeCollectDone;

  /// No description provided for @overdueSince.
  ///
  /// In en, this message translates to:
  /// **'{days, plural, =1{1 day overdue} other{{days} days overdue}}'**
  String overdueSince(int days);

  /// No description provided for @callGuardian.
  ///
  /// In en, this message translates to:
  /// **'Call'**
  String get callGuardian;

  /// No description provided for @smsGuardian.
  ///
  /// In en, this message translates to:
  /// **'SMS'**
  String get smsGuardian;

  /// No description provided for @feeReminderSms.
  ///
  /// In en, this message translates to:
  /// **'Namaste, {name}\'s school fee of {amount} is overdue. Please pay at the school office or online. - {school}'**
  String feeReminderSms(String name, String amount, String school);

  /// No description provided for @noDefaulters.
  ///
  /// In en, this message translates to:
  /// **'No overdue fees'**
  String get noDefaulters;

  /// No description provided for @noDefaultersHint.
  ///
  /// In en, this message translates to:
  /// **'Everyone has paid what\'s due. Nice!'**
  String get noDefaultersHint;

  /// No description provided for @searchStudent.
  ///
  /// In en, this message translates to:
  /// **'Search student'**
  String get searchStudent;

  /// No description provided for @receiptsCount.
  ///
  /// In en, this message translates to:
  /// **'{n, plural, =1{1 receipt} other{{n} receipts}}'**
  String receiptsCount(int n);

  /// No description provided for @pendingApprovals.
  ///
  /// In en, this message translates to:
  /// **'Waiting for approval'**
  String get pendingApprovals;

  /// No description provided for @paymentApproved.
  ///
  /// In en, this message translates to:
  /// **'Payment approved.'**
  String get paymentApproved;

  /// No description provided for @paymentRejected.
  ///
  /// In en, this message translates to:
  /// **'Payment rejected.'**
  String get paymentRejected;

  /// No description provided for @confirmApprovePayment.
  ///
  /// In en, this message translates to:
  /// **'Confirm it\'s you to approve this payment'**
  String get confirmApprovePayment;

  /// No description provided for @noCollection.
  ///
  /// In en, this message translates to:
  /// **'Nothing collected on this day'**
  String get noCollection;

  /// No description provided for @previousDay.
  ///
  /// In en, this message translates to:
  /// **'Previous day'**
  String get previousDay;

  /// No description provided for @nextDay.
  ///
  /// In en, this message translates to:
  /// **'Next day'**
  String get nextDay;

  /// No description provided for @allClasses.
  ///
  /// In en, this message translates to:
  /// **'All classes'**
  String get allClasses;

  /// No description provided for @seeDefaulters.
  ///
  /// In en, this message translates to:
  /// **'See defaulters'**
  String get seeDefaulters;

  /// No description provided for @myTimetable.
  ///
  /// In en, this message translates to:
  /// **'My timetable'**
  String get myTimetable;

  /// No description provided for @accountsTitle.
  ///
  /// In en, this message translates to:
  /// **'Accounts'**
  String get accountsTitle;

  /// No description provided for @accountsHint.
  ///
  /// In en, this message translates to:
  /// **'Switch between teacher, parent and other schools'**
  String get accountsHint;

  /// No description provided for @addAccountTitle.
  ///
  /// In en, this message translates to:
  /// **'Add another account'**
  String get addAccountTitle;

  /// No description provided for @addAccountSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in with your other login, e.g. your parent phone number. Your current account stays signed in.'**
  String get addAccountSubtitle;

  /// No description provided for @addAccountHint.
  ///
  /// In en, this message translates to:
  /// **'Teacher who is also a parent? Add both.'**
  String get addAccountHint;

  /// No description provided for @removeAccount.
  ///
  /// In en, this message translates to:
  /// **'Sign out this account'**
  String get removeAccount;

  /// No description provided for @removeAccountConfirm.
  ///
  /// In en, this message translates to:
  /// **'Sign {name} ({role}) out of this phone?'**
  String removeAccountConfirm(String name, String role);

  /// No description provided for @switchedTo.
  ///
  /// In en, this message translates to:
  /// **'Switched to {name}'**
  String switchedTo(String name);

  /// No description provided for @slowConnection.
  ///
  /// In en, this message translates to:
  /// **'Slow connection, still trying…'**
  String get slowConnection;

  /// No description provided for @noNetwork.
  ///
  /// In en, this message translates to:
  /// **'No internet. Showing what\'s saved on this phone.'**
  String get noNetwork;

  /// No description provided for @backOnline.
  ///
  /// In en, this message translates to:
  /// **'Back online'**
  String get backOnline;

  /// No description provided for @loading.
  ///
  /// In en, this message translates to:
  /// **'Loading…'**
  String get loading;

  /// No description provided for @attendanceTrend.
  ///
  /// In en, this message translates to:
  /// **'Last 6 months'**
  String get attendanceTrend;

  /// No description provided for @attendanceTrendSpoken.
  ///
  /// In en, this message translates to:
  /// **'Attendance by month: {list}'**
  String attendanceTrendSpoken(String list);

  /// No description provided for @feesPaidThisYear.
  ///
  /// In en, this message translates to:
  /// **'Paid this year'**
  String get feesPaidThisYear;

  /// No description provided for @feesPaidOf.
  ///
  /// In en, this message translates to:
  /// **'{paid} of {billed}'**
  String feesPaidOf(String paid, String billed);

  /// No description provided for @resultsBySubjectSpoken.
  ///
  /// In en, this message translates to:
  /// **'Marks by subject: {list}'**
  String resultsBySubjectSpoken(String list);

  /// No description provided for @last14Days.
  ///
  /// In en, this message translates to:
  /// **'Last 14 days'**
  String get last14Days;

  /// No description provided for @last14DaysSpoken.
  ///
  /// In en, this message translates to:
  /// **'Collection per day: {list}'**
  String last14DaysSpoken(String list);

  /// No description provided for @swipeHint.
  ///
  /// In en, this message translates to:
  /// **'Swipe right to approve, left to reject.'**
  String get swipeHint;

  /// No description provided for @gateTitle.
  ///
  /// In en, this message translates to:
  /// **'Gate passes'**
  String get gateTitle;

  /// No description provided for @gateHint.
  ///
  /// In en, this message translates to:
  /// **'Swipe right when the student leaves, and again when they return.'**
  String get gateHint;

  /// No description provided for @gateLeft.
  ///
  /// In en, this message translates to:
  /// **'Left'**
  String get gateLeft;

  /// No description provided for @gateReturned.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get gateReturned;

  /// No description provided for @gateMarkLeft.
  ///
  /// In en, this message translates to:
  /// **'Mark left'**
  String get gateMarkLeft;

  /// No description provided for @gateMarkReturned.
  ///
  /// In en, this message translates to:
  /// **'Mark returned'**
  String get gateMarkReturned;

  /// No description provided for @gateOut.
  ///
  /// In en, this message translates to:
  /// **'Out now'**
  String get gateOut;

  /// No description provided for @gateLeaving.
  ///
  /// In en, this message translates to:
  /// **'Leaving today'**
  String get gateLeaving;

  /// No description provided for @gateOverdue.
  ///
  /// In en, this message translates to:
  /// **'Late back'**
  String get gateOverdue;

  /// No description provided for @gateNone.
  ///
  /// In en, this message translates to:
  /// **'No gate passes today'**
  String get gateNone;

  /// No description provided for @gateExpected.
  ///
  /// In en, this message translates to:
  /// **'Back by {time}'**
  String gateExpected(String time);

  /// No description provided for @gateLeaves.
  ///
  /// In en, this message translates to:
  /// **'Leaves {time}'**
  String gateLeaves(String time);

  /// No description provided for @gateMarkedLeft.
  ///
  /// In en, this message translates to:
  /// **'{name} marked as left.'**
  String gateMarkedLeft(String name);

  /// No description provided for @gateMarkedReturned.
  ///
  /// In en, this message translates to:
  /// **'{name} is back.'**
  String gateMarkedReturned(String name);

  /// No description provided for @rejectPaymentConfirm.
  ///
  /// In en, this message translates to:
  /// **'Reject {amount} from {name}?'**
  String rejectPaymentConfirm(String amount, String name);

  /// No description provided for @widgetPresent.
  ///
  /// In en, this message translates to:
  /// **'{name} is in school today'**
  String widgetPresent(String name);

  /// No description provided for @widgetAbsent.
  ///
  /// In en, this message translates to:
  /// **'{name} was marked absent today'**
  String widgetAbsent(String name);

  /// No description provided for @widgetLate.
  ///
  /// In en, this message translates to:
  /// **'{name} came late today'**
  String widgetLate(String name);

  /// No description provided for @widgetLeave.
  ///
  /// In en, this message translates to:
  /// **'{name} is on leave today'**
  String widgetLeave(String name);

  /// No description provided for @widgetNotMarked.
  ///
  /// In en, this message translates to:
  /// **'Attendance not marked yet'**
  String get widgetNotMarked;

  /// No description provided for @widgetDayOff.
  ///
  /// In en, this message translates to:
  /// **'No school today'**
  String get widgetDayOff;

  /// No description provided for @widgetNoFees.
  ///
  /// In en, this message translates to:
  /// **'No fees due'**
  String get widgetNoFees;

  /// No description provided for @widgetFeesDue.
  ///
  /// In en, this message translates to:
  /// **'Fees due: {amount}'**
  String widgetFeesDue(String amount);

  /// No description provided for @widgetFeesOverdue.
  ///
  /// In en, this message translates to:
  /// **'Fees overdue: {amount}'**
  String widgetFeesOverdue(String amount);

  /// No description provided for @widgetExamToday.
  ///
  /// In en, this message translates to:
  /// **'{subject} exam today'**
  String widgetExamToday(String subject);

  /// No description provided for @widgetExamTomorrow.
  ///
  /// In en, this message translates to:
  /// **'{subject} exam tomorrow'**
  String widgetExamTomorrow(String subject);

  /// No description provided for @widgetExamIn.
  ///
  /// In en, this message translates to:
  /// **'{subject} exam in {n} days'**
  String widgetExamIn(String subject, int n);

  /// No description provided for @widgetLockedPrompt.
  ///
  /// In en, this message translates to:
  /// **'Open the app to see today'**
  String get widgetLockedPrompt;

  /// No description provided for @widgetAttendance.
  ///
  /// In en, this message translates to:
  /// **'Attendance'**
  String get widgetAttendance;

  /// No description provided for @widgetInSchool.
  ///
  /// In en, this message translates to:
  /// **'In school today'**
  String get widgetInSchool;

  /// No description provided for @widgetAbsentToday.
  ///
  /// In en, this message translates to:
  /// **'Absent today'**
  String get widgetAbsentToday;

  /// No description provided for @widgetLateToday.
  ///
  /// In en, this message translates to:
  /// **'Late today'**
  String get widgetLateToday;

  /// No description provided for @widgetOnLeave.
  ///
  /// In en, this message translates to:
  /// **'On leave today'**
  String get widgetOnLeave;

  /// No description provided for @widgetNotMarkedYet.
  ///
  /// In en, this message translates to:
  /// **'Not marked yet'**
  String get widgetNotMarkedYet;

  /// No description provided for @widgetOpenForToday.
  ///
  /// In en, this message translates to:
  /// **'Open the app for today'**
  String get widgetOpenForToday;

  /// No description provided for @widgetFees.
  ///
  /// In en, this message translates to:
  /// **'Fees'**
  String get widgetFees;

  /// No description provided for @widgetFeesPaid.
  ///
  /// In en, this message translates to:
  /// **'All paid'**
  String get widgetFeesPaid;

  /// No description provided for @widgetFeesDueBy.
  ///
  /// In en, this message translates to:
  /// **'{amount} due'**
  String widgetFeesDueBy(String amount);

  /// No description provided for @widgetFeesOverdueBy.
  ///
  /// In en, this message translates to:
  /// **'{amount} overdue'**
  String widgetFeesOverdueBy(String amount);

  /// No description provided for @widgetNextExam.
  ///
  /// In en, this message translates to:
  /// **'Next exam'**
  String get widgetNextExam;

  /// No description provided for @widgetExamOn.
  ///
  /// In en, this message translates to:
  /// **'{subject} on {date}'**
  String widgetExamOn(String subject, String date);

  /// No description provided for @widgetUpdated.
  ///
  /// In en, this message translates to:
  /// **'Updated {time}'**
  String widgetUpdated(String time);

  /// No description provided for @widgetUpdatedOn.
  ///
  /// In en, this message translates to:
  /// **'Updated {date}'**
  String widgetUpdatedOn(String date);

  /// No description provided for @widgetNextClass.
  ///
  /// In en, this message translates to:
  /// **'Next class'**
  String get widgetNextClass;

  /// No description provided for @widgetClassNow.
  ///
  /// In en, this message translates to:
  /// **'Now · until {time}'**
  String widgetClassNow(String time);

  /// No description provided for @widgetClassNowValue.
  ///
  /// In en, this message translates to:
  /// **'Now · {what}'**
  String widgetClassNowValue(String what);

  /// No description provided for @widgetNoClasses.
  ///
  /// In en, this message translates to:
  /// **'No classes today'**
  String get widgetNoClasses;

  /// No description provided for @widgetClassesDone.
  ///
  /// In en, this message translates to:
  /// **'No more classes today'**
  String get widgetClassesDone;

  /// No description provided for @widgetRegisters.
  ///
  /// In en, this message translates to:
  /// **'Roll call'**
  String get widgetRegisters;

  /// No description provided for @widgetRegistersDue.
  ///
  /// In en, this message translates to:
  /// **'{n, plural, =1{1 class to mark} other{{n} classes to mark}}'**
  String widgetRegistersDue(int n);

  /// No description provided for @widgetRegistersDone.
  ///
  /// In en, this message translates to:
  /// **'Roll call done'**
  String get widgetRegistersDone;

  /// No description provided for @widgetHoliday.
  ///
  /// In en, this message translates to:
  /// **'Holiday: {name}'**
  String widgetHoliday(String name);

  /// No description provided for @widgetMessages.
  ///
  /// In en, this message translates to:
  /// **'Messages'**
  String get widgetMessages;

  /// No description provided for @widgetUnread.
  ///
  /// In en, this message translates to:
  /// **'{n} unread'**
  String widgetUnread(int n);

  /// No description provided for @widgetNoUnread.
  ///
  /// In en, this message translates to:
  /// **'No new messages'**
  String get widgetNoUnread;

  /// No description provided for @widgetAttendanceToday.
  ///
  /// In en, this message translates to:
  /// **'Attendance today'**
  String get widgetAttendanceToday;

  /// No description provided for @widgetPresentPercent.
  ///
  /// In en, this message translates to:
  /// **'{percent}% present'**
  String widgetPresentPercent(String percent);

  /// No description provided for @widgetNotTakenYet.
  ///
  /// In en, this message translates to:
  /// **'Not taken yet'**
  String get widgetNotTakenYet;

  /// No description provided for @widgetInbox.
  ///
  /// In en, this message translates to:
  /// **'Inbox'**
  String get widgetInbox;

  /// No description provided for @widgetWaiting.
  ///
  /// In en, this message translates to:
  /// **'{n} waiting'**
  String widgetWaiting(int n);

  /// No description provided for @widgetNothingWaiting.
  ///
  /// In en, this message translates to:
  /// **'Nothing waiting'**
  String get widgetNothingWaiting;

  /// No description provided for @widgetCollectedToday.
  ///
  /// In en, this message translates to:
  /// **'Collected today'**
  String get widgetCollectedToday;

  /// No description provided for @errorInsecureAddress.
  ///
  /// In en, this message translates to:
  /// **'This school\'s address isn\'t secure (it must start with https://), so the app won\'t connect to it.'**
  String get errorInsecureAddress;

  /// No description provided for @websiteAddressInsecure.
  ///
  /// In en, this message translates to:
  /// **'Use the school\'s secure address, starting with https://'**
  String get websiteAddressInsecure;

  /// No description provided for @configInsecureTitle.
  ///
  /// In en, this message translates to:
  /// **'This app isn\'t set up correctly'**
  String get configInsecureTitle;

  /// No description provided for @configInsecureBody.
  ///
  /// In en, this message translates to:
  /// **'It was built to use a server address that isn\'t secure, so it can\'t sign you in safely. Please install the latest version of the app or contact your school.'**
  String get configInsecureBody;

  /// No description provided for @configInsecureDetail.
  ///
  /// In en, this message translates to:
  /// **'For the developer: {name} must start with https:// in release builds.'**
  String configInsecureDetail(String name);

  /// No description provided for @sessionEndedAt.
  ///
  /// In en, this message translates to:
  /// **'Your session at {school} ended. Please sign in again.'**
  String sessionEndedAt(String school);

  /// No description provided for @appLockDisableReason.
  ///
  /// In en, this message translates to:
  /// **'Confirm it\'s you to turn off the app lock'**
  String get appLockDisableReason;

  /// No description provided for @signInSchoolLabel.
  ///
  /// In en, this message translates to:
  /// **'School'**
  String get signInSchoolLabel;

  /// No description provided for @signInSchoolChoose.
  ///
  /// In en, this message translates to:
  /// **'Choose your school'**
  String get signInSchoolChoose;

  /// No description provided for @signInSchoolHint.
  ///
  /// In en, this message translates to:
  /// **'Admission numbers are given by each school, so choose the school that gave you yours.'**
  String get signInSchoolHint;

  /// No description provided for @signInSchoolRequired.
  ///
  /// In en, this message translates to:
  /// **'Choose your school to sign in with an admission number.'**
  String get signInSchoolRequired;

  /// No description provided for @signInSchoolPickerTitle.
  ///
  /// In en, this message translates to:
  /// **'Which school?'**
  String get signInSchoolPickerTitle;

  /// No description provided for @signInSchoolPickerSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Search for the school that gave you your admission number.'**
  String get signInSchoolPickerSubtitle;

  /// No description provided for @draftRestored.
  ///
  /// In en, this message translates to:
  /// **'Draft restored: the attendance you marked earlier but didn\'t save is back.'**
  String get draftRestored;

  /// No description provided for @rollCallKeptOffline.
  ///
  /// In en, this message translates to:
  /// **'No internet, so the attendance isn\'t saved yet. It\'s kept on this phone.'**
  String get rollCallKeptOffline;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @rollCallBackOnline.
  ///
  /// In en, this message translates to:
  /// **'You\'re back online. Save the attendance for {section} now?'**
  String rollCallBackOnline(String section);

  /// No description provided for @saveNow.
  ///
  /// In en, this message translates to:
  /// **'Save now'**
  String get saveNow;

  /// No description provided for @later.
  ///
  /// In en, this message translates to:
  /// **'Later'**
  String get later;

  /// No description provided for @approvePaymentConfirm.
  ///
  /// In en, this message translates to:
  /// **'Approve {amount} from {name}?'**
  String approvePaymentConfirm(String amount, String name);

  /// No description provided for @paymentStudentLabel.
  ///
  /// In en, this message translates to:
  /// **'Student'**
  String get paymentStudentLabel;

  /// No description provided for @paymentAmountLabel.
  ///
  /// In en, this message translates to:
  /// **'Amount'**
  String get paymentAmountLabel;

  /// No description provided for @paymentMethodLabel.
  ///
  /// In en, this message translates to:
  /// **'Method'**
  String get paymentMethodLabel;

  /// No description provided for @paymentReferenceLabel.
  ///
  /// In en, this message translates to:
  /// **'Reference'**
  String get paymentReferenceLabel;

  /// No description provided for @paymentReceiptLabel.
  ///
  /// In en, this message translates to:
  /// **'Receipt'**
  String get paymentReceiptLabel;

  /// No description provided for @attendanceDueFor.
  ///
  /// In en, this message translates to:
  /// **'Take attendance · {section}'**
  String attendanceDueFor(String section);

  /// No description provided for @passStatusDeparted.
  ///
  /// In en, this message translates to:
  /// **'Out of school'**
  String get passStatusDeparted;

  /// No description provided for @passStatusReturned.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get passStatusReturned;

  /// No description provided for @passTypeDay.
  ///
  /// In en, this message translates to:
  /// **'Day pass'**
  String get passTypeDay;

  /// No description provided for @passTypeHome.
  ///
  /// In en, this message translates to:
  /// **'Home visit'**
  String get passTypeHome;

  /// No description provided for @passTypeMedical.
  ///
  /// In en, this message translates to:
  /// **'Medical'**
  String get passTypeMedical;

  /// No description provided for @passTypeEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get passTypeEmergency;

  /// No description provided for @idCardTapQr.
  ///
  /// In en, this message translates to:
  /// **'Tap the code to show it large for scanning.'**
  String get idCardTapQr;

  /// No description provided for @reduceEffectsLowRam.
  ///
  /// In en, this message translates to:
  /// **'On by default on this phone to keep it smooth.'**
  String get reduceEffectsLowRam;

  /// No description provided for @updatedAt.
  ///
  /// In en, this message translates to:
  /// **'Updated {time}'**
  String updatedAt(String time);

  /// No description provided for @openLinkTitle.
  ///
  /// In en, this message translates to:
  /// **'Open this link?'**
  String get openLinkTitle;

  /// No description provided for @notificationsAskTitle.
  ///
  /// In en, this message translates to:
  /// **'Turn on notifications?'**
  String get notificationsAskTitle;

  /// No description provided for @notificationsAskBody.
  ///
  /// In en, this message translates to:
  /// **'Get absence alerts, fee reminders and school notices on this phone.'**
  String get notificationsAskBody;

  /// No description provided for @allow.
  ///
  /// In en, this message translates to:
  /// **'Allow'**
  String get allow;

  /// No description provided for @notificationsOffTitle.
  ///
  /// In en, this message translates to:
  /// **'Notifications are off for this app'**
  String get notificationsOffTitle;

  /// No description provided for @notificationsOffHint.
  ///
  /// In en, this message translates to:
  /// **'Tap to allow them.'**
  String get notificationsOffHint;

  /// No description provided for @notificationsBlocked.
  ///
  /// In en, this message translates to:
  /// **'Turn on notifications for this app in your phone\'s settings.'**
  String get notificationsBlocked;

  /// No description provided for @feesAdvanceHeld.
  ///
  /// In en, this message translates to:
  /// **'Advance held: {amount}'**
  String feesAdvanceHeld(String amount);

  /// No description provided for @receiptTest.
  ///
  /// In en, this message translates to:
  /// **'TEST'**
  String get receiptTest;

  /// No description provided for @receiptExcess.
  ///
  /// In en, this message translates to:
  /// **'Extra {amount} kept as advance'**
  String receiptExcess(String amount);

  /// No description provided for @methodCash.
  ///
  /// In en, this message translates to:
  /// **'Cash'**
  String get methodCash;

  /// No description provided for @methodBank.
  ///
  /// In en, this message translates to:
  /// **'Bank deposit'**
  String get methodBank;

  /// No description provided for @methodCheque.
  ///
  /// In en, this message translates to:
  /// **'Cheque'**
  String get methodCheque;

  /// No description provided for @methodQr.
  ///
  /// In en, this message translates to:
  /// **'QR / wallet'**
  String get methodQr;

  /// No description provided for @resultWithheld.
  ///
  /// In en, this message translates to:
  /// **'Result withheld: elective subject not chosen yet'**
  String get resultWithheld;

  /// No description provided for @resultMissingElectives.
  ///
  /// In en, this message translates to:
  /// **'Still to choose: {groups}'**
  String resultMissingElectives(String groups);

  /// No description provided for @searchNameOrAdmission.
  ///
  /// In en, this message translates to:
  /// **'Search by name or admission no.'**
  String get searchNameOrAdmission;

  /// No description provided for @defaultersNoMatch.
  ///
  /// In en, this message translates to:
  /// **'No student matches “{query}”.'**
  String defaultersNoMatch(String query);

  /// No description provided for @undo.
  ///
  /// In en, this message translates to:
  /// **'Undo'**
  String get undo;

  /// No description provided for @galleryPhotoLabel.
  ///
  /// In en, this message translates to:
  /// **'Photo {n} of {total}'**
  String galleryPhotoLabel(int n, int total);

  /// No description provided for @galleryVideoLabel.
  ///
  /// In en, this message translates to:
  /// **'Video {n} of {total}'**
  String galleryVideoLabel(int n, int total);

  /// No description provided for @showMore.
  ///
  /// In en, this message translates to:
  /// **'Show more'**
  String get showMore;

  /// No description provided for @showLess.
  ///
  /// In en, this message translates to:
  /// **'Show less'**
  String get showLess;

  /// No description provided for @signInCodeLabel.
  ///
  /// In en, this message translates to:
  /// **'Authenticator code'**
  String get signInCodeLabel;

  /// No description provided for @signInCodeHint.
  ///
  /// In en, this message translates to:
  /// **'The 6-digit code from your authenticator app, or a recovery code.'**
  String get signInCodeHint;

  /// No description provided for @signInCodeRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the 6-digit code from your authenticator app.'**
  String get signInCodeRequired;

  /// No description provided for @openSchoolWebsite.
  ///
  /// In en, this message translates to:
  /// **'Open the school website'**
  String get openSchoolWebsite;

  /// No description provided for @grossPay.
  ///
  /// In en, this message translates to:
  /// **'Gross pay'**
  String get grossPay;

  /// No description provided for @payslipSchoolSsf.
  ///
  /// In en, this message translates to:
  /// **'School\'s SSF contribution'**
  String get payslipSchoolSsf;

  /// No description provided for @payslipTdsAdjusted.
  ///
  /// In en, this message translates to:
  /// **'The income tax (TDS) on this payslip was set by the school.'**
  String get payslipTdsAdjusted;

  /// No description provided for @errorSchoolClosed.
  ///
  /// In en, this message translates to:
  /// **'This school has closed its account in the app. Contact the school for your records.'**
  String get errorSchoolClosed;

  /// No description provided for @removeThisAccount.
  ///
  /// In en, this message translates to:
  /// **'Remove this account'**
  String get removeThisAccount;

  /// No description provided for @signInAsStaff.
  ///
  /// In en, this message translates to:
  /// **'Staff'**
  String get signInAsStaff;

  /// No description provided for @signInShowPassword.
  ///
  /// In en, this message translates to:
  /// **'Show password'**
  String get signInShowPassword;

  /// No description provided for @signInHidePassword.
  ///
  /// In en, this message translates to:
  /// **'Hide password'**
  String get signInHidePassword;

  /// No description provided for @signInHelpLink.
  ///
  /// In en, this message translates to:
  /// **'Need help signing in?'**
  String get signInHelpLink;

  /// No description provided for @signInHelpTitle.
  ///
  /// In en, this message translates to:
  /// **'How to sign in'**
  String get signInHelpTitle;

  /// No description provided for @signInHelpParent.
  ///
  /// In en, this message translates to:
  /// **'The mobile number you gave the school, and the app PIN the school sent you.'**
  String get signInHelpParent;

  /// No description provided for @signInHelpStudent.
  ///
  /// In en, this message translates to:
  /// **'Your admission number and the app PIN the school gave you.'**
  String get signInHelpStudent;

  /// No description provided for @signInHelpStaff.
  ///
  /// In en, this message translates to:
  /// **'Your school email (or mobile number) and password.'**
  String get signInHelpStaff;

  /// No description provided for @signInCallOffice.
  ///
  /// In en, this message translates to:
  /// **'Call the school office'**
  String get signInCallOffice;

  /// No description provided for @signInLoginLabel.
  ///
  /// In en, this message translates to:
  /// **'Phone, email or admission no.'**
  String get signInLoginLabel;

  /// No description provided for @signInSecretLabel.
  ///
  /// In en, this message translates to:
  /// **'PIN or password'**
  String get signInSecretLabel;

  /// No description provided for @signInLettersKeyboard.
  ///
  /// In en, this message translates to:
  /// **'Type letters (email)'**
  String get signInLettersKeyboard;

  /// No description provided for @signInNumbersKeyboard.
  ///
  /// In en, this message translates to:
  /// **'Type numbers (phone)'**
  String get signInNumbersKeyboard;

  /// No description provided for @themeLight.
  ///
  /// In en, this message translates to:
  /// **'Light'**
  String get themeLight;

  /// No description provided for @themeDark.
  ///
  /// In en, this message translates to:
  /// **'Dark'**
  String get themeDark;

  /// No description provided for @themeSystem.
  ///
  /// In en, this message translates to:
  /// **'Same as phone'**
  String get themeSystem;

  /// No description provided for @tabHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get tabHome;

  /// No description provided for @tabPeople.
  ///
  /// In en, this message translates to:
  /// **'People'**
  String get tabPeople;

  /// No description provided for @tabInbox.
  ///
  /// In en, this message translates to:
  /// **'Inbox'**
  String get tabInbox;

  /// No description provided for @tabMenu.
  ///
  /// In en, this message translates to:
  /// **'Menu'**
  String get tabMenu;

  /// No description provided for @adminAttendanceToday.
  ///
  /// In en, this message translates to:
  /// **'Attendance today'**
  String get adminAttendanceToday;

  /// No description provided for @adminPresentOf.
  ///
  /// In en, this message translates to:
  /// **'{present} of {marked} present'**
  String adminPresentOf(int present, int marked);

  /// No description provided for @adminSectionsMarked.
  ///
  /// In en, this message translates to:
  /// **'{marked} of {total} classes marked'**
  String adminSectionsMarked(int marked, int total);

  /// No description provided for @adminNotTakenYet.
  ///
  /// In en, this message translates to:
  /// **'No attendance taken yet today'**
  String get adminNotTakenYet;

  /// No description provided for @adminNeedsAttention.
  ///
  /// In en, this message translates to:
  /// **'Needs attention'**
  String get adminNeedsAttention;

  /// No description provided for @adminAtAGlance.
  ///
  /// In en, this message translates to:
  /// **'At a glance'**
  String get adminAtAGlance;

  /// No description provided for @adminShortcuts.
  ///
  /// In en, this message translates to:
  /// **'Shortcuts'**
  String get adminShortcuts;

  /// No description provided for @adminReceipts.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 receipt} other{{count} receipts}}'**
  String adminReceipts(int count);

  /// No description provided for @adminMonthTotal.
  ///
  /// In en, this message translates to:
  /// **'{amount} in {month}'**
  String adminMonthTotal(String amount, String month);

  /// No description provided for @adminPastDue.
  ///
  /// In en, this message translates to:
  /// **'{amount} past the due date'**
  String adminPastDue(String amount);

  /// No description provided for @adminCollectedShare.
  ///
  /// In en, this message translates to:
  /// **'{percent}% of this year\'s fees collected'**
  String adminCollectedShare(String percent);

  /// No description provided for @adminAdmitted.
  ///
  /// In en, this message translates to:
  /// **'+{count} admitted this year'**
  String adminAdmitted(int count);

  /// No description provided for @adminGirlsBoys.
  ///
  /// In en, this message translates to:
  /// **'{girls} girls · {boys} boys'**
  String adminGirlsBoys(int girls, int boys);

  /// No description provided for @adminChange.
  ///
  /// In en, this message translates to:
  /// **'{change} pts on the last school day'**
  String adminChange(String change);

  /// No description provided for @adminAttendanceChart.
  ///
  /// In en, this message translates to:
  /// **'Attendance, last 14 school days'**
  String get adminAttendanceChart;

  /// No description provided for @adminFeesChart.
  ///
  /// In en, this message translates to:
  /// **'Fee collection, last 30 days'**
  String get adminFeesChart;

  /// No description provided for @adminChartSpoken.
  ///
  /// In en, this message translates to:
  /// **'{title}: {list}'**
  String adminChartSpoken(String title, String list);

  /// No description provided for @adminAverage.
  ///
  /// In en, this message translates to:
  /// **'Average {percent}%'**
  String adminAverage(String percent);

  /// No description provided for @attnDeposits.
  ///
  /// In en, this message translates to:
  /// **'Bank deposits to approve'**
  String get attnDeposits;

  /// No description provided for @attnLeave.
  ///
  /// In en, this message translates to:
  /// **'Leave requests to decide'**
  String get attnLeave;

  /// No description provided for @attnRegisters.
  ///
  /// In en, this message translates to:
  /// **'Classes without attendance today'**
  String get attnRegisters;

  /// No description provided for @attnMarks.
  ///
  /// In en, this message translates to:
  /// **'Exam terms with marks missing'**
  String get attnMarks;

  /// No description provided for @attnMessages.
  ///
  /// In en, this message translates to:
  /// **'Unread parent messages'**
  String get attnMessages;

  /// No description provided for @attnAdmissions.
  ///
  /// In en, this message translates to:
  /// **'New admission inquiries'**
  String get attnAdmissions;

  /// No description provided for @attnContact.
  ///
  /// In en, this message translates to:
  /// **'New contact messages'**
  String get attnContact;

  /// No description provided for @inboxDecide.
  ///
  /// In en, this message translates to:
  /// **'Needs your decision'**
  String get inboxDecide;

  /// No description provided for @inboxFollowUp.
  ///
  /// In en, this message translates to:
  /// **'Follow up'**
  String get inboxFollowUp;

  /// No description provided for @inboxEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'You\'re all caught up'**
  String get inboxEmptyTitle;

  /// No description provided for @inboxEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Leave requests, bank deposits and inquiries that need you appear here.'**
  String get inboxEmptyBody;

  /// No description provided for @searchStaff.
  ///
  /// In en, this message translates to:
  /// **'Search name, role or phone'**
  String get searchStaff;

  /// No description provided for @noStudentsFound.
  ///
  /// In en, this message translates to:
  /// **'No students match.'**
  String get noStudentsFound;

  /// No description provided for @noStaffFound.
  ///
  /// In en, this message translates to:
  /// **'No staff match.'**
  String get noStaffFound;

  /// No description provided for @guardiansTitle.
  ///
  /// In en, this message translates to:
  /// **'Parents & guardians'**
  String get guardiansTitle;

  /// No description provided for @attendanceThisYear.
  ///
  /// In en, this message translates to:
  /// **'Attendance this year'**
  String get attendanceThisYear;

  /// No description provided for @schoolDaysCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 school day} other{{count} school days}}'**
  String schoolDaysCount(int count);

  /// No description provided for @detailsTitle.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get detailsTitle;

  /// No description provided for @dateOfBirth.
  ///
  /// In en, this message translates to:
  /// **'Date of birth'**
  String get dateOfBirth;

  /// No description provided for @bloodGroup.
  ///
  /// In en, this message translates to:
  /// **'Blood group'**
  String get bloodGroup;

  /// No description provided for @addressLabel.
  ///
  /// In en, this message translates to:
  /// **'Address'**
  String get addressLabel;

  /// No description provided for @admittedOn.
  ///
  /// In en, this message translates to:
  /// **'Admitted'**
  String get admittedOn;

  /// No description provided for @admissionNoLabel.
  ///
  /// In en, this message translates to:
  /// **'Admission no.'**
  String get admissionNoLabel;

  /// No description provided for @primaryContact.
  ///
  /// In en, this message translates to:
  /// **'Primary'**
  String get primaryContact;

  /// No description provided for @nothingOwed.
  ///
  /// In en, this message translates to:
  /// **'Nothing owed'**
  String get nothingOwed;

  /// No description provided for @invoicesCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 unpaid bill} other{{count} unpaid bills}}'**
  String invoicesCount(int count);

  /// No description provided for @menuDaily.
  ///
  /// In en, this message translates to:
  /// **'Daily'**
  String get menuDaily;

  /// No description provided for @menuAcademics.
  ///
  /// In en, this message translates to:
  /// **'Academics'**
  String get menuAcademics;

  /// No description provided for @menuCommunication.
  ///
  /// In en, this message translates to:
  /// **'Communication'**
  String get menuCommunication;

  /// No description provided for @menuWebsite.
  ///
  /// In en, this message translates to:
  /// **'Website & me'**
  String get menuWebsite;

  /// No description provided for @schoolAttendanceTitle.
  ///
  /// In en, this message translates to:
  /// **'School attendance'**
  String get schoolAttendanceTitle;

  /// No description provided for @feeSummaryTitle.
  ///
  /// In en, this message translates to:
  /// **'Fee summary'**
  String get feeSummaryTitle;

  /// No description provided for @postNoticeTitle.
  ///
  /// In en, this message translates to:
  /// **'Post a notice'**
  String get postNoticeTitle;

  /// No description provided for @admissionInquiriesTitle.
  ///
  /// In en, this message translates to:
  /// **'Admission inquiries'**
  String get admissionInquiriesTitle;

  /// No description provided for @contactMessagesTitle.
  ///
  /// In en, this message translates to:
  /// **'Contact messages'**
  String get contactMessagesTitle;

  /// No description provided for @adminSetupHint.
  ///
  /// In en, this message translates to:
  /// **'Setting up classes, fee structures, exams and the website stays in the web admin panel.'**
  String get adminSetupHint;

  /// No description provided for @inquiryStatusNew.
  ///
  /// In en, this message translates to:
  /// **'New'**
  String get inquiryStatusNew;

  /// No description provided for @inquiryStatusContacted.
  ///
  /// In en, this message translates to:
  /// **'Contacted'**
  String get inquiryStatusContacted;

  /// No description provided for @inquiryStatusUnderReview.
  ///
  /// In en, this message translates to:
  /// **'Under review'**
  String get inquiryStatusUnderReview;

  /// No description provided for @inquiryStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get inquiryStatusClosed;

  /// No description provided for @inquiryOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get inquiryOpen;

  /// No description provided for @inquiryAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get inquiryAll;

  /// No description provided for @inquiryNone.
  ///
  /// In en, this message translates to:
  /// **'No inquiries here.'**
  String get inquiryNone;

  /// No description provided for @inquiryNotes.
  ///
  /// In en, this message translates to:
  /// **'Notes for the office'**
  String get inquiryNotes;

  /// No description provided for @inquirySaved.
  ///
  /// In en, this message translates to:
  /// **'Saved.'**
  String get inquirySaved;

  /// No description provided for @inquiryStatus.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get inquiryStatus;

  /// No description provided for @applyingFor.
  ///
  /// In en, this message translates to:
  /// **'Applying for {grade}'**
  String applyingFor(String grade);

  /// No description provided for @saveLabel.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get saveLabel;

  /// No description provided for @noticeBodyField.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get noticeBodyField;

  /// No description provided for @noticeAudience.
  ///
  /// In en, this message translates to:
  /// **'Who is it for?'**
  String get noticeAudience;

  /// No description provided for @noticeEveryone.
  ///
  /// In en, this message translates to:
  /// **'Everyone'**
  String get noticeEveryone;

  /// No description provided for @noticeCategory.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get noticeCategory;

  /// No description provided for @noticeNoCategory.
  ///
  /// In en, this message translates to:
  /// **'No category'**
  String get noticeNoCategory;

  /// No description provided for @noticePin.
  ///
  /// In en, this message translates to:
  /// **'Pin to the top'**
  String get noticePin;

  /// No description provided for @noticeExpires.
  ///
  /// In en, this message translates to:
  /// **'Show until'**
  String get noticeExpires;

  /// No description provided for @noticeNoExpiry.
  ///
  /// In en, this message translates to:
  /// **'No end date'**
  String get noticeNoExpiry;

  /// No description provided for @noticePublish.
  ///
  /// In en, this message translates to:
  /// **'Publish notice'**
  String get noticePublish;

  /// No description provided for @noticePublished.
  ///
  /// In en, this message translates to:
  /// **'Notice published.'**
  String get noticePublished;

  /// No description provided for @noticeTitleRequired.
  ///
  /// In en, this message translates to:
  /// **'Write a title.'**
  String get noticeTitleRequired;

  /// No description provided for @noticeHelp.
  ///
  /// In en, this message translates to:
  /// **'Shows on the school website and in the app for the people you choose.'**
  String get noticeHelp;

  /// No description provided for @noticeConfirm.
  ///
  /// In en, this message translates to:
  /// **'Publish this notice now?'**
  String get noticeConfirm;

  /// No description provided for @smsTitle.
  ///
  /// In en, this message translates to:
  /// **'Send SMS'**
  String get smsTitle;

  /// No description provided for @smsHistoryTitle.
  ///
  /// In en, this message translates to:
  /// **'Sent SMS'**
  String get smsHistoryTitle;

  /// No description provided for @smsTo.
  ///
  /// In en, this message translates to:
  /// **'Send to'**
  String get smsTo;

  /// No description provided for @smsTargetAllGuardians.
  ///
  /// In en, this message translates to:
  /// **'All parents'**
  String get smsTargetAllGuardians;

  /// No description provided for @smsTargetClass.
  ///
  /// In en, this message translates to:
  /// **'A whole class'**
  String get smsTargetClass;

  /// No description provided for @smsTargetSections.
  ///
  /// In en, this message translates to:
  /// **'Chosen sections'**
  String get smsTargetSections;

  /// No description provided for @smsTargetStaff.
  ///
  /// In en, this message translates to:
  /// **'All staff'**
  String get smsTargetStaff;

  /// No description provided for @smsNumbers.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 number} other{{count} numbers}}'**
  String smsNumbers(int count);

  /// No description provided for @smsUpToNumbers.
  ///
  /// In en, this message translates to:
  /// **'Up to {count} numbers'**
  String smsUpToNumbers(int count);

  /// No description provided for @smsClass.
  ///
  /// In en, this message translates to:
  /// **'Class'**
  String get smsClass;

  /// No description provided for @smsSections.
  ///
  /// In en, this message translates to:
  /// **'Sections'**
  String get smsSections;

  /// No description provided for @smsPickClass.
  ///
  /// In en, this message translates to:
  /// **'Choose a class.'**
  String get smsPickClass;

  /// No description provided for @smsPickSection.
  ///
  /// In en, this message translates to:
  /// **'Choose at least one section.'**
  String get smsPickSection;

  /// No description provided for @smsNoClasses.
  ///
  /// In en, this message translates to:
  /// **'No classes or sections are set up yet.'**
  String get smsNoClasses;

  /// No description provided for @smsMessage.
  ///
  /// In en, this message translates to:
  /// **'Message'**
  String get smsMessage;

  /// No description provided for @smsMessageRequired.
  ///
  /// In en, this message translates to:
  /// **'Write the message.'**
  String get smsMessageRequired;

  /// No description provided for @smsCounter.
  ///
  /// In en, this message translates to:
  /// **'{chars}/{max} characters · {parts, plural, =0{0 SMS} =1{1 SMS each} other{{parts} SMS each}}'**
  String smsCounter(int chars, int max, int parts);

  /// No description provided for @smsUnicodeHint.
  ///
  /// In en, this message translates to:
  /// **'Nepali text: 70 characters fit in one SMS, 67 in each part of a longer one.'**
  String get smsUnicodeHint;

  /// No description provided for @smsGsmHint.
  ///
  /// In en, this message translates to:
  /// **'English text: 160 characters fit in one SMS, 153 in each part of a longer one.'**
  String get smsGsmHint;

  /// No description provided for @smsPurpose.
  ///
  /// In en, this message translates to:
  /// **'Purpose'**
  String get smsPurpose;

  /// No description provided for @smsPurposeEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get smsPurposeEmergency;

  /// No description provided for @smsPurposeAnnouncement.
  ///
  /// In en, this message translates to:
  /// **'Announcement'**
  String get smsPurposeAnnouncement;

  /// No description provided for @smsPurposeFeeDue.
  ///
  /// In en, this message translates to:
  /// **'Fee reminder'**
  String get smsPurposeFeeDue;

  /// No description provided for @smsPurposeCustom.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get smsPurposeCustom;

  /// No description provided for @smsLeftToday.
  ///
  /// In en, this message translates to:
  /// **'{left} of {limit} SMS left today'**
  String smsLeftToday(int left, int limit);

  /// No description provided for @smsBalance.
  ///
  /// In en, this message translates to:
  /// **'Gateway balance: {credits} credits'**
  String smsBalance(int credits);

  /// No description provided for @smsNoGateway.
  ///
  /// In en, this message translates to:
  /// **'SMS is not set up yet. A school admin adds the Sparrow or Aakash SMS details on the website.'**
  String get smsNoGateway;

  /// No description provided for @smsTestMode.
  ///
  /// In en, this message translates to:
  /// **'Test mode: messages are recorded but not sent.'**
  String get smsTestMode;

  /// No description provided for @smsReview.
  ///
  /// In en, this message translates to:
  /// **'Review recipients and cost'**
  String get smsReview;

  /// No description provided for @smsConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{Send to 1 number?} other{Send to {count} numbers?}}'**
  String smsConfirmTitle(int count);

  /// No description provided for @smsConfirmBody.
  ///
  /// In en, this message translates to:
  /// **'Each number gets {parts, plural, =1{1 SMS} other{{parts} SMS}}. Estimated credits: {credits}.'**
  String smsConfirmBody(int parts, int credits);

  /// No description provided for @smsRepeatsDropped.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 repeated number gets only one copy.} other{{count} repeated numbers get only one copy.}}'**
  String smsRepeatsDropped(int count);

  /// No description provided for @smsInvalidSkipped.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 invalid number is skipped.} other{{count} invalid numbers are skipped.}}'**
  String smsInvalidSkipped(int count);

  /// No description provided for @smsOverLimit.
  ///
  /// In en, this message translates to:
  /// **'This needs more SMS than are left today. Send to a smaller group or try again tomorrow.'**
  String get smsOverLimit;

  /// No description provided for @smsSendNow.
  ///
  /// In en, this message translates to:
  /// **'Send now'**
  String get smsSendNow;

  /// No description provided for @smsQueued.
  ///
  /// In en, this message translates to:
  /// **'{count} SMS queued ({credits} credits). They go out in the background.'**
  String smsQueued(int count, int credits);

  /// No description provided for @smsHistoryNone.
  ///
  /// In en, this message translates to:
  /// **'No SMS sent yet'**
  String get smsHistoryNone;

  /// No description provided for @smsHistoryNoneHint.
  ///
  /// In en, this message translates to:
  /// **'Messages you send show here, with how many went out.'**
  String get smsHistoryNoneHint;

  /// No description provided for @smsSent.
  ///
  /// In en, this message translates to:
  /// **'Sent {count}'**
  String smsSent(int count);

  /// No description provided for @smsWaiting.
  ///
  /// In en, this message translates to:
  /// **'Waiting {count}'**
  String smsWaiting(int count);

  /// No description provided for @smsFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed {count}'**
  String smsFailed(int count);

  /// No description provided for @smsCredits.
  ///
  /// In en, this message translates to:
  /// **'{count} credits'**
  String smsCredits(int count);

  /// No description provided for @smsBy.
  ///
  /// In en, this message translates to:
  /// **'By {name}'**
  String smsBy(String name);

  /// No description provided for @smsRecipients.
  ///
  /// In en, this message translates to:
  /// **'Recipients'**
  String get smsRecipients;

  /// No description provided for @smsEstimatedCredits.
  ///
  /// In en, this message translates to:
  /// **'Estimated credits'**
  String get smsEstimatedCredits;

  /// No description provided for @smsTooLong.
  ///
  /// In en, this message translates to:
  /// **'Shorten the message to {max} characters.'**
  String smsTooLong(int max);

  /// No description provided for @editorRole.
  ///
  /// In en, this message translates to:
  /// **'Content editor'**
  String get editorRole;

  /// No description provided for @editorShortcuts.
  ///
  /// In en, this message translates to:
  /// **'Website and notices'**
  String get editorShortcuts;

  /// No description provided for @slipHubTitle.
  ///
  /// In en, this message translates to:
  /// **'Forms & meetings'**
  String get slipHubTitle;

  /// No description provided for @slipTitle.
  ///
  /// In en, this message translates to:
  /// **'Permission slips'**
  String get slipTitle;

  /// No description provided for @slipNone.
  ///
  /// In en, this message translates to:
  /// **'No permission slips right now.'**
  String get slipNone;

  /// No description provided for @slipAnswerBy.
  ///
  /// In en, this message translates to:
  /// **'Answer by {date}'**
  String slipAnswerBy(String date);

  /// No description provided for @slipClosedOn.
  ///
  /// In en, this message translates to:
  /// **'Closed on {date}'**
  String slipClosedOn(String date);

  /// No description provided for @slipInfoOnly.
  ///
  /// In en, this message translates to:
  /// **'For your information'**
  String get slipInfoOnly;

  /// No description provided for @slipAllowed.
  ///
  /// In en, this message translates to:
  /// **'Allowed'**
  String get slipAllowed;

  /// No description provided for @slipDeclined.
  ///
  /// In en, this message translates to:
  /// **'Declined'**
  String get slipDeclined;

  /// No description provided for @slipNotAnswered.
  ///
  /// In en, this message translates to:
  /// **'Not answered'**
  String get slipNotAnswered;

  /// No description provided for @slipAnswer.
  ///
  /// In en, this message translates to:
  /// **'Answer'**
  String get slipAnswer;

  /// No description provided for @slipChange.
  ///
  /// In en, this message translates to:
  /// **'Change'**
  String get slipChange;

  /// No description provided for @slipFor.
  ///
  /// In en, this message translates to:
  /// **'Permission for {name}'**
  String slipFor(String name);

  /// No description provided for @slipAllow.
  ///
  /// In en, this message translates to:
  /// **'Allow'**
  String get slipAllow;

  /// No description provided for @slipDecline.
  ///
  /// In en, this message translates to:
  /// **'Decline'**
  String get slipDecline;

  /// No description provided for @slipNote.
  ///
  /// In en, this message translates to:
  /// **'Note for the school (optional)'**
  String get slipNote;

  /// No description provided for @slipSend.
  ///
  /// In en, this message translates to:
  /// **'Send answer'**
  String get slipSend;

  /// No description provided for @slipSent.
  ///
  /// In en, this message translates to:
  /// **'Answer sent.'**
  String get slipSent;

  /// No description provided for @slipChooseAnswer.
  ///
  /// In en, this message translates to:
  /// **'Choose Allow or Decline.'**
  String get slipChooseAnswer;

  /// No description provided for @slipWaitingCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 answer needed} other{{count} answers needed}}'**
  String slipWaitingCount(int count);

  /// No description provided for @slipAnsweredBy.
  ///
  /// In en, this message translates to:
  /// **'Answered by {name}'**
  String slipAnsweredBy(String name);

  /// No description provided for @slipNew.
  ///
  /// In en, this message translates to:
  /// **'New permission slip'**
  String get slipNew;

  /// No description provided for @slipAdminNone.
  ///
  /// In en, this message translates to:
  /// **'No permission slips yet.'**
  String get slipAdminNone;

  /// No description provided for @slipCounts.
  ///
  /// In en, this message translates to:
  /// **'{allowed} allowed · {declined} declined · {waiting} not answered'**
  String slipCounts(int allowed, int declined, int waiting);

  /// No description provided for @slipOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get slipOpen;

  /// No description provided for @slipClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get slipClosed;

  /// No description provided for @slipTitleField.
  ///
  /// In en, this message translates to:
  /// **'Title'**
  String get slipTitleField;

  /// No description provided for @slipDetailsField.
  ///
  /// In en, this message translates to:
  /// **'Details (optional)'**
  String get slipDetailsField;

  /// No description provided for @slipDueField.
  ///
  /// In en, this message translates to:
  /// **'Answer by'**
  String get slipDueField;

  /// No description provided for @slipChooseDue.
  ///
  /// In en, this message translates to:
  /// **'Choose the answer-by date.'**
  String get slipChooseDue;

  /// No description provided for @slipRequiresResponse.
  ///
  /// In en, this message translates to:
  /// **'Parents must answer'**
  String get slipRequiresResponse;

  /// No description provided for @slipRequiresResponseHint.
  ///
  /// In en, this message translates to:
  /// **'Off: parents only read it.'**
  String get slipRequiresResponseHint;

  /// No description provided for @slipNewHelp.
  ///
  /// In en, this message translates to:
  /// **'Parents answer Allow or Decline for each child in the app, until the date you choose.'**
  String get slipNewHelp;

  /// No description provided for @slipPublish.
  ///
  /// In en, this message translates to:
  /// **'Publish slip'**
  String get slipPublish;

  /// No description provided for @slipPublishConfirm.
  ///
  /// In en, this message translates to:
  /// **'Publish this permission slip now? Parents get a notification.'**
  String get slipPublishConfirm;

  /// No description provided for @slipPublished.
  ///
  /// In en, this message translates to:
  /// **'Permission slip published.'**
  String get slipPublished;

  /// No description provided for @ptmTitle.
  ///
  /// In en, this message translates to:
  /// **'Parent–teacher meetings'**
  String get ptmTitle;

  /// No description provided for @ptmShort.
  ///
  /// In en, this message translates to:
  /// **'Meetings'**
  String get ptmShort;

  /// No description provided for @ptmNone.
  ///
  /// In en, this message translates to:
  /// **'No meetings to book right now.'**
  String get ptmNone;

  /// No description provided for @ptmStaffNone.
  ///
  /// In en, this message translates to:
  /// **'No meetings yet. Open a meeting day for your class.'**
  String get ptmStaffNone;

  /// No description provided for @ptmWhen.
  ///
  /// In en, this message translates to:
  /// **'{date}, {start}–{end}'**
  String ptmWhen(String date, String start, String end);

  /// No description provided for @ptmWithTeacher.
  ///
  /// In en, this message translates to:
  /// **'With {name}'**
  String ptmWithTeacher(String name);

  /// No description provided for @ptmFreeSlots.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{Fully booked} =1{1 time free} other{{count} times free}}'**
  String ptmFreeSlots(int count);

  /// No description provided for @ptmBook.
  ///
  /// In en, this message translates to:
  /// **'Book a time'**
  String get ptmBook;

  /// No description provided for @ptmBookedAt.
  ///
  /// In en, this message translates to:
  /// **'Booked {time}'**
  String ptmBookedAt(String time);

  /// No description provided for @ptmCancelBooking.
  ///
  /// In en, this message translates to:
  /// **'Cancel booking'**
  String get ptmCancelBooking;

  /// No description provided for @ptmCancelClosed.
  ///
  /// In en, this message translates to:
  /// **'Can no longer be cancelled'**
  String get ptmCancelClosed;

  /// No description provided for @ptmCancelConfirm.
  ///
  /// In en, this message translates to:
  /// **'Cancel {name}\'s meeting at {time}?'**
  String ptmCancelConfirm(String name, String time);

  /// No description provided for @ptmCancelled.
  ///
  /// In en, this message translates to:
  /// **'Booking cancelled.'**
  String get ptmCancelled;

  /// No description provided for @ptmChooseTime.
  ///
  /// In en, this message translates to:
  /// **'Choose a time for {name}'**
  String ptmChooseTime(String name);

  /// No description provided for @ptmTaken.
  ///
  /// In en, this message translates to:
  /// **'Taken'**
  String get ptmTaken;

  /// No description provided for @ptmBookTime.
  ///
  /// In en, this message translates to:
  /// **'Book {time}'**
  String ptmBookTime(String time);

  /// No description provided for @ptmBooked.
  ///
  /// In en, this message translates to:
  /// **'Booked for {time}.'**
  String ptmBooked(String time);

  /// No description provided for @ptmNoFreeTimes.
  ///
  /// In en, this message translates to:
  /// **'No free times left.'**
  String get ptmNoFreeTimes;

  /// No description provided for @ptmCancelHint.
  ///
  /// In en, this message translates to:
  /// **'You can cancel up to {hours, plural, =1{1 hour} other{{hours} hours}} before.'**
  String ptmCancelHint(int hours);

  /// No description provided for @ptmBookedCount.
  ///
  /// In en, this message translates to:
  /// **'{booked} of {total} booked'**
  String ptmBookedCount(int booked, int total);

  /// No description provided for @ptmOver.
  ///
  /// In en, this message translates to:
  /// **'Finished'**
  String get ptmOver;

  /// No description provided for @ptmNew.
  ///
  /// In en, this message translates to:
  /// **'New meeting'**
  String get ptmNew;

  /// No description provided for @ptmTitleField.
  ///
  /// In en, this message translates to:
  /// **'Title (optional)'**
  String get ptmTitleField;

  /// No description provided for @ptmTeacher.
  ///
  /// In en, this message translates to:
  /// **'Teacher'**
  String get ptmTeacher;

  /// No description provided for @ptmDate.
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get ptmDate;

  /// No description provided for @ptmStart.
  ///
  /// In en, this message translates to:
  /// **'Starts'**
  String get ptmStart;

  /// No description provided for @ptmEnd.
  ///
  /// In en, this message translates to:
  /// **'Ends'**
  String get ptmEnd;

  /// No description provided for @ptmSlotLength.
  ///
  /// In en, this message translates to:
  /// **'Time for each family'**
  String get ptmSlotLength;

  /// No description provided for @ptmMinutes.
  ///
  /// In en, this message translates to:
  /// **'{minutes} minutes'**
  String ptmMinutes(int minutes);

  /// No description provided for @ptmLocation.
  ///
  /// In en, this message translates to:
  /// **'Place (optional)'**
  String get ptmLocation;

  /// No description provided for @ptmSections.
  ///
  /// In en, this message translates to:
  /// **'Classes'**
  String get ptmSections;

  /// No description provided for @ptmNewHelp.
  ///
  /// In en, this message translates to:
  /// **'Parents of these classes get a notification and book a time in the app.'**
  String get ptmNewHelp;

  /// No description provided for @ptmChooseSections.
  ///
  /// In en, this message translates to:
  /// **'Choose at least one class.'**
  String get ptmChooseSections;

  /// No description provided for @ptmChooseDate.
  ///
  /// In en, this message translates to:
  /// **'Choose a date.'**
  String get ptmChooseDate;

  /// No description provided for @ptmChooseTeacher.
  ///
  /// In en, this message translates to:
  /// **'Choose a teacher.'**
  String get ptmChooseTeacher;

  /// No description provided for @ptmEndAfterStart.
  ///
  /// In en, this message translates to:
  /// **'The end must be after the start.'**
  String get ptmEndAfterStart;

  /// No description provided for @ptmCreate.
  ///
  /// In en, this message translates to:
  /// **'Open meeting'**
  String get ptmCreate;

  /// No description provided for @ptmCreated.
  ///
  /// In en, this message translates to:
  /// **'Meeting opened. Parents have been told.'**
  String get ptmCreated;

  /// No description provided for @ptmNoSections.
  ///
  /// In en, this message translates to:
  /// **'You have no classes to open a meeting for.'**
  String get ptmNoSections;

  /// No description provided for @ptmFree.
  ///
  /// In en, this message translates to:
  /// **'Free'**
  String get ptmFree;

  /// No description provided for @ptmParent.
  ///
  /// In en, this message translates to:
  /// **'Parent: {name}'**
  String ptmParent(String name);

  /// No description provided for @rsvpTitle.
  ///
  /// In en, this message translates to:
  /// **'Event replies'**
  String get rsvpTitle;

  /// No description provided for @rsvpUpcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming events'**
  String get rsvpUpcoming;

  /// No description provided for @rsvpGoing.
  ///
  /// In en, this message translates to:
  /// **'Going'**
  String get rsvpGoing;

  /// No description provided for @rsvpMaybe.
  ///
  /// In en, this message translates to:
  /// **'Maybe'**
  String get rsvpMaybe;

  /// No description provided for @rsvpNotGoing.
  ///
  /// In en, this message translates to:
  /// **'Not going'**
  String get rsvpNotGoing;

  /// No description provided for @rsvpPeople.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 person} other{{count} people}}'**
  String rsvpPeople(int count);

  /// No description provided for @rsvpHowMany.
  ///
  /// In en, this message translates to:
  /// **'How many of you are coming?'**
  String get rsvpHowMany;

  /// No description provided for @rsvpSave.
  ///
  /// In en, this message translates to:
  /// **'Save reply'**
  String get rsvpSave;

  /// No description provided for @rsvpSaved.
  ///
  /// In en, this message translates to:
  /// **'Reply saved.'**
  String get rsvpSaved;

  /// No description provided for @rsvpYourReply.
  ///
  /// In en, this message translates to:
  /// **'Your reply'**
  String get rsvpYourReply;

  /// No description provided for @rsvpClosed.
  ///
  /// In en, this message translates to:
  /// **'Replies are closed.'**
  String get rsvpClosed;

  /// No description provided for @rsvpPeopleComing.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 person coming} other{{count} people coming}}'**
  String rsvpPeopleComing(int count);

  /// No description provided for @rsvpNoEvents.
  ///
  /// In en, this message translates to:
  /// **'No events to show.'**
  String get rsvpNoEvents;

  /// No description provided for @rsvpNoReplies.
  ///
  /// In en, this message translates to:
  /// **'No replies yet.'**
  String get rsvpNoReplies;

  /// No description provided for @rsvpReplyHint.
  ///
  /// In en, this message translates to:
  /// **'Let the school know if your family is coming.'**
  String get rsvpReplyHint;

  /// No description provided for @viewAll.
  ///
  /// In en, this message translates to:
  /// **'See all'**
  String get viewAll;

  /// No description provided for @periodNow.
  ///
  /// In en, this message translates to:
  /// **'Now'**
  String get periodNow;

  /// No description provided for @periodNext.
  ///
  /// In en, this message translates to:
  /// **'Next'**
  String get periodNext;

  /// No description provided for @attendanceInMonth.
  ///
  /// In en, this message translates to:
  /// **'{month} attendance'**
  String attendanceInMonth(String month);

  /// No description provided for @rollNumber.
  ///
  /// In en, this message translates to:
  /// **'Roll {roll}'**
  String rollNumber(int roll);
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
