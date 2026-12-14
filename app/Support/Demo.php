<?php

namespace App\Support;

/**
 * Session-backed demo data + the rule-based rotation logic.
 * Swap these static helpers for Eloquent models when you add a database.
 */
class Demo
{
    public const SOILS = ['Good', 'Moderate', 'Depleted'];

    public const RULES = [
        'family' => ['Block same botanical family', "Avoid recommending a crop from the previous crop's family."],
        'legume' => ['Prioritize legumes for depleted soil', 'Prefer nitrogen-fixing legumes where suitable.'],
        'depth'  => ['Alternate root depth', 'Encourage diversity in rooting patterns.'],
    ];

    public static function crops(): array
    {
        return session('crops', [
            ['name' => 'Mung beans', 'icon' => '🫘', 'family' => 'Fabaceae', 'role' => 'Legume', 'tag' => 'Legume',
             'short' => 'Legume · Nitrogen-fixing potential', 'note' => 'Legume; may contribute nitrogen when properly inoculated and managed.',
             'depth' => 'medium', 'seed' => 2.5, 'rev' => 54000, 'legume' => true, 'heavy' => false],
            ['name' => 'Corn', 'icon' => '🌽', 'family' => 'Poaceae', 'role' => 'Heavy feeder', 'tag' => 'Cereal / heavy feeder',
             'short' => 'Cereal · Review nutrients before planting', 'note' => 'Nutrient-demanding cereal; base fertilizer on soil testing.',
             'depth' => 'deep', 'seed' => 2.0, 'rev' => 60000, 'legume' => false, 'heavy' => true],
            ['name' => 'Sweet potato', 'icon' => '🍠', 'family' => 'Convolvulaceae', 'role' => 'Root crop', 'tag' => 'Root crop',
             'short' => 'Root crop · Different plant family', 'note' => 'Root crop; use healthy planting materials and suitable drainage.',
             'depth' => 'deep', 'seed' => 50.0, 'rev' => 180000, 'legume' => false, 'heavy' => false],
            ['name' => 'Pechay', 'icon' => '🥬', 'family' => 'Brassicaceae', 'role' => 'Leafy crop', 'tag' => 'Leafy vegetable',
             'short' => 'Leafy vegetable · Shallow roots', 'note' => 'Short-cycle leafy crop; manage water and pests carefully.',
             'depth' => 'shallow', 'seed' => 0.052, 'rev' => 200000, 'legume' => false, 'heavy' => false],
        ]);
    }

    public static function saveCrops(array $crops): void
    {
        session()->put('crops', array_values($crops));
    }

    public static function rules(): array
    {
        return session('rules', ['family' => true, 'legume' => true, 'depth' => true]);
    }

    public static function plots(): array
    {
        return session('plots', [
            ['id' => 'p1', 'name' => 'North Field', 'area' => 1.5, 'soil' => 'Moderate', 'prev' => 'Corn'],
            ['id' => 'p2', 'name' => 'Riverside Plot', 'area' => 1.0, 'soil' => 'Depleted', 'prev' => 'Mung beans'],
        ]);
    }

    public static function savePlots(array $plots): void
    {
        session()->put('plots', array_values($plots));
    }

    public static function logs(): array
    {
        return session('logs', [
            ['Today, 08:42', 'Administrator login', 'admin@example.com', 'Success'],
            ['Today, 08:35', 'Crop dictionary viewed', 'Municipal Admin', 'Success'],
            ['Yesterday, 15:18', 'Rotation plan generated', 'Demo Farmer', 'Success'],
            ['Yesterday, 14:51', 'Soil baseline requires review', 'System', 'Review'],
        ]);
    }

    public static function log(string $event, string $actor, string $status = 'Success'): void
    {
        $entry = ['Today, ' . now()->format('H:i'), $event, $actor, $status];
        session()->put('logs', array_slice(array_merge([$entry], self::logs()), 0, 30));
    }

    /** Illustrative fertilizer budgets per hectare (matches the Figma numbers at 2.5 ha). */
    public static function savings(float $area): array
    {
        return ['conv' => round(3600 * $area), 'rot' => round(2320 * $area), 'diff' => round(1280 * $area)];
    }

    /** Builds an explainable 4-season plan from the crop dictionary + active engine rules. */
    public static function plan(string $prev, string $soil, float $area): array
    {
        $crops = self::crops();
        $rules = self::rules();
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
