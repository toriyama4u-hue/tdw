<?php

return [
    'rates' => [
        'residential' => 7.80,
        'commercial' => 21.35,
    ],

    // Minimum charges per consumer type
    'min_charge' => [
        'residential' => 50.00,
        'commercial' => 100.00,
    ],

    // 2% expressed as 0.02
    'franchise_tax' => 0.02,

    // Penalties (after due date) as decimals
    'penalties' => [
        'residential' => 0.04,  // 4%
        'commercial'  => 0.10,  // 10%
    ],
];
