<?php

/*
|--------------------------------------------------------------------------
| Payroll: Social Security Fund (SSF) and income tax (TDS)
|--------------------------------------------------------------------------
|
| See docs/12-PAYROLL-AND-EXPENSES.md for how these figures are used.
|
| !!! VERIFY EACH FISCAL YEAR WITH YOUR ACCOUNTANT / THE INLAND REVENUE DEPARTMENT (ird.gov.np) !!!
|
| Nepal's Finance Act changes the tax slabs most years (they apply from 1 Shrawan). The figures
| below are for FY 2083/84, taken from the Finance Act 2083 as summarised by secondary sources
| (law-firm and payroll briefings), not from the gazetted text. Check them, and update this file
| (and 'fiscal_year') when a new Finance Act is passed.
|
*/

return [

    /*
    | SSF contributions as a percentage of the monthly basic salary, for staff who are enrolled.
    | The employee's share is deducted from pay; the employer's share is paid by the school on top.
    | These are the defaults: each school can change them under Payroll -> Settings.
    */
    'ssf' => [
        'employee_percent' => 11,
        'employer_percent' => 20,
    ],

    'tds' => [
        // The fiscal year these slabs are for. Shown next to the slabs in the admin panel.
        'fiscal_year' => '2083/84',

        /*
        | Annual tax slabs for resident individuals, by assessment. "upto" is the cumulative upper limit
        | of the slab in whole rupees (null = no limit), "rate" a percentage of the income inside it.
        | "social_security" marks the 1% Social Security Tax slab, which is not charged to SSF contributors.
        |
        | FY 2083/84: the Finance Act 2083 is reported to use one schedule for single and couple
        | assessment, so both tables below are the same. The couple table is kept so a year with
        | separate couple thresholds can be entered.
        |
        | For reference, FY 2082/83 was: single 5,00,000 @1%, 7,00,000 @10%, 10,00,000 @20%,
        | 20,00,000 @30%, 50,00,000 @36%, above @39%; couple 6,00,000 @1%, 8,00,000 @10%,
        | 11,00,000 @20%, 20,00,000 @30%, 50,00,000 @36%, above @39%.
        */
        'slabs' => [
            'single' => [
                ['upto' => 1000000, 'rate' => 1, 'social_security' => true],
                ['upto' => 1500000, 'rate' => 10],
                ['upto' => 2500000, 'rate' => 20],
                ['upto' => 4000000, 'rate' => 27],
                ['upto' => null, 'rate' => 29],
            ],
            'couple' => [
                ['upto' => 1000000, 'rate' => 1, 'social_security' => true],
                ['upto' => 1500000, 'rate' => 10],
                ['upto' => 2500000, 'rate' => 20],
                ['upto' => 4000000, 'rate' => 27],
                ['upto' => null, 'rate' => 29],
            ],
        ],

        /*
        | Contributions to approved retirement funds (SSF employee + employer, PF and CIT) reduce taxable
        | income by the smallest of: the contributions, assessable income / income_divisor, max_amount.
        */
        'retirement_deduction' => [
            'income_divisor' => 3,
            'max_amount' => 500000,
        ],
    ],

];
