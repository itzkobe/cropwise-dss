<?php

namespace Database\Seeders;

use App\Models\Crop;
use App\Models\InputPrice;
use Illuminate\Database\Seeder;

/**
 * Loads only figures that were checked against a published source. Run with:
 *   php artisan db:seed --class=RealDataSeeder
 *
 * It updates existing rows (no duplicates). Crops not listed here are left empty on purpose:
 * enter their data on the admin Crop page once you have a source for it.
 *
 * Fertilizer prices: DA Fertilizer and Pesticide Authority (FPA), weekly retail prices,
 * national weighted average, Oct 26-30, 2026, per 50 kg bag:
 *   urea 46-0-0 prilled 2,273.25 | ammophos 16-20-0 1,827.84 | muriate of potash 0-0-60 1,669.93
 * Per kg of nutrient:
 *   N    = 2,273.25 / 23 kg N                          = 98.84
 *   P2O5 = (1,827.84 - 8 kg N x 98.84) / 10 kg P2O5     = 103.71  (the N in ammophos is credited at the urea price)
 *   K2O  = 1,669.93 / 30 kg K2O                        = 55.66
 */
class RealDataSeeder extends Seeder
{
    public function run(): void
    {
        $fpa = 'DA-FPA weekly retail prices, national weighted avg, Oct 26-30, 2026 (per 50 kg bag, converted to per kg nutrient)';
        foreach ([
            'n' => 98.84,
            'p' => 103.71,
            'k' => 55.66,
        ] as $key => $price) {
            InputPrice::where('key', $key)->update([
                'price_per_kg' => $price,
                'source' => $fpa,
                'effective_on' => '2026-10-26',
            ]);
        }

        // Rice. Seed cost is included in "other costs" (PSA reports seed as a cost per hectare), so seed rate and price are 0.
        Crop::where('name', 'Rice')->update([
            'yield_t_per_ha' => 4.07,       // PSA, palay yield, Q1 2026 national average
            'farm_price_per_kg' => 21.90,   // PSA, dry palay farmgate price, Nov 2026
            'cycle_days' => 114,            // PhilRice, NSIC Rc222 maturity (varies by variety)
            'n_demand_kg_ha' => 90,         // PhilRice Negros: 90-45-45 N-P2O5-K2O, wet season (dry season: 120-45-60)
            'p_demand_kg_ha' => 45,
            'k_demand_kg_ha' => 45,
            'seed_per_ha' => 0,
            'seed_unit' => 'kg',
            'seed_price_per_unit' => 0,
            'other_costs_per_ha' => 55379,  // PSA 2024 total cost 59,695 less seed 4,316. Still includes fertilizer and imputed costs, so it is conservative.
            'data_source' => 'PSA palay price Nov 2026 and yield Q1 2026; PhilRice NPK 90-45-45; PSA 2024 cost less seed (includes fertilizer: conservative)',
            'data_updated_on' => '2026-12-22',
        ]);
    }
}
