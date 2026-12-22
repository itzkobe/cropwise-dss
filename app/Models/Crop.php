<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_legume' => 'boolean', 'is_heavy' => 'boolean',
        'seed_per_ha' => 'float', 'seed_price_per_unit' => 'float', 'yield_t_per_ha' => 'float',
        'farm_price_per_kg' => 'float', 'other_costs_per_ha' => 'float',
        'n_demand_kg_ha' => 'float', 'p_demand_kg_ha' => 'float', 'k_demand_kg_ha' => 'float',
        'cycle_days' => 'integer', 'data_updated_on' => 'date',
    ];

    /** The fields the planner reads. Null means "not entered yet". */
    public function toPlanArray(): array
    {
        return [
            'name' => $this->name, 'icon' => $this->icon, 'family' => $this->family, 'role' => $this->role,
            'tag' => $this->tag, 'short' => $this->short, 'note' => (string) $this->note, 'depth' => $this->depth,
            'seed_per_ha' => $this->seed_per_ha, 'seed_unit' => $this->seed_unit, 'seed_price' => $this->seed_price_per_unit,
            'yield' => $this->yield_t_per_ha, 'price' => $this->farm_price_per_kg, 'other_costs' => $this->other_costs_per_ha,
            'cycle_days' => $this->cycle_days,
            'n_demand' => $this->n_demand_kg_ha, 'p_demand' => $this->p_demand_kg_ha, 'k_demand' => $this->k_demand_kg_ha,
            'legume' => (bool) $this->is_legume, 'heavy' => (bool) $this->is_heavy,
        ];
    }
}
