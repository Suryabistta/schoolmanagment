<?php

/*
| "module" hides an item when that module is off for the school; "any_module" shows
| it when at least one is on. Routes are protected separately by module middleware.
|
| Main public navigation. Labels are interface text; page content comes from the CMS.
| "match" is a route-name pattern used to highlight the active item.
*/

return [
    'main' => [
        ['label' => 'Home', 'route' => 'home', 'match' => 'home'],
        ['label' => 'About Us', 'route' => 'about', 'match' => 'about*'],
        ['label' => 'Academics', 'route' => 'academics.index', 'module' => 'academics', 'match' => 'academics.*'],
        ['label' => 'Admissions', 'route' => 'admissions', 'module' => 'admissions', 'match' => 'admissions*'],
        ['label' => 'Our Team', 'route' => 'team', 'module' => 'team', 'match' => 'team'],
        ['label' => 'Facilities', 'route' => 'facilities.index', 'module' => 'facilities', 'match' => 'facilities.*'],
        ['label' => 'News & Notices', 'route' => 'news.index', 'any_module' => ['news', 'notices', 'events'], 'match' => ['news.*', 'notices.*', 'events.*']],
        ['label' => 'Gallery', 'route' => 'gallery.index', 'module' => 'gallery', 'match' => 'gallery.*'],
        ['label' => 'Achievements', 'route' => 'achievements', 'module' => 'achievements', 'match' => 'achievements'],
        ['label' => 'Pay fees', 'route' => 'fees.pay.show', 'module' => 'fees', 'match' => 'fees.pay.*'],
        ['label' => 'Contact Us', 'route' => 'contact', 'match' => 'contact*'],
    ],

    /*
    | Admin sidebar, ordered by how often school staff use it: people and attendance first, the
    | website last. Items are shown only when their route exists, their module is on and the user
    | passes the optional "can" ability (that is what filters the menu by role). Showing or hiding
    | an item is not a security control: every route enforces its own access.
    | Every titled group folds away and starts folded unless it holds the current page; the layout
    | remembers what the person opened or closed in their browser. A group with one visible item is
    | shown as that item alone. "icon" is the group's heroicon (outline).
    */
    'admin' => [
        ['group' => null, 'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home', 'match' => 'admin.dashboard'],
        ]],
        ['group' => 'People', 'icon' => 'users', 'items' => [
            ['label' => 'Students', 'route' => 'admin.students.index', 'module' => 'students', 'icon' => 'identification', 'match' => 'admin.students.*', 'can' => 'view-students'],
            ['label' => 'Staff', 'route' => 'admin.staff.index', 'module' => 'staff', 'icon' => 'briefcase', 'match' => 'admin.staff.*', 'can' => 'manage-staff'],
            ['label' => 'Parent messages', 'route' => 'admin.messages.index', 'module' => 'portal', 'icon' => 'chat-bubble-left-right', 'match' => 'admin.messages.*', 'can' => 'use-messages'],
        ]],
        ['group' => 'Attendance', 'icon' => 'calendar-days', 'items' => [
            ['label' => 'Attendance', 'route' => 'admin.attendance.index', 'module' => 'attendance', 'icon' => 'calendar-days', 'match' => ['admin.attendance.index', 'admin.attendance.sections.*', 'admin.attendance.register*', 'admin.attendance.holidays.*', 'admin.attendance.staff.*'], 'can' => 'view-students'],
            ['label' => 'Leave requests', 'route' => 'admin.attendance.leave.index', 'module' => 'attendance', 'icon' => 'document-text', 'match' => 'admin.attendance.leave.*', 'can' => 'view-students'],
        ]],
        ['group' => 'Academics', 'icon' => 'academic-cap', 'items' => [
            ['label' => 'Exams & results', 'route' => 'admin.exams.index', 'module' => 'exams', 'icon' => 'clipboard-document-check', 'match' => 'admin.exams.*', 'can' => 'enter-marks'],
            ['label' => 'Timetable', 'route' => 'admin.timetable.index', 'module' => 'timetable', 'icon' => 'clock', 'match' => 'admin.timetable.*', 'can' => 'view-timetable'],
            ['label' => 'Homework', 'route' => 'admin.homework.index', 'module' => 'homework', 'icon' => 'book-open', 'match' => 'admin.homework.*', 'can' => 'manage-homework'],
            ['label' => 'Classes & sections', 'route' => 'admin.classes.index', 'module' => 'students', 'icon' => 'rectangle-stack', 'match' => ['admin.classes.*', 'admin.sections.*'], 'can' => 'manage-school-structure'],
            ['label' => 'Academic years', 'route' => 'admin.academic-years.index', 'module' => 'students', 'icon' => 'calendar', 'match' => 'admin.academic-years.*', 'can' => 'manage-school-structure'],
        ]],
        ['group' => 'Finance', 'icon' => 'banknotes', 'items' => [
            ['label' => 'Fees', 'route' => 'admin.fees.index', 'module' => 'fees', 'icon' => 'banknotes', 'match' => 'admin.fees.*', 'can' => 'manage-fees'],
            ['label' => 'Expenses', 'route' => 'admin.expenses.index', 'module' => 'expenses', 'icon' => 'receipt-percent', 'match' => 'admin.expenses.*', 'can' => 'manage-expenses'],
            ['label' => 'Payroll', 'route' => 'admin.payroll.index', 'module' => 'payroll', 'icon' => 'credit-card', 'match' => 'admin.payroll.*', 'can' => 'manage-payroll'],
            ['label' => 'My payslips', 'route' => 'admin.payroll.mine', 'module' => 'payroll', 'icon' => 'document-currency-rupee', 'match' => 'admin.payroll.mine*', 'can' => 'view-own-payslips'],
        ]],
        ['group' => 'Campus services', 'icon' => 'building-office-2', 'items' => [
            ['label' => 'Library', 'route' => 'admin.library.index', 'module' => 'library', 'icon' => 'academic-cap', 'match' => 'admin.library.*', 'can' => 'manage-library'],
            ['label' => 'Transport', 'route' => 'admin.transport.index', 'module' => 'transport', 'icon' => 'truck', 'match' => 'admin.transport.*', 'can' => 'manage-transport'],
            ['label' => 'Hostel', 'route' => 'admin.hostel.index', 'module' => 'hostel', 'icon' => 'home-modern', 'match' => 'admin.hostel.*', 'can' => 'manage-hostel'],
            ['label' => 'Gate passes', 'route' => 'admin.outpass.index', 'module' => 'outpass', 'icon' => 'arrow-right-on-rectangle', 'match' => 'admin.outpass.*', 'can' => 'manage-outpass'],
        ]],
        ['group' => 'Messages & alerts', 'icon' => 'chat-bubble-left-ellipsis', 'items' => [
            // Class teachers may SMS their own sections' guardians (gate send-sms); the overview, log and gateway settings stay admin-only.
            ['label' => 'Send SMS', 'route' => 'admin.messaging.compose', 'module' => 'messaging', 'icon' => 'paper-airplane', 'match' => ['admin.messaging.compose', 'admin.messaging.preview'], 'can' => 'send-sms'],
            ['label' => 'SMS & Alerts', 'route' => 'admin.messaging.index', 'module' => 'messaging', 'icon' => 'chat-bubble-left-ellipsis', 'match' => ['admin.messaging.index', 'admin.messaging.logs', 'admin.messaging.settings*'], 'can' => 'manage-settings'],
            ['label' => 'App notifications', 'route' => 'admin.push.index', 'module' => 'push', 'icon' => 'bell-alert', 'match' => 'admin.push.*', 'can' => 'manage-settings'],
        ]],
        ['group' => 'Website', 'icon' => 'globe-alt', 'items' => [
            ['label' => 'Admission inquiries', 'route' => 'admin.admission-inquiries.index', 'module' => 'admissions', 'icon' => 'inbox-arrow-down', 'match' => 'admin.admission-inquiries.*', 'can' => 'manage-content'],
            ['label' => 'Contact messages', 'route' => 'admin.contact-inquiries.index', 'icon' => 'envelope', 'match' => 'admin.contact-inquiries.*', 'can' => 'manage-content'],
            ['label' => 'News', 'route' => 'admin.news.index', 'module' => 'news', 'icon' => 'newspaper', 'match' => 'admin.news.*', 'can' => 'manage-content'],
            ['label' => 'Notices', 'route' => 'admin.notices.index', 'module' => 'notices', 'icon' => 'megaphone', 'match' => 'admin.notices.*', 'can' => 'manage-content'],
            ['label' => 'Events', 'route' => 'admin.events.index', 'module' => 'events', 'icon' => 'calendar-days', 'match' => 'admin.events.*', 'can' => 'manage-content'],
            ['label' => 'Gallery', 'route' => 'admin.gallery.index', 'module' => 'gallery', 'icon' => 'photo', 'match' => 'admin.gallery.*', 'can' => 'manage-content'],
            ['label' => 'Homepage', 'route' => 'admin.homepage.index', 'icon' => 'rectangle-group', 'match' => 'admin.homepage.*', 'can' => 'manage-content'],
            ['label' => 'Pages', 'route' => 'admin.pages.index', 'icon' => 'document-text', 'match' => 'admin.pages.*', 'can' => 'manage-content'],
            ['label' => 'Admission FAQs', 'route' => 'admin.faqs.index', 'module' => 'admissions', 'icon' => 'question-mark-circle', 'match' => 'admin.faqs.*', 'can' => 'manage-content'],
            ['label' => 'Academic programs', 'route' => 'admin.academic-programs.index', 'module' => 'academics', 'icon' => 'academic-cap', 'match' => 'admin.academic-programs.*', 'can' => 'manage-content'],
            ['label' => 'Our team', 'route' => 'admin.teachers.index', 'module' => 'team', 'icon' => 'user-group', 'match' => 'admin.teachers.*', 'can' => 'manage-content'],
            ['label' => 'Facilities', 'route' => 'admin.facilities.index', 'module' => 'facilities', 'icon' => 'building-library', 'match' => 'admin.facilities.*', 'can' => 'manage-content'],
            ['label' => 'Achievements', 'route' => 'admin.achievements.index', 'module' => 'achievements', 'icon' => 'trophy', 'match' => 'admin.achievements.*', 'can' => 'manage-content'],
            ['label' => 'Testimonials', 'route' => 'admin.testimonials.index', 'module' => 'testimonials', 'icon' => 'chat-bubble-left-right', 'match' => 'admin.testimonials.*', 'can' => 'manage-content'],
        ]],
        ['group' => 'Administration', 'icon' => 'cog-6-tooth', 'items' => [
            ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'chart-bar', 'match' => 'admin.analytics', 'can' => 'view-analytics'],
            ['label' => 'School settings', 'route' => 'admin.settings.edit', 'icon' => 'cog-6-tooth', 'match' => ['admin.settings.*', 'admin.data-export.*'], 'can' => 'manage-settings'],
            ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'users', 'match' => 'admin.users.*', 'can' => 'manage-users'],
            ['label' => 'Activity log', 'route' => 'admin.audit-logs.index', 'icon' => 'clipboard-document-list', 'match' => 'admin.audit-logs.*', 'can' => 'view-audit-log'],
            ['label' => 'Subscription', 'route' => 'admin.subscription', 'icon' => 'credit-card', 'match' => 'admin.subscription*', 'can' => 'manage-settings'],
        ]],
    ],

    /*
    | Tabs under the page header of modules with several screens (x-admin.subnav, rendered by
    | x-admin.page-header). The set whose "match" patterns include the current route is shown;
    | each tab follows the same "module" / "can" / route rules as the sidebar, and the bar appears
    | only when at least two tabs are left. Labels are interface text (translated in the view).
    */
    'tabs' => [
        'attendance' => [
            ['label' => 'Daily attendance', 'route' => 'admin.attendance.index', 'match' => ['admin.attendance.index', 'admin.attendance.sections.*'], 'can' => 'view-students'],
            ['label' => 'Monthly register', 'route' => 'admin.attendance.register', 'match' => 'admin.attendance.register*', 'can' => 'view-students'],
            ['label' => 'Leave requests', 'route' => 'admin.attendance.leave.index', 'match' => 'admin.attendance.leave.*', 'can' => 'view-students'],
            ['label' => 'Staff attendance', 'route' => 'admin.attendance.staff.edit', 'module' => 'staff', 'match' => 'admin.attendance.staff.*', 'can' => 'manage-staff'],
            ['label' => 'Holidays', 'route' => 'admin.attendance.holidays.index', 'match' => 'admin.attendance.holidays.*', 'can' => 'manage-school-structure'],
        ],
        'exams' => [
            ['label' => 'Overview', 'route' => 'admin.exams.index', 'match' => 'admin.exams.index', 'can' => 'enter-marks'],
            ['label' => 'Marks entry', 'route' => 'admin.exams.marks.edit', 'match' => 'admin.exams.marks.*', 'can' => 'enter-marks'],
            ['label' => 'Results', 'route' => 'admin.exams.results.index', 'match' => 'admin.exams.results.*', 'can' => 'manage-exams'],
            ['label' => 'Exam terms', 'route' => 'admin.exams.terms.index', 'match' => 'admin.exams.terms.*', 'can' => 'manage-exams'],
            ['label' => 'Exam routine', 'route' => 'admin.exams.routine.edit', 'match' => 'admin.exams.routine.*', 'can' => 'manage-exams'],
            ['label' => 'Subjects', 'route' => 'admin.exams.subjects.index', 'match' => 'admin.exams.subjects.*', 'can' => 'manage-exams'],
            ['label' => 'Electives', 'route' => 'admin.exams.electives.edit', 'match' => 'admin.exams.electives.*', 'can' => 'manage-exams'],
            ['label' => 'Subject teachers', 'route' => 'admin.exams.assignments.edit', 'match' => 'admin.exams.assignments.*', 'can' => 'manage-exams'],
        ],
        'fees' => [
            ['label' => 'Counter', 'route' => 'admin.fees.index', 'match' => ['admin.fees.index', 'admin.fees.collect*'], 'can' => 'manage-fees'],
            ['label' => 'Receipts', 'route' => 'admin.fees.receipts.index', 'match' => 'admin.fees.receipts.*', 'can' => 'manage-fees'],
            ['label' => 'Invoices', 'route' => 'admin.fees.invoices.index', 'match' => 'admin.fees.invoices.*', 'can' => 'manage-fees'],
            ['label' => 'One-off charges', 'route' => 'admin.fees.charges.index', 'match' => 'admin.fees.charges.*', 'can' => 'manage-fees'],
            ['label' => 'Outstanding dues', 'route' => 'admin.fees.reports.dues', 'match' => 'admin.fees.reports.dues*', 'can' => 'manage-fees'],
            ['label' => 'Collection report', 'route' => 'admin.fees.reports.collection', 'match' => 'admin.fees.reports.collection*', 'can' => 'manage-fees'],
            ['label' => 'Cash book', 'route' => 'admin.fees.reports.cash-book', 'match' => 'admin.fees.reports.cash-book*', 'can' => 'manage-fees'],
            ['label' => 'Fee structure', 'route' => 'admin.fees.structures.edit', 'match' => 'admin.fees.structures.*', 'can' => 'manage-fees'],
            ['label' => 'Discounts', 'route' => 'admin.fees.discounts.index', 'match' => 'admin.fees.discounts.*', 'can' => 'manage-fees'],
            ['label' => 'Fee heads', 'route' => 'admin.fees.heads.index', 'match' => 'admin.fees.heads.*', 'can' => 'manage-fees'],
            ['label' => 'Settings & gateways', 'route' => 'admin.fees.settings.edit', 'match' => 'admin.fees.settings.*', 'can' => 'administer-fees'],
        ],
        'timetable' => [
            ['label' => 'Class routine', 'route' => 'admin.timetable.index', 'match' => ['admin.timetable.index', 'admin.timetable.edit'], 'can' => 'view-timetable'],
            ['label' => 'Teacher schedule', 'route' => 'admin.timetable.teacher', 'match' => 'admin.timetable.teacher', 'can' => 'view-timetable'],
        ],
        'payroll' => [
            ['label' => 'Monthly payroll', 'route' => 'admin.payroll.index', 'match' => ['admin.payroll.index', 'admin.payroll.edit', 'admin.payroll.payslip', 'admin.payroll.ssf'], 'can' => 'manage-payroll'],
            ['label' => 'Salary structures', 'route' => 'admin.payroll.structures', 'match' => 'admin.payroll.structures*', 'can' => 'manage-payroll'],
            ['label' => 'SSF & tax settings', 'route' => 'admin.payroll.settings', 'match' => 'admin.payroll.settings*', 'can' => 'manage-payroll'],
            ['label' => 'My payslips', 'route' => 'admin.payroll.mine', 'match' => 'admin.payroll.mine*', 'can' => 'view-own-payslips'],
        ],
        'expenses' => [
            ['label' => 'Expenses', 'route' => 'admin.expenses.index', 'match' => ['admin.expenses.index', 'admin.expenses.create', 'admin.expenses.edit'], 'can' => 'manage-expenses'],
            ['label' => 'Summary', 'route' => 'admin.expenses.summary', 'match' => 'admin.expenses.summary', 'can' => 'manage-expenses'],
            ['label' => 'Categories', 'route' => 'admin.expenses.categories', 'match' => 'admin.expenses.categories*', 'can' => 'manage-expenses'],
        ],
        'library' => [
            ['label' => 'Books', 'route' => 'admin.library.index', 'match' => ['admin.library.index', 'admin.library.create', 'admin.library.edit'], 'can' => 'manage-library'],
            ['label' => 'Circulation', 'route' => 'admin.library.issues', 'match' => 'admin.library.issues*', 'can' => 'manage-library'],
        ],
        'transport' => [
            ['label' => 'Vehicles', 'route' => 'admin.transport.index', 'match' => ['admin.transport.index', 'admin.transport.vehicles.*'], 'can' => 'manage-transport'],
            ['label' => 'Routes & stops', 'route' => 'admin.transport.routes', 'match' => 'admin.transport.routes*', 'can' => 'manage-transport'],
            ['label' => 'Student subscriptions', 'route' => 'admin.transport.assign', 'match' => 'admin.transport.assign*', 'can' => 'manage-transport'],
        ],
        'hostel' => [
            ['label' => 'Buildings & rooms', 'route' => 'admin.hostel.index', 'match' => ['admin.hostel.index', 'admin.hostel.buildings.*', 'admin.hostel.rooms*'], 'can' => 'manage-hostel'],
            ['label' => 'Bed allocations', 'route' => 'admin.hostel.allocations', 'match' => 'admin.hostel.allocations*', 'can' => 'manage-hostel'],
        ],
        'messaging' => [
            ['label' => 'Overview', 'route' => 'admin.messaging.index', 'match' => 'admin.messaging.index', 'can' => 'manage-settings'],
            ['label' => 'Send SMS', 'route' => 'admin.messaging.compose', 'match' => ['admin.messaging.compose', 'admin.messaging.preview'], 'can' => 'send-sms'],
            ['label' => 'Sent messages', 'route' => 'admin.messaging.logs', 'match' => 'admin.messaging.logs*', 'can' => 'manage-settings'],
            ['label' => 'Gateway settings', 'route' => 'admin.messaging.settings', 'match' => 'admin.messaging.settings*', 'can' => 'manage-settings'],
        ],
        'news' => [
            ['label' => 'Articles', 'route' => 'admin.news.index', 'match' => ['admin.news.index', 'admin.news.create', 'admin.news.edit'], 'can' => 'manage-content'],
            ['label' => 'Categories', 'route' => 'admin.news-categories.index', 'match' => 'admin.news-categories.*', 'can' => 'manage-content'],
        ],
        'settings' => [
            ['label' => 'School settings', 'route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'can' => 'manage-settings'],
            ['label' => 'Data export', 'route' => 'admin.data-export.index', 'match' => 'admin.data-export.*', 'can' => 'manage-settings'],
        ],
    ],
];
