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

    /* Default look of the 3D rail studio. Override with branding.rack_* settings. */
    'rack' => [
        'studio' => '#f5efe4',
        'marquee' => '#241a12',
        'accent' => '#b08d57',
    ],

    /* Curated governorates used by shipping zones and checkout. */
    'governorates' => [
        'Amman', 'Irbid', 'Zarqa', 'Balqa', 'Madaba', 'Jerash', 'Ajloun',
        'Mafraq', 'Karak', 'Tafilah', 'Maan', 'Aqaba',
    ],
];
