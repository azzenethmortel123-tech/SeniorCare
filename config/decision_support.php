<?php

return [
    'ruleset_version' => 'osca-dss-v1',
    'programs' => [
        'general' => ['label' => 'General Aid'],
        'medical_assistance' => [
            'label' => 'Medical Assistance',
            'assistance_terms' => ['medicine', 'hospital', 'wheelchair', 'crutch', 'hearing', 'prosthesis'],
        ],
        'food_assistance' => ['label' => 'Food Assistance', 'assistance_terms' => ['food', 'subsistence']],
        'livelihood' => ['label' => 'Livelihood', 'assistance_terms' => ['livelihood', 'capital', 'employment', 'business']],
        'shelter' => ['label' => 'Shelter', 'assistance_terms' => ['shelter', 'housing', 'repair', 'roof']],
    ],
    'weights' => [
        'low_income' => 25,
        'no_recorded_pension' => 15,
        'unmet_program_assistance' => 25,
        'untreated_illness' => 20,
        'pwd' => 10,
        'age_minimum' => 10,
        'application_waiting' => 10,
    ],
    'thresholds' => [
        'age_minimum' => 80,
        'application_waiting_days' => 30,
    ],
    'low_income_terms' => ['pababa', 'below', 'under'],
    'other_income_terms' => ['pataas', 'above', 'over'],
    'priority_bands' => [
        'high' => 70,
        'medium' => 40,
    ],
];
