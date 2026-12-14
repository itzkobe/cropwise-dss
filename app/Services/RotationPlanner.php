<?php

namespace App\Services;

use App\Models\Crop;
use App\Models\EngineRule;

/** Builds an explainable 4-season plan from the crop dictionary and the active engine rules. */
class RotationPlanner
{
    /** Illustrative fertilizer budgets per hectare (matches the Figma numbers at 2.5 ha). */
    public static function savings(float $area): array
    {
        return ['conv' => round(3600 * $area), 'rot' => round(2320 * $area), 'diff' => round(1280 * $area)];
    }

    public static function plan(string $prev, string $soil, float $area): array
    {
        $crops = Crop::orderBy('id')->get()->map(fn ($c) => [
            'name' => $c->name, 'icon' => $c->icon, 'family' => $c->family, 'role' => $c->role, 'tag' => $c->tag,
            'short' => $c->short, 'note' => (string) $c->note, 'depth' => $c->depth,
            'seed' => (float) $c->seed_per_ha, 'rev' => (float) $c->revenue_per_ha,
            'legume' => (bool) $c->is_legume, 'heavy' => (bool) $c->is_heavy,
        ])->all();

        $rules = EngineRule::map() + ['family' => true, 'legume' => true, 'depth' => true];
        $last = collect($crops)->firstWhere('name', $prev);
        $lastName = $prev;
        $lastFamily = $last['family'] ?? null;
        $lastDepth = $last['depth'] ?? null;
        $used = [];
        $out = [];

        for ($n = 1; $n <= 4; $n++) {
            $pool = array_values(array_filter($crops, fn ($c) => ! in_array($c['name'], $used)));
            if (! $pool) {
                $used = [];
                $pool = $crops;
            }

            $best = null;
            $bestScore = -INF;
            $bestWhy = [];

            foreach ([true, false] as $strict) { // second pass relaxes the family rule if nothing qualified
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
                        if ($n < 4) {
                            $score -= 5;
                        } else {
                            $why[] = 'Heavy feeder placed after soil-building crops';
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
            [$lastName, $lastFamily, $lastDepth] = [$best['name'], $best['family'], $best['depth']];
            $out[] = $best + ['seed_total' => $best['seed'] * $area, 'rev_total' => $best['rev'] * $area, 'why' => implode(' · ', $bestWhy)];
        }

        return $out;
    }
}
