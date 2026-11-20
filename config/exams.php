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
];
