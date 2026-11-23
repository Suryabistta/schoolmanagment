<?php

/*
| Nepali validation messages for the public school website (contact, admission inquiry, fee lookup).
| Anything not listed here falls back to English.
*/

return [
    'accepted' => ':attribute स्वीकार गर्नुपर्छ।',
    'after' => ':attribute :date पछिको मिति हुनुपर्छ।',
    'array' => ':attribute सूची हुनुपर्छ।',
    'before' => ':attribute :date अघिको मिति हुनुपर्छ।',
    'between' => [
        'array' => ':attribute मा :min देखि :max वटा वस्तु हुनुपर्छ।',
        'file' => ':attribute :min देखि :max किलोबाइटसम्मको हुनुपर्छ।',
        'numeric' => ':attribute :min देखि :max बीच हुनुपर्छ।',
        'string' => ':attribute :min देखि :max अक्षरसम्मको हुनुपर्छ।',
    ],
    'boolean' => ':attribute हो वा होइन मात्र हुनुपर्छ।',
    'confirmed' => ':attribute को पुष्टि मेल खाएन।',
    'date' => ':attribute मान्य मिति होइन।',
    'date_format' => ':attribute को ढाँचा :format हुनुपर्छ।',
    'digits' => ':attribute :digits अङ्कको हुनुपर्छ।',
    'digits_between' => ':attribute :min देखि :max अङ्कसम्मको हुनुपर्छ।',
    'email' => ':attribute मान्य इमेल ठेगाना हुनुपर्छ।',
    'file' => ':attribute फाइल हुनुपर्छ।',
    'image' => ':attribute फोटो हुनुपर्छ।',
    'in' => 'छानिएको :attribute मान्य छैन।',
    'integer' => ':attribute पूर्णाङ्क हुनुपर्छ।',
    'max' => [
        'array' => ':attribute मा :max भन्दा बढी वस्तु हुनु हुँदैन।',
        'file' => ':attribute :max किलोबाइटभन्दा ठूलो हुनु हुँदैन।',
        'numeric' => ':attribute :max भन्दा बढी हुनु हुँदैन।',
        'string' => ':attribute :max अक्षरभन्दा लामो हुनु हुँदैन।',
    ],
    'mimes' => ':attribute :values प्रकारको फाइल हुनुपर्छ।',
    'mimetypes' => ':attribute :values प्रकारको फाइल हुनुपर्छ।',
    'min' => [
        'array' => ':attribute मा कम्तीमा :min वस्तु हुनुपर्छ।',
        'file' => ':attribute कम्तीमा :min किलोबाइटको हुनुपर्छ।',
        'numeric' => ':attribute कम्तीमा :min हुनुपर्छ।',
        'string' => ':attribute कम्तीमा :min अक्षरको हुनुपर्छ।',
    ],
    'numeric' => ':attribute अङ्क हुनुपर्छ।',
    'regex' => ':attribute को ढाँचा मान्य छैन।',
    'required' => ':attribute आवश्यक छ।',
    'required_if' => ':other :value हुँदा :attribute आवश्यक छ।',
    'required_with' => ':values दिइएको अवस्थामा :attribute आवश्यक छ।',
    'required_without' => ':values नदिइएको अवस्थामा :attribute आवश्यक छ।',
    'string' => ':attribute पाठ हुनुपर्छ।',
    'uploaded' => ':attribute अपलोड हुन सकेन।',
    'url' => ':attribute मान्य URL हुनुपर्छ।',

    'custom' => [],

    'attributes' => [
        'name' => 'नाम',
        'email' => 'इमेल',
        'phone' => 'फोन नम्बर',
        'subject' => 'विषय',
        'message' => 'सन्देश',
        'guardian_name' => 'अभिभावकको नाम',
        'student_name' => 'विद्यार्थीको नाम',
        'applying_grade' => 'कक्षा',
        'previous_school' => 'अघिल्लो विद्यालय',
        'consent' => 'सहमति',
        'admission_no' => 'भर्ना नम्बर',
        'date_of_birth' => 'जन्म मिति',
        'date_of_birth_bs' => 'जन्म मिति (वि.सं.)',
        'q' => 'खोज',
    ],
];
