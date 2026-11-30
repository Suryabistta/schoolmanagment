<?php

/*
| Module catalogue. "core" modules are always on. Others are enabled by the
| school's plan and can be forced on/off per school by the platform owner.
| "available" => false marks planned modules that are not built yet; they are
| shown in the console as "coming soon" and cannot be enabled.
*/

return [
    // Website & CMS
    'website' => ['name' => 'Website & pages', 'group' => 'Website', 'core' => true],
    'academics' => ['name' => 'Academics', 'group' => 'Website'],
    'admissions' => ['name' => 'Admissions', 'group' => 'Website'],
    'team' => ['name' => 'Our team', 'group' => 'Website'],
    'facilities' => ['name' => 'Facilities', 'group' => 'Website'],
    'news' => ['name' => 'News', 'group' => 'Website'],
    'notices' => ['name' => 'Notices', 'group' => 'Website'],
    'events' => ['name' => 'Events', 'group' => 'Website'],
    'gallery' => ['name' => 'Gallery', 'group' => 'Website'],
    'achievements' => ['name' => 'Achievements', 'group' => 'Website'],
    'testimonials' => ['name' => 'Testimonials', 'group' => 'Website'],

    // Platform add-ons
    'api' => ['name' => 'Public API & mobile app', 'group' => 'Apps'],
    'push' => ['name' => 'Push notifications', 'group' => 'Apps', 'depends' => ['api']],

    // School management (students/staff built: docs/05-SCHOOL-MANAGEMENT.md; the rest planned)
    'students' => ['name' => 'Students, classes & academic years', 'group' => 'School management'],
    'staff' => ['name' => 'Staff', 'group' => 'School management'],
    'attendance' => ['name' => 'Attendance', 'group' => 'School management', 'depends' => ['students']], // docs/06-ATTENDANCE.md
    'exams' => ['name' => 'Exams & results', 'group' => 'School management', 'depends' => ['students']], // docs/07-EXAMS.md
    'fees' => ['name' => 'Fees', 'group' => 'School management', 'depends' => ['students']], // docs/08-FEES.md
    'timetable' => ['name' => 'Timetable', 'group' => 'School management', 'depends' => ['students', 'staff']],
    'homework' => ['name' => 'Homework', 'group' => 'School management', 'depends' => ['students']],
    'library' => ['name' => 'Library', 'group' => 'School management', 'depends' => ['students']],
    'transport' => ['name' => 'Transport', 'group' => 'School management', 'depends' => ['students']],
    'expenses' => ['name' => 'Expenses & Finance', 'group' => 'School management', 'depends' => ['fees']],
    'payroll' => ['name' => 'Staff Payroll', 'group' => 'School management', 'depends' => ['staff']],
    'hostel' => ['name' => 'Hostel & Boarding', 'group' => 'School management', 'depends' => ['students']],
    'outpass' => ['name' => 'Gate Pass & Outpass', 'group' => 'School management', 'depends' => ['students']],
    'messaging' => ['name' => 'SMS', 'group' => 'School management'], // docs/13-SMS.md
    'portal' => ['name' => 'Parent & staff mobile app sign-in', 'group' => 'Apps', 'depends' => ['students', 'api']],

    // Parent engagement in the app (messages also in the admin panel); each needs the app sign-in
    'chat' => ['name' => 'Parent–teacher messages', 'group' => 'Apps', 'depends' => ['portal']],
    'meetings' => ['name' => 'Parent–teacher meetings', 'group' => 'Apps', 'depends' => ['portal']],
    'permission_slips' => ['name' => 'Permission slips', 'group' => 'Apps', 'depends' => ['portal']],
];
