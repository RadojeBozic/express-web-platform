<?php

// EW-024C: owner-confirmed fixed RSD tariffs, in para (1 RSD = 100 para).
// Totals and annual savings are derived; no FX conversion or percentage discount.
$catalog = [
    'currency' => 'RSD',
    'plans' => [
        'web-plus' => [
            'key' => 'plus', 'name' => 'Plus',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 490000],
                'year' => ['months' => 12, 'unit_price_cents' => 399000],
            ],
            'features' => ['html' => 'five', 'css' => 'included', 'bootstrap' => 'limited', 'javascript' => 'included', 'frameworks' => 'no', 'effects' => 'no', 'logo' => 'no', 'photos' => 'no', 'responsive' => 'included', 'hosting' => 'extra', 'maintenance' => 'extra'],
        ],
        'web-pro' => [
            'key' => 'pro', 'name' => 'Pro',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 699000],
                'year' => ['months' => 12, 'unit_price_cents' => 579000],
            ],
            'features' => ['html' => 'included', 'css' => 'unlimited', 'bootstrap' => 'unlimited', 'javascript' => 'included', 'frameworks' => 'included', 'effects' => 'included', 'logo' => 'included', 'photos' => 'no', 'responsive' => 'included', 'hosting' => 'extra', 'maintenance' => 'extra'],
        ],
        'web-napredni' => [
            'key' => 'napredni', 'name' => 'Napredni',
            'tariffs' => [
                'month' => ['months' => 1, 'unit_price_cents' => 1099000],
                'year' => ['months' => 12, 'unit_price_cents' => 929000],
            ],
            'features' => ['html' => 'included', 'css' => 'unlimited', 'bootstrap' => 'unlimited', 'javascript' => 'unlimited', 'frameworks' => 'included', 'effects' => 'included', 'logo' => 'included', 'photos' => 'included', 'responsive' => 'included', 'hosting' => 'included', 'maintenance' => 'included'],
        ],
    ],
];

foreach ($catalog['plans'] as &$plan) {
    $monthly = $plan['tariffs']['month']['unit_price_cents'];
    foreach ($plan['tariffs'] as &$tariff) {
        $tariff['total_cents'] = $tariff['months'] * $tariff['unit_price_cents'];
        $tariff['savings_cents'] = $tariff['months'] * $monthly - $tariff['total_cents'];
    }
    unset($tariff);
}
unset($plan);

return $catalog;
