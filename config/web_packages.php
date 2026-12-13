<?php

// EW-024: owner-confirmed fixed tariffs, EUR cents. Annual totals are not discounts.
// The legacy web flow already uses 117.5; freeze this same conversion on each new document.
return [
    'currency' => 'EUR',
    'legacy_eur_rsd_rate' => 117.5,
    'plans' => [
        'web-plus' => [
            'key' => 'plus', 'name' => 'Plus',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 4100, 'total_cents' => 4100, 'savings_cents' => 0],
                'year' => ['months' => 12, 'unit_price_cents' => 3400, 'total_cents' => 40800, 'savings_cents' => 8400],
            ],
            'features' => ['html' => 'five', 'css' => 'included', 'bootstrap' => 'limited', 'javascript' => 'included', 'frameworks' => 'no', 'effects' => 'no', 'logo' => 'no', 'photos' => 'no', 'responsive' => 'included', 'hosting' => 'extra', 'maintenance' => 'extra'],
        ],
        'web-pro' => [
            'key' => 'pro', 'name' => 'Pro',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 5900, 'total_cents' => 5900, 'savings_cents' => 0],
                'year' => ['months' => 12, 'unit_price_cents' => 4900, 'total_cents' => 58800, 'savings_cents' => 12000],
            ],
            'features' => ['html' => 'included', 'css' => 'unlimited', 'bootstrap' => 'unlimited', 'javascript' => 'included', 'frameworks' => 'included', 'effects' => 'included', 'logo' => 'included', 'photos' => 'no', 'responsive' => 'included', 'hosting' => 'extra', 'maintenance' => 'extra'],
        ],
        'web-napredni' => [
            'key' => 'napredni', 'name' => 'Napredni',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 9500, 'total_cents' => 9500, 'savings_cents' => 0],
                'year' => ['months' => 12, 'unit_price_cents' => 7900, 'total_cents' => 94800, 'savings_cents' => 19200],
            ],
            'features' => ['html' => 'included', 'css' => 'unlimited', 'bootstrap' => 'unlimited', 'javascript' => 'unlimited', 'frameworks' => 'included', 'effects' => 'included', 'logo' => 'included', 'photos' => 'included', 'responsive' => 'included', 'hosting' => 'included', 'maintenance' => 'included'],
        ],
    ],
];
