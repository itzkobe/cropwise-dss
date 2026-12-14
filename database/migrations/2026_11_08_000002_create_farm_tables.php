<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->decimal('area', 8, 2);
            $table->string('soil', 20)->default('Moderate');
            $table->string('previous_crop', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->string('icon', 8)->default('🌱');
            $table->string('family', 40);
            $table->string('role', 40)->default('General crop');
            $table->string('tag', 40)->default('Crop');
            $table->string('short')->default('Custom crop');
            $table->text('note')->nullable();
            $table->string('depth', 10)->default('medium');
            $table->decimal('seed_per_ha', 10, 3)->default(2);
            $table->unsignedInteger('revenue_per_ha')->default(50000);
            $table->boolean('is_legume')->default(false);
            $table->boolean('is_heavy')->default(false);
            $table->timestamps();
        });

        Schema::create('engine_rules', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('title');
            $table->string('description');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor', 120);
            $table->string('event');
            $table->string('status', 20)->default('Success');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('engine_rules');
        Schema::dropIfExists('crops');
        Schema::dropIfExists('plots');
    }
};
