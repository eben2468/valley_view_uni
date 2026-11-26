<?php
/**
 * Valley View University — 2026/2027 Academic Year Fees.
 *
 * Source: the official fee schedule (effective July 1, 2026 to June 30, 2027;
 * ATHE effective October 1, 2026 to March 31, 2027). Every figure below is
 * copied from that document. Amounts are per semester, in Ghana cedis unless
 * a group says otherwise.
 *
 * Next year: copy this file to fees_YYYY_YY.php, update the figures and point
 * fees-structure.php at the new file.
 */

return [
    'year'      => '2026/2027',
    'effective' => 'July 1, 2026 to June 30, 2027',

    // Bank accounts, referenced by key from each fee group below.
    'accounts' => [
        'continuing' => [
            'label'   => 'Continuing students',
            'options' => [
                ['bank' => 'Prudential Bank Ghana Ltd.', 'number' => '0362000060080', 'branch' => 'Valley View University', 'momo' => '*800*50# or *772*42#'],
                ['bank' => 'Consolidated Bank Ghana',    'number' => '0293333100001', 'branch' => 'Manet Towers',          'momo' => ''],
            ],
        ],
        'fresh' => [
            'label'   => 'Fresh students',
            'options' => [
                ['bank' => 'Fidelity Bank Ghana Limited', 'number' => '1070035338512', 'branch' => 'Ridge Tower', 'momo' => '*776*123# or *800*50#'],
            ],
        ],
        'nursing' => [
            'label'   => 'Nursing, midwifery & mental health (continuing and fresh)',
            'options' => [
                ['bank' => 'Fidelity Bank Ghana Limited', 'number' => '1070035338512', 'branch' => 'Ridge Tower', 'momo' => '*776*123# or *800*50#'],
            ],
        ],
        'graduate' => [
            'label'   => 'School of Graduate Studies',
            'options' => [
                ['bank' => 'Prudential Bank Ghana Ltd.', 'number' => '0362000060047', 'branch' => 'Valley View University', 'momo' => '*800*50# or *772*42#'],
            ],
        ],
        'predegree' => [
            'label'   => 'Pre-degree (General Basic Education and ATHE)',
            'options' => [
                ['bank' => 'Prudential Bank Ghana Ltd.', 'number' => '0362000065018', 'branch' => 'Valley View University', 'momo' => '*800*50# or *772*42#'],
            ],
        ],
    ],

    // Fee tables. 'split' groups show tuition + general for continuing and
    // fresh students; 'simple' groups show one amount per student type.
    'groups' => [
        [
            'faculty' => 'School of Business',
            'title'   => 'School of Business — Undergraduate',
            'credit'  => 18,
            'type'    => 'split',
            'pay'     => ['continuing', 'fresh'],
            'rows'    => [
                ['School of Business (All Options)',              2610, 1640, 4250, 2610, 1940, 4550],
                ['Adult and Continuous Education (All Options)',  2160, 1040, 3200, 2160, 1340, 3500],
                ['Diploma (All Options)',                         2610, 1640, 4250, 2610, 1940, 4550],
            ],
        ],
        [
            'faculty' => 'Faculty of Science',
            'title'   => 'Nursing, Midwifery & Mental Health Sciences',
            'credit'  => 24,
            'type'    => 'split',
            'pay'     => ['nursing'],
            'rows'    => [
                ['School of Nursing and Midwifery (All Options)', 4200, 2060, 6260, 4200, 2360, 6560],
                ['Evening (All Options)',                         3040,  800, 3840, 3040,  960, 4000],
                ['HAC/NAC (All Options)',                         2880, 1930, 4810, 2880, 2230, 5110],
            ],
        ],
        [
            'faculty' => 'Faculty of Science',
            'title'   => 'Computer Science, Information Technology & Biomedical',
            'credit'  => 21,
            'type'    => 'split',
            'pay'     => ['continuing', 'fresh'],
            'rows'    => [
                ['Faculty of Science (All Options)',                    3360, 1740, 5100, 3360, 2040, 5400],
                ['Bachelor of Science in Biomedical Engineering',       3360, 1740, 5100, 3360, 2040, 5400],
                ['Diploma in Biomedical Equipment Technology',          3045, 1625, 4670, 3045, 1925, 4970],
            ],
        ],
        [
            'faculty' => 'Faculty of Science',
            'title'   => 'Agricultural Sciences',
            'credit'  => 18,
            'type'    => 'split',
            'pay'     => ['continuing', 'fresh'],
            'rows'    => [
                ['Agric Business',   2070, 1590, 3660, 2070, 1890, 3960],
                ['BSc Agriculture',  2070, 1590, 3660, 2070, 1890, 3960],
            ],
        ],
        [
            'faculty' => 'Arts & Social Sciences',
            'title'   => 'Department of Teacher Education',
            'credit'  => 24,
            'type'    => 'split',
            'pay'     => ['continuing', 'fresh'],
            'rows'    => [
                ['Education Regular',  1680, 1620, 3300, 1680, 1920, 3600],
                ['Education Sandwich', 1560,  870, 2430, 1560, 1170, 2730],
            ],
        ],
        [
            'faculty' => 'Arts & Social Sciences',
            'title'   => 'Theology, Music, Communication & Development Studies',
            'credit'  => 18,
            'type'    => 'split',
            'pay'     => ['continuing', 'fresh'],
            'rows'    => [
                ['Bachelor of Education in Music',              1680, 1620, 3300, 1680, 1920, 3600],
                ['Diploma of Education in Music',               1680, 1620, 3300, 1680, 1920, 3600],
                ['Bachelor of Arts in Theology',                2610, 1640, 4250, 2610, 1940, 4550],
                ['Bachelor of Arts in Communication Studies',   2610, 1640, 4250, 2610, 1940, 4550],
                ['Bachelor of Science in Development Studies',  2610, 1640, 4250, 2610, 1940, 4550],
                ['Diploma in Development Studies',              2430, 1590, 4020, 2430, 1890, 4320],
            ],
        ],
        [
            'faculty' => 'Graduate Studies',
            'title'   => 'School of Graduate Studies',
            'credit'  => null,
            'type'    => 'simple',
            'pay'     => ['graduate'],
            'note'    => 'Contact the Centre of Academic Research and Engaged Scholarships (CARES) for the cost of manuscript editing, statistical work, plagiarism checks, typesetting, binding and other dissertation-related work.',
            'rows'    => [
                ['heading' => 'School of Business (SOB)'],
                ['PhD (All Options)',     21410, 22310],
                ['MBA/MSc (All Options)', 10320, 10720],
                ['heading' => 'Faculty of Science (FOS)'],
                ['PhD (All Options)',     21410, 22310],
                ['MSc (All Options)',     10320, 10720],
                ['heading' => 'Faculty of Arts and Social Sciences (FASS)'],
                ['MPhil (All Options)',    9360,  9760],
                ['MEd (All Options)',      7780,  8350],
                ['PGDE',                   5760,  6270],
            ],
        ],
        [
            'faculty' => 'Pre-degree',
            'title'   => 'Pre-degree Programmes',
            'credit'  => null,
            'type'    => 'predegree',
            'pay'     => ['predegree'],
            'rows'    => [
                // name, tuition, general, total, currency, period
                ['General Basic Education', 402, 268, 670,  'US$', 'Per semester, fresh students'],
                ['ATHE',                    null, null, 3600, 'GHS', 'Fresh students · effective October 1, 2026 to March 31, 2027'],
            ],
        ],
    ],

    // Mobile money short codes for paying fees.
    'momo_codes' => [
        ['*800*50#',  'Redde by Wigal'],
        ['*772*42#',  'Prudential Bank'],
        ['*776*123#', 'Fidelity Bank'],
    ],

    'instalments' => [
        ['50%',  'before registration'],
        ['80%',  'before mid-semester examinations'],
        ['100%', 'before final examinations'],
    ],

    'discounts' => [
        ['5% waiver', 'for full payment of fees before reopening (submit proof to the Finance Office).'],
        ['5% waiver', 'for each additional ward, for parents and guardians with more than one ward.'],
    ],

    'scholarships' => [
        ['10% of tuition', 'for certified Seventh-day Adventist students (form available at the Finance Office).'],
        ['25% of tuition', 'for certified Seventh-day Adventist theology students.'],
    ],

    'feeding' => [
        ['One (1) meal a day',    2464],
        ['Two (2) meals a day',   4928],
        ['Three (3) meals a day', 6944],
    ],

    'residential' => [
        ['Four (4) in a room',  1500],
        ['Three (3) in a room', 1880],
        ['Two (2) in a room',   2130],
    ],
    'residential_note' => 'Undergraduate continuing students may stay off campus only with written permission from the Dean of Student Life and Services.',

    'mandatory' => [
        ['SRC dues — continuing students',                 'GHS 100'],
        ['SRC dues — fresh students (includes souvenirs)', 'GHS 150'],
        ['Medical examination — fresh students only',      'GHS 300'],
    ],
    'medical_note' => 'Pay the medical examination fee directly at the Valley View Hospital and demand a receipt.',
    'extra_credit' => 'Registering for more than your programme’s credit-hour limit costs GHS 200 per extra credit.',
];
