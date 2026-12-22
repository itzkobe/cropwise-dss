<?php

namespace App\Services;

/**
 * Rotation planning and cost estimates. Pure PHP with no database access, so it can be tested on its own.
 *
 * $crops    crop arrays keyed by name (see Crop::toPlanArray)
 * $ratings  ['n' => 'low'|'medium'|'high'|null, 'p' => ..., 'k' => ...], or [] when there is no soil test
 * $prices   ['n' => ₱ per kg of N|null, 'p' => ₱ per kg of P₂O₅|null, 'k' => ₱ per kg of K₂O|null]
 * $options  ['rules' => [...], 'fertilizer_factor' => [...], 'legume_nitrogen_credit' => float]
 *
 * A value nobody has entered is returned as null and listed in 'missing'. Nothing is guessed.
 */
class RotationPlanner
{
    public const SEASONS = 4;
    private const NUTRIENTS = ['n', 'p', 'k'];
    private const LABELS = ['n' => 'N', 'p' => 'P₂O₅', 'k' => 'K₂O'];

    public static function plan(array $crops, string $prev, string $soil, float $area, array $ratings, array $prices, array $options): array
    {
        $last = $crops[$prev] ?? null;
        $lastName = $prev;
        $lastFamily = $last['family'] ?? null;
        $lastDepth = $last['depth'] ?? null;
        $lastLegume = (bool) ($last['legume'] ?? false);
        $rules = $options['rules'];
        $used = [];
        $out = [];

        for ($n = 1; $n <= self::SEASONS; $n++) {
            $pool = array_values(array_filter($crops, fn ($c) => ! in_array($c['name'], $used, true)));
            if (! $pool) {
                $used = [];
                $pool = array_values($crops);
            }
            if (! $pool) {
                break;
            }

            $econ = [];
            foreach ($pool as $c) {
                $econ[$c['name']] = self::economics($c, $area, $ratings, $prices, $lastLegume, $options);
            }
            $perDay = array_values(array_filter(array_column($econ, 'profit_per_day'), fn ($v) => $v !== null));
            $min = $perDay ? min($perDay) : null;
            $max = $perDay ? max($perDay) : null;

            $best = null;
            $bestScore = -INF;
            $bestWhy = [];

            foreach ([true, false] as $strict) { // the second pass relaxes the family rule if nothing qualifies
                foreach ($pool as $c) {
                    if ($strict && $rules['family'] && $lastFamily && $c['family'] === $lastFamily) {
                        continue;
                    }
                    $score = 0;
                    $why = [];
                    if ($strict && $rules['family'] && $lastFamily) {
                        $why[] = "Different family from {$lastName}";
                    }
                    if ($rules['legume'] && $c['legume'] && $soil !== 'Good' && ($n === 1 || ($soil === 'Depleted' && $n === 3))) {
                        $score += $soil === 'Depleted' ? 10 : 5;
                        $why[] = $soil === 'Depleted' ? 'Legume to restore depleted soil' : 'Legume to improve soil fertility';
                    }
                    if ($rules['depth'] && $lastDepth && $c['depth'] !== $lastDepth) {
                        $score += 3;
                        $why[] = "Alternates root depth ({$lastDepth} → {$c['depth']})";
                    }
                    if ($c['heavy']) {
                        if ($n < self::SEASONS) {
                            $score -= 5;
                        } else {
                            $why[] = 'Heavy feeder placed after soil-building crops';
                        }
                    }
                    $pd = $econ[$c['name']]['profit_per_day'];
                    if ($pd !== null && $max !== null && $max > $min) {
                        $bonus = (int) round(8 * ($pd - $min) / ($max - $min));
                        if ($bonus > 0) {
                            $score += $bonus;
                            $why[] = 'Strong profit per day among the options';
                        }
                    }
                    if ($score > $bestScore) {
                        [$best, $bestScore, $bestWhy] = [$c, $score, $why];
                    }
                }
                if ($best) {
                    break;
                }
            }

            if (! $best) {
                break;
            }

            $used[] = $best['name'];
            [$lastName, $lastFamily, $lastDepth, $lastLegume] = [$best['name'], $best['family'], $best['depth'], $best['legume']];
            $out[] = self::season($best, $n, $area, $econ[$best['name']], $bestWhy);
        }

        return $out;
    }

