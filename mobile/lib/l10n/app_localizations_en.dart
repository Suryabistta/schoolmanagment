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

  @override
  String get schoolSection => 'School';

  @override
  String get portal => 'School portal';

  @override
  String get portalTagline => 'Routine, homework and your account';

  @override
  String get portalShowPin => 'Show PIN';

  @override
  String get portalHidePin => 'Hide PIN';

  @override
  String get portalSignIn => 'Sign in';

  @override
  String get tabToday => 'Today';

  @override
  String get tabRoutine => 'Routine';

  @override
  String get tabHomework => 'Homework';

  @override
  String get tabProfile => 'Profile';

  @override
  String get tabAttendance => 'Attendance';

  @override
  String get tabOverview => 'Overview';

  @override
  String greeting(String name) {
    return 'Namaste, $name';
  }

  @override
  String dateBsSuffix(String date) {
    return '$date BS';
  }

  @override
  String get todayRoutine => 'Today\'s routine';

  @override
  String get teachingToday => 'Your classes today';

  @override
  String get noClassesToday => 'No classes today';

  @override
  String get saturdayHoliday => 'It\'s Saturday. Enjoy the holiday!';

  @override
  String get noHomework => 'No homework';

  @override
  String dueOn(String date) {
    return 'Due $date';
  }

  @override
  String roomNumber(String room) {
    return 'Room $room';
  }

  @override
  String get periodsToday => 'Periods today';

  @override
  String get homeworkSetToday => 'Homework set today';

  @override
  String get academicYear => 'Academic year';

  @override
  String get roleTeacher => 'Teacher';

  @override
  String get roleAdmin => 'Administrator';

  @override
  String get signOut => 'Sign out';

  @override
  String get signOutQuestion => 'Sign out of the portal?';

  @override
  String get signOutBody => 'You will need your PIN to sign in again.';

  @override
  String get comingSoon => 'Coming soon';

  @override
  String get servicesSection => 'More features';

  @override
  String get statStudents => 'Students';

  @override
  String get statStaff => 'Staff';

  @override
  String get statClasses => 'Classes';

  @override
  String get statOutpasses => 'Active gate passes';

  @override
  String get statBusRoutes => 'Bus routes';

  @override
  String get statHostelRooms => 'Hostel rooms';

  @override
  String get campusSection => 'Campus';

  @override
  String get adminWebHint => 'To manage records, use the web admin panel.';

  @override
  String get tabPortal => 'Portal';

  @override
  String get or => 'or';

  @override
  String get schoolSite => 'School news & notices';

  @override
  String get schoolNotListed => 'School not listed?';

  @override
  String get signInTitle => 'Sign in';

  @override
  String get signInSubtitle =>
      'Parents: your phone number and app PIN. Students: your admission number and PIN. Staff: your school email and password.';

  @override
  String get signInLoginLabel => 'Phone, admission no. or email';

  @override
  String get signInLoginHint => 'e.g. 9801234567';

  @override
  String get signInSecretLabel => 'PIN or password';

  @override
  String get signInLoginRequired =>
      'Enter your phone number, admission number or email.';

  @override
  String get signInSecretRequired => 'Enter your PIN or password.';

  @override
  String get signInFailed =>
      'Those details did not match. Check them and try again.';

  @override
  String get signInHelp =>
      'No PIN yet? Ask your school office to give you app access.';

  @override
  String get browseWithoutSignIn => 'Browse a school without signing in';

  @override
  String get browseSchoolTitle => 'Find a school';

  @override
  String get browseSchoolSubtitle =>
      'Read a school\'s notices, news and events without signing in.';

  @override
  String get chooseSchoolTitle => 'Choose a school';

  @override
  String get chooseSchoolSubtitle =>
      'Your details are linked to more than one school. Which one do you want to open?';

  @override
  String get switchSchool => 'Switch school';

  @override
  String get roleGuardian => 'Parent';

  @override
  String get noChildrenTitle => 'No children linked yet';

  @override
  String get noChildrenBody =>
      'Ask the school office to link your children to your phone number.';

  @override
  String get attendanceTitle => 'Attendance';

  @override
  String get feesTitle => 'Fees';

  @override
  String get resultsTitle => 'Results';

  @override
  String get calendarTitle => 'Calendar';

  @override
  String get rollCallTitle => 'Roll call';

  @override
  String get statusPresent => 'Present';

  @override
  String get statusAbsent => 'Absent';

  @override
  String get statusLate => 'Late';

  @override
  String get statusLeave => 'Leave';

  @override
  String get notMarked => 'Not marked';

  @override
  String get attendanceRate => 'Attendance this month';

  @override
  String get attendanceNone => 'No school days yet this month';

  @override
  String get previousMonth => 'Previous month';

  @override
  String get nextMonth => 'Next month';

  @override
  String get totalDue => 'Total due';

  @override
  String get noDues => 'All fees are paid. Thank you!';

  @override
  String get payOnline => 'Pay online (eSewa / Khalti)';

  @override
  String get payOnlineHint =>
      'Opens the school\'s secure payment page in your browser.';

  @override
  String get feesDue => 'Due';

  @override
  String get includesLateFine => 'Includes late fine';

  @override
  String get overdue => 'Overdue';

  @override
  String get recentPayments => 'Recent payments';

  @override
  String get awaitingApproval => 'Awaiting approval';

  @override
  String get resultsNone => 'No results published yet';

  @override
  String get resultsNoneHint =>
      'Results appear here when the school publishes them.';

  @override
  String get gpa => 'GPA';

  @override
  String get grade => 'Grade';

  @override
  String rankN(int rank) {
    return 'Rank $rank';
  }

  @override
  String get remark => 'Remark';

  @override
  String get calendarNone => 'No holidays or events this month';

  @override
  String get holidayLabel => 'Holiday';

  @override
  String get eventLabel => 'Event';

  @override
  String forClass(String name) {
    return 'For $name';
  }

  @override
  String get rollCallNone => 'You have no classes to take attendance for.';

  @override
  String get rollCallNoStudents => 'No students in this section.';

  @override
  String markedCount(int marked, int total) {
    return '$marked of $total marked';
  }

  @override
  String get markAllPresent => 'All present';

  @override
  String get saveAttendance => 'Save attendance';

  @override
  String unmarkedLeft(int count) {
    return '$count not marked yet';
  }

  @override
  String get attendanceSaved => 'Attendance saved.';

  @override
  String attendanceSavedAlerted(int count) {
    return 'Attendance saved. $count parents were alerted about absences.';
  }

  @override
  String get attendanceLocked =>
      'This day is locked. Ask a school admin to change it.';

  @override
  String holidayNoAttendance(String holiday) {
    return '$holiday: no attendance is taken.';
  }

  @override
  String get attendanceOffTitle => 'Attendance is not used by your school';

  @override
  String get attendanceOffBody =>
      'Ask the school office if you expected to take roll call here.';

  @override
  String get absenceAlerts => 'Absence alerts';

  @override
  String get absenceAlertsHint => 'Tell me when my child is marked absent';

  @override
  String get notificationsTitle => 'Notifications';

  @override
  String get notificationsNone => 'No notifications yet';

  @override
  String get notificationsNoneHint =>
      'Messages from the school will appear here.';

  @override
  String get openLink => 'Open link';

  @override
  String get leaveTitle => 'Leave';

  @override
  String get leaveRequests => 'Leave requests';

  @override
  String get myLeave => 'My leave';

  @override
  String get leaveToReview => 'Waiting for your decision';

  @override
  String get leaveNone => 'No leave requested yet';

  @override
  String get requestLeave => 'Request leave';

  @override
  String get leaveChooseDates => 'Choose dates';

  @override
  String get leaveReason => 'Reason';

  @override
  String get sendRequest => 'Send request';

  @override
  String get leaveFormIncomplete => 'Choose the dates and write a reason.';

  @override
  String get leaveRequested => 'Leave requested.';

  @override
  String get leaveApproved => 'Leave approved.';

  @override
  String get leaveRejected => 'Leave rejected.';

  @override
  String get leaveCancelled => 'Request cancelled.';

  @override
  String get approve => 'Approve';

  @override
  String get reject => 'Reject';

  @override
  String get leaveStatusPending => 'Pending';

  @override
  String get leaveStatusApproved => 'Approved';

  @override
  String get leaveStatusRejected => 'Rejected';

  @override
  String get leaveStatusCancelled => 'Cancelled';

  @override
  String daysCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days',
      one: '1 day',
    );
    return '$_temp0';
  }

  @override
  String get transportTitle => 'Bus';

  @override
  String get transportNone => 'No bus assigned';

  @override
  String get transportNoneHint =>
      'If your child uses the school bus, ask the office to add them to a route.';

  @override
  String get busStop => 'Stop';

  @override
  String get pickupTime => 'Pickup';

  @override
  String get dropTime => 'Drop';

  @override
  String get monthlyFare => 'Monthly fare';

  @override
  String get busNumber => 'Bus number';

  @override
  String get contacts => 'Contacts';

  @override
  String get driver => 'Driver';

  @override
  String get helper => 'Helper';

  @override
  String get libraryTitle => 'Library';

  @override
  String get borrowedBooks => 'Borrowed now';

  @override
  String get noBorrowedBooks => 'No books borrowed';

  @override
  String get returnedBooks => 'Returned';

  @override
  String returnedOn(String date) {
    return 'Returned $date';
  }

  @override
  String overdueDays(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days late',
      one: '1 day late',
    );
    return '$_temp0';
  }

  @override
  String fineAmount(String amount) {
    return 'Fine $amount';
  }

  @override
  String get payslipsTitle => 'Payslips';

  @override
  String get payslipsNone => 'No payslips yet';

  @override
  String get staffNotLinked =>
      'Your account is not linked to a staff record. Ask the school office.';

  @override
  String get paid => 'Paid';

  @override
  String get basicSalary => 'Basic salary';

  @override
  String get allowances => 'Allowances';

  @override
  String get deductions => 'Deductions';

  @override
  String get netPay => 'Net pay';

  @override
  String get paidOn => 'Paid on';

  @override
  String get downloadReceipt => 'Download receipt (PDF)';

  @override
  String get downloadReportCard => 'Download report card (PDF)';

  @override
  String get assignHomework => 'Assign homework';

  @override
  String get classSection => 'Class & section';

  @override
  String get homeworkTitle => 'Title';

  @override
  String get homeworkDetails => 'What to do';

  @override
  String get homeworkFormIncomplete =>
      'Choose the class and subject, and fill in the title and details.';

  @override
  String get homeworkAssigned => 'Homework assigned.';

  @override
  String get roleStudent => 'Student';

  @override
  String get marksTitle => 'Marks';

  @override
  String get marksNoSubjects => 'You are not assigned to any subject yet.';

  @override
  String get examTerm => 'Exam';

  @override
  String get published => 'published';

  @override
  String get marksLocked => 'These results are published, so marks are locked.';

  @override
  String fullMarks(String theory, String practical) {
    return 'Full marks: theory $theory, practical $practical';
  }

  @override
  String get theory => 'Theory';

  @override
  String get practical => 'Practical';

  @override
  String get saveMarks => 'Save marks';

  @override
  String marksSaved(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Marks saved for $count students.',
      one: 'Marks saved for 1 student.',
    );
    return '$_temp0';
  }

  @override
  String get hostelTitle => 'Hostel';

  @override
  String get hostelNone => 'Not staying in the hostel';

  @override
  String get hostelBuilding => 'Hostel';

  @override
  String get hostelRoom => 'Room';

  @override
  String get hostelBed => 'Bed';

  @override
  String get warden => 'Warden';

  @override
  String get gatePassesTitle => 'Gate passes';

  @override
  String get gatePassesNone => 'No gate passes yet';

  @override
  String get leftAt => 'Left';

  @override
  String get dueBack => 'Due back';

  @override
  String get cameBack => 'Came back';

  @override
  String get messagesTitle => 'Messages';

  @override
  String get messagesNone => 'No messages yet';

  @override
  String messageAbout(String name) {
    return 'Message about $name';
  }

  @override
  String get send => 'Send';

  @override
  String writeToTeacher(String teacher, String student) {
    return 'Write to $teacher about $student';
  }

  @override
  String noClassTeacher(String student) {
    return '$student\'s class has no class teacher on the app yet.';
  }

  @override
  String aboutStudent(String name) {
    return 'About $name';
  }

  @override
  String get writeMessage => 'Write a message';

  @override
  String get readOnlyConversation =>
      'You can read this conversation but not reply.';

  @override
  String get roleAccountant => 'Accountant';

  @override
  String get collectedToday => 'Collected today';

  @override
  String collectedMonth(String month) {
    return 'Collected in $month';
  }

  @override
  String get outstandingDues => 'Outstanding dues';

  @override
  String get duesByClass => 'Dues by class';

  @override
  String studentsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count students',
      one: '1 student',
    );
    return '$_temp0';
  }

  @override
  String get noPaymentsYet => 'No payments yet';

  @override
  String get newMessage => 'New message';

  @override
  String get chooseParent => 'Choose a parent';

  @override
  String get searchStudentOrParent => 'Search student or parent';

  @override
  String get noParentsFound => 'No parents found';

  @override
  String messageToParent(String parent, String student) {
    return 'Message $parent about $student';
  }

  @override
  String get errorSessionExpired =>
      'Your session has ended. Please sign in again.';

  @override
  String get errorForbidden =>
      'You don\'t have access to this. Ask the school office if you think you should.';

  @override
  String get errorServer =>
      'The school\'s server had a problem. Please try again in a few minutes.';

  @override
  String get conversationClosed =>
      'This conversation is closed because the student, parent or teacher changed. Start a new message instead.';

  @override
  String get marksFixErrors => 'Fix the marks shown in red';

  @override
  String marksOutOfRange(String full) {
    return 'Enter 0 to $full';
  }

  @override
  String get discardChangesTitle => 'Discard your changes?';

  @override
  String get discardChangesBody => 'What you entered has not been saved.';

  @override
  String get keepEditing => 'Keep editing';

  @override
  String get discard => 'Discard';

  @override
  String get addPhoto => 'Add photo';

  @override
  String get photoAttached => 'Photo attached';

  @override
  String get takePhoto => 'Take photo';

  @override
  String get chooseFromGallery => 'Choose from gallery';

  @override
  String quietHoursNote(String from, String to) {
    return 'Teachers get no alerts between $from and $to; they\'ll see your message in the morning.';
  }

  @override
  String get classNoticeTitle => 'Class notice';

  @override
  String get classNoticeIncomplete =>
      'Choose a class and write a title and message.';

  @override
  String get classNoticeSent => 'Notice sent to the class\'s parents.';

  @override
  String get classNoticeNoSections => 'You have no classes to send to.';

  @override
  String classNoticeHelp(int remaining) {
    return 'Sends a phone notification to every parent in the class. $remaining left today.';
  }

  @override
  String get classNoticeSection => 'Class';

  @override
  String get classNoticeTitleField => 'Title';

  @override
  String get classNoticeBody => 'Message';

  @override
  String get homeworkScreenTitle => 'Homework';

  @override
  String get timetableScreenTitle => 'Timetable';

  @override
  String get noHomeworkHint => 'New homework from teachers will show up here.';

  @override
  String get noTimetable => 'No timetable yet';

  @override
  String get noTimetableHint =>
      'The school hasn\'t published this class\'s timetable.';

  @override
  String get noClassesThisDay => 'No classes on this day';

  @override
  String get dueToday => 'Due today';

  @override
  String get dueTomorrow => 'Due tomorrow';

  @override
  String get breakTime => 'Break';

  @override
  String get assemblyTime => 'Assembly';

  @override
  String get nowLabel => 'Now';

  @override
  String periodNumber(int n) {
    return 'Period $n';
  }

  @override
  String get daySun => 'Sun';

  @override
  String get dayMon => 'Mon';

  @override
  String get dayTue => 'Tue';

  @override
  String get dayWed => 'Wed';

  @override
  String get dayThu => 'Thu';

  @override
  String get dayFri => 'Fri';

  @override
  String get leaveWithdraw => 'Withdraw';

  @override
  String get leaveWithdrawConfirm => 'Withdraw this leave request?';

  @override
  String leaveApproveConfirm(String name, int days) {
    String _temp0 = intl.Intl.pluralLogic(
      days,
      locale: localeName,
      other: '$days days',
      one: '1 day',
    );
    return 'Approve $name\'s leave for $_temp0?';
  }

  @override
  String leaveRejectConfirm(String name, int days) {
    String _temp0 = intl.Intl.pluralLogic(
      days,
      locale: localeName,
      other: '$days days',
      one: '1 day',
    );
    return 'Reject $name\'s leave for $_temp0?';
  }

  @override
  String get leaveNoteOptional => 'Note (optional)';

  @override
  String classNoticeConfirm(String section) {
    return 'Send this notice to all parents of $section?';
  }

  @override
  String get openHomeworkFile => 'Open attachment';

  @override
  String get fullWeek => 'Full week';

  @override
  String get security => 'Security';

  @override
  String get appLockTitle => 'Lock with fingerprint or face';

  @override
  String get appLockHint =>
      'Ask for your fingerprint, face or phone PIN when opening the app. The screen is also hidden in recent apps.';

  @override
  String get appLockUnavailable =>
      'Set up a fingerprint, face or screen lock on this phone first.';

  @override
  String get lockAfter => 'Lock again after';

  @override
  String get lockImmediately => 'Immediately';

  @override
  String lockAfterMinutes(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n minutes',
      one: '1 minute',
    );
    return '$_temp0';
  }

  @override
  String get unlock => 'Unlock';

  @override
  String get unlockReason => 'Unlock the school app';

  @override
  String get appLockedHint => 'Locked to keep your child\'s details private.';

  @override
  String get appLockOfferTitle => 'Lock the app?';

  @override
  String get appLockOfferBody =>
      'Use your fingerprint, face or phone PIN so only you can see marks, fees and messages.';

  @override
  String get appLockEnableReason => 'Confirm it\'s you to turn on the app lock';

  @override
  String get notNow => 'Not now';

  @override
  String get turnOn => 'Turn on';

  @override
  String get confirmPaymentReason => 'Confirm it\'s you before paying fees';

  @override
  String get openPdf => 'Open';

  @override
  String get sharePdf => 'Share';

  @override
  String get sharePdfHint => 'WhatsApp, Viber, email…';

  @override
  String get preparingPdf => 'Preparing PDF…';

  @override
  String get pdfShareFailed =>
      'Couldn\'t download the PDF. Check your internet and try again.';

  @override
  String get downloadPayslip => 'Payslip PDF';

  @override
  String get idCardTitle => 'ID card';

  @override
  String get idCardScan =>
      'Show this at the gate or library. Scanning the code confirms the student with the school.';

  @override
  String idCardValid(String year) {
    return 'Valid $year';
  }

  @override
  String get idCardAdmissionNo => 'Adm. no.';

  @override
  String get idCardRoll => 'Roll';

  @override
  String get idCardBlood => 'Blood';

  @override
  String get idCardEmergency => 'Emergency';

  @override
  String get idCardNotEnrolled => 'No ID card yet';

  @override
  String get idCardNotEnrolledHint =>
      'The school hasn\'t enrolled this student for the current year.';

  @override
  String get examsTitle => 'Exams';

  @override
  String get examRoutine => 'Exam routine';

  @override
  String get noExams => 'No exam routine yet';

  @override
  String get noExamsHint =>
      'The school will publish the routine and admit cards here before exams.';

  @override
  String get admitCard => 'Admit card';

  @override
  String get examFinished => 'Finished';

  @override
  String get examToday => 'Exam today';

  @override
  String get examTomorrow => 'Exam tomorrow';

  @override
  String examInDays(int n) {
    return '$n days to go';
  }

  @override
  String get nextExamLabel => 'Next exam';

  @override
  String get examCountdownToday => 'Today';

  @override
  String examCountdownDays(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: 'days',
      one: 'day',
    );
    return '$_temp0';
  }

  @override
  String get defaultersTitle => 'Defaulters';

  @override
  String get collectionTitle => 'Day\'s collection';

  @override
  String overdueSince(int days) {
    String _temp0 = intl.Intl.pluralLogic(
      days,
      locale: localeName,
      other: '$days days overdue',
      one: '1 day overdue',
    );
    return '$_temp0';
  }

  @override
  String get callGuardian => 'Call';

  @override
  String get smsGuardian => 'SMS';

  @override
  String feeReminderSms(String name, String amount, String school) {
    return 'Namaste, $name\'s school fee of $amount is overdue. Please pay at the school office or online. - $school';
  }

  @override
  String get noDefaulters => 'No overdue fees';

  @override
  String get noDefaultersHint => 'Everyone has paid what\'s due. Nice!';

  @override
  String get searchStudent => 'Search student';

  @override
  String receiptsCount(int n) {
    String _temp0 = intl.Intl.pluralLogic(
      n,
      locale: localeName,
      other: '$n receipts',
      one: '1 receipt',
    );
    return '$_temp0';
  }

  @override
  String get pendingApprovals => 'Waiting for approval';

  @override
  String get paymentApproved => 'Payment approved.';

  @override
  String get paymentRejected => 'Payment rejected.';

  @override
  String get confirmApprovePayment =>
      'Confirm it\'s you to approve this payment';

  @override
  String get noCollection => 'Nothing collected on this day';

  @override
  String get previousDay => 'Previous day';

  @override
  String get nextDay => 'Next day';

  @override
  String get allClasses => 'All classes';

  @override
  String get seeDefaulters => 'See defaulters';

  @override
  String get myTimetable => 'My timetable';

  @override
  String get accountsTitle => 'Accounts';

  @override
  String get accountsHint => 'Switch between teacher, parent and other schools';

  @override
  String get addAccountTitle => 'Add another account';

  @override
  String get addAccountSubtitle =>
      'Sign in with your other login, e.g. your parent phone number. Your current account stays signed in.';

  @override
  String get addAccountHint => 'Teacher who is also a parent? Add both.';

  @override
  String get removeAccount => 'Sign out this account';

  @override
  String removeAccountConfirm(String name, String role) {
    return 'Sign $name ($role) out of this phone?';
  }

  @override
  String switchedTo(String name) {
    return 'Switched to $name';
  }

  @override
  String get slowConnection => 'Slow connection, still trying…';

  @override
  String get noNetwork => 'No internet. Showing what\'s saved on this phone.';

  @override
  String get backOnline => 'Back online';

  @override
  String get loading => 'Loading…';

  @override
  String get attendanceTrend => 'Last 6 months';

  @override
  String attendanceTrendSpoken(String list) {
    return 'Attendance by month: $list';
  }

  @override
  String get feesPaidThisYear => 'Paid this year';

  @override
  String feesPaidOf(String paid, String billed) {
    return '$paid of $billed';
  }

  @override
  String resultsBySubjectSpoken(String list) {
    return 'Marks by subject: $list';
  }

  @override
  String get last14Days => 'Last 14 days';

  @override
  String last14DaysSpoken(String list) {
    return 'Collection per day: $list';
  }

  @override
  String get swipeHint => 'Swipe right to approve, left to reject.';

  @override
  String get gateTitle => 'Gate passes';

  @override
  String get gateHint =>
      'Swipe right when the student leaves, and again when they return.';

  @override
  String get gateLeft => 'Left';

  @override
  String get gateReturned => 'Returned';

  @override
  String get gateMarkLeft => 'Mark left';

  @override
  String get gateMarkReturned => 'Mark returned';

  @override
  String get gateOut => 'Out now';

  @override
  String get gateLeaving => 'Leaving today';

  @override
  String get gateOverdue => 'Late back';

  @override
  String get gateNone => 'No gate passes today';

  @override
  String gateExpected(String time) {
    return 'Back by $time';
  }

  @override
  String gateLeaves(String time) {
    return 'Leaves $time';
  }

  @override
  String gateMarkedLeft(String name) {
    return '$name marked as left.';
  }

  @override
  String gateMarkedReturned(String name) {
    return '$name is back.';
  }

  @override
  String rejectPaymentConfirm(String amount, String name) {
    return 'Reject $amount from $name?';
  }

  @override
  String widgetPresent(String name) {
    return '$name is in school today';
  }

  @override
  String widgetAbsent(String name) {
    return '$name was marked absent today';
  }

  @override
  String widgetLate(String name) {
    return '$name came late today';
  }

  @override
  String widgetLeave(String name) {
    return '$name is on leave today';
  }

  @override
  String get widgetNotMarked => 'Attendance not marked yet';

  @override
  String get widgetDayOff => 'No school today';

  @override
  String get widgetNoFees => 'No fees due';

  @override
  String widgetFeesDue(String amount) {
    return 'Fees due: $amount';
  }

  @override
  String widgetFeesOverdue(String amount) {
    return 'Fees overdue: $amount';
  }

  @override
  String widgetExamToday(String subject) {
    return '$subject exam today';
  }

  @override
  String widgetExamTomorrow(String subject) {
    return '$subject exam tomorrow';
  }

  @override
  String widgetExamIn(String subject, int n) {
    return '$subject exam in $n days';
  }

  @override
  String get widgetLockedPrompt => 'Open the app to see today';

  @override
  String get errorInsecureAddress =>
      'This school\'s address isn\'t secure (it must start with https://), so the app won\'t connect to it.';

  @override
  String get websiteAddressInsecure =>
      'Use the school\'s secure address, starting with https://';

  @override
  String get configInsecureTitle => 'This app isn\'t set up correctly';

  @override
  String get configInsecureBody =>
      'It was built to use a server address that isn\'t secure, so it can\'t sign you in safely. Please install the latest version of the app or contact your school.';

  @override
  String configInsecureDetail(String name) {
    return 'For the developer: $name must start with https:// in release builds.';
  }

  @override
  String sessionEndedAt(String school) {
    return 'Your session at $school ended. Please sign in again.';
  }

  @override
  String get appLockDisableReason =>
      'Confirm it\'s you to turn off the app lock';

  @override
  String get signInSchoolLabel => 'School';

  @override
  String get signInSchoolChoose => 'Choose your school';

  @override
  String get signInSchoolHint =>
      'Admission numbers are given by each school, so choose the school that gave you yours.';

  @override
  String get signInSchoolRequired =>
      'Choose your school to sign in with an admission number.';

  @override
  String get signInSchoolPickerTitle => 'Which school?';

  @override
  String get signInSchoolPickerSubtitle =>
      'Search for the school that gave you your admission number.';

  @override
  String get draftRestored =>
      'Draft restored: the attendance you marked earlier but didn\'t save is back.';

  @override
  String get rollCallKeptOffline =>
      'No internet, so the attendance isn\'t saved yet. It\'s kept on this phone.';

  @override
  String get retry => 'Retry';

  @override
  String rollCallBackOnline(String section) {
    return 'You\'re back online. Save the attendance for $section now?';
  }

  @override
  String get saveNow => 'Save now';

  @override
  String get later => 'Later';

  @override
  String approvePaymentConfirm(String amount, String name) {
    return 'Approve $amount from $name?';
  }

  @override
  String get paymentStudentLabel => 'Student';

  @override
  String get paymentAmountLabel => 'Amount';

  @override
  String get paymentMethodLabel => 'Method';

  @override
  String get paymentReferenceLabel => 'Reference';

  @override
  String get paymentReceiptLabel => 'Receipt';

  @override
  String attendanceDueFor(String section) {
    return 'Take attendance · $section';
  }

  @override
  String get passStatusDeparted => 'Out of school';

  @override
  String get passStatusReturned => 'Returned';

  @override
  String get passTypeDay => 'Day pass';

  @override
  String get passTypeHome => 'Home visit';

  @override
  String get passTypeMedical => 'Medical';

  @override
  String get passTypeEmergency => 'Emergency';

  @override
  String get idCardTapQr => 'Tap the code to show it large for scanning.';

  @override
  String get reduceEffectsLowRam =>
      'On by default on this phone to keep it smooth.';

  @override
  String updatedAt(String time) {
    return 'Updated $time';
  }

  @override
  String get openLinkTitle => 'Open this link?';

  @override
  String get notificationsAskTitle => 'Turn on notifications?';

  @override
  String get notificationsAskBody =>
      'Get absence alerts, fee reminders and school notices on this phone.';

  @override
  String get allow => 'Allow';

  @override
  String get notificationsOffTitle => 'Notifications are off for this app';

  @override
  String get notificationsOffHint => 'Tap to allow them.';

  @override
  String get notificationsBlocked =>
      'Turn on notifications for this app in your phone\'s settings.';

  @override
  String feesAdvanceHeld(String amount) {
    return 'Advance held: $amount';
  }

  @override
  String get receiptTest => 'TEST';

  @override
  String receiptExcess(String amount) {
    return 'Extra $amount kept as advance';
  }

  @override
  String get methodCash => 'Cash';

  @override
  String get methodBank => 'Bank deposit';

  @override
  String get methodCheque => 'Cheque';

  @override
  String get methodQr => 'QR / wallet';

  @override
  String get resultWithheld =>
      'Result withheld: elective subject not chosen yet';

  @override
  String resultMissingElectives(String groups) {
    return 'Still to choose: $groups';
  }

  @override
  String get searchNameOrAdmission => 'Search by name or admission no.';

  @override
  String defaultersNoMatch(String query) {
    return 'No student matches “$query”.';
  }

  @override
  String get undo => 'Undo';

  @override
  String galleryPhotoLabel(int n, int total) {
    return 'Photo $n of $total';
  }

  @override
  String galleryVideoLabel(int n, int total) {
    return 'Video $n of $total';
  }

  @override
  String get showMore => 'Show more';

  @override
  String get showLess => 'Show less';

  @override
  String get signInCodeLabel => 'Authenticator code';

  @override
  String get signInCodeHint =>
      'The 6-digit code from your authenticator app, or a recovery code.';

  @override
  String get signInCodeRequired =>
      'Enter the 6-digit code from your authenticator app.';

  @override
  String get openSchoolWebsite => 'Open the school website';

  @override
  String get grossPay => 'Gross pay';

  @override
  String get payslipSchoolSsf => 'School\'s SSF contribution';

  @override
  String get payslipTdsAdjusted =>
      'The income tax (TDS) on this payslip was set by the school.';

  @override
  String get errorSchoolClosed =>
      'This school has closed its account in the app. Contact the school for your records.';

  @override
  String get removeThisAccount => 'Remove this account';
}
