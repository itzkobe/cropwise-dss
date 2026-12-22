<?php

/*
 * Agronomic starting values. These are NOT verified. Before real farmers rely on them,
 * have your soil lab, PhilRice, or the DA extension office confirm each number and
 * record the source here. Admins can see these values in the app's settings notes.
 */
return [
    // Rating cut-offs for soil test values: below "low" = low, below "medium" = medium, otherwise high.
    'soil_thresholds' => [
        'om' => ['low' => 2.0, 'medium' => 3.0],    // organic matter, %
        'n'  => ['low' => 0.15, 'medium' => 0.25],  // total nitrogen, %
        'p'  => ['low' => 15, 'medium' => 30],      // available phosphorus, ppm (Bray-1 method only)
        'k'  => ['low' => 0.2, 'medium' => 0.6],    // exchangeable potassium, cmol(+)/kg
    ],

    // Share of a crop's nutrient demand that must come from fertilizer, by soil test rating.
    'fertilizer_factor' => ['low' => 1.0, 'medium' => 0.5, 'high' => 0.0],

    // Share of nitrogen fertilizer saved on the season right after a legume.
    'legume_nitrogen_credit' => 0.5,
];
