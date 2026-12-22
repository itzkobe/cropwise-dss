<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yields, prices and nutrient demand are left empty until real local data is entered.
        Schema::table('crops', function (Blueprint $table) {
            $table->dropColumn('revenue_per_ha');
            $table->decimal('seed_per_ha', 10, 3)->nullable()->change();
            $table->string('seed_unit', 15)->default('kg');
            $table->decimal('seed_price_per_unit', 10, 2)->nullable();
            $table->decimal('yield_t_per_ha', 8, 2)->nullable();
            $table->decimal('farm_price_per_kg', 10, 2)->nullable();
            $table->unsignedSmallInteger('cycle_days')->nullable();
            $table->decimal('n_demand_kg_ha', 8, 2)->nullable();
            $table->decimal('p_demand_kg_ha', 8, 2)->nullable();
            $table->decimal('k_demand_kg_ha', 8, 2)->nullable();
            $table->decimal('other_costs_per_ha', 10, 2)->nullable();
            $table->string('data_source', 200)->nullable();
            $table->date('data_updated_on')->nullable();
        });

        Schema::create('soil_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plot_id')->constrained()->cascadeOnDelete();
            $table->date('tested_on');
            $table->string('lab_name', 80)->nullable();
            $table->decimal('ph', 3, 1)->nullable();
            $table->decimal('organic_matter_pct', 5, 2)->nullable();
            $table->decimal('total_nitrogen_pct', 5, 3)->nullable();
            $table->decimal('available_phosphorus_ppm', 7, 2)->nullable();
            $table->string('phosphorus_method', 10)->nullable();
            $table->decimal('exchangeable_potassium_cmol', 6, 3)->nullable();
            $table->decimal('calcium_cmol', 6, 2)->nullable();
            $table->decimal('magnesium_cmol', 6, 2)->nullable();
            $table->decimal('sulfur_ppm', 7, 2)->nullable();
            $table->decimal('zinc_ppm', 7, 2)->nullable();
            $table->decimal('boron_ppm', 7, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('input_prices', function (Blueprint $table) {
            $table->id();
            $table->string('key', 5)->unique();
            $table->string('label', 60);
            $table->decimal('price_per_kg', 10, 2)->nullable();
            $table->string('source', 200)->nullable();
            $table->date('effective_on')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('input_prices')->insert([
            ['key' => 'n', 'label' => 'Nitrogen (N), per kg of N', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'p', 'label' => 'Phosphorus (P₂O₅), per kg of P₂O₅', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'k', 'label' => 'Potassium (K₂O), per kg of K₂O', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('input_prices');
        Schema::dropIfExists('soil_tests');
        Schema::table('crops', function (Blueprint $table) {
            $table->dropColumn(['seed_unit', 'seed_price_per_unit', 'yield_t_per_ha', 'farm_price_per_kg', 'cycle_days',
                'n_demand_kg_ha', 'p_demand_kg_ha', 'k_demand_kg_ha', 'other_costs_per_ha', 'data_source', 'data_updated_on']);
            $table->unsignedInteger('revenue_per_ha')->default(0);
        });
    }
};
