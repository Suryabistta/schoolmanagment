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
    | "collapsible" groups fold away; the layout remembers the choice in the browser.
    */
    'admin' => [
        ['group' => null, 'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home', 'match' => 'admin.dashboard'],
        ]],
        ['group' => 'People', 'items' => [
            ['label' => 'Students', 'route' => 'admin.students.index', 'module' => 'students', 'icon' => 'identification', 'match' => 'admin.students.*', 'can' => 'view-students'],
            ['label' => 'Staff', 'route' => 'admin.staff.index', 'module' => 'staff', 'icon' => 'briefcase', 'match' => 'admin.staff.*', 'can' => 'manage-staff'],
            ['label' => 'Parent messages', 'route' => 'admin.messages.index', 'module' => 'portal', 'icon' => 'chat-bubble-left-right', 'match' => 'admin.messages.*', 'can' => 'use-messages'],
        ]],
        ['group' => 'Attendance', 'items' => [
            ['label' => 'Attendance', 'route' => 'admin.attendance.index', 'module' => 'attendance', 'icon' => 'calendar-days', 'match' => ['admin.attendance.index', 'admin.attendance.sections.*', 'admin.attendance.register*', 'admin.attendance.holidays.*', 'admin.attendance.staff.*'], 'can' => 'view-students'],
            ['label' => 'Leave requests', 'route' => 'admin.attendance.leave.index', 'module' => 'attendance', 'icon' => 'document-text', 'match' => 'admin.attendance.leave.*', 'can' => 'view-students'],
        ]],
        ['group' => 'Academics', 'items' => [
            ['label' => 'Exams & results', 'route' => 'admin.exams.index', 'module' => 'exams', 'icon' => 'clipboard-document-check', 'match' => 'admin.exams.*', 'can' => 'enter-marks'],
            ['label' => 'Timetable', 'route' => 'admin.timetable.index', 'module' => 'timetable', 'icon' => 'clock', 'match' => 'admin.timetable.*', 'can' => 'view-timetable'],
            ['label' => 'Homework', 'route' => 'admin.homework.index', 'module' => 'homework', 'icon' => 'book-open', 'match' => 'admin.homework.*', 'can' => 'manage-homework'],
            ['label' => 'Classes & sections', 'route' => 'admin.classes.index', 'module' => 'students', 'icon' => 'rectangle-stack', 'match' => ['admin.classes.*', 'admin.sections.*'], 'can' => 'manage-school-structure'],
            ['label' => 'Academic years', 'route' => 'admin.academic-years.index', 'module' => 'students', 'icon' => 'calendar', 'match' => 'admin.academic-years.*', 'can' => 'manage-school-structure'],
        ]],
        ['group' => 'Finance', 'items' => [
            ['label' => 'Fees', 'route' => 'admin.fees.index', 'module' => 'fees', 'icon' => 'banknotes', 'match' => 'admin.fees.*', 'can' => 'manage-fees'],
            ['label' => 'Expenses', 'route' => 'admin.expenses.index', 'module' => 'expenses', 'icon' => 'receipt-percent', 'match' => 'admin.expenses.*', 'can' => 'manage-expenses'],
            ['label' => 'Payroll', 'route' => 'admin.payroll.index', 'module' => 'payroll', 'icon' => 'credit-card', 'match' => 'admin.payroll.*', 'can' => 'manage-payroll'],
            ['label' => 'My payslips', 'route' => 'admin.payroll.mine', 'module' => 'payroll', 'icon' => 'document-currency-rupee', 'match' => 'admin.payroll.mine*', 'can' => 'view-own-payslips'],
        ]],
        ['group' => 'Campus services', 'items' => [
            ['label' => 'Library', 'route' => 'admin.library.index', 'module' => 'library', 'icon' => 'academic-cap', 'match' => 'admin.library.*', 'can' => 'manage-library'],
            ['label' => 'Transport', 'route' => 'admin.transport.index', 'module' => 'transport', 'icon' => 'truck', 'match' => 'admin.transport.*', 'can' => 'manage-transport'],
            ['label' => 'Hostel', 'route' => 'admin.hostel.index', 'module' => 'hostel', 'icon' => 'home-modern', 'match' => 'admin.hostel.*', 'can' => 'manage-hostel'],
            ['label' => 'Gate Pass', 'route' => 'admin.outpass.index', 'module' => 'outpass', 'icon' => 'arrow-right-on-rectangle', 'match' => 'admin.outpass.*', 'can' => 'manage-outpass'],
        ]],
        ['group' => 'Messages & alerts', 'items' => [
            // Class teachers may SMS their own sections' guardians (gate send-sms); the overview, log and gateway settings stay admin-only.
            ['label' => 'Send SMS', 'route' => 'admin.messaging.compose', 'module' => 'messaging', 'icon' => 'paper-airplane', 'match' => ['admin.messaging.compose', 'admin.messaging.preview'], 'can' => 'send-sms'],
            ['label' => 'SMS & Alerts', 'route' => 'admin.messaging.index', 'module' => 'messaging', 'icon' => 'chat-bubble-left-ellipsis', 'match' => ['admin.messaging.index', 'admin.messaging.logs', 'admin.messaging.settings*'], 'can' => 'manage-settings'],
            ['label' => 'App notifications', 'route' => 'admin.push.index', 'module' => 'push', 'icon' => 'bell-alert', 'match' => 'admin.push.*', 'can' => 'manage-settings'],
        ]],
        ['group' => 'Website', 'collapsible' => true, 'items' => [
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
        ['group' => 'Administration', 'items' => [
            ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'chart-bar', 'match' => 'admin.analytics', 'can' => 'view-analytics'],
            ['label' => 'School settings', 'route' => 'admin.settings.edit', 'icon' => 'cog-6-tooth', 'match' => 'admin.settings.*', 'can' => 'manage-settings'],
            ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'users', 'match' => 'admin.users.*', 'can' => 'manage-users'],
            ['label' => 'Activity log', 'route' => 'admin.audit-logs.index', 'icon' => 'clipboard-document-list', 'match' => 'admin.audit-logs.*', 'can' => 'view-audit-log'],
            ['label' => 'Subscription', 'route' => 'admin.subscription', 'icon' => 'credit-card', 'match' => 'admin.subscription*', 'can' => 'manage-settings'],
        ]],
    ],
];