    /** Per-hectare economics for one crop. Anything missing makes the dependent figures null. */
    public static function economics(array $c, float $area, array $ratings, array $prices, bool $prevLegume, array $options): array
    {
        $missing = [];

        $seedQty = $c['seed_per_ha'];
        $seedPrice = $c['seed_price'];
        if ($seedQty === null) {
            $missing[] = 'seed rate';
        }
        if ($seedPrice === null) {
            $missing[] = 'seed price';
        }
        $seedCost = ($seedQty !== null && $seedPrice !== null) ? $seedQty * $seedPrice : null;

        $need = [];
        $fert = 0.0;
        $fertOk = true;
        foreach (self::NUTRIENTS as $nut) {
            $label = self::LABELS[$nut];
            $demand = $c[$nut . '_demand'] ?? null;
            $rating = $ratings[$nut] ?? null;
            if ($demand === null) {
                $missing[] = "{$label} crop demand";
                $need[$nut] = null;
                $fertOk = false;
                continue;
            }
            if ($rating === null) {
                $missing[] = "{$label} soil test value";
                $need[$nut] = null;
                $fertOk = false;
                continue;
            }
            $factor = (float) $options['fertilizer_factor'][$rating];
            if ($nut === 'n' && $prevLegume) {
                $factor *= 1 - (float) $options['legume_nitrogen_credit'];
            }
            $kg = round($demand * $factor, 2);
            $need[$nut] = $kg;
            $price = $prices[$nut] ?? null;
            if ($price === null) {
                $missing[] = "{$label} fertilizer price";
                $fertOk = false;
                continue;
            }
            $fert += $kg * $price;
        }
        $fertCost = $fertOk ? round($fert, 2) : null;

        $yield = $c['yield'];
        $farmPrice = $c['price'];
        if ($yield === null) {
            $missing[] = 'yield';
        }
        if ($farmPrice === null) {
            $missing[] = 'farm-gate price';
        }
        $revenue = ($yield !== null && $farmPrice !== null) ? $yield * 1000 * $farmPrice : null;

        $other = $c['other_costs'];
        if ($other === null) {
            $missing[] = 'other costs';
        }
        $days = $c['cycle_days'];
        if ($days === null) {
            $missing[] = 'cycle length';
        }

        $profit = ($revenue !== null && $seedCost !== null && $fertCost !== null && $other !== null)
            ? $revenue - $seedCost - $fertCost - $other : null;

        return [
            'seed_qty_ha' => $seedQty,
            'seed_cost_ha' => $seedCost === null ? null : round($seedCost, 2),
            'fert_need_ha' => $need,
            'fert_cost_ha' => $fertCost,
            'revenue_ha' => $revenue === null ? null : round($revenue, 2),
            'other_ha' => $other,
            'profit_ha' => $profit === null ? null : round($profit, 2),
            'profit_per_day' => ($profit !== null && $days) ? $profit / $days : null,
            'cycle_days' => $days,
            'missing' => array_values(array_unique($missing)),
        ];
    }

    /** Fertilizer cost for a sequence of crops on one plot, applying legume credit between seasons. */
    public static function sequenceFertilizer(array $crops, array $names, string $prev, array $ratings, array $prices, float $area, array $options): ?float
    {
        $legume = (bool) ($crops[$prev]['legume'] ?? false);
        $total = 0.0;
        foreach ($names as $name) {
            $e = self::economics($crops[$name], $area, $ratings, $prices, $legume, $options);
            if ($e['fert_cost_ha'] === null) {
                return null;
            }
            $total += $e['fert_cost_ha'] * $area;
            $legume = (bool) $crops[$name]['legume'];
        }

        return round($total, 2);
    }

    /** Compares the plan with keeping the previous crop on the same plot every season. */
    public static function compare(array $crops, array $planNames, string $prev, array $ratings, array $prices, float $area, array $options): array
    {
        $baseline = isset($crops[$prev]) ? array_fill(0, self::SEASONS, $prev) : null;
        $planCost = $planNames ? self::sequenceFertilizer($crops, $planNames, $prev, $ratings, $prices, $area, $options) : null;
        $baseCost = $baseline ? self::sequenceFertilizer($crops, $baseline, $prev, $ratings, $prices, $area, $options) : null;

        return [
            'baseline_crop' => $prev,
            'baseline' => $baseCost,
            'plan' => $planCost,
            'difference' => ($baseCost !== null && $planCost !== null) ? round($baseCost - $planCost, 2) : null,
        ];
    }

    public static function summary(array $seasons): array
    {
        $sum = fn (string $key) => (! $seasons || in_array(null, array_column($seasons, $key), true))
            ? null : round(array_sum(array_column($seasons, $key)), 2);

        return [
            'revenue_total' => $sum('revenue_total'),
            'fert_cost_total' => $sum('fert_cost_total'),
            'profit_total' => $sum('profit_total'),
            'days' => $sum('cycle_days'),
            'missing' => $seasons ? array_values(array_unique(array_merge(...array_column($seasons, 'missing')))) : [],
        ];
    }

    /** Combines per-plot summaries into one farm total. A total is null if any plot is missing data. */
    public static function combine(array $summaries): array
    {
        $out = [];
        foreach (['revenue_total', 'fert_cost_total', 'profit_total'] as $key) {
            $out[$key] = self::sumOrNull(array_column($summaries, $key));
        }
        $out['missing'] = array_values(array_unique(array_merge([], ...array_column($summaries, 'missing'))));

        return $out;
    }

    public static function sumOrNull(array $values): ?float
    {
        return (! $values || in_array(null, $values, true)) ? null : round(array_sum($values), 2);
    }

    private static function season(array $c, int $n, float $area, array $e, array $why): array
    {
        return array_merge($c, $e, [
            'season' => $n,
            'why' => implode(' · ', $why),
            'seed_total' => self::scale($e['seed_qty_ha'], $area),
            'seed_cost_total' => self::scale($e['seed_cost_ha'], $area),
            'fert_cost_total' => self::scale($e['fert_cost_ha'], $area),
            'revenue_total' => self::scale($e['revenue_ha'], $area),
            'other_total' => self::scale($e['other_ha'], $area),
            'profit_total' => self::scale($e['profit_ha'], $area),
        ]);
    }

    private static function scale(?float $perHa, float $area): ?float
    {
        return $perHa === null ? null : round($perHa * $area, 2);
    }
}
