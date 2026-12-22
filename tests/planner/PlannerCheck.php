<?php
// Run with:  php tests/planner/PlannerCheck.php
// Checks the cost arithmetic and planning rules without a database.
require __DIR__ . '/../../app/Services/RotationPlanner.php';

use App\Services\RotationPlanner;

$fails = 0; $passes = 0;
function check(string $label, bool $ok): void {
    global $fails, $passes;
    $ok ? $passes++ : $fails++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}

function crop(string $name, array $over = []): array {
    return $over + [
        'name' => $name, 'icon' => '', 'family' => $name, 'role' => '', 'tag' => '', 'short' => '', 'note' => '',
        'depth' => 'medium', 'seed_per_ha' => 10.0, 'seed_unit' => 'kg', 'seed_price' => 100.0,
        'yield' => 5.0, 'price' => 15.0, 'other_costs' => 10000.0, 'cycle_days' => 100,
        'n_demand' => 120.0, 'p_demand' => 60.0, 'k_demand' => 60.0, 'legume' => false, 'heavy' => false,
    ];
}
$options = [
    'rules' => ['family' => true, 'legume' => true, 'depth' => true],
    'fertilizer_factor' => ['low' => 1.0, 'medium' => 0.5, 'high' => 0.0],
    'legume_nitrogen_credit' => 0.5,
];
$corn = crop('Corn', ['family' => 'Poaceae', 'depth' => 'deep', 'heavy' => true]);
$mung = crop('Mung', ['family' => 'Fabaceae', 'legume' => true, 'n_demand' => 0.0, 'p_demand' => 20.0, 'k_demand' => 20.0, 'other_costs' => 5000.0]);
$pechay = crop('Pechay', ['family' => 'Brassicaceae', 'depth' => 'shallow', 'cycle_days' => 40, 'n_demand' => 80.0, 'p_demand' => 30.0, 'k_demand' => 30.0]);
$tomato = crop('Tomato', ['family' => 'Solanaceae', 'heavy' => true]);
$cassava = crop('Cassava', ['family' => 'Euphorbiaceae', 'depth' => 'deep', 'cycle_days' => 300]);
$crops = [];
foreach ([$corn, $mung, $pechay, $tomato, $cassava] as $c) { $crops[$c['name']] = $c; }
$prices = ['n' => 50.0, 'p' => 40.0, 'k' => 30.0];
$full = ['n' => 'low', 'p' => 'medium', 'k' => 'high'];

// 1. Nothing entered: no invented figures.
$e = RotationPlanner::economics(array_merge($corn, ['seed_price' => null, 'yield' => null]), 1.0, [], [], false, $options);
check('no soil test -> fertilizer cost is null', $e['fert_cost_ha'] === null);
check('no yield/price -> revenue and profit are null', $e['revenue_ha'] === null && $e['profit_ha'] === null);
check('missing items are listed by name', in_array('seed price', $e['missing'], true) && in_array('yield', $e['missing'], true) && in_array('N soil test value', $e['missing'], true));

// 2. Full data, hand-calculated for Corn at 1 ha.
// Seed: 10 kg x ₱100 = 1,000. Fertilizer: N 120 x 1.0 x 50 = 6,000; P 60 x 0.5 x 40 = 1,200; K 60 x 0 x 30 = 0. Total 7,200.
// Revenue: 5 t x 1,000 x ₱15 = 75,000. Other: 10,000. Profit = 75,000 - 1,000 - 7,200 - 10,000 = 56,800.
$e = RotationPlanner::economics($corn, 1.0, $full, $prices, false, $options);
check('Corn seed cost = 1,000', $e['seed_cost_ha'] === 1000.0);
check('Corn fertilizer cost = 7,200', $e['fert_cost_ha'] === 7200.0);
check('Corn profit = 56,800', $e['profit_ha'] === 56800.0);
check('profit per day = 568', round($e['profit_per_day'], 2) === 568.0);

// 3. Legume credit: N after a legume is cut by 50%. Corn after Mung: N 120 x 0.5 x 50 = 3,000 (instead of 6,000).
$after = RotationPlanner::economics($corn, 1.0, $full, $prices, true, $options);
check('legume credit halves N need after a legume', $after['fert_need_ha']['n'] === 60.0 && $after['fert_cost_ha'] === 4200.0);

// 4. Area scales totals, not per-hectare figures.
$seasons = RotationPlanner::plan($crops, 'Corn', 'Moderate', 2.0, $full, $prices, $options);
check('plan returns 4 seasons', count($seasons) === 4);
check('no crop repeats within the plan', count(array_unique(array_column($seasons, 'name'))) === 4);
check('first season is not the same family as previous crop', $seasons[0]['family'] !== 'Poaceae');
check('totals scale with area', $seasons[0]['revenue_total'] === round($seasons[0]['revenue_ha'] * 2, 2));

// 5. Plan vs keeping Corn every season.
$cmp = RotationPlanner::compare($crops, array_column($seasons, 'name'), 'Corn', $full, $prices, 1.0, $options);
check('comparison baseline is Corn repeated (4 seasons of N and P)', $cmp['baseline'] !== null && $cmp['baseline'] > 0);
check('difference = baseline - plan', $cmp['difference'] === round($cmp['baseline'] - $cmp['plan'], 2));

// 6. Without prices, comparison and summary say so instead of showing 0.
$cmp2 = RotationPlanner::compare($crops, array_column($seasons, 'name'), 'Corn', $full, [], 1.0, $options);
check('no fertilizer prices -> difference is null', $cmp2['difference'] === null);
$noPrice = RotationPlanner::plan($crops, 'Corn', 'Moderate', 2.0, $full, [], $options);
$sum = RotationPlanner::summary($noPrice);
check('summary total is null when data is missing', $sum['profit_total'] === null && count($sum['missing']) > 0);

echo PHP_EOL . "$passes passed, $fails failed" . PHP_EOL;
exit($fails ? 1 : 0);
