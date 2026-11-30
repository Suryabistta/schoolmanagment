<?php

/*
| Exams & results (docs/07-EXAMS.md).
|
| NEB letter grading (Grade 1–12 since 2078 BS). "min" is the lowest percentage for the grade,
| "point" the grade point, "gpa_min" the lowest GPA that earns this letter on the overall result.
| Ordered best first. Anything below the lowest "min" is NG (Not Graded, grade point 0).
| Change here (or per environment) if NEB revises the scale.
*/

return [
    'grades' => [
        ['grade' => 'A+', 'min' => 90, 'point' => 4.0, 'gpa_min' => 3.6, 'remark' => 'Outstanding', 'remark_np' => 'उत्कृष्ट'],
        ['grade' => 'A', 'min' => 80, 'point' => 3.6, 'gpa_min' => 3.2, 'remark' => 'Excellent', 'remark_np' => 'अति उत्तम'],
        ['grade' => 'B+', 'min' => 70, 'point' => 3.2, 'gpa_min' => 2.8, 'remark' => 'Very good', 'remark_np' => 'उत्तम'],
        ['grade' => 'B', 'min' => 60, 'point' => 2.8, 'gpa_min' => 2.4, 'remark' => 'Good', 'remark_np' => 'राम्रो'],
        ['grade' => 'C+', 'min' => 50, 'point' => 2.4, 'gpa_min' => 2.0, 'remark' => 'Satisfactory', 'remark_np' => 'सन्तोषजनक'],
        ['grade' => 'C', 'min' => 40, 'point' => 2.0, 'gpa_min' => 1.6, 'remark' => 'Acceptable', 'remark_np' => 'स्वीकार्य'],
        ['grade' => 'D', 'min' => 35, 'point' => 1.6, 'gpa_min' => 0.0, 'remark' => 'Basic', 'remark_np' => 'आधारभूत'],
    ],

    'not_graded' => ['grade' => 'NG', 'point' => 0.0, 'remark' => 'Not graded', 'remark_np' => 'ग्रेड नदिइएको'],

    // Default pass percentage used to pre-fill pass marks for new subjects (NEB: 35% in theory and in practical).
    'pass_percentage' => 35,

    // GPA and grade points are shown with this many decimals.
    'gpa_decimals' => 2,

    /*
    | Subject presets for Exams → Subjects → "Add from presets" (docs/07-EXAMS.md).
    | Common CDC / NEB subjects per grade band, as editable starting points only: schools
    | must check names, credit hours and full marks against the curriculum they follow.
    | "theory"/"practical" are full marks (practical = internal assessment / practical; 0 = none).
    | Pass marks are set to pass_percentage of each. "group" makes a subject an elective in that
    | group; "picks" is how many subjects of the group each student takes.
    | "grades" (and "stream" for 11–12) let the page suggest a preset for a class.
    */
    'subject_presets' => [
        'basic_1_3' => [
            'label' => 'Nursery – Grade 3',
            'grades' => [0, 1, 2, 3],
            'subjects' => [
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 5, 'theory' => 100, 'practical' => 0],
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Mathematics', 'name_np' => 'गणित', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Hamro Serofero (Our Surroundings)', 'name_np' => 'हाम्रो सेरोफेरो', 'credit_hours' => 8, 'theory' => 100, 'practical' => 0],
                ['name' => 'Mother Tongue / Local Subject', 'name_np' => 'मातृभाषा / स्थानीय विषय', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
            ],
        ],
        'basic_4_5' => [
            'label' => 'Grades 4 – 5',
            'grades' => [4, 5],
            'subjects' => [
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 5, 'theory' => 100, 'practical' => 0],
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Mathematics', 'name_np' => 'गणित', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Science and Technology', 'name_np' => 'विज्ञान तथा प्रविधि', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Social Studies and Human Value Education', 'name_np' => 'सामाजिक अध्ययन तथा मानव मूल्य शिक्षा', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Health, Physical and Creative Arts', 'name_np' => 'स्वास्थ्य, शारीरिक तथा सिर्जनात्मक कला', 'credit_hours' => 4, 'theory' => 50, 'practical' => 50],
                ['name' => 'Mother Tongue / Local Subject', 'name_np' => 'मातृभाषा / स्थानीय विषय', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
            ],
        ],
        'basic_6_8' => [
            'label' => 'Grades 6 – 8',
            'grades' => [6, 7, 8],
            'subjects' => [
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Mathematics', 'name_np' => 'गणित', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
                ['name' => 'Science and Technology', 'name_np' => 'विज्ञान तथा प्रविधि', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Social Studies and Human Value Education', 'name_np' => 'सामाजिक अध्ययन तथा मानव मूल्य शिक्षा', 'credit_hours' => 5, 'theory' => 100, 'practical' => 0],
                ['name' => 'Health, Physical and Creative Arts', 'name_np' => 'स्वास्थ्य, शारीरिक तथा सिर्जनात्मक कला', 'credit_hours' => 4, 'theory' => 50, 'practical' => 50],
                ['name' => 'Mother Tongue / Local Subject', 'name_np' => 'मातृभाषा / स्थानीय विषय', 'credit_hours' => 4, 'theory' => 100, 'practical' => 0],
            ],
        ],
        'secondary_9_10' => [
            'label' => 'Grades 9 – 10',
            'grades' => [9, 10],
            'subjects' => [
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Mathematics', 'name_np' => 'गणित', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Science and Technology', 'name_np' => 'विज्ञान तथा प्रविधि', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Social Studies', 'name_np' => 'सामाजिक अध्ययन', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Optional Mathematics', 'name_np' => 'ऐच्छिक गणित', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25, 'group' => 'Optional I', 'picks' => 1],
                ['name' => 'Accountancy', 'name_np' => 'लेखा', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25, 'group' => 'Optional I', 'picks' => 1],
                ['name' => 'Computer Science', 'name_np' => 'कम्प्युटर विज्ञान', 'credit_hours' => 4, 'theory' => 50, 'practical' => 50, 'group' => 'Optional II', 'picks' => 1],
                ['name' => 'Economics', 'name_np' => 'अर्थशास्त्र', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25, 'group' => 'Optional II', 'picks' => 1],
                ['name' => 'Education', 'name_np' => 'शिक्षा', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25, 'group' => 'Optional II', 'picks' => 1],
            ],
        ],
        'neb_science' => [
            'label' => 'Grades 11 – 12 · Science',
            'grades' => [11, 12],
            'stream' => 'science',
            'subjects' => [
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 3, 'theory' => 75, 'practical' => 25],
                ['name' => 'Mathematics', 'name_np' => 'गणित', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Physics', 'name_np' => 'भौतिक विज्ञान', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Chemistry', 'name_np' => 'रसायन विज्ञान', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Biology', 'name_np' => 'जीवविज्ञान', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Biology or Computer', 'picks' => 1],
                ['name' => 'Computer Science', 'name_np' => 'कम्प्युटर विज्ञान', 'credit_hours' => 5, 'theory' => 50, 'practical' => 50, 'group' => 'Biology or Computer', 'picks' => 1],
            ],
        ],
        'neb_management' => [
            'label' => 'Grades 11 – 12 · Management',
            'grades' => [11, 12],
            'stream' => 'management',
            'subjects' => [
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 3, 'theory' => 75, 'practical' => 25],
                ['name' => 'Social Studies and Life Skills', 'name_np' => 'सामाजिक अध्ययन तथा जीवनोपयोगी शिक्षा', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Accountancy', 'name_np' => 'लेखा', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Economics', 'name_np' => 'अर्थशास्त्र', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Business Studies', 'name_np' => 'व्यवसाय अध्ययन', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Computer Science', 'name_np' => 'कम्प्युटर विज्ञान', 'credit_hours' => 5, 'theory' => 50, 'practical' => 50, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Hotel Management', 'name_np' => 'होटल व्यवस्थापन', 'credit_hours' => 5, 'theory' => 50, 'practical' => 50, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Marketing', 'name_np' => 'बजारशास्त्र', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Business Mathematics', 'name_np' => 'व्यावसायिक गणित', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
            ],
        ],
        'neb_humanities' => [
            'label' => 'Grades 11 – 12 · Humanities',
            'grades' => [11, 12],
            'stream' => 'humanities',
            'subjects' => [
                ['name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory' => 75, 'practical' => 25],
                ['name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 3, 'theory' => 75, 'practical' => 25],
                ['name' => 'Social Studies and Life Skills', 'name_np' => 'सामाजिक अध्ययन तथा जीवनोपयोगी शिक्षा', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25],
                ['name' => 'Sociology', 'name_np' => 'समाजशास्त्र', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Political Science', 'name_np' => 'राजनीतिशास्त्र', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Mass Communication', 'name_np' => 'आमसञ्चार', 'credit_hours' => 5, 'theory' => 50, 'practical' => 50, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'History', 'name_np' => 'इतिहास', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Psychology', 'name_np' => 'मनोविज्ञान', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Rural Development', 'name_np' => 'ग्रामीण विकास', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
                ['name' => 'Economics', 'name_np' => 'अर्थशास्त्र', 'credit_hours' => 5, 'theory' => 75, 'practical' => 25, 'group' => 'Optional subjects', 'picks' => 3],
            ],
        ],
    ],
];
