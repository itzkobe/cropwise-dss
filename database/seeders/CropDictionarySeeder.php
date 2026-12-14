<?php

namespace Database\Seeders;

use App\Models\Crop;
use Illuminate\Database\Seeder;

class CropDictionarySeeder extends Seeder
{
    public function run(): void
    {
        // These are additional records. updateOrCreate makes this seeder safe to run again.
        // Revenue figures are illustrative placeholders, not guaranteed market prices.
        $crops = [
            [
                'name' => 'Rice', 'icon' => '🌾', 'family' => 'Poaceae',
                'role' => 'Cereal', 'tag' => 'Grain crop',
                'short' => 'Staple grain crop commonly grown in lowland and irrigated fields.',
                'note' => 'Needs reliable water management and suitable field preparation. Choose varieties recommended for the local area.',
                'depth' => 'medium', 'seed_per_ha' => 80, 'revenue_per_ha' => 100000,
                'is_legume' => false, 'is_heavy' => true,
            ],
            [
                'name' => 'Tomato', 'icon' => '🍅', 'family' => 'Solanaceae',
                'role' => 'Fruit vegetable', 'tag' => 'Vegetable',
                'short' => 'Warm-season fruit vegetable used fresh and in cooking.',
                'note' => 'Use well-drained soil, support plants when needed, and monitor for common insect pests and fungal diseases.',
                'depth' => 'medium', 'seed_per_ha' => 0.5, 'revenue_per_ha' => 250000,
                'is_legume' => false, 'is_heavy' => true,
            ],
            [
                'name' => 'Eggplant', 'icon' => '🍆', 'family' => 'Solanaceae',
                'role' => 'Fruit vegetable', 'tag' => 'Vegetable',
                'short' => 'Tropical vegetable that produces fruits over an extended harvest period.',
                'note' => 'Provide good drainage and regular watering. Rotate with crops from a different botanical family to help manage soil-borne problems.',
                'depth' => 'medium', 'seed_per_ha' => 0.25, 'revenue_per_ha' => 220000,
                'is_legume' => false, 'is_heavy' => true,
            ],
            [
                'name' => 'Chili pepper', 'icon' => '🌶️', 'family' => 'Solanaceae',
                'role' => 'Fruit vegetable', 'tag' => 'Vegetable',
                'short' => 'Pepper crop used fresh, dried, and as a seasoning.',
                'note' => 'Needs warm conditions and well-drained soil. Check plants regularly for aphids, mites, and fruit damage.',
                'depth' => 'medium', 'seed_per_ha' => 0.3, 'revenue_per_ha' => 180000,
                'is_legume' => false, 'is_heavy' => false,
            ],
            [
                'name' => 'Okra', 'icon' => '🌱', 'family' => 'Malvaceae',
                'role' => 'Fruit vegetable', 'tag' => 'Vegetable',
                'short' => 'Heat-tolerant vegetable harvested for its tender pods.',
                'note' => 'Grows well in warm weather and well-drained soil. Harvest pods while tender to encourage continued production.',
                'depth' => 'deep', 'seed_per_ha' => 8, 'revenue_per_ha' => 140000,
                'is_legume' => false, 'is_heavy' => false,
            ],
            [
                'name' => 'Cucumber', 'icon' => '🥒', 'family' => 'Cucurbitaceae',
                'role' => 'Vine vegetable', 'tag' => 'Vegetable',
                'short' => 'Fast-growing vine crop harvested for its fresh fruits.',
                'note' => 'Provide consistent moisture, good drainage, and space or trellising for vines. Monitor for fruit flies and downy mildew.',
                'depth' => 'medium', 'seed_per_ha' => 2, 'revenue_per_ha' => 160000,
                'is_legume' => false, 'is_heavy' => false,
            ],
            [
                'name' => 'Squash', 'icon' => '🎃', 'family' => 'Cucurbitaceae',
                'role' => 'Vine vegetable', 'tag' => 'Vegetable',
                'short' => 'Vining crop grown for its mature fruits and edible shoots.',
                'note' => 'Needs room for vines to spread, adequate sunlight, and pollination. Avoid waterlogged soil.',
                'depth' => 'medium', 'seed_per_ha' => 2, 'revenue_per_ha' => 130000,
                'is_legume' => false, 'is_heavy' => false,
            ],
            [
                'name' => 'Onion', 'icon' => '🧅', 'family' => 'Amaryllidaceae',
                'role' => 'Bulb vegetable', 'tag' => 'Vegetable',
                'short' => 'Bulb crop used widely as a cooking ingredient.',
                'note' => 'Requires a suitable variety for the season, well-drained soil, and careful water management as bulbs mature.',
                'depth' => 'shallow', 'seed_per_ha' => 3, 'revenue_per_ha' => 200000,
                'is_legume' => false, 'is_heavy' => false,
            ],
            [
                'name' => 'Peanut', 'icon' => '🥜', 'family' => 'Fabaceae',
                'role' => 'Legume', 'tag' => 'Legume',
                'short' => 'Oilseed legume that develops pods underground.',
                'note' => 'Can contribute to soil fertility through biological nitrogen fixation when properly inoculated and managed. Use loose, well-drained soil.',
                'depth' => 'medium', 'seed_per_ha' => 100, 'revenue_per_ha' => 90000,
                'is_legume' => true, 'is_heavy' => false,
            ],
            [
                'name' => 'Cassava', 'icon' => '🥔', 'family' => 'Euphorbiaceae',
                'role' => 'Root crop', 'tag' => 'Root crop',
                'short' => 'Tropical root crop valued for its starchy storage roots.',
                'note' => 'Establish using healthy stem cuttings. It tolerates some dry periods but performs best with suitable soil and weed management.',
                'depth' => 'deep', 'seed_per_ha' => 10000, 'revenue_per_ha' => 120000,
                'is_legume' => false, 'is_heavy' => false,
            ],
        ];

        foreach ($crops as $crop) {
            Crop::updateOrCreate(['name' => $crop['name']], $crop);
        }
    }
}
