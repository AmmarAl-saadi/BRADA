<?php

return [
    'locales' => [
        'en' => ['label' => 'English', 'rtl' => false],
        'ar' => ['label' => 'العربية', 'rtl' => true],
    ],

    'per_page' => 12,

    'admin_per_page' => 20,

    'uploads' => [
        'disk' => 'public',
        'max_kb' => 8192,
    ],

    /* Curated governorates used by shipping zones and checkout. */
    'governorates' => [
        'Amman', 'Irbid', 'Zarqa', 'Balqa', 'Madaba', 'Jerash', 'Ajloun',
        'Mafraq', 'Karak', 'Tafilah', 'Maan', 'Aqaba',
    ],
];
